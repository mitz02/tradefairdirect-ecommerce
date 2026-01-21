<?php

namespace App\Services\AI;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;
use App\Models\AiSearchLog;

class AiSearchService
{
    protected string $provider;
    protected float $confidenceThreshold;
    protected bool $fallbackEnabled;
    protected int $timeout;
    protected int $cacheTtl;

    public function __construct()
    {
        $this->provider = config('ai.search.provider', 'openai');
        $this->confidenceThreshold = (float) config('ai.search.confidence_threshold', 0.7);
        $this->fallbackEnabled = config('ai.search.fallback_enabled', true);
        $this->timeout = config('ai.search.timeout', 3);
        $this->cacheTtl = config('ai.search.cache_ttl', 3600);
    }

    /**
     * Parse natural language query into structured search parameters
     */
    public function parseQuery(string $query, ?int $userId = null, ?string $userIp = null): array
    {
        $startTime = microtime(true);
        $status = 'success';
        $errorMessage = null;
        $result = null;

        if (!config('ai.search.enabled') || !config('ai.enabled')) {
            $result = $this->fallbackParse($query);
            $status = 'fallback';
            $responseTime = (int) ((microtime(true) - $startTime) * 1000);
            $this->logToDatabase($query, 'fallback', $result, 0.5, $status, null, $responseTime, $userId, $userIp);
            return $result;
        }

        $query = trim($query);
        if (empty($query)) {
            return ['search' => '', 'confidence' => 0];
        }

        // Check cache first
        $cacheKey = 'ai_search:' . md5(strtolower($query));
        $cached = Cache::get($cacheKey);
        if ($cached !== null) {
            $this->log('cache_hit', $query, $cached);
            $this->logToDatabase($query, $this->provider, $cached, $cached['confidence'] ?? 0.5, 'cache_hit', null, $startTime, $userId, $userIp);
            return $cached;
        }

        try {
            $result = $this->callAiProvider($query);
            
            if ($result['confidence'] >= $this->confidenceThreshold) {
                Cache::put($cacheKey, $result, $this->cacheTtl);
                $this->log('success', $query, $result);
            } else {
                $status = 'low_confidence';
                $result = $this->fallbackParse($query);
                $this->log('low_confidence', $query, $result);
            }
        } catch (\Exception $e) {
            $status = 'error';
            $errorMessage = $e->getMessage();
            $this->log('error', $query, ['error' => $errorMessage]);
            
            if ($this->fallbackEnabled) {
                $result = $this->fallbackParse($query);
                $status = 'fallback';
            } else {
                $result = ['search' => $query, 'confidence' => 0];
            }
        }

        $responseTime = (int) ((microtime(true) - $startTime) * 1000);
        $this->logToDatabase($query, $this->provider, $result, $result['confidence'] ?? 0, $status, $errorMessage, $responseTime, $userId, $userIp);

        return $result;
    }

    /**
     * Call AI provider to parse query
     */
    protected function callAiProvider(string $query): array
    {
        if ($this->provider === 'openai') {
            return $this->callOpenAI($query);
        } elseif ($this->provider === 'anthropic') {
            return $this->callAnthropic($query);
        }
        
        return $this->fallbackParse($query);
    }

    /**
     * Call OpenAI API
     */
    protected function callOpenAI(string $query): array
    {
        $apiKey = config('ai.openai.api_key');
        if (empty($apiKey)) {
            throw new \Exception('OpenAI API key not configured');
        }

        $prompt = $this->buildPrompt($query);
        
        $response = Http::timeout($this->timeout)
            ->withHeaders([
                'Authorization' => 'Bearer ' . $apiKey,
                'Content-Type' => 'application/json',
            ])
            ->post(config('ai.openai.base_url') . '/chat/completions', [
                'model' => config('ai.openai.model', 'gpt-4o-mini'),
                'messages' => [
                    [
                        'role' => 'system',
                        'content' => $prompt['system']
                    ],
                    [
                        'role' => 'user',
                        'content' => $prompt['user']
                    ]
                ],
                'temperature' => 0.3,
                'max_tokens' => config('ai.search.max_tokens', 200),
                'response_format' => ['type' => 'json_object'],
            ]);

        if (!$response->successful()) {
            throw new \Exception('OpenAI API error: ' . $response->body());
        }

        $content = $response->json('choices.0.message.content');
        if (empty($content)) {
            throw new \Exception('Empty response from OpenAI');
        }

        $parsed = json_decode($content, true);
        if (json_last_error() !== JSON_ERROR_NONE) {
            throw new \Exception('Invalid JSON from OpenAI: ' . json_last_error_msg());
        }

        return $this->normalizeResult($parsed, $query);
    }

    /**
     * Call Anthropic API
     */
    protected function callAnthropic(string $query): array
    {
        $apiKey = config('ai.anthropic.api_key');
        if (empty($apiKey)) {
            throw new \Exception('Anthropic API key not configured');
        }

        $prompt = $this->buildPrompt($query);
        
        $response = Http::timeout($this->timeout)
            ->withHeaders([
                'x-api-key' => $apiKey,
                'anthropic-version' => '2023-06-01',
                'Content-Type' => 'application/json',
            ])
            ->post(config('ai.anthropic.base_url') . '/messages', [
                'model' => config('ai.anthropic.model', 'claude-3-haiku-20240307'),
                'max_tokens' => config('ai.search.max_tokens', 200),
                'system' => $prompt['system'],
                'messages' => [
                    [
                        'role' => 'user',
                        'content' => $prompt['user']
                    ]
                ],
            ]);

        if (!$response->successful()) {
            throw new \Exception('Anthropic API error: ' . $response->body());
        }

        $content = $response->json('content.0.text');
        if (empty($content)) {
            throw new \Exception('Empty response from Anthropic');
        }

        $parsed = json_decode($content, true);
        if (json_last_error() !== JSON_ERROR_NONE) {
            throw new \Exception('Invalid JSON from Anthropic: ' . json_last_error_msg());
        }

        return $this->normalizeResult($parsed, $query);
    }

    /**
     * Build prompt for AI provider
     */
    protected function buildPrompt(string $query): array
    {
        $systemPrompt = <<<'PROMPT'
You are a search query parser for a Nigerian e-commerce marketplace. Extract search intent, filters, and parameters from natural language queries.

Handle:
- Nigerian slang and pidgin (e.g., "cheap", "affordable", "naija", "wahala")
- Common typos and misspellings
- Price sensitivity (Nigerians often search by budget)
- Location preferences (Lagos, Abuja, etc.)
- Product categories and brands
- Quality indicators (original, fake, new, used)

Return JSON with:
{
  "search": "main search term",
  "category": "category name or null",
  "min_price": number or null,
  "max_price": number or null,
  "brand": "brand name or null",
  "location": "location or null",
  "in_stock": boolean or null,
  "has_discount": boolean or null,
  "min_rating": number (1-5) or null,
  "confidence": number (0-1)
}

Examples:
- "cheap phones under 50000" → {"search": "phones", "max_price": 50000, "has_discount": null, "confidence": 0.9}
- "original nike shoes lagos" → {"search": "nike shoes", "brand": "nike", "location": "lagos", "confidence": 0.95}
- "laptop with discount above 4 stars" → {"search": "laptop", "has_discount": true, "min_rating": 4, "confidence": 0.85}
PROMPT;

        $userPrompt = "Parse this search query: \"{$query}\"\n\nReturn only valid JSON, no additional text.";

        return [
            'system' => $systemPrompt,
            'user' => $userPrompt,
        ];
    }

    /**
     * Normalize and validate AI response
     */
    protected function normalizeResult(array $parsed, string $originalQuery): array
    {
        $result = [
            'search' => $this->sanitizeString($parsed['search'] ?? $originalQuery),
            'category' => $this->sanitizeString($parsed['category'] ?? null),
            'min_price' => $this->sanitizeNumber($parsed['min_price'] ?? null),
            'max_price' => $this->sanitizeNumber($parsed['max_price'] ?? null),
            'brand' => $this->sanitizeString($parsed['brand'] ?? null),
            'location' => $this->sanitizeString($parsed['location'] ?? null),
            'in_stock' => $this->sanitizeBoolean($parsed['in_stock'] ?? null),
            'has_discount' => $this->sanitizeBoolean($parsed['has_discount'] ?? null),
            'min_rating' => $this->sanitizeRating($parsed['min_rating'] ?? null),
            'confidence' => min(1.0, max(0.0, (float) ($parsed['confidence'] ?? 0.5))),
        ];

        // Remove null values
        return array_filter($result, fn($value) => $value !== null);
    }

    /**
     * Fallback parsing when AI is unavailable or confidence is low
     */
    protected function fallbackParse(string $query): array
    {
        $query = trim($query);
        $result = ['search' => $query, 'confidence' => 0.5];

        // Basic pattern matching for common cases
        $patterns = [
            '/under\s+(\d+)/i' => 'max_price',
            '/below\s+(\d+)/i' => 'max_price',
            '/less\s+than\s+(\d+)/i' => 'max_price',
            '/above\s+(\d+)/i' => 'min_price',
            '/over\s+(\d+)/i' => 'min_price',
            '/more\s+than\s+(\d+)/i' => 'min_price',
            '/between\s+(\d+)\s+and\s+(\d+)/i' => 'price_range',
            '/cheap|affordable|budget/i' => 'has_discount',
            '/discount|sale|promo/i' => 'has_discount',
            '/in\s+stock|available/i' => 'in_stock',
            '/rating|stars?\s+(\d+)/i' => 'min_rating',
        ];

        foreach ($patterns as $pattern => $type) {
            if (preg_match($pattern, $query, $matches)) {
                if ($type === 'max_price') {
                    $result['max_price'] = (float) $matches[1];
                } elseif ($type === 'min_price') {
                    $result['min_price'] = (float) $matches[1];
                } elseif ($type === 'price_range') {
                    $result['min_price'] = (float) $matches[1];
                    $result['max_price'] = (float) $matches[2];
                } elseif ($type === 'has_discount') {
                    $result['has_discount'] = true;
                } elseif ($type === 'in_stock') {
                    $result['in_stock'] = true;
                } elseif ($type === 'min_rating' && isset($matches[1])) {
                    $result['min_rating'] = min(5, max(1, (int) $matches[1]));
                }
            }
        }

        // Remove common filter words from search term
        $filterWords = ['under', 'below', 'above', 'over', 'cheap', 'affordable', 'budget', 'discount', 'sale', 'promo', 'in stock', 'available', 'rating', 'stars'];
        $searchTerm = $query;
        foreach ($filterWords as $word) {
            $searchTerm = preg_replace('/\b' . preg_quote($word, '/') . '\b/i', '', $searchTerm);
        }
        $result['search'] = trim(preg_replace('/\s+/', ' ', $searchTerm));

        return $result;
    }

    /**
     * Sanitize string values
     */
    protected function sanitizeString(?string $value): ?string
    {
        if ($value === null) {
            return null;
        }
        return trim(strip_tags($value));
    }

    /**
     * Sanitize number values
     */
    protected function sanitizeNumber($value): ?float
    {
        if ($value === null) {
            return null;
        }
        $num = (float) $value;
        return $num > 0 ? $num : null;
    }

    /**
     * Sanitize boolean values
     */
    protected function sanitizeBoolean($value): ?bool
    {
        if ($value === null) {
            return null;
        }
        return filter_var($value, FILTER_VALIDATE_BOOLEAN);
    }

    /**
     * Sanitize rating values (1-5)
     */
    protected function sanitizeRating($value): ?int
    {
        if ($value === null) {
            return null;
        }
        $rating = (int) $value;
        return ($rating >= 1 && $rating <= 5) ? $rating : null;
    }

    /**
     * Log AI search activity to file (secure - no raw prompts)
     */
    protected function log(string $type, string $query, array $data = []): void
    {
        if (!config('ai.logging.enabled')) {
            return;
        }

        $shouldLog = match($type) {
            'error', 'low_confidence' => config('ai.logging.log_failures', true),
            'success', 'cache_hit' => config('ai.logging.log_success', false),
            default => true,
        };

        if (!$shouldLog) {
            return;
        }

        // Hash query for privacy
        $queryHash = hash('sha256', strtolower(trim($query)));
        
        // Extract only safe metrics from data
        $safeData = [];
        if (isset($data['confidence'])) {
            $safeData['confidence'] = $data['confidence'];
        }
        if (isset($data['error'])) {
            $safeData['error'] = substr($data['error'], 0, 100);
        }
        $safeData['field_count'] = isset($data['search']) ? count(array_filter($data, fn($v) => $v !== null && $v !== '')) : 0;

        Log::channel('daily')->info('AI Search', [
            'type' => $type,
            'query_hash' => $queryHash,
            'provider' => $this->provider,
            'metrics' => $safeData,
            'timestamp' => now()->toIso8601String(),
        ]);
    }

    /**
     * Log AI search activity to database (secure - no raw prompts, hashed inputs)
     */
    protected function logToDatabase(
        string $query,
        ?string $provider,
        array $result,
        float $confidence,
        string $status,
        ?string $errorMessage,
        int $responseTimeMs,
        ?int $userId = null,
        ?string $userIp = null
    ): void {
        if (!config('ai.logging.enabled')) {
            return;
        }

        try {
            // Hash sensitive input (query) for privacy
            $queryHash = hash('sha256', strtolower(trim($query)));
            
            // Extract only safe metrics from result
            $safeResult = [
                'has_search_term' => !empty($result['search'] ?? null),
                'has_category' => !empty($result['category'] ?? null),
                'has_price_range' => isset($result['min_price']) || isset($result['max_price']),
                'has_brand' => !empty($result['brand'] ?? null),
                'has_location' => !empty($result['location'] ?? null),
                'has_filters' => !empty(array_filter([
                    $result['in_stock'] ?? null,
                    $result['has_discount'] ?? null,
                    $result['min_rating'] ?? null,
                ])),
                'field_count' => count(array_filter($result, fn($v) => $v !== null && $v !== '')),
            ];

            AiSearchLog::create([
                'original_query' => $queryHash, // Store hash, not raw query
                'provider' => $provider,
                'parsed_result' => $safeResult, // Only safe metrics
                'confidence' => $confidence,
                'status' => $status,
                'error_message' => $errorMessage ? substr($errorMessage, 0, 255) : null, // Truncate
                'response_time_ms' => $responseTimeMs,
                'user_ip' => $userIp ? hash('sha256', $userIp) : null, // Hash IP
                'user_id' => $userId,
            ]);
        } catch (\Exception $e) {
            // Silently fail - don't break search if logging fails
            Log::warning('Failed to log AI search to database', [
                'error' => $e->getMessage(),
            ]);
        }
    }
}

