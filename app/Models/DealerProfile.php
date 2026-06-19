<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\SoftDeletes;

class DealerProfile extends Model
{
    use HasFactory;
    use SoftDeletes;

    protected $fillable = [
        'user_id',

        'business_name',
        'contact_person_name',
        'business_email',
        'business_phone',
        'website',

        'street_address',
        'city',
        'state',
        'zip_code',
        'country',

        'latitude',
        'longitude',

        'dealer_license_number',
        'years_in_business',

        'interested_vehicle_types',

        'approval_status',
        'approved_at',
        'approved_by',
        'rejection_reason',

        'rating',
        'total_reviews',
    ];

    protected $casts = [
        'interested_vehicle_types' => 'array',
        'approved_at' => 'datetime',
        'latitude' => 'decimal:8',
        'longitude' => 'decimal:8',
    ];

    public function vehicleRequests()
    {
        return $this->belongsToMany(
            VehicleRequest::class,
            'vehicle_request_dealers'
        )
            ->withPivot([
                'status',
                'viewed_at',
                'offer_submitted_at',
            ])
            ->withTimestamps();
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function approver()
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public function documents()
    {
        return $this->hasMany(DealerDocument::class);
    }

    public function subscriptions()
    {
        return $this->hasMany(Subscription::class);
    }
}
