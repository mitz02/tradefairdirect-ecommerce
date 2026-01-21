<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class VendorNotification extends Model
{
    use HasFactory;

    protected $fillable = [
        'vendor_id',
        'type', // 'order', 'message', 'review', 'payout', etc.
        'title',
        'message',
        'data',
        'is_read',
        'read_at',
    ];

    protected $casts = [
        'data' => 'array',
        'is_read' => 'boolean',
        'read_at' => 'datetime',
    ];

    public function vendor(): BelongsTo
    {
        // Note: vendor_id in vendor_notifications table references users.id (user_id of vendor)
        // But we want to get the Vendor model, so we need to go through User first
        return $this->belongsTo(\App\Models\User::class, 'vendor_id');
    }
    
    public function vendorModel(): BelongsTo
    {
        // Get the actual Vendor model through the user
        return $this->belongsTo(\App\Models\Vendor::class, 'vendor_id', 'user_id');
    }
}

