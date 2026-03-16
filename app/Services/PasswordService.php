<?php

namespace App\Services;

use App\Models\PasswordHistory;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;

class PasswordService
{
    /**
     * Password complexity rules.
     */
    public const MIN_LENGTH = 8;

    /**
     * Validate password against complexity requirements.
     *
     * @throws \Illuminate\Validation\ValidationException
     */
    public function validate(string $password, ?User $user = null): void
    {
        $rules = [
            'password' => [
                'required',
                'string',
                'min:' . self::MIN_LENGTH,
                'regex:/[a-z]/',      // At least one lowercase
                'regex:/[A-Z]/',      // At least one uppercase
                'regex:/[0-9]/',      // At least one number
                'regex:/[^A-Za-z0-9]/' // At least one special character
            ]
        ];

        $messages = [
            'password.min' => 'Password harus memiliki minimal :min karakter.',
            'password.regex' => 'Password harus mengandung huruf kecil, huruf besar, angka, dan karakter khusus.',
        ];

        Validator::make(['password' => $password], $rules, $messages)->validate();

        // Check if user is trying to reuse a recent password
        if ($user && $this->isPasswordInHistory($user, $password)) {
            throw \Illuminate\Validation\ValidationException::withMessages([
                'password' => ['Anda tidak dapat menggunakan password yang sama dengan ' . config('auth.password_history_limit', 3) . ' password terakhir.']
            ]);
        }
    }

    /**
     * Check if password is in the user's password history.
     */
    public function isPasswordInHistory(User $user, string $password, int $limit = 3): bool
    {
        $recentPasswords = PasswordHistory::forUser($user->id)
            ->recent($limit)
            ->get();

        foreach ($recentPasswords as $history) {
            if (Hash::check($password, $history->password_hash)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Update user password with history tracking.
     */
    public function updatePassword(User $user, string $newPassword, ?string $reason = null, ?int $changedBy = null): void
    {
        // Store current password in history
        if ($user->password) {
            $user->passwordHistories()->create([
                'password_hash' => $user->password,
                'changed_at' => now(),
                'changed_by' => $changedBy ?? $user->id,
                'change_reason' => $reason ?? 'user_initiated',
            ]);
        }

        // Clean up old password history (keep only last 5)
        $this->cleanupPasswordHistory($user);

        // Update password
        $user->update([
            'password' => Hash::make($newPassword),
            'last_password_change' => now(),
            'password_expires_at' => now()->addDays(90),
            'force_password_change' => false,
        ]);
    }

    /**
     * Clean up old password history entries.
     */
    public function cleanupPasswordHistory(User $user, int $keep = 5): void
    {
        $oldEntries = PasswordHistory::forUser($user->id)
            ->orderBy('changed_at', 'desc')
            ->skip($keep)
            ->take(100)
            ->get();

        foreach ($oldEntries as $entry) {
            $entry->delete();
        }
    }

    /**
     * Check if password has expired.
     */
    public function isPasswordExpired(User $user): bool
    {
        if (!$user->password_expires_at) {
            return false;
        }

        return $user->password_expires_at->isPast();
    }

    /**
     * Get days until password expires.
     */
    public function getPasswordDaysRemaining(User $user): ?int
    {
        if (!$user->password_expires_at) {
            return null;
        }

        return now()->diffInDays($user->password_expires_at, false);
    }

    /**
     * Get password strength score (0-100).
     */
    public function getPasswordStrength(string $password): int
    {
        $score = 0;

        // Length checks
        $length = strlen($password);
        if ($length >= 8) $score += 10;
        if ($length >= 12) $score += 10;
        if ($length >= 16) $score += 10;

        // Character variety checks
        if (preg_match('/[a-z]/', $password)) $score += 10;
        if (preg_match('/[A-Z]/', $password)) $score += 10;
        if (preg_match('/[0-9]/', $password)) $score += 10;
        if (preg_match('/[^A-Za-z0-9]/', $password)) $score += 20;

        return min($score, 100);
    }

    /**
     * Get password strength label.
     */
    public function getPasswordStrengthLabel(int $score): string
    {
        return match (true) {
            $score >= 80 => 'Sangat Kuat',
            $score >= 60 => 'Kuat',
            $score >= 40 => 'Sedang',
            $score >= 20 => 'Lemah',
            default => 'Sangat Lemah',
        };
    }
}
