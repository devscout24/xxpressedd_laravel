<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class VehicleRequest extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'user_id',
        'vehicle_id',

        'current_mileage',
        'vehicle_condition',

        'additional_note',

        'location',
        'latitude',
        'longitude',

        'status',

        'submitted_at',
        'completed_at',
    ];

    protected $casts = [
        'submitted_at' => 'datetime',
        'completed_at' => 'datetime',

        'latitude' => 'decimal:8',
        'longitude' => 'decimal:8',
    ];
    public function dealers()
    {
        return $this->belongsToMany(
            DealerProfile::class,
            'vehicle_request_dealers'
        )
            ->withPivot([
                'status',
                'viewed_at',
                'offer_submitted_at',
            ])
            ->withTimestamps();
    }
    public function customer()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function vehicle()
    {
        return $this->belongsTo(Vehicle::class);
    }

    public function offers()
    {
        return $this->hasMany(Offer::class);
    }
}
