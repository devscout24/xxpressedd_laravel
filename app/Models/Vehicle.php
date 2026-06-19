<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class Vehicle extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'user_id',

        'vin_number',

        'year',
        'make',
        'model',

        'current_mileage',

        'vehicle_type',
        'vehicle_condition',

        'additional_note',

        'status',
    ];

    public function customer()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function photos()
    {
        return $this->hasMany(VehiclePhoto::class);
    }

    public function requests()
    {
        return $this->hasMany(VehicleRequest::class);
    }
}
