<?php

namespace Database\Factories;

use App\Models\EventAttendance;
use App\Models\Event;
use App\Models\Pegawai;
use App\Models\User;
use App\Models\UnitKerja;
use App\Models\Jabatan;
use App\Models\PangkatGolongan;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<EventAttendance>
 */
class EventAttendanceFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $kehadiranOptions = ['hadir', 'izin', 'sakit', 'alfa', 'terlambat', 'dispensasi'];
        $kehadiran = $this->faker->randomElement($kehadiranOptions);

        $checkInAt = in_array($kehadiran, ['hadir', 'terlambat', 'dispensasi'])
            ? $this->faker->dateTimeBetween('-30 minutes', '+30 minutes')
            : null;

        $checkOutAt = $checkInAt && $this->faker->boolean(80)
            ? $this->faker->dateTimeBetween($checkInAt, '+120 minutes')
            : null;

        return [
            'kehadiran' => $kehadiran,
            'status_kehadiran' => $this->faker->randomElement(['required', 'optional', 'invited']),
            'check_in_at' => $checkInAt,
            'check_in_method' => $checkInAt ? $this->faker->randomElement(['qr_code', 'manual', 'admin', 'mobile']) : null,
            'check_in_qr_token' => $checkInAt ? $this->faker->uuid() : null,
            'check_in_device_id' => $checkInAt ? $this->faker->uuid() : null,
            'check_in_ip_address' => $checkInAt ? $this->faker->ipv4() : null,
            'check_in_latitude' => $checkInAt ? $this->faker->latitude(-0.5, 0.5) : null,
            'check_in_longitude' => $checkInAt ? $this->faker->longitude(116.8, 117.2) : null,
            'check_in_accuracy' => $checkInAt ? $this->faker->randomFloat(2, 0, 100) : null,
            'check_in_is_offsite' => false,
            'check_in_offsite_reason' => null,
            'check_out_at' => $checkOutAt,
            'check_out_method' => $checkOutAt ? $this->faker->randomElement(['qr_code', 'manual', 'admin', 'mobile']) : null,
            'check_out_qr_token' => $checkOutAt ? $this->faker->uuid() : null,
            'check_out_device_id' => $checkOutAt ? $this->faker->uuid() : null,
            'check_out_ip_address' => $checkOutAt ? $this->faker->ipv4() : null,
            'check_out_latitude' => $checkOutAt ? $this->faker->latitude(-0.5, 0.5) : null,
            'check_out_longitude' => $checkOutAt ? $this->faker->longitude(116.8, 117.2) : null,
            'check_out_accuracy' => $checkOutAt ? $this->faker->randomFloat(2, 0, 100) : null,
            'check_out_is_offsite' => false,
            'check_out_offsite_reason' => null,
            'durasi_menit' => $checkInAt && $checkOutAt
                ? abs($checkOutAt->getTimestamp() - $checkInAt->getTimestamp()) / 60
                : null,
            'keterlambatan_menit' => $kehadiran === 'terlambat' ? $this->faker->numberBetween(1, 60) : 0,
            'pulang_cepat_menit' => 0,
            'approval_status' => 'approved',
            'approved_by' => null,
            'approved_at' => null,
            'rejection_reason' => null,
            'is_corrected' => false,
            'corrected_by' => null,
            'corrected_at' => null,
            'correction_reason' => null,
            'original_values' => null,
            'catatan' => $this->faker->optional(0.1)->sentence(),
            'created_by' => 'system',
            'updated_by' => 'system',
            'metadata' => null,
        ];
    }

    /**
     * State for present attendance.
     */
    public function present(): static
    {
        return $this->state(fn (array $attributes) => [
            'kehadiran' => 'hadir',
            'check_in_at' => now()->subMinutes(15),
            'check_in_method' => 'qr_code',
            'keterlambatan_menit' => 0,
        ]);
    }

    /**
     * State for late attendance.
     */
    public function late(): static
    {
        return $this->state(fn (array $attributes) => [
            'kehadiran' => 'terlambat',
            'check_in_at' => now()->subMinutes(5),
            'check_in_method' => 'qr_code',
            'keterlambatan_menit' => $this->faker->numberBetween(5, 30),
        ]);
    }

    /**
     * State for absent.
     */
    public function absent(): static
    {
        return $this->state(fn (array $attributes) => [
            'kehadiran' => 'alfa',
            'check_in_at' => null,
            'check_out_at' => null,
            'keterlambatan_menit' => 0,
        ]);
    }

    /**
     * State for permission (izin).
     */
    public function izin(): static
    {
        return $this->state(fn (array $attributes) => [
            'kehadiran' => 'izin',
            'check_in_at' => null,
            'check_out_at' => null,
            'catatan' => $this->faker->sentence(),
        ]);
    }

    /**
     * State for sick (sakit).
     */
    public function sakit(): static
    {
        return $this->state(fn (array $attributes) => [
            'kehadiran' => 'sakit',
            'check_in_at' => null,
            'check_out_at' => null,
            'catatan' => $this->faker->sentence(),
        ]);
    }

    /**
     * State for pending approval.
     */
    public function pendingApproval(): static
    {
        return $this->state(fn (array $attributes) => [
            'approval_status' => 'pending',
        ]);
    }

    /**
     * State for corrected record.
     */
    public function corrected(): static
    {
        return $this->state(fn (array $attributes) => [
            'is_corrected' => true,
            'corrected_at' => now(),
            'original_values' => ['kehadiran' => 'alfa'],
        ]);
    }

    /**
     * State for specific event.
     */
    public function forEvent(int $eventId): static
    {
        return $this->state(fn (array $attributes) => [
            'event_id' => $eventId,
        ]);
    }

    /**
     * State for specific pegawai.
     */
    public function forPegawai(int $pegawaiId): static
    {
        return $this->state(fn (array $attributes) => [
            'pegawai_id' => $pegawaiId,
        ]);
    }
}
