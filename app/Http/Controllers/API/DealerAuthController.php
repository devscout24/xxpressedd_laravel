<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Models\DealerProfile;
use App\Models\User;
use App\Traits\ApiResponse;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

class DealerAuthController extends Controller
{
    use ApiResponse;

    // Combines Steps 1-3 of the wizard (text fields) into one submit.
    // Step 4 (documents) is a separate authenticated call after this.
    public function signup(Request $request)
    {
        $validator = Validator::make($request->all(), [
            // Step 1 - Business Information
            'business_name'         => 'required|string|max:255',
            'contact_person_name'   => 'required|string|max:255',
            'business_email'        => 'required|email|max:255',
            'business_phone'        => 'required|string|max:20',
            'website'               => 'nullable|url|max:255',

            // Step 2 - Location Information
            'street_address'        => 'required|string|max:255',
            'city'                  => 'required|string|max:255',
            'state'                 => 'required|string|max:255',
            'zip_code'              => 'required|string|max:20',
            'country'               => 'required|string|max:255',

            // Step 3 - Business Details
            'dealer_license_number' => 'required|string|max:255|unique:dealer_profiles,dealer_license_number',
            'years_in_business'     => 'nullable|integer|min:0',
            'vehicle_types'         => 'required|array|min:1',
            'vehicle_types.*'       => 'in:car,suv,truck,luxury,commercial',

            // Account credentials (login email, can differ from business_email)
            'email'    => 'required|email|max:255|unique:users,email',
            'password' => 'required|string|min:6|confirmed',
        ]);

        if ($validator->fails()) {
            return $this->error($validator->errors(), $validator->errors()->first(), 422);
        }

        $user = DB::transaction(function () use ($request) {
            $user = User::create([
                'name'           => $request->contact_person_name,
                'email'          => $request->email,
                'password'       => bcrypt($request->password),
                'login_provider' => 'email',
                'is_guest'       => false,
                'status'         => 'pending',
            ]);

            $user->assignRole('dealer');

            DealerProfile::create([
                'user_id'                  => $user->id,
                'business_name'            => $request->business_name,
                'contact_person_name'      => $request->contact_person_name,
                'business_email'           => $request->business_email,
                'business_phone'           => $request->business_phone,
                'website'                  => $request->website,
                'street_address'           => $request->street_address,
                'city'                     => $request->city,
                'state'                    => $request->state,
                'zip_code'                 => $request->zip_code,
                'country'                  => $request->country,
                'dealer_license_number'    => $request->dealer_license_number,
                'years_in_business'        => $request->years_in_business,
                'interested_vehicle_types' => $request->vehicle_types,
                'approval_status'          => 'pending',
            ]);

            return $user;
        });

        $otp = rand(1000, 9999);
        $user->update([
            'otp'            => $otp,
            'otp_expired_at' => Carbon::now()->addMinutes(15),
        ]);
        // Mail::to($user->email)->send(new OtpSend($otp));

        return $this->success([
            'email' => $user->email,
            'otp'   => $otp, // remove in production
        ], 'Registration started. Please verify your email to continue.', 200);
    }

    // Step 4 - called right after verify-registration-otp, using the token issued there
    public function uploadDocuments(Request $request)
    {
        $user = Auth::guard('api')->user();

        if (!$user || !$user->hasRole('dealer')) {
            return $this->error([], 'Unauthorized', 403);
        }

        $profile = $user->dealerProfile;

        if (!$profile) {
            return $this->error([], 'Dealer profile not found', 404);
        }

        $validator = Validator::make($request->all(), [
            'dealer_license'        => 'required|file|mimes:pdf,png,jpg,jpeg|max:10240',
            'business_registration' => 'required|file|mimes:pdf,png,jpg,jpeg|max:10240',
            'tax_certificate'       => 'required|file|mimes:pdf,png,jpg,jpeg|max:10240',
        ]);

        if ($validator->fails()) {
            return $this->error($validator->errors(), $validator->errors()->first(), 422);
        }

        foreach (['dealer_license', 'business_registration', 'tax_certificate'] as $field) {
            $path = $request->file($field)->store('dealer-documents', 'local'); // private disk

            $profile->documents()->updateOrCreate(
                ['document_type' => $field],
                ['file' => $path, 'status' => 'pending']
            );
        }

        return $this->success([], 'Documents uploaded. Your application is now under review.', 200);
    }

    public function signin(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'email'    => 'required|email',
            'password' => 'required|string|min:6',
        ]);

        if ($validator->fails()) {
            return $this->error($validator->errors(), $validator->errors()->first(), 422);
        }

        $user = User::query()->where('email', $request->email)->first();

        if (!$user || !$user->hasRole('dealer')) {
            return $this->error([], 'Invalid email or password', 401);
        }

        $token = Auth::guard('api')->attempt($request->only('email', 'password'));

        if (!$token) {
            return $this->error([], 'Invalid email or password', 401);
        }

        if (is_null($user->account_verified_at)) {
            Auth::guard('api')->logout();
            return $this->error([], 'Please verify your email before signing in.', 403);
        }

        $profile = $user->dealerProfile;

        if (!$profile || $profile->approval_status === 'pending') {
            Auth::guard('api')->logout();
            return $this->success(['status' => 'pending'], 'Your dealership application is still under review.', 200);
        }

        if ($profile->approval_status === 'rejected') {
            Auth::guard('api')->logout();
            return $this->error(['reason' => $profile->rejection_reason], 'Your dealership application was rejected.', 403);
        }

        $user->update(['last_login_at' => now()]);

        return $this->success([
            'id'     => $user->id,
            'token'  => $token,
            'name'   => $user->name,
            'email'  => $user->email,
            'role'   => 'dealer',
            'status' => $user->status,
        ], 'Login successful', 200);
    }
}
