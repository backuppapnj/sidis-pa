<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LoginAttempt extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'identifier',
        'ip_address',
        'user_agent',
        'was_successful',
        'failure_reason',
        'consecutive_failures',
        'attempted_at',
        'session_id',
    ];

    protected $casts = [
        'was_successful' => 'boolean',
        'consecutive_failures' => 'integer',
        'attempted_at' => 'datetime',
    ];

    /**
     * Get the user associated with this login attempt.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Scope to get recent attempts.
     */
    public function scopeRecent($query, int $minutes = 30)
    {
        return $query->where('attempted_at', '>=', now()->subMinutes($minutes));
    }

    /**
     * Scope to get failed attempts.
     */
    public function scopeFailed($query)
    {
        return $query->where('was_successful', false);
    }

    /**
     * Scope to get successful attempts.
     */
    public function scopeSuccessful($query)
    {
        return $query->where('was_successful', true);
    }

    /**
     * Scope to get attempts from a specific IP.
     */
    public function scopeFromIp($query, string $ip)
    {
        return $query->where('ip_address', $ip);
    }

    /**
     * Scope to get attempts for a specific user.
     */
    public function scopeForUser($query, int $userId)
    {
        return $query->where('user_id', $userId);
    }

    /**
     * Get consecutive failed attempts count for a user.
     */
    public static function getConsecutiveFailures(string $identifier): int
    {
        return self::where('identifier', $identifier)
            ->failed()
            ->recent(30) // Within last 30 minutes
            ->orderBy('attempted_at', 'desc')
            ->count();
    }

    /**
     * Check if there are suspicious activities from this IP.
     */
    public static function hasSuspiciousActivity(string $ip, int $threshold = 10): bool
    {
        $recentAttempts = self::fromIp($ip)
            ->recent(60) // Within last hour
            ->count();

        $failedAttempts = self::fromIp($ip)
            ->failed()
            ->recent(60)
            ->count();

        return $recentAttempts > $threshold || $failedAttempts > ($threshold / 2);
    }
}
