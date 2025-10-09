<?php

namespace App\Http\Controllers;

use App\Mail\FamilyInvitationEmail;
use App\Models\ExpenseUser;
use App\Models\FamilyInvitation;
use App\Models\FamilyUser;
use App\Models\Notification;
use App\Models\Role;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cookie;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Log;
use Tymon\JWTAuth\Facades\JWTAuth;

class AuthController extends Controller
{
    public function register(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'user_name' => 'required|string|max:255',
            'email' => 'required|email|unique:expense_user,email|disposable_email',
            'mobile' => 'required|digits:10|unique:expense_user,mobile',
            'password' => 'required|string|min:8|confirmed|regex:/^(?=.*[a-z])(?=.*[A-Z])(?=.*\d)(?=.*[@$!%*?&])[A-Za-z\d@$!%*?&]/',
            'role_id' => 'sometimes|exists:roles,role_id',
            'invitation_token' => 'sometimes|string',
        ], [
            'password.regex' => 'The password must contain at least one uppercase letter, one lowercase letter, one number, and one special character.',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        $validated = $validator->validated();

        // Get Solo User role if not provided
        if (! isset($validated['role_id'])) {
            $soloRole = Role::where('role_name', 'Solo User')->first();
            $validated['role_id'] = $soloRole->role_id;
        }

        // Invitation check
        $invitation = null;
        $isInvitationRegistration = ! empty($validated['invitation_token']);
        $isSoloUser = true;

        if ($isInvitationRegistration) {
            $isSoloUser = false;
        } elseif (isset($validated['role_id'])) {
            $role = Role::find($validated['role_id']);
            if ($role && $role->role_name === 'Family Head') {
                $isSoloUser = false;
            }
        }

        if ($isInvitationRegistration) {
            $invitation = FamilyInvitation::where('token', $validated['invitation_token'])
                ->where('expires_at', '>', now())
                ->whereNull('accepted_at')
                ->first();

            if (! $invitation) {
                return response()->json(['message' => 'Invalid or expired invitation token'], 422);
            }

            if ($validated['email'] !== $invitation->email) {
                return response()->json(['message' => 'Email does not match the invitation'], 422);
            }

            if (! isset($validated['role_id'])) {
                $validated['role_id'] = $invitation->invited_role_id;
            }
        }

        // Create user
        $user = ExpenseUser::create([
            'user_name' => $validated['user_name'],
            'email' => $validated['email'],
            'mobile' => $validated['mobile'],
            'password' => Hash::make($validated['password']),
            'role_id' => $validated['role_id'],
            'is_solo_user' => $isSoloUser,
        ]);
        $verificationUrl = URL::temporarySignedRoute(
            'verification.verify',
            Carbon::now()->addMinutes(60),
            ['id' => $user->user_id, 'hash' => sha1($user->email)]
        );

        // Invitation acceptance
        if ($isInvitationRegistration && $invitation) {
            FamilyUser::create([
                'head_user_id' => $invitation->head_user_id,
                'member_user_id' => $user->user_id,
            ]);

            $invitation->update([
                'accepted_at' => now(),
                'accepted_user_id' => $user->user_id,
            ]);

            Notification::create([
                'user_id' => $invitation->head_user_id,
                'title' => 'Invitation Accepted',
                'message' => "{$user->user_name} has accepted your family invitation and created an account",
                'is_read' => false,
            ]);

            Notification::create([
                'user_id' => $user->user_id,
                'title' => 'Joined Family',
                'message' => "You have been added to {$invitation->headUser->user_name}'s family",
                'is_read' => false,
            ]);

            // Auto-verify email for invited users
            Mail::to($user->email)->send(new FamilyInvitationEmail($user, $invitation, true, $verificationUrl));
        } else {
           Mail::to($user->email)->send(new FamilyInvitationEmail($user, null, true, $verificationUrl));
        }

        // JWT token
        $token = JWTAuth::fromUser($user);
        $refreshToken = $this->createRefreshToken($user->user_id);

        return $this->respondWithToken($token, $refreshToken, $user);
    }

    public function login(Request $request)
    {
        $request->validate([
            'email' => 'required|email',
            'password' => 'required',
        ]);

        $credentials = $request->only('email', 'password');

        if (! $token = JWTAuth::attempt($credentials)) {
            throw ValidationException::withMessages([
                'email' => ['The provided credentials are incorrect.'],
            ]);
        }

        $user = Auth::user();

        if (! $user->hasVerifiedEmail()) {
            return response()->json([
                'message' => 'Please verify your email before logging in.',
                'verify_email' => true,
            ], 403);
        }

        // Create refresh token
        $refreshToken = $this->createRefreshToken($user->user_id);

        return $this->respondWithToken($token, $refreshToken, $user);
    }

    protected function respondWithToken($token, $refreshToken = null, $user = null)
    {
        if (! $user) {
            $user = Auth::user();
        }

        $accessTokenTTL = config('jwt.ttl');
        $refreshTokenTTL = config('jwt.refresh_ttl');

        $response = response()->json([
            'user' => $user->load('role'),
            'access_token' => $token,
            'token_type' => 'bearer',
            'expires_in' => $accessTokenTTL * 60,
        ]);

        $cookieDomain = config('session.domain', null); // fallback if not set
        $secureFlag = config('app.env') === 'production'; // secure in production

        // Set HTTP-only access token cookie
        $accessCookie = cookie(
            'access_token',
            $token,
            $accessTokenTTL,
            '/',
            $cookieDomain,
            $secureFlag,
            true,
            false,
            'Strict'
        );

        $response->withCookie($accessCookie);

        // Set HTTP-only refresh token cookie if provided
        if ($refreshToken) {
            $refreshCookie = cookie(
                'refresh_token',
                $refreshToken,
                $refreshTokenTTL,
                '/',
                $cookieDomain,
                $secureFlag,
                true,
                false,
                'Strict'
            );

            $response->withCookie($refreshCookie);
        }

        return $response;
    }

    protected function createRefreshToken($userId)
    {
        $refreshToken = Str::random(80);

        // Store hashed refresh token in database
        DB::table('refresh_tokens')->updateOrInsert(
            ['user_id' => $userId],
            [
                'token' => hash('sha256', $refreshToken),
                'expires_at' => now()->addMinutes(config('jwt.refresh_ttl')),
                'created_at' => now(),
                'updated_at' => now(),
            ]
        );

        return $refreshToken;
    }

    public function logout(Request $request)
    {
        try {
            // Invalidate current token
            JWTAuth::invalidate(JWTAuth::getToken());

            // Delete refresh token
            DB::table('refresh_tokens')
                ->where('user_id', $request->user()->user_id)
                ->delete();

            // Clear cookies
            $response = response()->json(['message' => 'Logged out successfully']);
            $response->cookie(Cookie::forget('access_token'));
            $response->cookie(Cookie::forget('refresh_token'));

            return $response;
        } catch (\Exception $e) {
            return response()->json(['message' => 'Failed to logout'], 500);
        }
    }

    public function user(Request $request)
    {
        return response()->json([
            'user' => $request->user()->load('role'),
        ]);
    }

    public function refresh(Request $request)
    {
        try {
            // Get refresh token from cookie instead of request body
            $refreshToken = $request->cookie('refresh_token');

            if (! $refreshToken) {
                return response()->json(['message' => 'Refresh token required'], 400);
            }

            // Get current user ID from the expired token
            $userId = JWTAuth::parseToken()->getPayload()->get('sub');

            // Validate refresh token
            $storedToken = DB::table('refresh_tokens')
                ->where('user_id', $userId)
                ->first();

            if (! $storedToken || ! hash_equals($storedToken->token, hash('sha256', $refreshToken))) {
                return response()->json(['message' => 'Invalid refresh token'], 401);
            }

            if (now()->gt($storedToken->expires_at)) {
                // Clean up expired token
                DB::table('refresh_tokens')
                    ->where('user_id', $userId)
                    ->delete();

                return response()->json(['message' => 'Refresh token expired'], 401);
            }

            // Generate new access token
            $user = ExpenseUser::find($userId);
            $newToken = JWTAuth::fromUser($user);

            return $this->respondWithToken($newToken, $refreshToken, $user);

        } catch (\Exception $e) {
            return response()->json(['message' => 'Token refresh failed'], 401);
        }
    }

    public function verifyEmail(Request $request, $id, $hash)
    {
        $user = ExpenseUser::findOrFail($id);

        if (! hash_equals((string) $hash, sha1($user->getEmailForVerification()))) {
            return redirect()->away(config('app.frontend_url') . '/login?verified=invalid')
                ->with('response', ['status' => 'error', 'message' => 'Invalid verification link']);
        }

        if ($user->hasVerifiedEmail()) {
            return redirect()->away(config('app.frontend_url') . '/login?verified=already')
                ->with('response', ['status' => 'info', 'message' => 'Email already verified']);
        }

        $user->markEmailAsVerified();

        return redirect()->away(config('app.frontend_url') . '/login?verified=success')
            ->with('response', ['status' => 'success', 'message' => 'Email verified successfully']);
    }

    public function resendVerificationEmail(Request $request)
    {
        $request->validate(['email' => 'required|email']);

        $user = ExpenseUser::where('email', $request->email)->first();

        if (! $user) {
            return response()->json(['message' => 'User not found'], 404);
        }

        if ($user->hasVerifiedEmail()) {
            return response()->json(['message' => 'Email already verified'], 400);
        }

        $user->sendEmailVerificationNotification();

        return response()->json(['message' => 'Verification link sent']);
    }

    public function forgotPassword(Request $request)
    {
        $request->validate(['email' => 'required|email']);

        $status = Password::broker('expense_user')->sendResetLink(
            $request->only('email')
        );

        return $status === Password::RESET_LINK_SENT
            ? response()->json(['message' => __($status)])
            : response()->json(['message' => __($status)], 400);
    }

    public function resetPassword(Request $request)
    {
        $request->validate([
            'token' => 'required',
            'email' => 'required|email',
            'password' => 'required|min:8|confirmed|regex:/^(?=.*[a-z])(?=.*[A-Z])(?=.*\d)(?=.*[@$!%*?&])[A-Za-z\d@$!%*?&]/',
        ], [
            'password.regex' => 'The password must contain at least one uppercase letter, one lowercase letter, one number, and one special character.',
        ]);

        $status = Password::broker('expense_user')->reset(
            $request->only('email', 'password', 'password_confirmation', 'token'),
            function ($user, $password) {
                $user->forceFill([
                    'password' => Hash::make($password),
                ])->setRememberToken(Str::random(60));

                $user->save();

                event(new PasswordReset($user));

                // Delete any existing refresh tokens for security
                DB::table('refresh_tokens')
                    ->where('user_id', $user->user_id)
                    ->delete();
            }
        );

        return $status === Password::PASSWORD_RESET
            ? response()->json(['message' => __($status)])
            : response()->json(['message' => __($status)], 400);
    }
}
