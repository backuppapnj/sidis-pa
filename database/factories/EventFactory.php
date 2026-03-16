<?php

namespace Database\Factories;

use App\Models\Event;
use App\Models\UnitKerja;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Event>
 */
class EventFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $eventTypes = [
            'apel_senin' => ['name' => 'Apel Senin Pagi', 'duration' => 60],
            'apel_jumat' => ['name' => 'Apel Jumat Sore', 'duration' => 60],
            'briefing' => ['name' => 'Briefing Harian', 'duration' => 30],
            'rapat' => ['name' => 'Rapat', 'duration' => 120],
            'dinas_luar' => ['name' => 'Dinas Luar', 'duration' => 480],
            'pelatihan' => ['name' => 'Pelatihan', 'duration' => 360],
            'workshop' => ['name' => 'Workshop', 'duration' => 240],
            'seminar' => ['name' => 'Seminar', 'duration' => 180],
            'lainnya' => ['name' => 'Kegiatan Lainnya', 'duration' => 60],
        ];

        $type = $this->faker->randomElement(array_keys($eventTypes));
        $typeInfo = $eventTypes[$type];

        $startDate = $this->faker->dateTimeBetween('+1 day', '+30 days');
        $startTime = '07:30:00';

        return [
            'kode_event' => 'EVT-' . strtoupper(Str::random(8)),
            'nama_event' => $typeInfo['name'] . ' - ' . $this->faker->optional()->word(),
            'deskripsi' => $this->faker->optional(0.7)->paragraph(),
            'tipe_event' => $type,
            'kategori' => $this->faker->optional()->word(),
            'unit_kerja_id' => UnitKerja::factory(),
            'lokasi' => $this->faker->optional(0.6)->city(),
            'alamat_lengkap' => $this->faker->optional()->address(),
            'latitude' => $this->faker->optional()->latitude(-0.5, 0.5),
            'longitude' => $this->faker->optional()->longitude(116.8, 117.2),
            'radius_presensi_meter' => 100,
            'tanggal_mulai' => $startDate,
            'tanggal_selesai' => null,
            'waktu_mulai' => $startTime,
            'waktu_selesai' => date('H:i:s', strtotime($startTime) + ($typeInfo['duration'] * 60)),
            'durasi_menit' => $typeInfo['duration'],
            'qr_code_enabled' => true,
            'qr_code_token' => Str::random(32),
            'qr_code_expires_at' => $this->faker->optional()->dateTimeBetween('now', '+2 hours'),
            'qr_code_refresh_interval' => 30,
            'qr_code_type' => 'rotating',
            'check_in_window_before' => 30,
            'check_in_window_after' => 30,
            'check_out_window_before' => 30,
            'check_out_window_after' => 60,
            'mandatory_check_out' => false,
            'allow_remote_attendance' => false,
            'require_approval' => false,
            'participant_type' => 'all',
            'expected_participants' => $this->faker->optional()->numberBetween(10, 100),
            'min_participants' => null,
            'created_by' => User::factory(),
            'updated_by' => null,
            'penyelenggara' => $this->faker->optional()->company(),
            'kontak_penyelenggara' => $this->faker->optional()->phoneNumber(),
            'status' => $this->faker->randomElement(['draft', 'published', 'completed']),
            'cancellation_reason' => null,
            'published_at' => null,
            'started_at' => null,
            'completed_at' => null,
            'catatan' => null,
            'attachments' => null,
            'custom_fields' => null,
            'metadata' => null,
        ];
    }

    /**
     * State for Apel Senin event.
     */
    public function apelSenin(): static
    {
        return $this->state(function (array $attributes) {
            $nextMonday = now()->next(now()::MONDAY);

            return [
                'kode_event' => 'APEL-SENIN-' . $nextMonday->format('Ymd'),
                'nama_event' => 'Apel Senin Pagi',
                'tipe_event' => 'apel_senin',
                'tanggal_mulai' => $nextMonday,
                'waktu_mulai' => '07:30:00',
                'waktu_selesai' => '08:30:00',
                'durasi_menit' => 60,
            ];
        });
    }

    /**
     * State for Apel Jumat event.
     */
    public function apelJumat(): static
    {
        return $this->state(function (array $attributes) {
            $nextFriday = now()->next(now()::FRIDAY);

            return [
                'kode_event' => 'APEL-JUMAT-' . $nextFriday->format('Ymd'),
                'nama_event' => 'Apel Jumat Sore',
                'tipe_event' => 'apel_jumat',
                'tanggal_mulai' => $nextFriday,
                'waktu_mulai' => '15:30:00',
                'waktu_selesai' => '16:30:00',
                'durasi_menit' => 60,
            ];
        });
    }

    /**
     * State for published event.
     */
    public function published(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => 'published',
            'published_at' => now(),
        ]);
    }

    /**
     * State for draft event.
     */
    public function draft(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => 'draft',
        ]);
    }

    /**
     * State for ongoing event.
     */
    public function ongoing(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => 'ongoing',
            'started_at' => now(),
        ]);
    }

    /**
     * State for completed event.
     */
    public function completed(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => 'completed',
            'completed_at' => now(),
        ]);
    }

    /**
     * State for cancelled event.
     */
    public function cancelled(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => 'cancelled',
            'cancellation_reason' => $this->faker->sentence(),
        ]);
    }
}
