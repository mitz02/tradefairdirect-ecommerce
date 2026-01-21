# AI Smart Search Implementation

## Overview

AI Smart Search enables natural language product queries with automatic intent extraction, filter parsing, and Nigerian market optimizations.

## Architecture

- **Service Layer**: `App\Services\AI\AiSearchService` - Isolated AI logic
- **Integration**: Seamlessly integrated into `ProductController::index()`
- **Fallback**: Automatic fallback to pattern-based parsing when AI unavailable
- **Logging**: File and database logging for analytics

## Configuration

### Environment Variables

```env
# Enable AI features globally
AI_ENABLED=true

# Enable AI Smart Search
AI_SEARCH_ENABLED=true

# AI Provider (openai or anthropic)
AI_SEARCH_PROVIDER=openai

# Confidence threshold (0-1, default: 0.7)
AI_SEARCH_CONFIDENCE_THRESHOLD=0.7

# Enable fallback when AI fails
AI_SEARCH_FALLBACK_ENABLED=true

# API timeout in seconds
AI_SEARCH_TIMEOUT=3

# Cache TTL in seconds (default: 3600 = 1 hour)
AI_SEARCH_CACHE_TTL=3600

# OpenAI Configuration
OPENAI_API_KEY=sk-...
OPENAI_MODEL=gpt-4o-mini
OPENAI_BASE_URL=https://api.openai.com/v1

# Anthropic Configuration (alternative)
ANTHROPIC_API_KEY=sk-ant-...
ANTHROPIC_MODEL=claude-3-haiku-20240307
ANTHROPIC_BASE_URL=https://api.anthropic.com/v1

# Logging
AI_LOGGING_ENABLED=true
AI_LOG_FAILURES=true
AI_LOG_SUCCESS=false
```

## Features

### 1. Natural Language Parsing

Extracts:
- Search terms
- Price ranges (min/max)
- Categories
- Brands
- Location preferences
- Stock availability
- Discount requirements
- Rating filters

### 2. Nigerian Market Optimizations

- Handles Nigerian slang and pidgin
- Common typo correction
- Price sensitivity awareness
- Location-based filtering (Lagos, Abuja, etc.)

### 3. Fallback Mechanism

When AI is unavailable or confidence is low:
- Pattern-based parsing
- Traditional keyword search
- No user-facing errors

### 4. Performance

- Response caching (1 hour default)
- 3-second timeout
- Async logging
- Non-blocking failures

## Usage Examples

### Natural Language Queries

```
"cheap phones under 50000"
→ search: "phones", max_price: 50000

"original nike shoes lagos"
→ search: "nike shoes", brand: "nike", location: "lagos"

"laptop with discount above 4 stars"
→ search: "laptop", has_discount: true, min_rating: 4

"affordable phones in stock"
→ search: "phones", has_discount: true, in_stock: true
```

## Database Schema

### ai_search_logs Table

Tracks all AI search activity for analytics:
- Original query
- Provider used
- Parsed result (JSON)
- Confidence score
- Status (success/error/fallback)
- Response time
- User tracking

## Monitoring

### Log Files

Check `storage/logs/laravel.log` for AI search activity.

### Database Logs

Query `ai_search_logs` table for:
- Search patterns
- Success rates
- Common failures
- Performance metrics

## Cost Management

- Caching reduces API calls
- Timeout prevents long-running requests
- Fallback ensures no wasted calls on low confidence
- Feature flag allows instant disable

## Security

- All AI output is sanitized
- SQL injection protection
- Rate limiting via cache
- User input validation

## Testing

1. Enable AI features in `.env`
2. Set API keys
3. Test with natural language queries
4. Monitor logs for issues
5. Verify fallback works when AI disabled

## Troubleshooting

### AI Not Working

1. Check `AI_ENABLED=true`
2. Verify API keys are set
3. Check timeout settings
4. Review error logs

### Low Confidence

- Adjust `AI_SEARCH_CONFIDENCE_THRESHOLD`
- Improve prompt in `AiSearchService::buildPrompt()`
- Check AI provider model selection

### Performance Issues

- Increase cache TTL
- Reduce timeout
- Check API provider status
- Review database query performance

