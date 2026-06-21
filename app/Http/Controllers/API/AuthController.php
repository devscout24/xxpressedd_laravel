<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Traits\ApiResponse;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Tymon\JWTAuth\Exceptions\JWTException;
use Tymon\JWTAuth\Facades\JWTAuth;

class AuthController extends Controller
{
    use ApiResponse;

    // =====================================================
    // CUSTOMER SIGNUP
    // =====================================================
    public function signup(Request $request)
    {
        $validator = Validator::make(
            $request->all(),
            [
                'first_name' => 'required|string|max:50',
                'last_name'  => 'required|string|max:50',
                'email'      => 'required|email|max:255|unique:users,email',
                'password'   => 'required|string|min:6|confirmed',
            ],
            [
                'first_name.required' => 'First name is required',
                'last_name.required'  => 'Last name is required',
                'email.required'      => 'Email is required',
                'email.email'         => 'Email must be valid',
                'email.unique'        => 'Email already exists',
                'password.required'   => 'Password is required',
                'password.min'        => 'Password must be at least 6 characters',
                'password.confirmed'  => 'Password confirmation does not match',
            ]
        );

        if ($validator->fails()) {
            return $this->error($validator->errors(), $validator->errors()->first(), 422);
        }

        $user = User::query()->create([
            'name'           => trim($request->first_name . ' ' . $request->last_name),
            'email'          => $request->email,
            'password'       => bcrypt($request->password),
            'login_provider' => 'email',
            'is_guest'       => false,
            'status'         => 'pending', // becomes active once OTP is verified
        ]);

        $user->assignRole('customer');

        $this->issueOtp($user);

        return $this->success([
            'email' => $user->email,
        ], 'Account created. Please verify your email with the OTP we sent.', 200);
    }


    // =====================================================
    // CUSTOMER SIGNIN
    // =====================================================
    public function signin(Request $request)
    {
        $validator = Validator::make(
            $request->all(),
            [
                'email'    => 'required|email',
                'password' => 'required|string|min:6',
                'remember' => 'nullable|boolean',
            ],
            [
                'email.required'    => 'Email is required',
                'email.email'       => 'Invalid email address',
                'password.required' => 'Password is required',
            ]
        );

        if ($validator->fails()) {
            return $this->error($validator->errors(), $validator->errors()->first(), 422);
        }

        $user = User::query()->where('email', $request->email)->first();

        // Reject if the email belongs to a dealer/admin trying the customer screen
        if (!$user || !$user->hasRole('customer')) {
            return $this->error([], 'Invalid email or password', 401);
        }

        if ($request->boolean('remember')) {
            JWTAuth::factory()->setTTL(60 * 24 * 30); // 30 days, for "Keep me signed in"
        }

        $token = Auth::guard('api')->attempt($request->only('email', 'password'));

        if (!$token) {
            return $this->error([], 'Invalid email or password', 401);
        }

        if ($user->status === 'banned') {
            Auth::guard('api')->logout();
            return $this->error([], 'Your account has been banned.', 403);
        }

        if ($user->status === 'pending') {
            Auth::guard('api')->logout();
            return $this->error(['email' => $user->email], 'Please verify your email before signing in.', 403);
        }

        $user->update(['last_login_at' => now()]);

        return $this->success([
            'id'       => $user->id,
            'token'    => $token,
            'name'     => $user->name ?? '',
            'email'    => $user->email,
            'username' => $user->username,
            'role'     => $user->getRoleNames()->first(),
            'status'   => $user->status,
        ], 'Login successful', 200);
    }


    // =====================================================
    // GUEST LOGIN — creates a real user row immediately
    // =====================================================
    public function guestLogin(Request $request)
    {
        $user = User::query()->create([
            'name'           => 'Guest User',
            'email'          => 'guest_' . Str::uuid() . '@guest.dealerlink.local',
            'password'       => bcrypt(Str::random(32)),
            'login_provider' => 'guest',
            'is_guest'       => true,
            'status'         => 'active',
            'last_login_at'  => now(),
        ]);

        $user->assignRole('customer');

        $token = Auth::guard('api')->login($user);

        return $this->success([
            'id'       => $user->id,
            'token'    => $token,
            'is_guest' => true,
            'role'     => $user->getRoleNames()->first(),
        ], 'Guest session started', 200);
    }


    // =====================================================
    // CLAIM GUEST ACCOUNT — guest sets real email/password later
    // =====================================================
    public function completeGuestAccount(Request $request)
    {
        $user = Auth::guard('api')->user();

        if (!$user || !$user->is_guest) {
            return $this->error([], 'Only guest accounts can be completed', 403);
        }

        $validator = Validator::make($request->all(), [
            'name'     => 'required|string|max:100',
            'email'    => 'required|email|max:255|unique:users,email,' . $user->id,
            'phone'    => 'nullable|string|max:20',
            'password' => 'required|string|min:6|confirmed',
        ]);

        if ($validator->fails()) {
            return $this->error($validator->errors(), $validator->errors()->first(), 422);
        }

        $user->update([
            'name'           => $request->name,
            'email'          => $request->email,
            'phone'          => $request->phone,
            'password'       => bcrypt($request->password),
            'is_guest'       => false,
            'login_provider' => 'email',
            'status'         => 'pending',
        ]);

        $this->issueOtp($user);

        return $this->success(['email' => $user->email], 'Profile completed. Please verify your email.', 200);
    }


    // =====================================================
    // VERIFY OTP — REGISTRATION (new account, both customer + dealer)
    // =====================================================
    public function verifyRegistrationOtp(Request $request)
    {
        $request->validate([
            'otp'   => 'required',
            'email' => 'required|email',
        ]);

        $user = User::query()->where('email', $request->email)
            ->where('otp', $request->otp)
            ->first();

        if (!$user) {
            return $this->error([], 'Invalid OTP', 400);
        }

        if ($user->otp_expired_at < Carbon::now()) {
            $user->update(['otp' => null, 'otp_expired_at' => null]);
            return $this->error([], 'OTP expired', 400);
        }

        $user->otp                 = null;
        $user->otp_expired_at      = null;
        $user->otp_verified_at     = Carbon::now();
        $user->account_verified_at = Carbon::now();

        // Customers go active immediately. Dealers stay pending for admin approval.
        if ($user->hasRole('customer')) {
            $user->status = 'active';
        }

        $user->save();
        $user->update(['last_login_at' => now()]);

        $token = Auth::guard('api')->login($user);

        $response = [
            'id'     => $user->id,
            'token'  => $token,
            'name'   => $user->name,
            'email'  => $user->email,
            'role'   => $user->getRoleNames()->first(),
            'status' => $user->status,
        ];

        if ($user->hasRole('dealer')) {
            $response['requires_approval'] = true; // frontend → "Application Under Review"
        }

        return $this->success($response, 'Account verified successfully', 200);
    }


    // =====================================================
    // LOGOUT (unchanged)
    // =====================================================
    public function logout()
    {
        try {
            $token = JWTAuth::getToken();

            if (!$token) {
                return $this->error([], 'Token not provided', 401);
            }

            JWTAuth::invalidate($token);

            return $this->success([], 'Successfully logged out', 200);
        } catch (JWTException $e) {
            return $this->error([], 'Failed to logout. ' . $e->getMessage(), 500);
        }
    }


    // =====================================================
    // SEND OTP (forgot password) — refactored to share the helper
    // =====================================================
    public function sendOtp(Request $request)
    {
        $request->validate([
            'email' => 'required|email',
        ]);

        $user = User::query()->where('email', $request->email)->first();

        if (!$user) {
            return $this->error([], 'User with this email does not exist.', 404);
        }

        $otp = $this->issueOtp($user);

        return $this->success([
            'email' => $user->email,
            'otp'   => $otp, // Remove this line in production
        ], 'OTP sent successfully.', 200);
    }


    // =====================================================
    // VERIFY OTP — PASSWORD RESET (unchanged)
    // =====================================================
    public function verifyOtp(Request $request)
    {
        $request->validate([
            'otp'   => 'required',
            'email' => 'required|email',
        ]);

        $user = User::query()->where('email', $request->email)->where('otp', $request->otp)->first();

        if (!$user) {
            return $this->error([], 'Invalid otp', 400);
        } else if ($user->otp_expired_at < Carbon::now()) {

            $user->otp = null;
            $user->otp_expired_at = null;
            $user->save();

            return $this->error([], 'OTP expired', 400);
        }

        $user->otp_verified_at = Carbon::now();
        $user->save();

        $resetToken = Str::random(64);

        DB::table('password_reset_tokens')->updateOrInsert(
            ['email' => $user->email],
            [
                'token'      => $resetToken,
                'created_at' => Carbon::now(),
            ]
        );

        return $this->success([
            'email' => $user->email,
            'reset_token' => $resetToken,
        ], 'OTP verified successfully', 200);
    }


    // =====================================================
    // RESET PASSWORD (unchanged)
    // =====================================================
    public function resetPassword(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'email'       => 'required|email',
            'password'    => 'required|min:4|confirmed',
            'reset_token' => 'required|string',
        ]);

        if ($validator->fails()) {
            return $this->error($validator->errors(), 'Error in Validation', 422);
        }

        $record = DB::table('password_reset_tokens')
            ->where('email', $request->email)
            ->where('token', $request->reset_token)
            ->first();

        if (!$record) {
            return $this->error([], 'Invalid token or email.', 400);
        }

        if (Carbon::parse($record->created_at)->addMinutes(15)->isPast()) {
            return $this->error([], 'Token expired.', 400);
        }

        $user = User::query()->where('email', $request->email)->first();

        $user->password = bcrypt($request->password);
        $user->save();

        $credentials = $request->only('email', 'password');
        $token = Auth::guard('api')->attempt($credentials);

        $userData = [
            'id'     => $user->id,
            'token'  => $token,
            'name'   => $user->name,
            'email'  => $user->email,
            'avatar' => asset($user->avatar == null ? 'user.png' : $user->avatar),
        ];

        DB::table('password_reset_tokens')->where('email', $request->email)->delete();

        return $this->success($userData, 'Login Successful', 200);
    }


    // =====================================================
    // FCM TOKENS (unchanged)
    // =====================================================
    public function storeFcmToken(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'device_id' => 'required|string',
            'token' => 'required|string',
        ]);

        if ($validator->fails()) {
            return $this->error($validator->errors(), 'Error in Validation', 422);
        }

        $user = Auth::guard('api')->user();

        $existing = $user->fcmTokens()->where('device_id', $request->device_id)->first();

        if ($existing) {
            $existing->update(['token' => $request->token]);
        } else {
            $user->fcmTokens()->create([
                'device_id' => $request->device_id,
                'token' => $request->token,
            ]);
        }

        $response = [
            'device_id' => $user->fcmTokens()->where('device_id', $request->device_id)->first()->device_id,
            'token' =>  $user->fcmTokens()->where('device_id', $request->device_id)->first()->token,
        ];

        return $this->success($response, 'FCM token stored successfully', 200);
    }

    public function deleteFcmToken(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'device_id' => 'required|string',
        ]);

        if ($validator->fails()) {
            return $this->error($validator->errors(), 'Error in Validation', 422);
        }

        $user = Auth::guard('api')->user();

        $user->fcmTokens()->where('device_id', $request->device_id)->delete();

        return $this->success([], 'FCM token deleted successfully', 200);
    }


    // =====================================================
    // DELETE USER (unchanged)
    // =====================================================
    public function deleteUser(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'email'    => 'required|email',
            'password' => 'required|string|min:6',
        ]);

        if ($validator->fails()) {
            return $this->error($validator->errors(), $validator->errors()->first(), 422);
        }

        $credentials = $request->only('email', 'password');

        if (! Auth::guard('api')->attempt($credentials)) {
            return $this->error([], 'Invalid email or password', 401);
        }

        if (! Hash::check($request->password, Auth::guard('api')->user()->password)) {
            return $this->error([], 'Invalid email or password', 401);
        }

        $user = Auth::guard('api')->user();

        if (!$user) {
            return $this->error([], 'Unauthenticated', 401);
        }

        $user->delete();

        return $this->success([], 'User deleted successfully', 200);
    }


    // =====================================================
    // PRIVATE HELPER
    // =====================================================
    private function issueOtp(User $user): int
    {
        $otp = rand(1000, 9999);

        $user->update([
            'otp'            => $otp,
            'otp_expired_at' => Carbon::now()->addMinutes(15),
        ]);

        // Mail::to($user->email)->send(new OtpSend($otp)); // enable in production

        return $otp;
    }
}
