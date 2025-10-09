<?php

namespace App\Http\Controllers;

use App\Mail\FamilyInvitationEmail;
use App\Models\ExpenseUser;
use App\Models\FamilyInvitation;
use App\Models\FamilyUser;
use App\Models\Notification;
use App\Models\Role;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;

class FamilyController extends Controller
{
    // Convert solo user to family head
    public function convertToFamily(): JsonResponse
    {
        $user = Auth::user();

        if (! $user) {
            return response()->json(['message' => 'Unauthenticated'], 401);
        }

        // Check if user can convert to family
        if (! $user->canConvertToFamily()) {
            return response()->json([
                'message' => 'Cannot convert to family. You may already be part of a family, are not a solo user, or your email is not verified.',
            ], 422);
        }

        DB::beginTransaction();

        try {
            // Get Family Head role
            $familyHeadRole = Role::where('role_name', 'Family Head')->first();

            // Update user to Family Head
            $user->update([
                'role_id' => $familyHeadRole->role_id,
                'converted_to_family_at' => now(),
                'is_solo_user' => false,
            ]);

            // Create a family relationship with self (optional, for consistency)
            FamilyUser::create([
                'head_user_id' => $user->user_id,
                'member_user_id' => $user->user_id,
            ]);

            // Create notification
            Notification::create([
                'user_id' => $user->user_id,
                'title' => 'Converted to Family Head',
                'message' => 'You have successfully converted your account to a family head. You can now invite family members.',
                'is_read' => false,
            ]);

            DB::commit();

            // Reload user with role
            $user->load('role');

            return response()->json([
                'message' => 'Successfully converted to Family Head! You can now invite family members.',
                'user' => $user,
                'is_family_head' => true,
                'was_converted_from_solo' => true,
            ]);

        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Family conversion failed: '.$e->getMessage());

            return response()->json([
                'message' => 'Failed to convert to family. Please try again.',
                'error' => config('app.debug') ? $e->getMessage() : null,
            ], 500);
        }
    }

    // Invite family member
    public function inviteMember(Request $request): JsonResponse
    {
        $user = Auth::user();

        if (! $user) {
            return response()->json(['message' => 'Unauthenticated'], 401);
        }

        // Allow both Family Head and converted solo users to invite members
        if ($user->role->role_name !== 'Family Head' && ! $user->isFamilyHead()) {
            return response()->json(['message' => 'Only Family Heads can invite members'], 403);
        }

        $validator = Validator::make($request->all(), [
            'user_name' => 'required|string|max:255',
            'relation' => 'nullable|string|max:255',
            'email' => 'required|email|unique:expense_user,email|disposable_email',
            'role_id' => 'sometimes|exists:roles,role_id',
            'mobile' => 'required|digits:10|unique:expense_user,mobile',
            'monthly_budget_limit' => 'nullable|numeric|min:0',
            'profile_picture' => 'nullable|string',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'errors' => $validator->errors(),
            ], 422);
        }

        $validated = $validator->validated();
        $email = $validated['email'];
        $userName = $validated['user_name'];

        // Check if user already exists
        $existingUser = ExpenseUser::where('email', $email)->first();

        if ($existingUser) {
            // Check if user is already in a family
            if ($existingUser->memberFamily) {
                return response()->json(['message' => 'User is already part of a family'], 422);
            }

            // Check if user is trying to invite another family head
            if ($existingUser->role->role_name === 'Family Head') {
                return response()->json(['message' => 'Cannot invite another Family Head'], 422);
            }

            // Check if there's already a pending invitation for this user
            $existingInvitation = FamilyInvitation::where('email', $email)
                ->where('head_user_id', $user->user_id)
                ->where('expires_at', '>', now())
                ->whereNull('accepted_at')
                ->first();

            if ($existingInvitation) {
                return response()->json(['message' => 'An invitation has already been sent to this user'], 422);
            }
        } else {
            // For new users, check if email is already invited
            $existingInvitation = FamilyInvitation::where('email', $email)
                ->where('head_user_id', $user->user_id)
                ->where('expires_at', '>', now())
                ->whereNull('accepted_at')
                ->first();

            if ($existingInvitation) {
                return response()->json(['message' => 'An invitation has already been sent to this email'], 422);
            }
        }

        // Get the role ID for the invited role (default to Family Member)
        $roleId = $validated['role_id'] ?? Role::where('role_name', 'Family Member')->first()->role_id;

        // Create invitation with all data from UI
        $invitationToken = Str::random(60);

        $invitation = FamilyInvitation::create([
            'head_user_id' => $user->user_id,
            'email' => $email,
            'user_name' => $userName,
            'token' => $invitationToken,
            'expires_at' => now()->addDays((int) env('INVITATION_EXPIRE_DAYS', 1)),
            'invited_role_id' => $roleId,
            'relation' => $validated['relation'] ?? null,
            'mobile' => $validated['mobile'] ?? null,
            'monthly_budget_limit' => $validated['monthly_budget_limit'] ?? null,
            'profile_picture' => $validated['profile_picture'] ?? null,
        ]);

        // Send user_invitation email
        try {
            Mail::to($validated['email'])->send(new FamilyInvitationEmail($user, $invitation, false));
        } catch (\Exception $e) {
            Log::error('Failed to send invitation email: '.$e->getMessage());
        }

        return response()->json([
            'message' => 'Invitation sent successfully.',
            'user_exists' => ! is_null($existingUser),
            'invitation_id' => $invitation->id,
        ]);
    }

    public function validateInvitation($token): JsonResponse
    {
        $invitation = FamilyInvitation::where('token', $token)
            ->where('expires_at', '>', now())
            ->whereNull('accepted_at')
            ->with(['headUser', 'invitedRole'])
            ->first();

        if (! $invitation) {
            return response()->json(['message' => 'Invalid or expired invitation'], 404);
        }

        // Check if user already exists with this email
        $existingUser = ExpenseUser::where('email', $invitation->email)->first();

        return response()->json([
            'invitation' => [
                'id' => $invitation->id,
                'token' => $invitation->token,
                'user_name' => $invitation->user_name,
                'email' => $invitation->email,
                'relation' => $invitation->relation,
                'mobile' => $invitation->mobile,
                'monthly_budget_limit' => $invitation->monthly_budget_limit,
                'invited_role' => $invitation->invitedRole,
                'head_user' => $invitation->headUser,
            ],
            'user_exists' => ! is_null($existingUser),
            'requires_registration' => is_null($existingUser),
        ]);
    }

    public function acceptInvitation(Request $request, $token): JsonResponse
    {
        $invitation = FamilyInvitation::where('token', $token)
            ->where('expires_at', '>', now())
            ->whereNull('accepted_at')
            ->first();

        if (! $invitation) {
            return response()->json(['message' => 'Invalid or expired invitation'], 404);
        }

        $user = Auth::user();

        if (! $user) {
            return response()->json(['message' => 'Unauthenticated'], 401);
        }

        // Check if the logged-in user's email matches the invitation email
        if ($user->email !== $invitation->email) {
            return response()->json([
                'message' => 'This invitation was sent to a different email address',
            ], 403);
        }

        // Check if user is already in a family
        if ($user->memberFamily) {
            return response()->json([
                'message' => 'You are already part of a family',
            ], 422);
        }

        // Update user role if needed
        if ($user->role_id !== $invitation->invited_role_id) {
            $user->update(['role_id' => $invitation->invited_role_id]);
        }

        // Create family relationship
        FamilyUser::create([
            'head_user_id' => $invitation->head_user_id,
            'member_user_id' => $user->user_id,
        ]);

        // Mark invitation as accepted
        $invitation->update([
            'accepted_at' => now(),
            'accepted_user_id' => $user->user_id,
        ]);

        // Create notifications
        Notification::create([
            'user_id' => $invitation->head_user_id,
            'title' => 'Invitation Accepted',
            'message' => "{$user->user_name} has accepted your family invitation",
            'is_read' => false,
        ]);

        Notification::create([
            'user_id' => $user->user_id,
            'title' => 'Joined Family',
            'message' => "You have been added to {$invitation->headUser->user_name}'s family",
            'is_read' => false,
        ]);

        return response()->json([
            'message' => 'You have been successfully added to the family',
        ]);
    }

    public function declineInvitation($token): JsonResponse
    {
        $invitation = FamilyInvitation::where('token', $token)
            ->where('expires_at', '>', now())
            ->whereNull('accepted_at')
            ->first();

        if (! $invitation) {
            return response()->json(['message' => 'Invalid or expired invitation'], 404);
        }

        // Mark invitation as declined
        $invitation->update([
            'expires_at' => now(),
        ]);

        // Create notification for the family head
        Notification::create([
            'user_id' => $invitation->head_user_id,
            'title' => 'Invitation Declined',
            'message' => "{$invitation->user_name} has declined your family invitation",
            'is_read' => false,
        ]);

        return response()->json([
            'message' => 'Invitation declined successfully',
        ]);
    }

    public function getFamilyMembers(): JsonResponse
    {
        $user = Auth::user();

        if (! $user) {
            return response()->json(['message' => 'Unauthenticated'], 401);
        }

        if ($user->role->role_name === 'Family Head') {

            $familyHead = ExpenseUser::whereHas('headFamily', function ($query) use ($user) {
                $query->where('head_user_id', $user->user_id);
            })->with('role')->first();

            $familyMembers = ExpenseUser::whereHas('memberFamily', function ($query) use ($user) {
                $query->where('head_user_id', $user->user_id);
            })->with('role')->get();

            // merge head + members into one collection
            $allFamily = collect([$familyHead])->merge($familyMembers);

            return response()->json([
                'data' => $allFamily,
            ]);
        }

        if ($user->role->role_name === 'Family Member') {
            $familyHead = ExpenseUser::whereHas('headFamily', function ($query) use ($user) {
                $query->where('member_user_id', $user->user_id);
            })->with('role')->first();

            if (! $familyHead) {
                return response()->json(['message' => 'You are not part of any family'], 404);
            }

            $familyMembers = ExpenseUser::whereHas('memberFamily', function ($query) use ($familyHead) {
                $query->where('head_user_id', $familyHead->user_id);
            })->with('role')->get();

            return response()->json([
                'family_head' => $familyHead,
                'family_members' => $familyMembers,
            ]);
        }

        return response()->json(['message' => 'Unauthorized'], 403);
    }

    public function removeMember($memberId): JsonResponse
    {
        $user = Auth::user();

        if (! $user) {
            return response()->json(['message' => 'Unauthenticated'], 401);
        }

        if ($user->role->role_name !== 'Family Head') {
            return response()->json(['message' => 'Only Family Heads can remove members'], 403);
        }

        $familyMember = FamilyUser::where('head_user_id', $user->user_id)
            ->where('member_user_id', $memberId)
            ->first();

        if (! $familyMember) {
            return response()->json(['message' => 'Member not found in your family'], 404);
        }

        $familyMember->delete();

        Notification::create([
            'user_id' => $memberId,
            'title' => 'Removed from Family',
            'message' => "You have been removed from {$user->user_name}'s family",
            'is_read' => false,
        ]);

        return response()->json(['message' => 'Member removed successfully']);
    }

    public function leaveFamily(): JsonResponse
    {
        $user = Auth::user();

        if (! $user) {
            return response()->json(['message' => 'Unauthenticated'], 401);
        }

        if ($user->role->role_name !== 'Family Member') {
            return response()->json(['message' => 'Only Family Members can leave a family'], 403);
        }

        $familyRelationship = FamilyUser::where('member_user_id', $user->user_id)->first();

        if (! $familyRelationship) {
            return response()->json(['message' => 'You are not part of any family'], 404);
        }

        $familyHead = $familyRelationship->headUser;
        $familyRelationship->delete();

        Notification::create([
            'user_id' => $familyHead->user_id,
            'title' => 'Member Left Family',
            'message' => "{$user->user_name} has left your family",
            'is_read' => false,
        ]);

        return response()->json(['message' => 'You have left the family successfully']);
    }

    public function getPendingInvitations(): JsonResponse
    {
        $user = Auth::user();

        if (! $user) {
            return response()->json(['message' => 'Unauthenticated'], 401);
        }

        if ($user->role->role_name !== 'Family Head') {
            return response()->json(['message' => 'Only Family Heads can view invitations'], 403);
        }

        $invitations = FamilyInvitation::where('head_user_id', $user->user_id)
            ->where('expires_at', '>', now())
            ->whereNull('accepted_at')
            ->with('headUser')
            ->get();

        return response()->json([
            'data' => $invitations,
        ]);
    }

    public function cancelInvitation($invitationId): JsonResponse
    {
        $user = Auth::user();
        if (! $user) {
            return response()->json(['message' => 'Unauthenticated'], 401);
        }

        if ($user->role->role_name !== 'Family Head') {
            return response()->json(['message' => 'Only Family Heads can cancel invitations'], 403);
        }

        $invitation = FamilyInvitation::where('id', $invitationId)
            ->where('head_user_id', $user->user_id)
            ->first();

        if (! $invitation) {
            return response()->json(['message' => 'Invitation not found'], 404);
        }

        $invitation->delete();

        return response()->json(['message' => 'Invitation cancelled successfully']);
    }

    public function getMyInvitations(): JsonResponse
    {
        $user = Auth::user();

        if (! $user) {
            return response()->json(['message' => 'Unauthenticated'], 401);
        }

        $invitations = FamilyInvitation::where('email', $user->email)
            ->where('expires_at', '>', now())
            ->whereNull('accepted_at')
            ->with('headUser')
            ->get();

        return response()->json([
            'data' => $invitations,
        ]);
    }
}
