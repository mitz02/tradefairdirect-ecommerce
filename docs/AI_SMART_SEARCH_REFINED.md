# AI Smart Search - Refined Implementation

## Architecture Overview

The refined implementation follows strict separation of concerns:

```
Request → SearchCriteriaResolver → SearchCriteria (DTO) → ProductQueryBuilder → Query
                ↓ (optional, non-blocking)
         AiSearchService
```

### Key Principles

1. **AI-Agnostic Controllers**: Controllers never directly interact with AI services
2. **Server-Side Confidence**: Confidence calculated from parsed data quality, not LLM output
3. **Soft Location Ranking**: Location boosts results but doesn't filter
4. **Non-Blocking AI**: AI failures are silent and instant
5. **Secure Logging**: No raw prompts, hashed inputs, metrics only

## Components

### 1. SearchCriteria (DTO)

Immutable data transfer object representing search parameters.

**Location**: `app/DTOs/SearchCriteria.php`

```php
$criteria = new SearchCriteria(
    searchTerm: 'phones',
    minPrice: 10000,
    maxPrice: 50000,
    location: 'lagos',
    locationStrict: false, // Always false for soft ranking
    confidence: 0.85,
    source: 'ai'
);
```

### 2. SearchCriteriaResolver

Resolves search criteria from requests. AI is completely optional.

**Location**: `app/Services/Search/SearchCriteriaResolver.php`

**Responsibilities**:
- Parse request parameters
- Optionally call AI (non-blocking)
- Calculate server-side confidence
- Normalize and validate all inputs
- Resolve category/brand names to IDs

**Server-Side Confidence Calculation**:
- Search term presence: 30%
- Price range validity: 20%
- Category resolution: 20%
- Brand resolution: 15%
- Rating validity: 15%

### 3. ProductQueryBuilder

Builds database queries from search criteria.

**Location**: `app/Services/Search/ProductQueryBuilder.php`

**Features**:
- Applies all filters from criteria
- Implements soft location ranking (boosts, doesn't filter)
- Handles sorting with location priority

**Location Ranking**:
- Adds `location_match_score` column (0 or 1)
- Matches against vendor business address, store description, store name
- Sorts by location score first, then by user-selected sort

### 4. AiSearchService (Isolated)

Handles AI parsing only. Never called directly from controllers.

**Location**: `app/Services/AI/AiSearchService.php`

**Security Features**:
- Hashes queries before logging (SHA256)
- Hashes IP addresses
- Stores only safe metrics in database
- No raw prompts in logs
- Truncates error messages

## Security

### Logging Security

**Before** (insecure):
```php
AiSearchLog::create([
    'original_query' => $query, // Raw user input
    'user_ip' => $userIp, // Real IP
    'parsed_result' => $result, // Full AI response
]);
```

**After** (secure):
```php
AiSearchLog::create([
    'original_query' => hash('sha256', $query), // Hashed
    'user_ip' => hash('sha256', $userIp), // Hashed
    'parsed_result' => [
        'has_search_term' => true,
        'field_count' => 3,
        // Only safe metrics
    ],
]);
```

## Performance

### Non-Blocking AI

```php
// In SearchCriteriaResolver
protected function tryAiParsing(string $query, Request $request): ?array
{
    try {
        return $this->aiSearchService->parseQuery($query, $userId, $userIp);
    } catch (\Exception $e) {
        // Silent failure - log but don't block
        return null; // Instant fallback
    }
}
```

**Guarantees**:
- AI timeout: 3 seconds max
- Fallback: Instant pattern matching
- No user-facing errors
- No impact on page load time

## Location Filtering

### Soft Ranking (Default)

Location boosts matching products but doesn't exclude others:

```php
// Adds location_match_score column
// Products from matching locations get score = 1
// Others get score = 0
// Results sorted by location_match_score DESC first
```

### Hard Filtering (Not Implemented)

If `locationStrict = true` (future feature), would filter:
```php
if ($criteria->locationStrict) {
    $query->whereHas('vendor', function ($q) use ($location) {
        $q->where('kyc_business_address', 'like', "%{$location}%");
    });
}
```

## Testing

### Unit Test Example

```php
public function test_search_criteria_resolver_fallback()
{
    $resolver = app(SearchCriteriaResolver::class);
    
    // Disable AI
    config(['ai.enabled' => false]);
    
    $request = Request::create('/products', 'GET', [
        'search' => 'cheap phones under 50000'
    ]);
    
    $criteria = $resolver->resolve($request);
    
    $this->assertEquals('phones', $criteria->searchTerm);
    $this->assertEquals(50000, $criteria->maxPrice);
    $this->assertEquals('fallback', $criteria->source);
}
```

### Integration Test Example

```php
public function test_product_query_builder_location_ranking()
{
    $builder = app(ProductQueryBuilder::class);
    
    $criteria = new SearchCriteria(
        searchTerm: 'laptop',
        location: 'lagos',
        locationStrict: false
    );
    
    $query = $builder->build($criteria);
    $query = $builder->applySorting($query, 'newest', 'lagos');
    
    // Verify location_match_score is in select
    $sql = $query->toSql();
    $this->assertStringContainsString('location_match_score', $sql);
    $this->assertStringContainsString('ORDER BY location_match_score DESC', $sql);
}
```

## Configuration

### Environment Variables

```env
# Enable AI features
AI_ENABLED=true
AI_SEARCH_ENABLED=true

# Confidence threshold (server-side calculated)
AI_SEARCH_CONFIDENCE_THRESHOLD=0.7

# Provider settings
AI_SEARCH_PROVIDER=openai
OPENAI_API_KEY=sk-...
OPENAI_MODEL=gpt-4o-mini

# Performance
AI_SEARCH_TIMEOUT=3
AI_SEARCH_CACHE_TTL=3600

# Logging
AI_LOGGING_ENABLED=true
AI_LOG_FAILURES=true
AI_LOG_SUCCESS=false
```

## Migration

Run migration to create secure logging table:

```bash
php artisan migrate
```

The `ai_search_logs` table stores:
- Hashed queries (SHA256)
- Hashed IP addresses
- Safe metrics only
- No raw prompts or sensitive data

## Monitoring

### Query Logs

```sql
-- Most common search patterns (by hash)
SELECT original_query, COUNT(*) as count
FROM ai_search_logs
WHERE status = 'success'
GROUP BY original_query
ORDER BY count DESC
LIMIT 10;

-- AI success rate
SELECT 
    status,
    COUNT(*) as count,
    AVG(confidence) as avg_confidence,
    AVG(response_time_ms) as avg_response_time
FROM ai_search_logs
WHERE created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)
GROUP BY status;
```

### Performance Metrics

```sql
-- Average response times
SELECT 
    provider,
    AVG(response_time_ms) as avg_ms,
    MAX(response_time_ms) as max_ms,
    COUNT(*) as total
FROM ai_search_logs
WHERE created_at >= DATE_SUB(NOW(), INTERVAL 24 HOUR)
GROUP BY provider;
```

## Best Practices

1. **Never trust LLM confidence**: Always calculate server-side
2. **Always have fallback**: Pattern matching when AI fails
3. **Hash sensitive data**: Never log raw user inputs
4. **Soft ranking for location**: Don't exclude products
5. **Non-blocking AI**: Timeout and fallback instantly
6. **Isolate AI logic**: Controllers remain AI-agnostic

