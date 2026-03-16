<?php

namespace Tests\Feature\Controllers;

use App\Models\User;
use App\Models\Pegawai;
use App\Models\UnitKerja;
use App\Models\Jabatan;
use App\Models\PangkatGolongan;
use App\Models\Attendance;
use App\Services\AttendanceService;
use App\Services\QRCodeService;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    // Create master data
    $this->unitKerja = UnitKerja::factory()->create([
        'latitude' => -0.1,
        'longitude' => 117.0,
        'radius_presensi_meter' => 100,
    ]);
    $this->jabatan = Jabatan::factory()->create();
    $this->pangkatGolongan = PangkatGolongan::factory()->create();

    // Create pegawai
    $this->pegawai = Pegawai::factory()->create([
        'jabatan_id' => $this->jabatan->id,
        'pangkat_golongan_id' => $this->pangkatGolongan->id,
        'unit_kerja_id' => $this->unitKerja->id,
    ]);

    // Create user linked to pegawai
    $this->user = User::factory()->create([
        'pegawai_id' => $this->pegawai->id,
    ]);
});

describe('AttendanceController API', function () {

    describe('checkIn', function () {

        it('can check in with valid QR data', function () {
            $qrService = app(QRCodeService::class);
            $qrData = $qrService->generateAttendanceQRData(
                $this->unitKerja->id,
                today()->format('Y-m-d')
            );

            $response = $this->actingAs($this->user)
                ->postJson('/api/attendance/check-in', [
                    'qr_data' => $qrData,
                    'latitude' => -0.1,
                    'longitude' => 117.0,
                    'method' => 'qr_code',
                ]);

            $response->assertStatus(200)
                ->assertJson([
                    'success' => true,
                    'message' => 'Check-in berhasil',
                ]);

            $this->assertDatabaseHas('attendance', [
                'pegawai_id' => $this->pegawai->id,
                'tanggal' => today(),
            ]);
        });

        it('rejects duplicate check-in', function () {
            // First check-in
            Attendance::factory()->create([
                'pegawai_id' => $this->pegawai->id,
                'user_id' => $this->user->id,
                'unit_kerja_id' => $this->unitKerja->id,
                'tanggal' => today(),
            ]);

            $qrService = app(QRCodeService::class);
            $qrData = $qrService->generateAttendanceQRData(
                $this->unitKerja->id,
                today()->format('Y-m-d')
            );

            $response = $this->actingAs($this->user)
                ->postJson('/api/attendance/check-in', [
                    'qr_data' => $qrData,
                    'latitude' => -0.1,
                    'longitude' => 117.0,
                    'method' => 'qr_code',
                ]);

            $response->assertStatus(400)
                ->assertJson([
                    'success' => false,
                ]);
        });

        it('rejects invalid QR data', function () {
            $response = $this->actingAs($this->user)
                ->postJson('/api/attendance/check-in', [
                    'qr_data' => [
                        'unit_kerja_id' => $this->unitKerja->id,
                        'tanggal' => today()->format('Y-m-d'),
                        'token' => 'invalid-token',
                        'checksum' => 'invalid-checksum',
                    ],
                    'latitude' => -0.1,
                    'longitude' => 117.0,
                    'method' => 'qr_code',
                ]);

            $response->assertStatus(400)
                ->assertJson([
                    'success' => false,
                ]);
        });

        it('rejects check-in for wrong unit kerja', function () {
            $otherUnitKerja = UnitKerja::factory()->create();

            $qrService = app(QRCodeService::class);
            $qrData = $qrService->generateAttendanceQRData(
                $otherUnitKerja->id,
                today()->format('Y-m-d')
            );

            $response = $this->actingAs($this->user)
                ->postJson('/api/attendance/check-in', [
                    'qr_data' => $qrData,
                    'latitude' => -0.1,
                    'longitude' => 117.0,
                    'method' => 'qr_code',
                ]);

            $response->assertStatus(400)
                ->assertJson([
                    'success' => false,
                ]);
        });
    });

    describe('checkOut', function () {

        it('can check out after check-in', function () {
            // Create check-in first
            Attendance::factory()->create([
                'pegawai_id' => $this->pegawai->id,
                'user_id' => $this->user->id,
                'unit_kerja_id' => $this->unitKerja->id,
                'tanggal' => today(),
                'check_in_time' => '07:45:00',
                'check_out_time' => null,
            ]);

            $response = $this->actingAs($this->user)
                ->postJson('/api/attendance/check-out', [
                    'latitude' => -0.1,
                    'longitude' => 117.0,
                    'method' => 'qr_code',
                ]);

            $response->assertStatus(200)
                ->assertJson([
                    'success' => true,
                    'message' => 'Check-out berhasil',
                ]);

            $this->assertDatabaseHas('attendance', [
                'pegawai_id' => $this->pegawai->id,
                'tanggal' => today(),
            ]);
        });

        it('rejects check-out without check-in', function () {
            $response = $this->actingAs($this->user)
                ->postJson('/api/attendance/check-out', [
                    'latitude' => -0.1,
                    'longitude' => 117.0,
                    'method' => 'qr_code',
                ]);

            $response->assertStatus(400)
                ->assertJson([
                    'success' => false,
                ]);
        });

        it('rejects double check-out', function () {
            // Create attendance with checkout already done
            Attendance::factory()->create([
                'pegawai_id' => $this->pegawai->id,
                'user_id' => $this->user->id,
                'unit_kerja_id' => $this->unitKerja->id,
                'tanggal' => today(),
                'check_in_time' => '07:45:00',
                'check_out_time' => '16:00:00',
            ]);

            $response = $this->actingAs($this->user)
                ->postJson('/api/attendance/check-out', [
                    'latitude' => -0.1,
                    'longitude' => 117.0,
                    'method' => 'qr_code',
                ]);

            $response->assertStatus(400)
                ->assertJson([
                    'success' => false,
                ]);
        });
    });

    describe('status', function () {

        it('returns today attendance status', function () {
            Attendance::factory()->create([
                'pegawai_id' => $this->pegawai->id,
                'user_id' => $this->user->id,
                'unit_kerja_id' => $this->unitKerja->id,
                'tanggal' => today(),
                'check_in_time' => '07:45:00',
                'check_out_time' => '16:00:00',
                'status_kehadiran' => 'hadir',
            ]);

            $response = $this->actingAs($this->user)
                ->getJson('/api/attendance/status');

            $response->assertStatus(200)
                ->assertJson([
                    'checked_in' => true,
                    'checked_out' => true,
                    'status_kehadiran' => 'hadir',
                ]);
        });

        it('returns empty status when no attendance', function () {
            $response = $this->actingAs($this->user)
                ->getJson('/api/attendance/status');

            $response->assertStatus(200)
                ->assertJson([
                    'checked_in' => false,
                    'checked_out' => false,
                ]);
        });
    });

    describe('history', function () {

        it('returns attendance history for user', function () {
            // Create some attendance records
            Attendance::factory()->create([
                'pegawai_id' => $this->pegawai->id,
                'user_id' => $this->user->id,
                'unit_kerja_id' => $this->unitKerja->id,
                'tanggal' => today(),
            ]);
            Attendance::factory()->create([
                'pegawai_id' => $this->pegawai->id,
                'user_id' => $this->user->id,
                'unit_kerja_id' => $this->unitKerja->id,
                'tanggal' => today()->subDay(),
            ]);

            $response = $this->actingAs($this->user)
                ->getJson('/api/attendance/history');

            $response->assertStatus(200)
                ->assertJsonCount(2, 'data');
        });

        it('paginates attendance history', function () {
            // Create 15 attendance records with unique dates
            for ($i = 0; $i < 15; $i++) {
                Attendance::factory()->create([
                    'pegawai_id' => $this->pegawai->id,
                    'user_id' => $this->user->id,
                    'unit_kerja_id' => $this->unitKerja->id,
                    'tanggal' => today()->subDays($i),
                ]);
            }

            $response = $this->actingAs($this->user)
                ->getJson('/api/attendance/history?per_page=10');

            $response->assertStatus(200)
                ->assertJsonPath('per_page', 10)
                ->assertJsonPath('total', 15);
        });
    });
});
