<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

use App\Http\Controllers\AuthController;
use App\Http\Controllers\Api\ExpenseCategoryController;
use App\Http\Controllers\ExpenseUserController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\User\UserProfileController;
use App\Http\Controllers\User\CheckoutController;
use App\Http\Controllers\User\PaymentController;
use App\Http\Controllers\User\PaypalController;
use App\Http\Controllers\User\MessageController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\RegisterController;
use App\Http\Controllers\User\RoleController;
use App\Http\Controllers\ExpenseController;
use App\Http\Controllers\FamilyController;

Route::group(['middleware' => ['demo','XSS']], function () {

    Route::group(['middleware' => ['maintainance','HtmlSpecialchars']], function () {

        // Home & Website Setup
        Route::get('/website-setup', [HomeController::class, 'websiteSetup'])->name('website-setup');
        Route::get('/', [HomeController::class, 'index'])->name('home');
        Route::post('/send-contact-message', [HomeController::class, 'sendContactMessage'])->name('send-contact-message');

        // Pages
        Route::get('/page', [HomeController::class, 'allCustomPage'])->name('custom-page');
        Route::get('/page/{slug}', [HomeController::class, 'customPage'])->name('page');
        Route::get('/terms-and-conditions', [HomeController::class, 'termsAndCondition'])->name('terms-and-conditions');
        Route::get('/privacy-policy', [HomeController::class, 'privacyPolicy'])->name('privacy-policy');
        Route::get('/page/{slug}', [HomeController::class, 'customPage'])->name('page');

        // Subscription
        Route::post('subscribe-request', [HomeController::class, 'subscribeRequest'])->name('subscribe-request');
        Route::get('subscriber-verification/{token}', [HomeController::class, 'subscriberVerifcation'])->name('subscriber-verification');

        // Social Login
        Route::get('login/google',[LoginController::class, 'redirectToGoogle'])->name('login-google');
        Route::get('/callback/google',[LoginController::class,'googleCallBack'])->name('callback-google');
        Route::get('login/facebook',[LoginController::class, 'redirectToFacebook'])->name('login-facebook');
        Route::get('/callback/facebook',[LoginController::class,'facebookCallBack'])->name('callback-facebook');

        // Auth Pages
        Route::get('/login', [LoginController::class, 'loginPage'])->name('login');
        Route::post('/store-login', [LoginController::class, 'storeLogin'])->name('store-login');
        Route::post('/resend-register-code', [RegisterController::class, 'resendRegisterCode'])->name('resend-register-code');
        Route::post('/store-register', [RegisterController::class, 'storeRegister'])->name('store-register');
        Route::get('/user-verification/{token}', [RegisterController::class, 'userVerification'])->name('user-verification');

        Route::get('/forget-password', [LoginController::class, 'forgetPage'])->name('forget-password');
        Route::post('/send-forget-password', [LoginController::class, 'sendForgetPassword'])->name('send-forget-password');
        Route::get('/reset-password/{token}', [LoginController::class, 'resetPasswordPage'])->name('reset-password');
        Route::post('/store-reset-password/{token}', [LoginController::class, 'storeResetPasswordPage'])->name('store-reset-password');
        Route::get('/user/logout', [LoginController::class, 'userLogout'])->name('user.logout');

        // User Routes
        Route::group(['as'=> 'user.', 'prefix' => 'user'], function () {
            Route::get('dashboard', [UserProfileController::class, 'dashboard'])->name('dashboard');
            Route::get('my-profile', [UserProfileController::class, 'myProfile'])->name('my-profile');
            Route::post('update-profile', [UserProfileController::class, 'updateProfile'])->name('update-profile');
            Route::get('address', [UserProfileController::class, 'address'])->name('address');
            Route::post('update-password', [UserProfileController::class, 'updatePassword'])->name('update-password');
            Route::delete('remove-account', [UserProfileController::class, 'remove_account'])->name('remove-account');

            // Messages
            Route::get('message', [MessageController::class, 'index'])->name('message');
            Route::get('load-chat-box/{id}', [MessageController::class, 'loadChatBox'])->name('load-chat-box');
            Route::get('load-new-message/{id}', [MessageController::class, 'loadNewMessage'])->name('load-new-message');
            Route::get('send-message', [MessageController::class, 'sendMessage'])->name('send-message');

            // Checkout
            Route::group(['as'=> 'checkout.', 'prefix' => 'checkout'], function () {
                Route::get('/', [CheckoutController::class, 'checkout'])->name('checkout');
                Route::post('/cash-on-delivery', [PaymentController::class, 'cashOnDelivery'])->name('cash-on-delivery');
                Route::post('/pay-with-stripe', [PaymentController::class, 'payWithStripe'])->name('pay-with-stripe');
                Route::post('/pay-with-bank', [PaymentController::class, 'payWithBank'])->name('pay-with-bank');
            });

            // Roles
            Route::get('/roles', [RoleController::class, 'getRoles']);
            Route::post('/roles/add', [RoleController::class, 'addRole']);
       
    });
        });

        // Public Auth
        Route::post('register', [AuthController::class, 'register'])->middleware('throttle:5,1');
        Route::post('login', [AuthController::class, 'login'])->middleware('throttle:5,1');
        Route::post('forgot-password', [AuthController::class, 'forgotPassword']);
        Route::post('reset-password', [AuthController::class, 'resetPassword']);

        // Invitations & Email Verification
        Route::get('invitations/validate/{token}', [FamilyController::class, 'validateInvitation']);
        Route::get('email/verify/{id}/{hash}', [AuthController::class, 'verifyEmail'])->name('verification.verify');
        Route::post('email/resend', [AuthController::class, 'resendVerificationEmail'])->name('verification.resend');
        Route::post('email/verification-notification', [AuthController::class, 'resendVerificationEmail']);

        // ==================== Protected Routes (JWT required) ==================== //
        Route::middleware(['auth:api', 'verified'])->group(function () {

            // Authenticated User
            Route::get('/user', [AuthController::class, 'user']);

            // Users
            Route::get('/users', [ExpenseUserController::class, 'index']);
            Route::get('/users/{id}', [ExpenseUserController::class, 'show']);
            Route::put('/users/{id}', [ExpenseUserController::class, 'update']);
            Route::delete('/users/{id}', [ExpenseUserController::class, 'destroy']);

            // Profile
            Route::get('/profile', [ExpenseUserController::class, 'profile']);
            Route::put('/profile/{id}', [ExpenseUserController::class, 'updateProfile']);

            // User relationships
            Route::get('/users/{id}/family', [ExpenseUserController::class, 'getFamily']);
            Route::get('/users/{id}/expenses', [ExpenseUserController::class, 'getExpenses']);
            Route::get('/users/{id}/notifications', [ExpenseUserController::class, 'getNotifications']);
            Route::post('/users/{id}/notifications/read', [ExpenseUserController::class, 'markNotificationsAsRead']);

            Route::post('/logout', [AuthController::class, 'logout']);
            Route::post('/refresh', [AuthController::class, 'refresh']);

            // Expense API
       
            Route::apiResource('expenses', ExpenseController::class);
             Route::prefix('expenses')->group(function () {
                Route::post('reports/generate', [ExpenseController::class, 'generateReport']);
                Route::get('reports/summary', [ExpenseController::class, 'getReportSummary']);
            });
            // Route::post('family/invite', [FamilyController::class, 'inviteMember']);
            // Route::get('family/members', [FamilyController::class, 'getFamilyMembers']);

            // Route::apiResource('/expense-categories', ExpenseCategoryController::class);

            // Route::post('/family/invite', [FamilyController::class, 'inviteMember']);
            // Route::get('/family/members', [FamilyController::class, 'getFamilyMembers']);
            // Route::delete('/family/members/{memberId}', [FamilyController::class, 'removeMember']);
            // Route::post('/family/leave', [FamilyController::class, 'leaveFamily']);
            // Route::get('/family/invitations', [FamilyController::class, 'getPendingInvitations']);
            // Route::delete('/family/invitations/{invitationId}', [FamilyController::class, 'cancelInvitation']);

            // Route::post('/family/invite', [FamilyController::class, 'inviteMember']);
            // Route::get('/family/members', [FamilyController::class, 'getFamilyMembers']);
            // Route::delete('/family/members/{memberId}', [FamilyController::class, 'removeMember']);
            // Route::post('/family/leave', [FamilyController::class, 'leaveFamily']);
            // Route::get('/family/invitations', [FamilyController::class, 'getPendingInvitations']);
            // Route::delete('/family/invitations/{invitationId}', [FamilyController::class, 'cancelInvitation']);
            // Route::get('/family/my-invitations', [FamilyController::class, 'getMyInvitations']);
            // Route::post('/family/accept-invitation/{token}', [FamilyController::class, 'acceptInvitation']);
            // Route::post('/family/decline-invitation/{token}', [FamilyController::class, 'declineInvitation']);

            // ---------- Family Routes ----------
            Route::prefix('family')->group(function () {
                Route::post('convert', [FamilyController::class, 'convertToFamily']);
                Route::post('invite', [FamilyController::class, 'inviteMember']);
                Route::get('members', [FamilyController::class, 'getFamilyMembers']);
                Route::delete('members/{memberId}', [FamilyController::class, 'removeMember']);
                Route::post('leave', [FamilyController::class, 'leaveFamily']);

                Route::get('invitations', [FamilyController::class, 'getPendingInvitations']);
                Route::delete('invitations/{invitationId}', [FamilyController::class, 'cancelInvitation']);
                Route::get('my-invitations', [FamilyController::class, 'getMyInvitations']);

                Route::post('accept-invitation/{token}', [FamilyController::class, 'acceptInvitation']);
                Route::post('decline-invitation/{token}', [FamilyController::class, 'declineInvitation']);
            });
        });

    });
          Route::get('/test', function () {
    return response()->json([
        'message' => 'Hello World from Expense API!'
    ]);
});