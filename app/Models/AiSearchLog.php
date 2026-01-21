<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AiSearchLog extends Model
{
    use HasFactory;

    protected $fillable = [
        'original_query',
        'provider',
        'parsed_result',
        'confidence',
        'status',
        'error_message',
        'response_time_ms',
        'user_ip',
        'user_id',
        'results_count',
    ];

    protected $casts = [
        'parsed_result' => 'array',
        'confidence' => 'decimal:2',
        'response_time_ms' => 'integer',
        'results_count' => 'integer',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}

