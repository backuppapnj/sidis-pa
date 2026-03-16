<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AuditLog extends Model
{
    use HasFactory;

    public $timestamps = true;
    const UPDATED_AT = 'updated_at';

    protected $fillable = [
        'user_id',
        'user_name',
        'user_role',
        'action_type',
        'action_description',
        'action_status',
        'failure_reason',
        'resource_type',
        'resource_id',
        'resource_name',
        'old_values',
        'new_values',
        'changed_fields',
        'ip_address',
        'user_agent',
        'session_id',
        'session_duration',
        'log_hash',
        'previous_log_hash',
        'data_classification',
        'compliance_flags',
        'application_version',
        'correlation_id',
        'retention_until',
        'archived_at',
    ];

    protected $casts = [
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
        'old_values' => 'json',
        'new_values' => 'json',
        'changed_fields' => 'json',
        'compliance_flags' => 'json',
        'retention_until' => 'date',
        'archived_at' => 'datetime',
        'session_duration' => 'integer',
    ];

    /**
     * Get the user associated with this audit log entry.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Scope a query to filter by action type.
     */
    public function scopeByAction($query, string $actionType)
    {
        return $query->where('action_type', $actionType);
    }

    /**
     * Scope a query to filter by resource type.
     */
    public function scopeByResource($query, string $resourceType)
    {
        return $query->where('resource_type', $resourceType);
    }

    /**
     * Scope a query to filter by user.
     */
    public function scopeByUser($query, int $userId)
    {
        return $query->where('user_id', $userId);
    }

    /**
     * Scope a query to filter by date range.
     */
    public function scopeByDateRange($query, string $startDate, string $endDate)
    {
        return $query->whereBetween('created_at', [$startDate, $endDate]);
    }

    /**
     * Scope a query to filter by action status.
     */
    public function scopeByStatus($query, string $status)
    {
        return $query->where('action_status', $status);
    }

    /**
     * Scope a query to filter by IP address.
     */
    public function scopeByIp($query, string $ipAddress)
    {
        return $query->where('ip_address', $ipAddress);
    }

    /**
     * Get login attempts (both successful and failed).
     */
    public function scopeLoginAttempts($query)
    {
        return $query->whereIn('action_type', ['LOGIN', 'LOGIN_FAILED']);
    }

    /**
     * Generate hash for this log entry for tamper detection.
     */
    public function generateHash(): string
    {
        $data = json_encode([
            'user_id' => $this->user_id,
            'action_type' => $this->action_type,
            'action_status' => $this->action_status,
            'resource_type' => $this->resource_type,
            'resource_id' => $this->resource_id,
            'created_at' => $this->created_at?->toDateTimeString(),
            'ip_address' => $this->ip_address,
            'previous_log_hash' => $this->previous_log_hash,
        ]);

        return hash('sha256', $data);
    }

    /**
     * Verify the integrity of this log entry.
     */
    public function verifyIntegrity(): bool
    {
        if (empty($this->log_hash)) {
            return false;
        }

        return $this->log_hash === $this->generateHash();
    }
}
