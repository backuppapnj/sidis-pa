<?php

namespace App\Services;

use App\Models\AuditLog;
use Illuminate\Support\Facades\Hash;

class AuditService
{
    private ?string $previousHash = null;

    /**
     * Log a login attempt.
     */
    public function logLogin(array $data): AuditLog
    {
        return $this->createLog([
            'action_type' => 'LOGIN',
            'action_status' => $data['success'] ? 'success' : 'failed',
            'failure_reason' => $data['failure_reason'] ?? null,
            'user_id' => $data['user_id'] ?? null,
            'user_name' => $data['user_name'] ?? null,
            'resource_type' => 'authentication',
            'ip_address' => $data['ip_address'] ?? null,
            'user_agent' => $data['user_agent'] ?? null,
            'session_id' => $data['session_id'] ?? null,
            'data_classification' => 'TERBATAS',
        ]);
    }

    /**
     * Log a logout event.
     */
    public function logLogout(array $data): AuditLog
    {
        return $this->createLog([
            'action_type' => 'LOGOUT',
            'action_status' => 'success',
            'user_id' => $data['user_id'],
            'user_name' => $data['user_name'] ?? null,
            'resource_type' => 'authentication',
            'ip_address' => $data['ip_address'] ?? null,
            'user_agent' => $data['user_agent'] ?? null,
            'session_id' => $data['session_id'] ?? null,
            'session_duration' => $data['session_duration'] ?? null,
            'data_classification' => 'TERBATAS',
        ]);
    }

    /**
     * Log a password change.
     */
    public function logPasswordChange(array $data): AuditLog
    {
        return $this->createLog([
            'action_type' => 'PASSWORD_CHANGE',
            'action_status' => 'success',
            'user_id' => $data['user_id'],
            'user_name' => $data['user_name'] ?? null,
            'resource_type' => 'authentication',
            'ip_address' => $data['ip_address'] ?? null,
            'user_agent' => $data['user_agent'] ?? null,
            'session_id' => $data['session_id'] ?? null,
            'data_classification' => 'RAHASIA',
        ]);
    }

    /**
     * Log a role or permission change.
     */
    public function logPermissionChange(array $data): AuditLog
    {
        return $this->createLog([
            'action_type' => $data['action_type'], // PERMISSION_CHANGE or ROLE_CHANGE
            'action_status' => 'success',
            'user_id' => $data['admin_user_id'],
            'user_name' => $data['admin_user_name'] ?? null,
            'resource_type' => 'authorization',
            'resource_id' => $data['target_user_id'],
            'resource_name' => $data['target_user_name'] ?? null,
            'old_values' => $data['old_values'] ?? null,
            'new_values' => $data['new_values'] ?? null,
            'ip_address' => $data['ip_address'] ?? null,
            'user_agent' => $data['user_agent'] ?? null,
            'data_classification' => 'TERBATAS',
        ]);
    }

    /**
     * Log a generic access event.
     */
    public function logAccess(array $data): AuditLog
    {
        return $this->createLog([
            'action_type' => $data['action_type'] ?? 'ACCESS',
            'action_status' => $data['action_status'] ?? 'success',
            'action_description' => $data['action_description'] ?? null,
            'failure_reason' => $data['failure_reason'] ?? null,
            'user_id' => $data['user_id'] ?? null,
            'user_name' => $data['user_name'] ?? null,
            'user_role' => $data['user_role'] ?? null,
            'resource_type' => $data['resource_type'] ?? 'system',
            'resource_id' => $data['resource_id'] ?? null,
            'resource_name' => $data['resource_name'] ?? null,
            'old_values' => $data['old_values'] ?? null,
            'new_values' => $data['new_values'] ?? null,
            'changed_fields' => $data['changed_fields'] ?? null,
            'ip_address' => $data['ip_address'] ?? null,
            'user_agent' => $data['user_agent'] ?? null,
            'session_id' => $data['session_id'] ?? null,
            'session_duration' => $data['session_duration'] ?? null,
            'data_classification' => $data['data_classification'] ?? 'TERBATAS',
            'compliance_flags' => $data['compliance_flags'] ?? null,
            'correlation_id' => $data['correlation_id'] ?? null,
        ]);
    }

    /**
     * Create an audit log entry.
     */
    private function createLog(array $data): AuditLog
    {
        // Get the last log entry for hash chaining
        $lastLog = AuditLog::orderBy('id', 'desc')->first();
        $previousHash = $lastLog?->log_hash;

        // Create the log entry
        $log = new AuditLog($data);
        $log->previous_log_hash = $previousHash;

        // Generate hash for integrity
        $log->log_hash = $log->generateHash();

        // Set retention period (5 years from now)
        $log->retention_until = now()->addYears(5);

        // Set application version
        $log->application_version = config('app.version', '1.0.0');

        $log->save();

        return $log;
    }

    /**
     * Verify the integrity of the audit log chain.
     */
    public function verifyLogChain(int $limit = 1000): array
    {
        $logs = AuditLog::orderBy('id', 'desc')->limit($limit)->get();
        $results = [];

        foreach ($logs as $log) {
            $isValid = $log->verifyIntegrity();

            $results[] = [
                'id' => $log->id,
                'is_valid' => $isValid,
                'hash' => $log->log_hash,
                'previous_hash' => $log->previous_log_hash,
            ];
        }

        return $results;
    }
}
