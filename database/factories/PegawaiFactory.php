<?php

namespace Database\Factories;

use App\Models\Pegawai;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * @extends Factory<Pegawai>
 */
class PegawaiFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $gelarDepan = $this->faker->optional(0.3)->randomElement(['Dr.', 'Prof.', 'Drs.']);
        $gelarBelakang = $this->faker->optional(0.4)->randomElement(['S.H.', 'S.E.', 'M.M.', 'S.Kom.', 'M.Kom.']);

        return [
            'nip' => $this->generateNip(),
            'nama_lengkap' => $this->faker->name(),
            'gelar_depan' => $gelarDepan,
            'gelar_belakang' => $gelarBelakang,
            'jabatan_id' => 1, // Will be overridden
            'pangkat_golongan_id' => 1, // Will be overridden
            'unit_kerja_id' => 1, // Will be overridden
            'email' => $this->faker->unique()->safeEmail(),
            'no_hp' => $this->generatePhoneNumber(),
            'status_pegawai' => 'PNS',
            'tmt_cpns' => $this->faker->dateTimeBetween('-30 years', '-10 years'),
            'tmt_pns' => $this->faker->dateTimeBetween('-25 years', '-5 years'),
            'alamat' => $this->faker->address(),
            'created_at' => now(),
            'updated_at' => now(),
        ];
    }

    /**
     * Generate a valid NIP (Nomor Induk Pegawai).
     * Format: 18 digits (YYYYMMDDNNNNNNNNN)
     */
    protected function generateNip(): string
    {
        $year = $this->faker->numberBetween(1990, 2023);
        $month = str_pad($this->faker->numberBetween(1, 12), 2, '0', STR_PAD_LEFT);
        $day = str_pad($this->faker->numberBetween(1, 28), 2, '0', STR_PAD_LEFT);
        $serial = str_pad($this->faker->numberBetween(1, 9999999), 7, '0', STR_PAD_LEFT);

        return $year . $month . $day . $serial;
    }

    /**
     * Generate a valid Indonesian phone number.
     */
    protected function generatePhoneNumber(): string
    {
        $prefixes = ['0812', '0813', '0821', '0822', '0852', '0853', '0814', '0815', '0816'];
        $prefix = $this->faker->randomElement($prefixes);
        $number = $this->faker->numerify(str_repeat('#', $this->faker->numberBetween(6, 9)));

        return $prefix . $number;
    }

    /**
     * State for non-active pegawai.
     */
    public function nonActive(): static
    {
        return $this->state(fn (array $attributes) => [
            'status_pegawai' => 'PTT',
        ]);
    }

    /**
     * State for a specific jabatan.
     */
    public function withJabatan(int $jabatanId): static
    {
        return $this->state(fn (array $attributes) => [
            'jabatan_id' => $jabatanId,
        ]);
    }

    /**
     * State for a specific unit kerja.
     */
    public function withUnitKerja(int $unitKerjaId): static
    {
        return $this->state(fn (array $attributes) => [
            'unit_kerja_id' => $unitKerjaId,
        ]);
    }
}
