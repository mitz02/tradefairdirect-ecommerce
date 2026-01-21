<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class AdminJobSetting extends Model
{
    use HasFactory;

    protected $fillable = [
        'job_posting_is_paid',
        'job_posting_price',
        'max_buyer_files',
        'allowed_file_types',
        'auto_delete_enabled',
        'auto_delete_period_value',
        'auto_delete_period_unit',
        'flash_sale_min_discount_percentage',
    ];

    protected $casts = [
        'job_posting_is_paid' => 'boolean',
        'job_posting_price' => 'decimal:2',
        'max_buyer_files' => 'integer',
        'allowed_file_types' => 'array',
        'auto_delete_enabled' => 'boolean',
        'auto_delete_period_value' => 'integer',
        'flash_sale_min_discount_percentage' => 'decimal:2',
    ];

    public static function getSettings()
    {
        return static::first() ?? static::create([
            'job_posting_is_paid' => false,
            'job_posting_price' => 0.00,
            'max_buyer_files' => 5,
            'allowed_file_types' => ['pdf', 'doc', 'docx', 'txt'],
            'auto_delete_enabled' => false,
            'auto_delete_period_value' => 1,
            'auto_delete_period_unit' => 'weeks',
            'flash_sale_min_discount_percentage' => 10.00,
        ]);
    }
}

