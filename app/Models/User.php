<?php

namespace App\Models;

use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Fortify\TwoFactorAuthenticatable;

class User extends Authenticatable implements MustVerifyEmail
{
    use HasFactory, Notifiable, TwoFactorAuthenticatable, SoftDeletes;

    protected $fillable = [
        'name',
        'email',
        'nip',
        'username',
        'password',
        'phone',
        'avatar',
        'preferences',
        'status',
        'pegawai_id',
    ];

    protected $hidden = [
        'password',
        'remember_token',
        'two_factor_secret',
        'two_factor_recovery_codes',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'two_factor_confirmed_at' => 'datetime',
            'last_password_change' => 'datetime',
            'password_expires_at' => 'datetime',
            'locked_until' => 'datetime',
            'last_login_at' => 'datetime',
            'preferences' => 'array',
            'force_password_change' => 'boolean',
            'is_locked' => 'boolean',
        ];
    }

    // Relationships

    public function pegawai(): BelongsTo
    {
        return $this->belongsTo(Pegawai::class);
    }

    public function roles(): BelongsToMany
    {
        return $this->belongsToMany(Role::class, 'role_user')
            ->withPivot(['assigned_by', 'assigned_at', 'expires_at', 'is_active'])
            ->withTimestamps();
    }

    public function permissions(): BelongsToMany
    {
        return $this->belongsToMany(Permission::class, 'role_user', 'user_id', 'role_id')
            ->join('permission_role', 'roles.id', '=', 'permission_role.role_id')
            ->join('permissions', 'permission_role.permission_id', '=', 'permissions.id')
            ->select('permissions.*')
            ->distinct();
    }

    public function auditLogs(): HasMany
    {
        return $this->hasMany(AuditLog::class);
    }

    public function sessions(): HasMany
    {
        return $this->hasMany(UserSession::class);
    }

    public function passwordHistories(): HasMany
    {
        return $this->hasMany(PasswordHistory::class);
    }

    public function loginAttempts(): HasMany
    {
        return $this->hasMany(LoginAttempt::class);
    }

    // Role & Permission Methods

    public function hasRole(string $roleSlug): bool
    {
        return $this->roles()
            ->where('slug', $roleSlug)
            ->where('role_user.is_active', true)
            ->where(function ($query) {
                $query->whereNull('role_user.expires_at')
                    ->orWhere('role_user.expires_at', '>', now());
            })
            ->exists();
    }

    public function hasAnyRole(array $roleSlugs): bool
    {
        foreach ($roleSlugs as $slug) {
            if ($this->hasRole($slug)) {
                return true;
            }
        }
        return false;
    }

    public function hasPermission(string $permissionSlug): bool
    {
        if ($this->hasRole('admin')) {
            return true;
        }

        return $this->roles()
            ->whereHas('permissions', function ($query) use ($permissionSlug) {
                $query->where('slug', $permissionSlug)
                    ->where('is_active', true);
            })
            ->where('role_user.is_active', true)
            ->exists();
    }

    public function isAdmin(): bool
    {
        return $this->hasRole('admin');
    }

    public function isPegawai(): bool
    {
        return $this->hasRole('pegawai');
    }

    // Account Lockout Methods

    public function isLocked(): bool
    {
        if (!$this->is_locked) {
            return false;
        }

        if ($this->locked_until && $this->locked_until->isPast()) {
            $this->unlock();
            return false;
        }

        return true;
    }

    public function lock(int $minutes = 30): void
    {
        $this->update([
            'is_locked' => true,
            'locked_until' => now()->addMinutes($minutes),
        ]);
    }

    public function unlock(): void
    {
        $this->update([
            'is_locked' => false,
            'locked_until' => null,
            'failed_login_attempts' => 0,
        ]);
    }

    public function incrementFailedAttempts(): void
    {
        $this->increment('failed_login_attempts');

        if ($this->failed_login_attempts >= 5) {
            $this->lock(30);
        }
    }

    public function resetFailedAttempts(): void
    {
        $this->update(['failed_login_attempts' => 0]);
    }

    // Password Security Methods

    public function isPasswordExpired(): bool
    {
        if (!$this->password_expires_at) {
            return false;
        }

        return $this->password_expires_at->isPast();
    }

    public function getPasswordDaysRemaining(): ?int
    {
        if (!$this->password_expires_at) {
            return null;
        }

        return now()->diffInDays($this->password_expires_at, false);
    }

    public function updatePassword(string $newPassword, ?string $reason = null, ?int $changedBy = null): void
    {
        // Store current password in history
        if ($this->password) {
            $this->passwordHistories()->create([
                'password_hash' => $this->password,
                'changed_at' => now(),
                'changed_by' => $changedBy ?? $this->id,
                'change_reason' => $reason ?? 'user_initiated',
            ]);
        }

        // Update password
        $this->update([
            'password' => \Hash::make($newPassword),
            'last_password_change' => now(),
            'password_expires_at' => now()->addDays(90),
            'force_password_change' => false,
        ]);

        // Invalidate other sessions
        UserSession::invalidateAllForUser($this->id, 'password_change');
    }

    public function isPasswordInHistory(string $password, int $limit = 3): bool
    {
        $recentPasswords = $this->passwordHistories()
            ->orderBy('changed_at', 'desc')
            ->limit($limit)
            ->get();

        foreach ($recentPasswords as $history) {
            if ($history->matchesPassword($password)) {
                return true;
            }
        }

        return false;
    }

    // Login/Logout Methods

    public function recordLogin(string $sessionId, string $ip, ?string $userAgent): UserSession
    {
        $this->update([
            'last_login_at' => now(),
            'last_login_ip' => $ip,
        ]);

        $this->resetFailedAttempts();

        return $this->sessions()->create([
            'session_id' => $sessionId,
            'ip_address' => $ip,
            'user_agent' => $userAgent,
            'device_type' => $this->detectDeviceType($userAgent),
            'browser' => $this->detectBrowser($userAgent),
            'os' => $this->detectOS($userAgent),
            'login_at' => now(),
            'last_activity_at' => now(),
            'is_active' => true,
        ]);
    }

    public function recordLogout(string $sessionId, string $reason = 'manual'): void
    {
        $session = $this->sessions()
            ->where('session_id', $sessionId)
            ->where('is_active', true)
            ->first();

        if ($session) {
            $session->markAsLoggedOut($reason);
        }
    }

    // Helper Methods

    private function detectDeviceType(?string $userAgent): ?string
    {
        if (empty($userAgent)) return null;

        if (preg_match('/mobile/i', $userAgent)) return 'mobile';
        if (preg_match('/tablet|ipad/i', $userAgent)) return 'tablet';
        return 'desktop';
    }

    private function detectBrowser(?string $userAgent): ?string
    {
        if (empty($userAgent)) return null;

        if (preg_match('/chrome/i', $userAgent)) return 'Chrome';
        if (preg_match('/firefox/i', $userAgent)) return 'Firefox';
        if (preg_match('/safari/i', $userAgent)) return 'Safari';
        if (preg_match('/edge/i', $userAgent)) return 'Edge';
        return 'Unknown';
    }

    private function detectOS(?string $userAgent): ?string
    {
        if (empty($userAgent)) return null;

        if (preg_match('/windows/i', $userAgent)) return 'Windows';
        if (preg_match('/macintosh|mac os/i', $userAgent)) return 'macOS';
        if (preg_match('/linux/i', $userAgent)) return 'Linux';
        if (preg_match('/android/i', $userAgent)) return 'Android';
        if (preg_match('/ios|iphone|ipad/i', $userAgent)) return 'iOS';
        return 'Unknown';
    }
}
