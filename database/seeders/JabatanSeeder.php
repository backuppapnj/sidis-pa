<?php

namespace Database\Seeders;

use App\Models\Jabatan;
use Illuminate\Database\Seeder;

class JabatanSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $jabatans = [
            [
                'kode' => 'KPA',
                'nama_jabatan' => 'Ketua Pengadilan',
                'level' => 1,
                'deskripsi' => 'Kepala Pengadilan Agama Penajam',
                'is_eselon' => true,
                'eselon_level' => 2,
            ],
            [
                'kode' => 'WKPA',
                'nama_jabatan' => 'Wakil Ketua Pengadilan',
                'level' => 2,
                'deskripsi' => 'Wakil Kepala Pengadilan',
                'is_eselon' => true,
                'eselon_level' => 2,
            ],
            [
                'kode' => 'HKM_TINGGI',
                'nama_jabatan' => 'Hakim Tinggi',
                'level' => 3,
                'deskripsi' => 'Hakim dengan pangkat tinggi',
            ],
            [
                'kode' => 'HKM',
                'nama_jabatan' => 'Hakim',
                'level' => 4,
                'deskripsi' => 'Hakim Pengadilan Agama',
            ],
            [
                'kode' => 'PNTR',
                'nama_jabatan' => 'Panitera',
                'level' => 5,
                'deskripsi' => 'Kepala Panitera',
                'is_eselon' => true,
                'eselon_level' => 3,
            ],
            [
                'kode' => 'PNTR_MUDA',
                'nama_jabatan' => 'Panitera Muda',
                'level' => 6,
                'deskripsi' => 'Panitera junior',
            ],
            [
                'kode' => 'SEK',
                'nama_jabatan' => 'Sekretaris',
                'level' => 5,
                'deskripsi' => 'Kepala Sekretariat',
                'is_eselon' => true,
                'eselon_level' => 3,
            ],
            [
                'kode' => 'KSB',
                'nama_jabatan' => 'Kepala Sub Bagian',
                'level' => 6,
                'deskripsi' => 'Kepala Sub Bagian',
                'is_eselon' => true,
                'eselon_level' => 4,
            ],
            [
                'kode' => 'STAF',
                'nama_jabatan' => 'Staf',
                'level' => 10,
                'deskripsi' => 'Staf Pengadilan',
            ],
        ];

        foreach ($jabatans as $jabatan) {
            Jabatan::create($jabatan);
        }
    }
}
