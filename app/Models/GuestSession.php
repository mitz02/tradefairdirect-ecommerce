<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;
use Illuminate\Http\Request;
use Carbon\Carbon;

class GuestSession extends Model
{
    protected $fillable = [
        'guest_token',
        'ip_address',
        'user_agent',
        'email',
        'phone',
        'last_activity',
        'expires_at',
    ];

    protected $casts = [
        'last_activity' => 'datetime',
        'expires_at' => 'datetime',
    ];

    /**
     * Generate a secure guest token (hashed)
     */
    public static function generateGuestToken(): string
    {
        return hash('sha256', Str::random(40) . '_' . time() . '_' . uniqid());
    }

    /**
     * Create or retrieve guest session
     */
    public static function getOrCreateSession(Request $request): self
    {
        $token = $request->cookie('guest_token');
        
        if ($token) {
            $session = self::where('guest_token', $token)
                ->where('expires_at', '>', now())
                ->first();
            
            if ($session) {
                // Update last activity
                $session->update([
                    'last_activity' => now(),
                    'ip_address' => $request->ip(),
                    'user_agent' => $request->userAgent(),
                ]);
                return $session;
            }
        }

        // Create new session with secure token
        $newToken = self::generateGuestToken();
        $session = self::create([
            'guest_token' => $newToken,
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
            'last_activity' => now(),
            'expires_at' => now()->addDays(30), // 30 days expiration
        ]);

        return $session;
    }

    /**
     * Update guest contact info (at checkout)
     */
    public function updateContactInfo(string $email, string $phone, ?string $name = null): void
    {
        $this->update([
            'email' => $email,
            'phone' => $phone,
        ]);
    }

    /**
     * Check if session is expired
     */
    public function isExpired(): bool
    {
        return $this->expires_at && $this->expires_at->isPast();
    }

    /**
     * Scope for active sessions
     */
    public function scopeActive($query)
    {
        return $query->where('expires_at', '>', now());
    }

    /**
     * Get orders for this guest session
     */
    public function orders(): HasMany
    {
        return $this->hasMany(\App\Models\Buyer\BuyerOrder::class, 'guest_token', 'guest_token');
    }
}
