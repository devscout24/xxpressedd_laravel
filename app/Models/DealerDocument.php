<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\SoftDeletes;

class DealerDocument extends Model
{
    use HasFactory;
    use SoftDeletes;

    protected $fillable = [
        'dealer_profile_id',
        'document_type',
        'file',

        'status',

        'reviewed_by',
        'reviewed_at',
        'rejection_reason',
    ];

    protected $casts = [
        'reviewed_at' => 'datetime',
    ];

    public function dealerProfile()
    {
        return $this->belongsTo(DealerProfile::class);
    }

    public function reviewer()
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }
}
