<?php

namespace Database\Factories;

use App\Models\UnitKerja;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<UnitKerja>
 */
class UnitKerjaFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $unitKerjaList = [
            'Ketua dan Wakil Ketua',
            'Panitera',
            'Kesekretariatan',
            'Sub Bagian Umum dan Keuangan',
            'Sub Bagian Kepegawaian',
            'Sub Bagian Perencanaan',
            'Meja Hakim I',
            'Meja Hakim II',
            'Meja Hakim III',
        ];

        $jenisUnit = ['pimpinan', 'bagian', 'sub_bagian', 'ruangan'];

        return [
            'kode' => strtoupper($this->faker->bothify('???##')),
            'nama_unit_kerja' => $this->faker->randomElement($unitKerjaList),
            'nama_unit_kerja_en' => $this->faker->optional()->company(),
            'deskripsi' => $this->faker->optional()->paragraph(),
            'parent_id' => null,
            'level' => $this->faker->numberBetween(1, 5),
            'jenis_unit' => $this->faker->randomElement($jenisUnit),
            'alamat' => $this->faker->optional()->address(),
            'telepon' => $this->faker->optional()->phoneNumber(),
            'email' => $this->faker->optional()->safeEmail(),
            'website' => $this->faker->optional()->url(),
            'provinsi' => 'Kalimantan Timur',
            'kota_kabupaten' => 'Penajam Paser Utara',
            'kecamatan' => $this->faker->optional()->city(),
            'kelurahan' => $this->faker->optional()->streetName(),
            'kode_pos' => $this->faker->optional()->postcode(),
            'latitude' => $this->faker->optional()->latitude(-0.5, 0.5),
            'longitude' => $this->faker->optional()->longitude(116.8, 117.2),
            'radius_presensi_meter' => 100,
            'is_active' => true,
            'sort_order' => 0,
            'metadata' => null,
        ];
    }

    /**
     * Create a child unit under a parent.
     */
    public function childOf(int $parentId): static
    {
        return $this->state(fn (array $attributes) => [
            'parent_id' => $parentId,
        ]);
    }

    /**
     * Court specific departments.
     */
    public function courtDepartments(): static
    {
        static $deptIndex = 0;
        $departments = [
            ['nama' => 'Ketua dan Wakil Ketua', 'jenis' => 'pimpinan', 'level' => 1],
            ['nama' => 'Panitera', 'jenis' => 'bagian', 'level' => 2],
            ['nama' => 'Kesekretariatan', 'jenis' => 'bagian', 'level' => 2],
            ['nama' => 'Sub Bagian Umum dan Keuangan', 'jenis' => 'sub_bagian', 'level' => 3],
            ['nama' => 'Sub Bagian Kepegawaian', 'jenis' => 'sub_bagian', 'level' => 3],
            ['nama' => 'Sub Bagian Perencanaan', 'jenis' => 'sub_bagian', 'level' => 3],
            ['nama' => 'Meja Hakim I', 'jenis' => 'ruangan', 'level' => 4],
            ['nama' => 'Meja Hakim II', 'jenis' => 'ruangan', 'level' => 4],
            ['nama' => 'Meja Hakim III', 'jenis' => 'ruangan', 'level' => 4],
        ];

        return $this->state(function (array $attributes) use (&$deptIndex, $departments) {
            $dept = $departments[$deptIndex % count($departments)];
            $deptIndex++;

            return [
                'nama_unit_kerja' => $dept['nama'],
                'jenis_unit' => $dept['jenis'],
                'level' => $dept['level'],
                'kode' => strtoupper(substr(str_replace(' ', '', $dept['nama']), 0, 5)),
            ];
        });
    }
}
