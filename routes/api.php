<?php

use App\Http\Controllers\API\AuthController;
use App\Http\Controllers\API\DashboardController;
use App\Http\Controllers\API\HelpCenterController;
use App\Http\Controllers\API\NotificationController;
use App\Http\Controllers\API\PolicyController;
use App\Http\Controllers\API\ProfileController;
use App\Http\Controllers\API\DealerAuthController;
use Illuminate\Support\Facades\Route;

// =====================================================
// SHARED (password reset, works for any role)
// =====================================================
Route::controller(AuthController::class)->group(function () {
    Route::post('/forgot-password', 'sendOtp');
    Route::post('/verify-otp', 'verifyOtp');        // password reset OTP
    Route::post('/reset-password', 'resetPassword');
});

// =====================================================
// AUTHENTICATED — any logged-in user
// =====================================================
Route::middleware('auth:api')->group(function () {
    Route::post('/user-logout', [AuthController::class, 'logout']);
    Route::post('/user-delete', [AuthController::class, 'deleteUser']);
    Route::post('/store-user-fcm-token', [AuthController::class, 'storeFcmToken']);
    Route::post('/delete-user-fcm-token', [AuthController::class, 'deleteFcmToken']);
});

// =====================================================
// CUSTOMER
// =====================================================
Route::controller(AuthController::class)->prefix('customer')->group(function () {
    Route::post('/signup', 'signup');
    Route::post('/signin', 'signin');
    Route::post('/guest-login', 'guestLogin');
    Route::post('/verify-registration-otp', 'verifyRegistrationOtp');
});

Route::post('/customer/complete-guest-account', [AuthController::class, 'completeGuestAccount'])
    ->middleware('auth:api');

// =====================================================
// DEALER
// =====================================================
Route::controller(DealerAuthController::class)->prefix('dealer')->group(function () {
    Route::post('/signup', 'signup');
    Route::post('/signin', 'signin');
});

Route::post('/dealer/verify-registration-otp', [AuthController::class, 'verifyRegistrationOtp']);

Route::post('/dealer/upload-documents', [DealerAuthController::class, 'uploadDocuments'])
    ->middleware('auth:api');

// =====================================================
// DEALER
// =====================================================

Route::controller(ProfileController::class)->middleware('auth:api')->group(function () {
    Route::get('/user-profile', 'profile');
    Route::post('/update-user-profile', 'updateProfile');
    Route::post('/change-user-password', 'changePassword');
});

Route::middleware('auth:api')->controller(NotificationController::class)->group(function () {
    Route::get('/notifications', 'notification');

    // Mark all read / unread
    Route::post('/notifications/mark-all-read', 'markAllRead');
    Route::post('/notifications/mark-all-unread', 'markAllUnread');

    // Delete all
    Route::post('/notifications/delete-all', 'deleteAll');

    // Single operations
    Route::post('/notifications/delete', 'deleteNotification');
    Route::post('/notifications/mark-read', 'markNotificationRead');
    Route::post('/notifications/mark-unread', 'markNotificationUnread');
});

// Customer API Routes (trimmed)
Route::controller(HelpCenterController::class)->middleware('auth:api')->group(function () {
    Route::post('/send-message', 'sendMessage');
});

Route::controller(PolicyController::class)->middleware('auth:api')->group(function () {
    Route::get('/get-policies-disclaimers', 'getDisclaimersPolicy');
});



// Provider API Routes

Route::controller(DashboardController::class)->middleware('auth:api')->group(function () {
    Route::get('/dashboard-provider', 'dashboardProvider');
});
