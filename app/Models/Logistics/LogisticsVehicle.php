<?php

namespace App\Models\Logistics;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class LogisticsVehicle extends Model
{
    use HasFactory;

    protected $fillable = [
        'logistics_user_id',
        'vehicle_type',
        'plate_number',
        'make',
        'model',
        'year',
        'color',
        'photos',
        'max_weight_kg',
        'load_capacity_description',
        'status',
        'rejection_reason',
        'approved_at',
        'approved_by',
    ];

    protected $casts = [
        'photos' => 'array',
        'max_weight_kg' => 'decimal:2',
        'approved_at' => 'datetime',
    ];

    public function logisticsUser(): BelongsTo
    {
        return $this->belongsTo(LogisticsUser::class, 'logistics_user_id');
    }

    public function orders(): HasMany
    {
        return $this->hasMany(LogisticsOrder::class, 'vehicle_id');
    }

    public function approvedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }
}
