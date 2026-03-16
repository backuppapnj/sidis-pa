<?php

namespace Database\Seeders;

use App\Models\PangkatGolongan;
use Illuminate\Database\Seeder;

class PangkatGolonganSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $pangkatGolongan = [
            // Golongan I
            ['kode' => 'I/a', 'nama_pangkat' => 'Juru Muda', 'golongan' => 'I', 'ruang' => 'a', 'level' => 1],
            ['kode' => 'I/b', 'nama_pangkat' => 'Juru Muda Tk. I', 'golongan' => 'I', 'ruang' => 'b', 'level' => 2],
            ['kode' => 'I/c', 'nama_pangkat' => 'Juru', 'golongan' => 'I', 'ruang' => 'c', 'level' => 3],
            ['kode' => 'I/d', 'nama_pangkat' => 'Juru Tk. I', 'golongan' => 'I', 'ruang' => 'd', 'level' => 4],
            // Golongan II
            ['kode' => 'II/a', 'nama_pangkat' => 'Pengatur Muda', 'golongan' => 'II', 'ruang' => 'a', 'level' => 5],
            ['kode' => 'II/b', 'nama_pangkat' => 'Pengatur Muda Tk. I', 'golongan' => 'II', 'ruang' => 'b', 'level' => 6],
            ['kode' => 'II/c', 'nama_pangkat' => 'Pengatur', 'golongan' => 'II', 'ruang' => 'c', 'level' => 7],
            ['kode' => 'II/d', 'nama_pangkat' => 'Pengatur Tk. I', 'golongan' => 'II', 'ruang' => 'd', 'level' => 8],
            // Golongan III
            ['kode' => 'III/a', 'nama_pangkat' => 'Penata Muda', 'golongan' => 'III', 'ruang' => 'a', 'level' => 9],
            ['kode' => 'III/b', 'nama_pangkat' => 'Penata Muda Tk. I', 'golongan' => 'III', 'ruang' => 'b', 'level' => 10],
            ['kode' => 'III/c', 'nama_pangkat' => 'Penata', 'golongan' => 'III', 'ruang' => 'c', 'level' => 11],
            ['kode' => 'III/d', 'nama_pangkat' => 'Penata Tk. I', 'golongan' => 'III', 'ruang' => 'd', 'level' => 12],
            // Golongan IV
            ['kode' => 'IV/a', 'nama_pangkat' => 'Pembina', 'golongan' => 'IV', 'ruang' => 'a', 'level' => 13],
            ['kode' => 'IV/b', 'nama_pangkat' => 'Pembina Tk. I', 'golongan' => 'IV', 'ruang' => 'b', 'level' => 14],
            ['kode' => 'IV/c', 'nama_pangkat' => 'Pembina Utama Muda', 'golongan' => 'IV', 'ruang' => 'c', 'level' => 15],
            ['kode' => 'IV/d', 'nama_pangkat' => 'Pembina Utama Madya', 'golongan' => 'IV', 'ruang' => 'd', 'level' => 16],
            ['kode' => 'IV/e', 'nama_pangkat' => 'Pembina Utama', 'golongan' => 'IV', 'ruang' => 'e', 'level' => 17],
        ];

        foreach ($pangkatGolongan as $pg) {
            PangkatGolongan::create($pg);
        }
    }
}
