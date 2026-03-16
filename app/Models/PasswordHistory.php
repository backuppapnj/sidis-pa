<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PasswordHistory extends Model
{
    use HasFactory;

    protected $table = 'password_histories';

    protected $fillable = [
        'user_id',
        'password_hash',
        'changed_at',
        'changed_by',
        'change_reason',
    ];

    protected $casts = [
        'changed_at' => 'datetime',
    ];

    /**
     * Get the user associated with this password history entry.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Get the admin who changed the password (if applicable).
     */
    public function changedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'changed_by');
    }

    /**
     * Check if a password matches this history entry.
     */
    public function matchesPassword(string $plainPassword): bool
    {
        return \Hash::check($plainPassword, $this->password_hash);
    }

    /**
     * Scope to get recent history entries.
     */
    public function scopeRecent($query, int $limit = 3)
    {
        return $query->orderBy('changed_at', 'desc')->limit($limit);
    }

    /**
     * Scope to get history for a specific user.
     */
    public function scopeForUser($query, int $userId)
    {
        return $query->where('user_id', $userId);
    }
}
