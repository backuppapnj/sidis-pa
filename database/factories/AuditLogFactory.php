<?php

namespace Database\Factories;

use App\Models\AuditLog;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;

/**
 * @extends Factory<AuditLog>
 */
class AuditLogFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $actionTypes = ['CREATE', 'UPDATE', 'DELETE', 'LOGIN', 'LOGOUT', 'EXPORT', 'VIEW'];
        $resourceTypes = ['User', 'Pegawai', 'Attendance', 'Event', 'Jabatan', 'UnitKerja'];

        $oldValues = null;
        $newValues = null;
        $changedFields = null;

        $actionType = $this->faker->randomElement($actionTypes);

        if ($actionType === 'UPDATE') {
            $oldValues = ['name' => 'Old Name', 'email' => 'old@example.com'];
            $newValues = ['name' => 'New Name', 'email' => 'new@example.com'];
            $changedFields = ['name', 'email'];
        } elseif ($actionType === 'CREATE') {
            $newValues = ['name' => 'New Record', 'email' => 'new@example.com'];
        } elseif ($actionType === 'DELETE') {
            $oldValues = ['name' => 'Deleted Record', 'email' => 'deleted@example.com'];
        }

        // Generate hash for integrity
        $logData = json_encode([
            'action_type' => $actionType,
            'resource_type' => $this->faker->randomElement($resourceTypes),
            'timestamp' => now()->toIso8601String(),
        ]);

        return [
            'created_at' => now(),
            'updated_at' => now(),
            'user_id' => $this->faker->uuid(),
            'user_name' => $this->faker->name(),
            'user_role' => $this->faker->randomElement(['admin', 'pegawai', 'kepala']),
            'action_type' => $actionType,
            'action_description' => $this->faker->sentence(),
            'resource_type' => $this->faker->randomElement($resourceTypes),
            'resource_id' => (string) $this->faker->numberBetween(1, 10000),
            'resource_name' => $this->faker->name(),
            'old_values' => $oldValues ? json_encode($oldValues) : null,
            'new_values' => $newValues ? json_encode($newValues) : null,
            'changed_fields' => $changedFields ? json_encode($changedFields) : null,
            'ip_address' => $this->faker->ipv4(),
            'user_agent' => $this->faker->userAgent(),
            'session_id' => $this->faker->uuid(),
            'log_hash' => hash('sha256', $logData . uniqid()),
            'previous_log_hash' => null, // Will be set if chaining
            'signature' => null, // For future digital signature implementation
            'data_classification' => $this->faker->randomElement(['PUBLIK', 'INTERNAL', 'TERBATAS', 'RAHASIA']),
            'compliance_flags' => json_encode(['SPBE', 'UU_PDP']),
            'application_version' => '1.0.0',
            'source_system' => 'SIKADIS',
            'correlation_id' => $this->faker->uuid(),
            'retention_until' => now()->addYears(5)->format('Y-m-d'),
            'archived_at' => null,
        ];
    }

    /**
     * State for CREATE action.
     */
    public function create(): static
    {
        return $this->state(fn (array $attributes) => [
            'action_type' => 'CREATE',
            'old_values' => null,
            'new_values' => json_encode([
                'name' => 'New Record',
                'email' => 'new@example.com',
            ]),
            'changed_fields' => null,
        ]);
    }

    /**
     * State for UPDATE action.
     */
    public function update(): static
    {
        return $this->state(fn (array $attributes) => [
            'action_type' => 'UPDATE',
            'old_values' => json_encode([
                'name' => 'Old Name',
                'email' => 'old@example.com',
            ]),
            'new_values' => json_encode([
                'name' => 'New Name',
                'email' => 'new@example.com',
            ]),
            'changed_fields' => json_encode(['name', 'email']),
        ]);
    }

    /**
     * State for DELETE action.
     */
    public function delete(): static
    {
        return $this->state(fn (array $attributes) => [
            'action_type' => 'DELETE',
            'old_values' => json_encode([
                'name' => 'Deleted Record',
                'email' => 'deleted@example.com',
            ]),
            'new_values' => null,
            'changed_fields' => null,
        ]);
    }

    /**
     * State for LOGIN action.
     */
    public function login(): static
    {
        return $this->state(fn (array $attributes) => [
            'action_type' => 'LOGIN',
            'old_values' => null,
            'new_values' => json_encode([
                'login_time' => now()->toIso8601String(),
                'session_id' => $attributes['session_id'],
            ]),
            'resource_type' => 'Authentication',
        ]);
    }

    /**
     * State for LOGOUT action.
     */
    public function logout(): static
    {
        return $this->state(fn (array $attributes) => [
            'action_type' => 'LOGOUT',
            'old_values' => null,
            'new_values' => json_encode([
                'logout_time' => now()->toIso8601String(),
            ]),
            'resource_type' => 'Authentication',
        ]);
    }

    /**
     * State for specific classification.
     */
    public function withClassification(string $classification): static
    {
        return $this->state(fn (array $attributes) => [
            'data_classification' => $classification,
        ]);
    }
}
