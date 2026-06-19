<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\SoftDeletes;

class Offer extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'vehicle_request_id',
        'dealer_profile_id',
        'vehicle_request_dealer_id',

        'offer_amount',
        'dealer_note',

        'expires_in_days',
        'expires_at',

        'status',

        'accepted_at',
        'rejected_at',
    ];

    protected $casts = [
        'offer_amount' => 'decimal:2',

        'expires_at' => 'datetime',

        'accepted_at' => 'datetime',
        'rejected_at' => 'datetime',
    ];

    public function vehicleRequest()
    {
        return $this->belongsTo(VehicleRequest::class);
    }

    public function dealer()
    {
        return $this->belongsTo(
            DealerProfile::class,
            'dealer_profile_id'
        );
    }

    public function requestDealer()
    {
        return $this->belongsTo(
            VehicleRequestDealer::class,
            'vehicle_request_dealer_id'
        );
    }

    public function isExpired(): bool
    {
        return now()->greaterThan($this->expires_at);
    }
}
