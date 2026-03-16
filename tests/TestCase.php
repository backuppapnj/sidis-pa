<?php

namespace Tests;

use App\Models\AuditLog;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Laravel\Fortify\Features;

abstract class TestCase extends BaseTestCase
{
    use CreatesApplication;

    /**
     * Skip test unless Fortify feature is enabled.
     */
    protected function skipUnlessFortifyFeature(string $feature, ?string $message = null): void
    {
        if (! Features::enabled($feature)) {
            $this->markTestSkipped($message ?? "Fortify feature [{$feature}] is not enabled.");
        }
    }

    /**
     * Assert that an audit log entry was created.
     */
    protected function assertAuditLogCreated(string $actionType, string $resourceType, ?int $userId = null): void
    {
        $query = AuditLog::where('action_type', $actionType)
            ->where('resource_type', $resourceType);

        if ($userId !== null) {
            $query->where('user_id', $userId);
        }

        $this->assertTrue(
            $query->exists(),
            "Audit log entry for action [{$actionType}] on resource [{$resourceType}] was not created."
        );
    }

    /**
     * Assert that the response contains X-Request-ID header (SPBE compliance).
     */
    protected function assertHasRequestIdHeader($response): void
    {
        $this->assertTrue(
            $response->headers->has('X-Request-ID'),
            'Response does not contain X-Request-ID header (SPBE compliance requirement).'
        );
    }

    /**
     * Assert that timestamp is in Asia/Jakarta timezone.
     */
    protected function assertJakartaTimezone(string $timestamp): void
    {
        $date = new \DateTime($timestamp);
        $timezone = $date->getTimezone()->getName();

        $this->assertEquals(
            'Asia/Jakarta',
            $timezone,
            "Timestamp is not in Asia/Jakarta timezone. Got: {$timezone}"
        );
    }

    /**
     * Assert soft delete functionality works for a model.
     */
    protected function assertSoftDeleteWorks(string $modelClass, $modelId): void
    {
        $model = $modelClass::withTrashed()->find($modelId);

        $this->assertNotNull($model, "Model [{$modelClass}] with ID [{$modelId}] not found.");
        $this->assertNotNull($model->deleted_at, "Model [{$modelClass}] was not soft deleted.");
        $this->assertNull($modelClass::find($modelId), "Soft deleted model should not appear in normal queries.");
    }

    /**
     * Assert PII field is encrypted in database.
     */
    protected function assertPiiEncrypted(string $table, string $column, $recordId): void
    {
        $value = DB::table($table)->where('id', $recordId)->value($column);

        // Check if value looks encrypted (contains encrypted: prefix or is not plaintext)
        $isEncrypted = str_starts_with($value, 'encrypted:') ||
                      (!empty($value) && !preg_match('/^[a-zA-Z0-9\s\-\.@]+$/', $value));

        $this->assertTrue(
            $isEncrypted,
            "PII field [{$table}.{$column}] for record [{$recordId}] does not appear to be encrypted."
        );
    }

    /**
     * Create a test user with specific role.
     */
    protected function createUser(string $role = 'pegawai', array $attributes = []): \App\Models\User
    {
        $defaultAttributes = [
            'name' => 'Test User',
            'email' => "test.{$role}@" . uniqid() . '.example.com',
            'password' => Hash::make('password'),
        ];

        $user = \App\Models\User::factory()->create(array_merge($defaultAttributes, $attributes));

        // Assign role if roles system exists
        if (method_exists($user, 'assignRole')) {
            $user->assignRole($role);
        }

        return $user;
    }

    /**
     * Generate a valid NIP for testing.
     */
    protected function generateNip(): string
    {
        // NIP format: 18 digits
        // Format: TTTT (year) MM (month) DD (day) 7digits (serial)
        $year = rand(1990, 2020);
        $month = str_pad(rand(1, 12), 2, '0', STR_PAD_LEFT);
        $day = str_pad(rand(1, 28), 2, '0', STR_PAD_LEFT);
        $serial = str_pad(rand(1, 9999999), 7, '0', STR_PAD_LEFT);

        return $year . $month . $day . $serial;
    }

    /**
     * Get test data paths for various test scenarios.
     */
    protected function getTestDataPath(string $type = 'fixtures'): string
    {
        return base_path("tests/{$type}");
    }
}
