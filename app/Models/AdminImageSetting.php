<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class AdminImageSetting extends Model
{
    use HasFactory;

    protected $fillable = [
        'size_unit',
        'max_file_size',
        'min_width',
        'min_height',
        'max_width',
        'max_height',
        'compression_quality',
        'enable_compression',
        'rejection_threshold_multiplier',
    ];

    protected $casts = [
        'max_file_size' => 'decimal:2',
        'min_width' => 'integer',
        'min_height' => 'integer',
        'max_width' => 'integer',
        'max_height' => 'integer',
        'compression_quality' => 'decimal:2',
        'enable_compression' => 'boolean',
        'rejection_threshold_multiplier' => 'decimal:2',
    ];

    /**
     * Get current settings or create default
     */
    public static function getSettings()
    {
        return static::first() ?? static::create([
            'size_unit' => 'mb',
            'max_file_size' => 5.0,
            'min_width' => 400,
            'min_height' => 400,
            'max_width' => 1200,
            'max_height' => 1200,
            'compression_quality' => 85.00,
            'enable_compression' => true,
            'rejection_threshold_multiplier' => 2.0,
        ]);
    }

    /**
     * Get max file size in bytes
     */
    public function getMaxFileSizeInBytes(): int
    {
        $size = $this->max_file_size;
        if ($this->size_unit === 'mb') {
            return (int) ($size * 1024 * 1024);
        } else {
            return (int) ($size * 1024);
        }
    }

    /**
     * Get rejection threshold in bytes
     */
    public function getRejectionThresholdInBytes(): int
    {
        return (int) ($this->getMaxFileSizeInBytes() * $this->rejection_threshold_multiplier);
    }
}
