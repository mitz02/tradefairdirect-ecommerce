<?php

return [
    /*
    |--------------------------------------------------------------------------
    | AI Features Configuration
    |--------------------------------------------------------------------------
    |
    | Feature flags and settings for AI-powered features
    |
    */

    'enabled' => env('AI_ENABLED', false),

    'search' => [
        'enabled' => env('AI_SEARCH_ENABLED', false),
        'provider' => env('AI_SEARCH_PROVIDER', 'openai'), // openai, anthropic, local
        'confidence_threshold' => env('AI_SEARCH_CONFIDENCE_THRESHOLD', 0.7),
        'fallback_enabled' => env('AI_SEARCH_FALLBACK_ENABLED', true),
        'max_tokens' => env('AI_SEARCH_MAX_TOKENS', 200),
        'timeout' => env('AI_SEARCH_TIMEOUT', 3), // seconds
        'cache_ttl' => env('AI_SEARCH_CACHE_TTL', 3600), // 1 hour
    ],

    'openai' => [
        'api_key' => env('OPENAI_API_KEY'),
        'model' => env('OPENAI_MODEL', 'gpt-4o-mini'),
        'base_url' => env('OPENAI_BASE_URL', 'https://api.openai.com/v1'),
    ],

    'anthropic' => [
        'api_key' => env('ANTHROPIC_API_KEY'),
        'model' => env('ANTHROPIC_MODEL', 'claude-3-haiku-20240307'),
        'base_url' => env('ANTHROPIC_BASE_URL', 'https://api.anthropic.com/v1'),
    ],

    'logging' => [
        'enabled' => env('AI_LOGGING_ENABLED', true),
        'log_failures' => env('AI_LOG_FAILURES', true),
        'log_success' => env('AI_LOG_SUCCESS', false),
    ],
];

