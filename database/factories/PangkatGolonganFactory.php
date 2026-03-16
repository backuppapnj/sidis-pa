<?php

namespace Database\Factories;

use App\Models\PangkatGolongan;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<PangkatGolongan>
 */
class PangkatGolonganFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        // Define all PNS pangkat and golongan combinations
        static $pangkatList = [
            ['pangkat' => 'Juru Muda', 'golongan' => 'I/a', 'ruang' => 'a'],
            ['pangkat' => 'Juru Muda Tk. I', 'golongan' => 'I/b', 'ruang' => 'b'],
            ['pangkat' => 'Juru', 'golongan' => 'I/c', 'ruang' => 'c'],
            ['pangkat' => 'Juru Tk. I', 'golongan' => 'I/d', 'ruang' => 'd'],
            ['pangkat' => 'Pengatur Muda', 'golongan' => 'II/a', 'ruang' => 'a'],
            ['pangkat' => 'Pengatur Muda Tk. I', 'golongan' => 'II/b', 'ruang' => 'b'],
            ['pangkat' => 'Pengatur', 'golongan' => 'II/c', 'ruang' => 'c'],
            ['pangkat' => 'Pengatur Tk. I', 'golongan' => 'II/d', 'ruang' => 'd'],
            ['pangkat' => 'Penata Muda', 'golongan' => 'III/a', 'ruang' => 'a'],
            ['pangkat' => 'Penata Muda Tk. I', 'golongan' => 'III/b', 'ruang' => 'b'],
            ['pangkat' => 'Penata', 'golongan' => 'III/c', 'ruang' => 'c'],
            ['pangkat' => 'Penata Tk. I', 'golongan' => 'III/d', 'ruang' => 'd'],
            ['pangkat' => 'Pembina', 'golongan' => 'IV/a', 'ruang' => 'a'],
            ['pangkat' => 'Pembina Tk. I', 'golongan' => 'IV/b', 'ruang' => 'b'],
            ['pangkat' => 'Pembina Utama Muda', 'golongan' => 'IV/c', 'ruang' => 'c'],
            ['pangkat' => 'Pembina Utama Madya', 'golongan' => 'IV/d', 'ruang' => 'd'],
            ['pangkat' => 'Pembina Utama', 'golongan' => 'IV/e', 'ruang' => 'e'],
        ];

        static $index = 0;
        $pangkatData = $pangkatList[$index % count($pangkatList)];
        $index++;

        return [
            'kode' => str_replace('/', '', $pangkatData['golongan']),
            'nama_pangkat' => $pangkatData['pangkat'],
            'golongan' => $pangkatData['golongan'],
            'ruang' => $pangkatData['ruang'],
            'level' => $index,
            'gaji_pokok_min' => $this->faker->randomFloat(2, 1500000, 5000000),
            'gaji_pokok_max' => $this->faker->randomFloat(2, 5000000, 15000000),
            'syarat_kenaikan' => $this->faker->optional()->sentence(),
            'masa_kerja_min_tahun' => $this->faker->numberBetween(2, 4),
            'is_active' => true,
            'sort_order' => $index - 1,
            'metadata' => null,
        ];
    }

    /**
     * Create with specific pangkat.
     */
    public function withPangkat(string $pangkat, string $golongan): static
    {
        return $this->state(fn (array $attributes) => [
            'kode' => str_replace('/', '', $golongan),
            'nama_pangkat' => $pangkat,
            'golongan' => $golongan,
            'ruang' => substr($golongan, -1),
        ]);
    }
}
