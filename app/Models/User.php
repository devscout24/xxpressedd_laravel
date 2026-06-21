<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;
use Spatie\Permission\Traits\HasRoles;
use Tymon\JWTAuth\Contracts\JWTSubject;

class User extends Authenticatable implements JWTSubject
{
    use HasApiTokens;
    use HasFactory;
    use Notifiable;
    use SoftDeletes;
    use HasRoles;

    protected $fillable = [
        'username',
        'avatar',
        'name',
        'phone',
        'address',

        'email',
        'pending_email',
        'email_verified_at',
        'email_change_token',
        'email_change_token_expires_at',

        'location',
        'latitude',
        'longitude',

        'password',

        'google_id',
        'login_provider',
        'is_guest',

        'otp',
        'otp_expired_at',
        'otp_verified_at',

        'account_verified_at',

        'status',

        'last_login_at',

        'delete_reason',
    ];

    protected $hidden = [
        'password',
        'remember_token',
        'otp',
        'email_change_token',
    ];

    protected $casts = [
        'email_verified_at' => 'datetime',
        'email_change_token_expires_at' => 'datetime',

        'otp_expired_at' => 'datetime',
        'otp_verified_at' => 'datetime',

        'account_verified_at' => 'datetime',

        'last_login_at' => 'datetime',

        'is_guest' => 'boolean',

        'latitude' => 'decimal:8',
        'longitude' => 'decimal:8',

        'password' => 'hashed',
    ];

    /*
    |--------------------------------------------------------------------------
    | JWTSubject
    |--------------------------------------------------------------------------
    */

    public function getJWTIdentifier()
    {
        return $this->getKey();
    }

    public function getJWTCustomClaims(): array
    {
        return [];
    }

    /*
    |--------------------------------------------------------------------------
    | Relationships
    |--------------------------------------------------------------------------
    */

    public function dealerProfile()
    {
        return $this->hasOne(DealerProfile::class);
    }

    public function vehicleRequests()
    {
        return $this->hasMany(VehicleRequest::class);
    }

    public function offers()
    {
        return $this->hasManyThrough(
            Offer::class,
            DealerProfile::class,
            'user_id',            // Foreign key on dealer_profiles table...
            'dealer_profile_id',  // Foreign key on offers table...
            'id',                 // Local key on users table...
            'id'                  // Local key on dealer_profiles table...
        );
    }

    public function subscriptions()
    {
        return $this->hasMany(Subscription::class);
    }

    public function notifications()
    {
        return $this->hasMany(Notification::class);
    }

    public function fcmTokens()
    {
        return $this->hasMany(FcmToken::class);
    }

    /*
    |--------------------------------------------------------------------------
    | Helpers
    |--------------------------------------------------------------------------
    */

    public function isAdmin(): bool
    {
        return $this->hasRole('admin');
    }

    public function isSuperAdmin(): bool
    {
        return $this->hasRole('super_admin');
    }

    public function isDealer(): bool
    {
        return $this->hasRole('dealer');
    }

    public function isCustomer(): bool
    {
        return $this->hasRole('customer');
    }

    public function isActive(): bool
    {
        return $this->status === 'active';
    }

    public function isGuest(): bool
    {
        return (bool) $this->is_guest;
    }

    public function isVerified(): bool
    {
        return !is_null($this->account_verified_at);
    }

    public function getAvatarUrlAttribute(): string
    {
        if (!$this->avatar) {
            return asset('images/user.png');
        }

        return asset('storage/' . $this->avatar);
    }
}
