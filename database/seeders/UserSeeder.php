<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class UserSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Create admin user
        $admin = User::create([
            'name' => 'Administrator',
            'email' => 'admin@sikadis.local',
            'password' => Hash::make('Admin123!'),
            'email_verified_at' => now(),
        ]);

        // Create test users for each role
        $testUsers = [
            [
                'name' => 'Kepala Pengadilan',
                'email' => 'kepala@sikadis.local',
                'role' => 'kepala',
            ],
            [
                'name' => 'Operator Data',
                'email' => 'operator@sikadis.local',
                'role' => 'operator',
            ],
            [
                'name' => 'Pegawai Test',
                'email' => 'pegawai@sikadis.local',
                'role' => 'pegawai',
            ],
        ];

        foreach ($testUsers as $userData) {
            User::create([
                'name' => $userData['name'],
                'email' => $userData['email'],
                'password' => Hash::make('Password123!'),
                'email_verified_at' => now(),
            ]);
        }

        // Create additional random users
        User::factory(10)->create();
    }
}
