<?php

namespace Database\Seeders;

use App\Models\UnitKerja;
use Illuminate\Database\Seeder;

class UnitKerjaSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $units = [
            [
                'kode' => 'KWK',
                'nama_unit_kerja' => 'Ketua dan Wakil Ketua',
                'deskripsi' => 'Pimpinan Pengadilan Agama',
                'jenis_unit' => 'pimpinan',
                'level' => 1,
            ],
            [
                'kode' => 'PNTR',
                'nama_unit_kerja' => 'Panitera',
                'deskripsi' => 'Bagian Panitera',
                'jenis_unit' => 'bagian',
                'level' => 2,
            ],
            [
                'kode' => 'SEK',
                'nama_unit_kerja' => 'Kesekretariatan',
                'deskripsi' => 'Bagian Kesekretariatan',
                'jenis_unit' => 'bagian',
                'level' => 2,
            ],
            [
                'kode' => 'SBUK',
                'nama_unit_kerja' => 'Sub Bagian Umum dan Keuangan',
                'deskripsi' => 'Urusan umum dan keuangan',
                'jenis_unit' => 'sub_bagian',
                'level' => 3,
            ],
            [
                'kode' => 'SBKP',
                'nama_unit_kerja' => 'Sub Bagian Kepegawaian',
                'deskripsi' => 'Urusan kepegawaian',
                'jenis_unit' => 'sub_bagian',
                'level' => 3,
            ],
            [
                'kode' => 'SBPR',
                'nama_unit_kerja' => 'Sub Bagian Perencanaan',
                'deskripsi' => 'Urusan perencanaan',
                'jenis_unit' => 'sub_bagian',
                'level' => 3,
            ],
            [
                'kode' => 'MH1',
                'nama_unit_kerja' => 'Meja Hakim I',
                'deskripsi' => 'Ruangan kerja Hakim I',
                'jenis_unit' => 'ruangan',
                'level' => 4,
            ],
            [
                'kode' => 'MH2',
                'nama_unit_kerja' => 'Meja Hakim II',
                'deskripsi' => 'Ruangan kerja Hakim II',
                'jenis_unit' => 'ruangan',
                'level' => 4,
            ],
            [
                'kode' => 'MH3',
                'nama_unit_kerja' => 'Meja Hakim III',
                'deskripsi' => 'Ruangan kerja Hakim III',
                'jenis_unit' => 'ruangan',
                'level' => 4,
            ],
        ];

        foreach ($units as $unit) {
            UnitKerja::create($unit);
        }
    }
}
