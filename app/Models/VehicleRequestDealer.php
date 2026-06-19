<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\SoftDeletes;

class VehicleRequestDealer extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'vehicle_request_id',
        'dealer_profile_id',
        'status',
        'viewed_at',
        'offer_submitted_at',
    ];

    protected $casts = [
        'viewed_at' => 'datetime',
        'offer_submitted_at' => 'datetime',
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
}
