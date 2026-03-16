<?php

namespace Tests\Unit\Services;

use App\Services\AttendanceService;
use App\Models\Attendance;
use App\Models\Event;
use App\Models\User;
use App\Models\Pegawai;
use App\Models\UnitKerja;
use App\Models\Jabatan;
use App\Models\PangkatGolongan;
use Illuminate\Validation\ValidationException;

describe('AttendanceService', function () {

    beforeEach(function () {
        $this->service = app(AttendanceService::class);

        // Create master data first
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

    describe('checkIn', function () {

        it('can create a check-in record', function () {
            $attendance = $this->service->checkIn([
                'pegawai_id' => $this->pegawai->id,
                'user_id' => $this->user->id,
                'unit_kerja_id' => $this->unitKerja->id,
                'tanggal' => today()->format('Y-m-d'),
                'check_in_time' => '07:45:00',
                'check_in_method' => 'qr_code',
                'check_in_latitude' => -0.1,
                'check_in_longitude' => 117.0,
            ]);

            expect($attendance)->toBeInstanceOf(Attendance::class)
                ->and($attendance->pegawai_id)->toBe($this->pegawai->id)
                ->and($attendance->check_in_time)->toBe('07:45:00')
                ->and($attendance->status_kehadiran)->toBe('hadir');
        });

        it('throws exception for duplicate check-in on same day', function () {
            // Create first attendance
            Attendance::factory()->create([
                'pegawai_id' => $this->pegawai->id,
                'user_id' => $this->user->id,
                'unit_kerja_id' => $this->unitKerja->id,
                'tanggal' => today(),
            ]);

            // Try to check in again
            expect(fn() => $this->service->checkIn([
                'pegawai_id' => $this->pegawai->id,
                'user_id' => $this->user->id,
                'unit_kerja_id' => $this->unitKerja->id,
                'tanggal' => today()->format('Y-m-d'),
                'check_in_time' => '08:00:00',
            ]))->toThrow(\Exception::class);
        });

        it('determines late status correctly', function () {
            $attendance = $this->service->checkIn([
                'pegawai_id' => $this->pegawai->id,
                'user_id' => $this->user->id,
                'unit_kerja_id' => $this->unitKerja->id,
                'tanggal' => today()->format('Y-m-d'),
                'check_in_time' => '08:30:00', // Late (after 08:00)
                'check_in_method' => 'qr_code',
            ]);

            expect($attendance->status_kehadiran)->toBe('terlambat');
        });

        it('determines on-time status correctly', function () {
            $attendance = $this->service->checkIn([
                'pegawai_id' => $this->pegawai->id,
                'user_id' => $this->user->id,
                'unit_kerja_id' => $this->unitKerja->id,
                'tanggal' => today()->format('Y-m-d'),
                'check_in_time' => '07:30:00', // On time (before 08:00)
                'check_in_method' => 'qr_code',
            ]);

            expect($attendance->status_kehadiran)->toBe('hadir');
        });

        it('marks offsite check-in correctly', function () {
            $attendance = $this->service->checkIn([
                'pegawai_id' => $this->pegawai->id,
                'user_id' => $this->user->id,
                'unit_kerja_id' => $this->unitKerja->id,
                'tanggal' => today()->format('Y-m-d'),
                'check_in_time' => '07:45:00',
                'check_in_method' => 'mobile',
                'check_in_latitude' => -1.0, // Far from unit kerja
                'check_in_longitude' => 118.0,
                'check_in_is_offsite' => true,
                'check_in_offsite_reason' => 'Dinas luar',
            ]);

            expect($attendance->check_in_is_offsite)->toBeTrue()
                ->and($attendance->check_in_offsite_reason)->toBe('Dinas luar');
        });
    });

    describe('checkOut', function () {

        beforeEach(function () {
            // Create attendance record for check-out test (without checkout)
            $this->attendance = Attendance::factory()->create([
                'pegawai_id' => $this->pegawai->id,
                'user_id' => $this->user->id,
                'unit_kerja_id' => $this->unitKerja->id,
                'tanggal' => today(),
                'check_in_time' => '07:45:00',
                'check_in_method' => 'qr_code',
                'status_kehadiran' => 'hadir',
                'check_out_time' => null, // No checkout yet
                'work_duration_minutes' => null,
            ]);
        });

        it('can check out from attendance', function () {
            $result = $this->service->checkOut($this->attendance, [
                'check_out_time' => '16:00:00',
                'check_out_method' => 'qr_code',
                'check_out_latitude' => -0.1,
                'check_out_longitude' => 117.0,
            ]);

            expect($result->check_out_time)->toBe('16:00:00')
                ->and($result->check_out_method)->toBe('qr_code')
                ->and($result->work_duration_minutes)->toBe(495); // 8h 15m = 495 min
        });

        it('calculates work duration correctly', function () {
            $result = $this->service->checkOut($this->attendance, [
                'check_out_time' => '17:00:00',
                'check_out_method' => 'qr_code',
            ]);

            // 07:45 to 17:00 = 9h 15m = 555 minutes
            expect($result->work_duration_minutes)->toBe(555);
        });

        it('detects early checkout', function () {
            $result = $this->service->checkOut($this->attendance, [
                'check_out_time' => '14:00:00', // Early (before 16:00)
                'check_out_method' => 'qr_code',
            ]);

            expect($result->is_early_checkout)->toBeTrue();
        });

        it('detects overtime', function () {
            $result = $this->service->checkOut($this->attendance, [
                'check_out_time' => '18:00:00', // Overtime (after 17:00)
                'check_out_method' => 'qr_code',
            ]);

            expect($result->is_overtime)->toBeTrue()
                ->and($result->calculated_overtime_minutes)->toBeGreaterThan(0);
        });

        it('throws exception when already checked out', function () {
            // First check-out
            $this->service->checkOut($this->attendance, [
                'check_out_time' => '16:00:00',
                'check_out_method' => 'qr_code',
            ]);

            // Try to check out again
            expect(fn() => $this->service->checkOut($this->attendance->fresh(), [
                'check_out_time' => '17:00:00',
                'check_out_method' => 'qr_code',
            ]))->toThrow(\Exception::class);
        });
    });

    describe('getTodayAttendance', function () {

        it('returns today attendance for pegawai', function () {
            Attendance::factory()->create([
                'pegawai_id' => $this->pegawai->id,
                'user_id' => $this->user->id,
                'unit_kerja_id' => $this->unitKerja->id,
                'tanggal' => today(),
                'check_in_time' => '07:45:00',
            ]);

            $result = $this->service->getTodayAttendance($this->pegawai->id);

            expect($result)->toBeInstanceOf(Attendance::class)
                ->and($result->tanggal->format('Y-m-d'))->toBe(today()->format('Y-m-d'));
        });

        it('returns null when no attendance today', function () {
            $result = $this->service->getTodayAttendance($this->pegawai->id);

            expect($result)->toBeNull();
        });
    });

    describe('getMonthlyAttendance', function () {

        it('returns monthly attendance for pegawai', function () {
            // Create attendance records for this month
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

            // Create attendance for last month (should not be included)
            Attendance::factory()->create([
                'pegawai_id' => $this->pegawai->id,
                'user_id' => $this->user->id,
                'unit_kerja_id' => $this->unitKerja->id,
                'tanggal' => today()->subMonth(),
            ]);

            $result = $this->service->getMonthlyAttendance($this->pegawai->id);

            expect($result)->toHaveCount(2);
        });
    });

    describe('calculateWorkDuration', function () {

        it('calculates duration between check-in and check-out', function () {
            $attendance = Attendance::factory()->create([
                'pegawai_id' => $this->pegawai->id,
                'user_id' => $this->user->id,
                'unit_kerja_id' => $this->unitKerja->id,
                'check_in_time' => '08:00:00',
                'check_out_time' => '16:00:00',
            ]);

            $duration = $this->service->calculateWorkDuration($attendance);

            expect($duration)->toBe(480); // 8 hours = 480 minutes
        });

        it('returns 0 when check-out is null', function () {
            $attendance = Attendance::factory()->create([
                'pegawai_id' => $this->pegawai->id,
                'user_id' => $this->user->id,
                'unit_kerja_id' => $this->unitKerja->id,
                'check_in_time' => '08:00:00',
                'check_out_time' => null,
            ]);

            $duration = $this->service->calculateWorkDuration($attendance);

            expect($duration)->toBe(0);
        });
    });
});
