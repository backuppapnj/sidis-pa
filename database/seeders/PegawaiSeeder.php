<?php

namespace Database\Seeders;

use App\Models\Pegawai;
use App\Models\Jabatan;
use App\Models\UnitKerja;
use App\Models\PangkatGolongan;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class PegawaiSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Get reference data
        $jabatans = Jabatan::all();
        $unitKerjas = UnitKerja::all();
        $pangkatGolongans = PangkatGolongan::all();
        $users = User::all();

        // Create pegawai for existing users and link them
        foreach ($users as $user) {
            if ($jabatans->isEmpty() || $unitKerjas->isEmpty() || $pangkatGolongans->isEmpty()) {
                continue;
            }

            $pegawai = Pegawai::factory()->create([
                'nama_lengkap' => $user->name,
                'email' => $user->email,
                'jabatan_id' => $jabatans->random()->id,
                'unit_kerja_id' => $unitKerjas->random()->id,
                'pangkat_golongan_id' => $pangkatGolongans->random()->id,
            ]);

            // Update user to link with pegawai
            $user->update(['pegawai_id' => $pegawai->id]);
        }

        // Create additional pegawai without users
        if ($jabatans->isNotEmpty() && $unitKerjas->isNotEmpty() && $pangkatGolongans->isNotEmpty()) {
            Pegawai::factory(20)->create([
                'jabatan_id' => $jabatans->random()->id,
                'unit_kerja_id' => $unitKerjas->random()->id,
                'pangkat_golongan_id' => $pangkatGolongans->random()->id,
            ]);
        }
    }
}
