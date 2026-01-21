<?php

namespace App\Models\Logistics;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class LogisticsOtpVerification extends Model
{
    use HasFactory;

    protected $fillable = [
        'phone',
        'email',
        'otp',
        'type',
        'is_verified',
        'attempts',
        'expires_at',
        'verified_at',
    ];

    protected $casts = [
        'is_verified' => 'boolean',
        'expires_at' => 'datetime',
        'verified_at' => 'datetime',
    ];
}
