<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class UserSession extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'session_id',
        'user_id',
        'ip_address',
        'user_agent',
        'device_type',
        'browser',
        'os',
        'location',
        'login_at',
        'last_activity_at',
        'logout_at',
        'session_duration',
        'is_active',
        'logout_reason',
        'is_suspicious',
        'suspicious_reason',
    ];

    protected $casts = [
        'login_at' => 'datetime',
        'last_activity_at' => 'datetime',
        'logout_at' => 'datetime',
        'session_duration' => 'integer',
        'is_active' => 'boolean',
        'is_suspicious' => 'boolean',
    ];

    /**
     * Get the user associated with this session.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Scope a query to only include active sessions.
     */
    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    /**
     * Scope a query to only include inactive sessions.
     */
    public function scopeInactive($query)
    {
        return $query->where('is_active', false);
    }

    /**
     * Scope a query to get sessions for a specific user.
     */
    public function scopeForUser($query, int $userId)
    {
        return $query->where('user_id', $userId);
    }

    /**
     * Scope a query to get sessions from a specific IP.
     */
    public function scopeFromIp($query, string $ip)
    {
        return $query->where('ip_address', $ip);
    }

    /**
     * Scope a query to get expired sessions.
     */
    public function scopeExpired($query, int $timeoutMinutes = 30)
    {
        return $query->where('last_activity_at', '<', now()->subMinutes($timeoutMinutes))
            ->where('is_active', true);
    }

    /**
     * Scope a query to get suspicious sessions.
     */
    public function scopeSuspicious($query)
    {
        return $query->where('is_suspicious', true);
    }

    /**
     * Update last activity timestamp.
     */
    public function touchActivity(): void
    {
        $this->update(['last_activity_at' => now()]);
    }

    /**
     * Mark session as logged out.
     */
    public function markAsLoggedOut(string $reason = 'manual'): void
    {
        $now = now();
        $duration = $this->login_at ? $now->diffInSeconds($this->login_at) : null;

        $this->update([
            'is_active' => false,
            'logout_at' => $now,
            'logout_reason' => $reason,
            'session_duration' => $duration,
        ]);
    }

    /**
     * Check if session has expired based on inactivity.
     */
    public function hasExpired(int $timeoutMinutes = 30): bool
    {
        return $this->last_activity_at->diffInMinutes(now()) > $timeoutMinutes;
    }

    /**
     * Get active sessions count for a user.
     */
    public static function getActiveSessionsCount(int $userId): int
    {
        return self::forUser($userId)->active()->count();
    }

    /**
     * Invalidate all active sessions for a user.
     */
    public static function invalidateAllForUser(int $userId, string $reason = 'security'): int
    {
        $sessions = self::forUser($userId)->active()->get();

        foreach ($sessions as $session) {
            $session->markAsLoggedOut($reason);
        }

        return $sessions->count();
    }
}
