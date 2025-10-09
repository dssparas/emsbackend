<?php

namespace App\Http\Controllers;

use App\Models\ExpenseUser;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Support\Facades\Auth;

class ExpenseUserController extends Controller
{
    /**
     * Display a listing of the users.
     */
    public function index(Request $request)
    {
        // Add pagination and filtering
        $perPage = $request->input('per_page', 10);
        $search = $request->input('search', '');
        $roleId = $request->input('role_id', '');

        $users = ExpenseUser::with('role')
            ->when($search, function ($query, $search) {
                return $query->where('user_name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%")
                    ->orWhere('mobile', 'like', "%{$search}%");
            })
            ->when($roleId, function ($query, $roleId) {
                return $query->where('role_id', $roleId);
            })
            ->paginate($perPage);

        return response()->json([
            'data' => $users->items(),
            'meta' => [
                'current_page' => $users->currentPage(),
                'per_page' => $users->perPage(),
                'total' => $users->total(),
                'last_page' => $users->lastPage(),
            ],
        ]);
    }

    /**
     * Display the specified user.
     */
    public function show($id)
    {
        $user = ExpenseUser::with('role')->find($id);

        if (! $user) {
            return response()->json([
                'message' => 'User not found',
            ], 404);
        }

        return response()->json([
            'data' => $user,
        ]);
    }

    /**
     * Update the specified user in storage.
     */
    public function update(Request $request, $id)
    {
        $user = ExpenseUser::find($id);

        if (! $user) {
            return response()->json([
                'message' => 'User not found',
            ], 404);
        }

        $validator = Validator::make($request->all(), [
            'user_name' => 'sometimes|required|string|max:255',
            'email' => [
                'sometimes',
                'required',
                'email',
                Rule::unique('expense_user', 'email')->ignore($user->user_id, 'user_id'),
                'disposable_email',
            ],
            'mobile' => 'sometimes|required|string|max:15',
            'role_id' => 'sometimes|required|exists:roles,role_id',
            'password' => 'sometimes|nullable|string|min:8|confirmed|regex:/^(?=.*[a-z])(?=.*[A-Z])(?=.*\d)(?=.*[@$!%*?&])[A-Za-z\d@$!%*?&]/',
        ], [
            'password.regex' => 'The password must contain at least one uppercase letter, one lowercase letter, one number, and one special character.',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'errors' => $validator->errors(),
            ], 422);
        }

        $validated = $validator->validated();

        // Handle password update
        if (isset($validated['password'])) {
            $validated['password'] = Hash::make($validated['password']);
        } else {
            unset($validated['password']);
        }

        $user->update($validated);

        return response()->json([
            'message' => 'User updated successfully',
            'data' => $user->load('role'),
        ]);
    }

    /**
     * Remove the specified user from storage.
     */
    public function destroy($id)
    {
        return DB::transaction(function () use ($id) {
            $currentUser = Auth::user();
            $targetUser = ExpenseUser::find($id);

            if (!$targetUser) {
                return response()->json([
                    'message' => 'User not found',
                ], 404);
            }

            // Check authorization
            if (!$this->canDeleteUser($currentUser, $targetUser)) {
                return response()->json([
                    'message' => 'Unauthorized: You do not have permission to delete this user'
                ], 403);
            }

            // Handle different deletion scenarios
            if ($currentUser->user_id == $targetUser->user_id) {
                // User is deleting their own account
                return $this->deleteOwnAccount($currentUser);
            } else {
                // Head is deleting a member
                return $this->deleteMemberAccount($currentUser, $targetUser);
            }
        });
    }

    /**
     * Check if current user can delete target user
     */
    private function canDeleteUser($currentUser, $targetUser)
    {
        // User can always delete themselves
        if ($currentUser->user_id == $targetUser->user_id) {
            return true;
        }

        // Check if current user is a head and target user is their member
        $isCurrentUserHead = DB::table('family_user')
            ->where('head_user_id', $currentUser->user_id)
            ->where('member_user_id', $targetUser->user_id)
            ->exists();

        if ($isCurrentUserHead) {
            return true;
        }

        return false;
    }

    /**
     * Handle user deleting their own account
     */
    private function deleteOwnAccount($user)
    {
        // Check if user is a head of any family
        $isHead = DB::table('family_user')->where('head_user_id', $user->user_id)->exists();

        if ($isHead) {
            // Head deleting themselves - delete entire family and all data
            return $this->deleteHeadAndFamily($user);
        } else {
            // Member deleting themselves - delete all their data
            return $this->deleteSingleUserWithAllData($user);
        }
    }

    /**
     * Handle head deleting a member account
     */
    private function deleteMemberAccount($head, $member)
    {
        // Verify that head is actually the head of this member
        $isValidHead = DB::table('family_user')
            ->where('head_user_id', $head->user_id)
            ->where('member_user_id', $member->user_id)
            ->exists();

        if (!$isValidHead) {
            return response()->json(['message' => 'Unauthorized - You are not the head of this member'], 403);
        }

        // Check if member is trying to delete another head
        $isMemberHead = DB::table('family_user')->where('head_user_id', $member->user_id)->exists();
        if ($isMemberHead) {
            return response()->json([
                'message' => 'Cannot delete another head user'
            ], 403);
        }

        return $this->deleteSingleUserWithAllData($member);
    }

    /**
     * Delete head and entire family data including all user data
     */
    private function deleteHeadAndFamily($head)
    {
        $headId = $head->user_id;
        
        // Get all members of this head
        $memberIds = DB::table('family_user')
            ->where('head_user_id', $headId)
            ->pluck('member_user_id')
            ->toArray();

        // Add head to the list of users to delete
        $allUserIds = array_merge([$headId], $memberIds);

        // Delete ALL data for each family member (including head)
        foreach ($allUserIds as $userId) {
            $userToDelete = ExpenseUser::find($userId);
            if ($userToDelete) {
                $this->deleteAllUserDataFromAllTables($userToDelete);
                $userToDelete->delete();
            }
        }

        // Delete all family relationships for this head
        DB::table('family_user')->where('head_user_id', $headId)->delete();

        // Logout the current user
        Auth::logout();

        return response()->json([
            'message' => 'Head account and entire family data deleted successfully'
        ], 200);
    }

    /**
     * Delete single user account with ALL their data from ALL tables
     */
    private function deleteSingleUserWithAllData($user)
    {
        $userId = $user->user_id;

        // Delete ALL user data from ALL tables
        $this->deleteAllUserDataFromAllTables($user);

        // Delete the user
        $user->delete();

        // If the deleted user was the current user, logout
        if (Auth::id() == $userId) {
            Auth::logout();
        }

        return response()->json([
            'message' => 'User account and all associated data deleted successfully'
        ], 200);
    }

    /**
     * Delete ALL user data from EVERY table in the database
     */
    private function deleteAllUserDataFromAllTables($user)
    {
        $userId = $user->user_id;

        // 1. Delete from expense table (both as head and as member)
        DB::table('expense')
            ->where('head_user_id', $userId)
            ->orWhere('member_user_id', $userId)
            ->delete();

        // 2. Delete from notifications table
        DB::table('notifications')->where('user_id', $userId)->delete();

        // 3. Delete from family_invitations table (both as head and as accepted user)
        DB::table('family_invitations')
            ->where('head_user_id', $userId)
            ->orWhere('accepted_user_id', $userId)
            ->delete();

        // 4. Delete from family_user table (both as head and as member)
        DB::table('family_user')
            ->where('head_user_id', $userId)
            ->orWhere('member_user_id', $userId)
            ->delete();

        // 5. Delete from refresh_tokens table
        DB::table('refresh_tokens')->where('user_id', $userId)->delete();

        // Note: expense_categories table doesn't have user_id, so we don't delete from there
        // unless you have a user_id column in expense_categories that you didn't show
    }

    /**
     * Check if user is a head of any family
     */
    private function isUserHead($userId)
    {
        return DB::table('family_user')->where('head_user_id', $userId)->exists();
    }

    /**
     * Check if user is a member of any family
     */
    private function isUserMember($userId)
    {
        return DB::table('family_user')->where('member_user_id', $userId)->exists();
    }

    /**
     * Get user profile (current authenticated user)
     */
    public function profile(Request $request)
    {
        $user = $request->user()->load('role');

        return response()->json([
            'data' => $user,
        ]);
    }

    /**
     * Update user profile
     */
    public function updateProfile(Request $request, $id)
    {
        $user = ExpenseUser::find($id);

        if (! $user) {
            return response()->json([
                'message' => 'User not found',
            ], 404);
        }

        if (!$user) {
            return response()->json(['message' => 'User not authenticated'], 401);
        }
        $validator = Validator::make($request->all(), [
            'user_name' => 'sometimes|required|string|max:255',
            'email' => [
                'sometimes',
                'required',
                'email',
                Rule::unique('expense_user', 'email')->ignore($user->user_id, 'user_id'),
                'disposable_email',
            ],
            'mobile' => 'sometimes|required|string|max:15',
            'current_password' => 'required_with:password', // Remove 'current_password' rule
            'password' => 'sometimes|nullable|string|min:8|confirmed|regex:/^(?=.*[a-z])(?=.*[A-Z])(?=.*\d)(?=.*[@$!%*?&])[A-Za-z\d@$!%*?&]/',
        ], [
            'password.regex' => 'The password must contain at least one uppercase letter, one lowercase letter, one number, and one special character.',
        ]);

        // Add manual current password validation
        if ($request->has('password') && $request->filled('current_password')) {
            if (!Hash::check($request->current_password, $user->password)) {
                return response()->json([
                    'errors' => ['current_password' => ['The current password is incorrect.']]
                ], 422);
            }
        }

        if ($validator->fails()) {
            return response()->json([
                'errors' => $validator->errors(),
            ], 422);
        }

        $validated = $validator->validated();

        // Handle password update
        if (isset($validated['password'])) {
            $validated['password'] = Hash::make($validated['password']);

            // Invalidate all tokens when password changes
            DB::table('refresh_tokens')
                ->where('user_id', $user->user_id)
                ->delete();
        } else {
            unset($validated['password']);
        }

        // Remove current_password from the data to update
        unset($validated['current_password']);

        $user->update($validated);

        return response()->json([
            'message' => 'Profile updated successfully',
            'data' => $user->load('role'),
        ]);
    }

    /**
     * Get user's family information
     */
    public function getFamily($id)
    {
        $user = ExpenseUser::with(['headFamily', 'memberFamily'])->find($id);

        if (! $user) {
            return response()->json([
                'message' => 'User not found',
            ], 404);
        }

        return response()->json([
            'data' => [
                'as_head' => $user->headFamily,
                'as_member' => $user->memberFamily,
            ],
        ]);
    }

    /**
     * Get user's expenses
     */
    public function getExpenses($id, Request $request)
    {
        $user = ExpenseUser::find($id);

        if (! $user) {
            return response()->json([
                'message' => 'User not found',
            ], 404);
        }

        $perPage = $request->input('per_page', 10);
        $startDate = $request->input('start_date');
        $endDate = $request->input('end_date');
        $categoryId = $request->input('category_id');

        $expenses = $user->expenses()
            ->with('category')
            ->when($startDate, function ($query, $startDate) {
                return $query->where('date', '>=', $startDate);
            })
            ->when($endDate, function ($query, $endDate) {
                return $query->where('date', '<=', $endDate);
            })
            ->when($categoryId, function ($query, $categoryId) {
                return $query->where('category_id', $categoryId);
            })
            ->orderBy('date', 'desc')
            ->paginate($perPage);

        return response()->json([
            'data' => $expenses->items(),
            'meta' => [
                'current_page' => $expenses->currentPage(),
                'per_page' => $expenses->perPage(),
                'total' => $expenses->total(),
                'last_page' => $expenses->lastPage(),
            ],
        ]);
    }

    /**
     * Get user's notifications
     */
    public function getNotifications($id, Request $request)
    {
        $user = ExpenseUser::find($id);

        if (! $user) {
            return response()->json([
                'message' => 'User not found',
            ], 404);
        }

        $perPage = $request->input('per_page', 10);
        $unreadOnly = $request->input('unread_only', false);

        $notifications = $user->notifications()
            ->when($unreadOnly, function ($query) {
                return $query->where('is_read', false);
            })
            ->orderBy('created_at', 'desc')
            ->paginate($perPage);

        return response()->json([
            'data' => $notifications->items(),
            'meta' => [
                'current_page' => $notifications->currentPage(),
                'per_page' => $notifications->perPage(),
                'total' => $notifications->total(),
                'last_page' => $notifications->lastPage(),
            ],
        ]);
    }

    /**
     * Mark notifications as read
     */
    public function markNotificationsAsRead($id, Request $request)
    {
        $user = ExpenseUser::find($id);

        if (! $user) {
            return response()->json([
                'message' => 'User not found',
            ], 404);
        }

        $notificationIds = $request->input('notification_ids', []);

        if (empty($notificationIds)) {
            // Mark all as read
            $user->notifications()->update(['is_read' => true]);
        } else {
            // Mark specific notifications as read
            $user->notifications()
                ->whereIn('notification_id', $notificationIds)
                ->update(['is_read' => true]);
        }

        return response()->json([
            'message' => 'Notifications marked as read',
        ]);
    }
}
