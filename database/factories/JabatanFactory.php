<?php

namespace Database\Factories;

use App\Models\Jabatan;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Jabatan>
 */
class JabatanFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $jabatanList = [
            'Ketua',
            'Wakil Ketua',
            'Hakim',
            'Panitera',
            'Sekretaris',
            'Kasir',
            'Arsiparis',
            'Kepala Sub Bagian',
            'Staf',
        ];

        return [
            'kode' => strtoupper($this->faker->bothify('JBT##')),
            'nama_jabatan' => $this->faker->randomElement($jabatanList),
            'nama_jabatan_en' => $this->faker->optional()->jobTitle(),
            'deskripsi' => $this->faker->optional()->sentence(),
            'parent_id' => null,
            'level' => $this->faker->numberBetween(1, 10),
            'tunjangan_jabatan' => $this->faker->randomFloat(2, 0, 5000000),
            'is_eselon' => $this->faker->boolean(30),
            'eselon_level' => $this->faker->optional()->numberBetween(1, 4),
            'is_active' => true,
            'sort_order' => 0,
            'metadata' => null,
        ];
    }

    /**
     * Create unique jabatan names for court positions.
     */
    public function courtPositions(): static
    {
        static $positionIndex = 0;
        $positions = [
            ['nama' => 'Ketua Pengadilan', 'level' => 1],
            ['nama' => 'Wakil Ketua Pengadilan', 'level' => 2],
            ['nama' => 'Hakim Tinggi', 'level' => 3],
            ['nama' => 'Hakim', 'level' => 4],
            ['nama' => 'Panitera', 'level' => 5],
            ['nama' => 'Panitera Muda', 'level' => 6],
            ['nama' => 'Sekretaris', 'level' => 7],
            ['nama' => 'Kepala Sub Bagian', 'level' => 8],
            ['nama' => 'Staf', 'level' => 9],
        ];

        return $this->state(function (array $attributes) use (&$positionIndex, $positions) {
            $position = $positions[$positionIndex % count($positions)];
            $positionIndex++;

            return [
                'kode' => strtoupper(substr(str_replace(' ', '', $position['nama']), 0, 5)) . $positionIndex,
                'nama_jabatan' => $position['nama'],
                'level' => $position['level'],
            ];
        });
    }
}
