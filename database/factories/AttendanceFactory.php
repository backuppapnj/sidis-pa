<?php

namespace Database\Factories;

use App\Models\Attendance;
use App\Models\Pegawai;
use App\Models\User;
use App\Models\UnitKerja;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Attendance>
 */
class AttendanceFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $checkInTime = $this->faker->time('H:i:s', '07:00:00', '09:30:00');
        $checkOutTime = $this->faker->optional(0.8)->time('H:i:s', '15:00:00', '18:00:00');

        // Determine status based on check-in time
        $checkInHour = (int) substr($checkInTime, 0, 2);
        $checkInMinute = (int) substr($checkInTime, 3, 2);

        if ($checkInHour < 8 || ($checkInHour === 8 && $checkInMinute === 0)) {
            $statusKehadiran = 'hadir';
        } elseif ($checkInHour === 8 && $checkInMinute <= 30) {
            $statusKehadiran = 'terlambat';
        } else {
            $statusKehadiran = 'sangat_terlambat';
        }

        return [
            'pegawai_id' => Pegawai::factory(),
            'user_id' => User::factory(),
            'unit_kerja_id' => UnitKerja::factory(),
            'tanggal' => $this->faker->dateTimeBetween('-30 days', 'now')->format('Y-m-d'),
            'check_in_time' => $checkInTime,
            'check_out_time' => $checkOutTime,
            'work_duration_minutes' => $checkOutTime ? $this->calculateDuration($checkInTime, $checkOutTime) : null,
            'status_kehadiran' => $statusKehadiran,
            'check_in_method' => $this->faker->randomElement(['qr_code', 'manual', 'mobile']),
            'check_in_device_id' => $this->faker->optional()->uuid(),
            'check_in_device_type' => $this->faker->randomElement(['mobile', 'desktop', 'tablet']),
            'check_in_ip_address' => $this->faker->ipv4(),
            'check_in_latitude' => $this->faker->optional()->latitude(-0.5, 0.5),
            'check_in_longitude' => $this->faker->optional()->longitude(116.8, 117.2),
            'check_in_accuracy' => $this->faker->optional()->randomFloat(2, 5, 50),
            'check_in_is_offsite' => false,
            'check_in_offsite_reason' => null,
            'check_out_method' => $checkOutTime ? $this->faker->randomElement(['qr_code', 'manual', 'mobile']) : null,
            'check_out_device_id' => $checkOutTime ? $this->faker->optional()->uuid() : null,
            'check_out_device_type' => $checkOutTime ? $this->faker->randomElement(['mobile', 'desktop', 'tablet']) : null,
            'check_out_ip_address' => $checkOutTime ? $this->faker->ipv4() : null,
            'check_out_latitude' => $checkOutTime ? $this->faker->optional()->latitude(-0.5, 0.5) : null,
            'check_out_longitude' => $checkOutTime ? $this->faker->optional()->longitude(116.8, 117.2) : null,
            'check_out_accuracy' => $checkOutTime ? $this->faker->optional()->randomFloat(2, 5, 50) : null,
            'check_out_is_offsite' => false,
            'check_out_offsite_reason' => null,
            'overtime_minutes' => 0,
            'overtime_reason' => null,
            'overtime_approved' => false,
            'overtime_approved_by' => null,
            'overtime_approved_at' => null,
            'is_corrected' => false,
            'corrected_by' => null,
            'corrected_at' => null,
            'correction_reason' => null,
            'original_values' => null,
            'catatan' => $this->faker->optional(0.1)->sentence(),
            'created_by' => 'system',
            'updated_by' => 'system',
        ];
    }

    /**
     * Calculate work duration in minutes.
     */
    private function calculateDuration(string $checkIn, string $checkOut): int
    {
        $checkInParts = explode(':', $checkIn);
        $checkOutParts = explode(':', $checkOut);

        $checkInMinutes = ((int) $checkInParts[0] * 60) + (int) $checkInParts[1];
        $checkOutMinutes = ((int) $checkOutParts[0] * 60) + (int) $checkOutParts[1];

        return max(0, $checkOutMinutes - $checkInMinutes);
    }

    /**
     * State for on-time attendance.
     */
    public function onTime(): static
    {
        return $this->state(fn (array $attributes) => [
            'check_in_time' => '07:45:00',
            'check_out_time' => '16:30:00',
            'work_duration_minutes' => 510,
            'status_kehadiran' => 'hadir',
        ]);
    }

    /**
     * State for late arrival.
     */
    public function late(): static
    {
        return $this->state(fn (array $attributes) => [
            'check_in_time' => '08:15:00',
            'status_kehadiran' => 'terlambat',
        ]);
    }

    /**
     * State for very late arrival.
     */
    public function veryLate(): static
    {
        return $this->state(fn (array $attributes) => [
            'check_in_time' => '09:30:00',
            'status_kehadiran' => 'sangat_terlambat',
        ]);
    }

    /**
     * State for early leave.
     */
    public function earlyLeave(): static
    {
        return $this->state(fn (array $attributes) => [
            'check_in_time' => '07:45:00',
            'check_out_time' => '15:00:00',
            'work_duration_minutes' => 435,
            'status_kehadiran' => 'pulang_cepat',
        ]);
    }

    /**
     * State for offsite check-in.
     */
    public function offsite(): static
    {
        return $this->state(fn (array $attributes) => [
            'check_in_is_offsite' => true,
            'check_in_offsite_reason' => $this->faker->sentence(),
            'check_in_latitude' => $this->faker->latitude(),
            'check_in_longitude' => $this->faker->longitude(),
        ]);
    }

    /**
     * State for overtime.
     */
    public function overtime(): static
    {
        return $this->state(fn (array $attributes) => [
            'check_in_time' => '08:00:00',
            'check_out_time' => '18:00:00',
            'work_duration_minutes' => 600,
            'overtime_minutes' => 120,
            'overtime_reason' => 'Menyelesaikan tugas mendesak',
        ]);
    }

    /**
     * State for today's attendance.
     */
    public function today(): static
    {
        return $this->state(fn (array $attributes) => [
            'tanggal' => now()->format('Y-m-d'),
        ]);
    }

    /**
     * State for specific status.
     */
    public function status(string $status): static
    {
        return $this->state(fn (array $attributes) => [
            'status_kehadiran' => $status,
            'check_in_time' => null,
            'check_out_time' => null,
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

    /**
     * State for no check-out.
     */
    public function noCheckout(): static
    {
        return $this->state(fn (array $attributes) => [
            'check_out_time' => null,
            'check_out_method' => null,
            'work_duration_minutes' => null,
        ]);
    }
}
