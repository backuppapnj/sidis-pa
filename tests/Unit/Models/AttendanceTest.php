<?php

namespace Tests\Unit\Models;

use App\Models\Attendance;
use App\Models\Pegawai;
use App\Models\User;
use App\Models\UnitKerja;
use App\Models\Jabatan;
use App\Models\PangkatGolongan;

describe('Attendance Model', function () {

    beforeEach(function () {
        // Create master data first
        $this->unitKerja = UnitKerja::factory()->create();
        $this->jabatan = Jabatan::factory()->create();
        $this->pangkatGolongan = PangkatGolongan::factory()->create();

        // Create pegawai (pegawai table doesn't have user_id)
        $this->pegawai = Pegawai::factory()->create([
            'jabatan_id' => $this->jabatan->id,
            'pangkat_golongan_id' => $this->pangkatGolongan->id,
            'unit_kerja_id' => $this->unitKerja->id,
        ]);

        // Create user linked to pegawai (users table has pegawai_id)
        $this->user = User::factory()->create([
            'pegawai_id' => $this->pegawai->id,
        ]);
    });

    it('can create an attendance record', function () {
        $attendance = Attendance::factory()->create([
            'pegawai_id' => $this->pegawai->id,
            'user_id' => $this->user->id,
            'unit_kerja_id' => $this->unitKerja->id,
            'tanggal' => today(),
            'check_in_time' => '07:45:00',
            'status_kehadiran' => 'hadir',
        ]);

        expect($attendance)->toBeInstanceOf(Attendance::class)
            ->and($attendance->pegawai_id)->toBe($this->pegawai->id)
            ->and($attendance->tanggal->format('Y-m-d'))->toBe(today()->format('Y-m-d'))
            ->and($attendance->check_in_time)->toBe('07:45:00');
    });

    it('belongs to pegawai', function () {
        $attendance = Attendance::factory()->create([
            'pegawai_id' => $this->pegawai->id,
            'user_id' => $this->user->id,
            'unit_kerja_id' => $this->unitKerja->id,
        ]);

        expect($attendance->pegawai)->toBeInstanceOf(Pegawai::class)
            ->and($attendance->pegawai->id)->toBe($this->pegawai->id);
    });

    it('belongs to user', function () {
        $attendance = Attendance::factory()->create([
            'pegawai_id' => $this->pegawai->id,
            'user_id' => $this->user->id,
            'unit_kerja_id' => $this->unitKerja->id,
        ]);

        expect($attendance->user)->toBeInstanceOf(User::class)
            ->and($attendance->user->id)->toBe($this->user->id);
    });

    it('belongs to unit kerja', function () {
        $attendance = Attendance::factory()->create([
            'pegawai_id' => $this->pegawai->id,
            'user_id' => $this->user->id,
            'unit_kerja_id' => $this->unitKerja->id,
        ]);

        expect($attendance->unitKerja)->toBeInstanceOf(UnitKerja::class)
            ->and($attendance->unitKerja->id)->toBe($this->unitKerja->id);
    });

    it('calculates work duration correctly', function () {
        $attendance = Attendance::factory()->create([
            'pegawai_id' => $this->pegawai->id,
            'user_id' => $this->user->id,
            'unit_kerja_id' => $this->unitKerja->id,
            'check_in_time' => '08:00:00',
            'check_out_time' => '16:00:00',
            'work_duration_minutes' => 480,
        ]);

        expect($attendance->work_duration_minutes)->toBe(480)
            ->and($attendance->work_duration_hours)->toBe(8.0);
    });

    it('calculates work duration excluding break time', function () {
        $attendance = Attendance::factory()->create([
            'pegawai_id' => $this->pegawai->id,
            'user_id' => $this->user->id,
            'unit_kerja_id' => $this->unitKerja->id,
            'check_in_time' => '08:00:00',
            'check_out_time' => '17:00:00',
            'work_duration_minutes' => 540,
        ]);

        // 9 hours - 1 hour break = 8 hours = 480 minutes
        expect($attendance->effective_work_minutes)->toBe(480);
    });

    it('determines status kehadiran correctly for on time', function () {
        $attendance = Attendance::factory()->create([
            'pegawai_id' => $this->pegawai->id,
            'user_id' => $this->user->id,
            'unit_kerja_id' => $this->unitKerja->id,
            'check_in_time' => '07:45:00',
        ]);

        expect($attendance->is_on_time)->toBeTrue()
            ->and($attendance->is_late)->toBeFalse();
    });

    it('determines status kehadiran correctly for late', function () {
        $attendance = Attendance::factory()->create([
            'pegawai_id' => $this->pegawai->id,
            'user_id' => $this->user->id,
            'unit_kerja_id' => $this->unitKerja->id,
            'check_in_time' => '08:15:00',
        ]);

        expect($attendance->is_late)->toBeTrue()
            ->and($attendance->is_on_time)->toBeFalse();
    });

    it('determines status kehadiran correctly for very late', function () {
        $attendance = Attendance::factory()->create([
            'pegawai_id' => $this->pegawai->id,
            'user_id' => $this->user->id,
            'unit_kerja_id' => $this->unitKerja->id,
            'check_in_time' => '09:00:00',
        ]);

        expect($attendance->is_very_late)->toBeTrue();
    });

    it('detects early checkout', function () {
        $attendance = Attendance::factory()->create([
            'pegawai_id' => $this->pegawai->id,
            'user_id' => $this->user->id,
            'unit_kerja_id' => $this->unitKerja->id,
            'check_in_time' => '08:00:00',
            'check_out_time' => '15:00:00',
        ]);

        expect($attendance->is_early_checkout)->toBeTrue();
    });

    it('detects overtime', function () {
        $attendance = Attendance::factory()->create([
            'pegawai_id' => $this->pegawai->id,
            'user_id' => $this->user->id,
            'unit_kerja_id' => $this->unitKerja->id,
            'check_in_time' => '08:00:00',
            'check_out_time' => '17:30:00',
        ]);

        expect($attendance->is_overtime)->toBeTrue()
            ->and($attendance->calculated_overtime_minutes)->toBe(60);
    });

    it('has unique constraint for pegawai and tanggal', function () {
        Attendance::factory()->create([
            'pegawai_id' => $this->pegawai->id,
            'user_id' => $this->user->id,
            'unit_kerja_id' => $this->unitKerja->id,
            'tanggal' => today(),
        ]);

        $this->expectException(\Illuminate\Database\QueryException::class);

        Attendance::factory()->create([
            'pegawai_id' => $this->pegawai->id,
            'user_id' => $this->user->id,
            'unit_kerja_id' => $this->unitKerja->id,
            'tanggal' => today(),
        ]);
    });

    it('casts timestamps correctly', function () {
        $attendance = Attendance::factory()->create([
            'pegawai_id' => $this->pegawai->id,
            'user_id' => $this->user->id,
            'unit_kerja_id' => $this->unitKerja->id,
            'tanggal' => '2026-03-17',
        ]);

        // Laravel 11+ uses CarbonImmutable by default
        expect($attendance->tanggal)->toBeInstanceOf(\Carbon\CarbonInterface::class);
    });

    it('uses soft deletes', function () {
        $attendance = Attendance::factory()->create([
            'pegawai_id' => $this->pegawai->id,
            'user_id' => $this->user->id,
            'unit_kerja_id' => $this->unitKerja->id,
        ]);

        $attendance->delete();

        expect(Attendance::find($attendance->id))->toBeNull()
            ->and(Attendance::withTrashed()->find($attendance->id))->not->toBeNull();
    });
});

describe('Attendance Scopes', function () {

    beforeEach(function () {
        // Create master data first
        $this->unitKerja = UnitKerja::factory()->create();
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

    it('can filter by today', function () {
        Attendance::factory()->create([
            'pegawai_id' => $this->pegawai->id,
            'user_id' => $this->user->id,
            'unit_kerja_id' => $this->unitKerja->id,
            'tanggal' => today(),
        ]);

        // Create another pegawai and user for different date
        $pegawai2 = Pegawai::factory()->create([
            'jabatan_id' => $this->jabatan->id,
            'pangkat_golongan_id' => $this->pangkatGolongan->id,
            'unit_kerja_id' => $this->unitKerja->id,
        ]);
        $user2 = User::factory()->create(['pegawai_id' => $pegawai2->id]);

        Attendance::factory()->create([
            'pegawai_id' => $pegawai2->id,
            'user_id' => $user2->id,
            'unit_kerja_id' => $this->unitKerja->id,
            'tanggal' => today()->subDay(),
        ]);

        expect(Attendance::today()->count())->toBe(1);
    });

    it('can filter by this month', function () {
        // Create attendance for 3 different days this month (unique dates required)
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
        Attendance::factory()->create([
            'pegawai_id' => $this->pegawai->id,
            'user_id' => $this->user->id,
            'unit_kerja_id' => $this->unitKerja->id,
            'tanggal' => today()->subDays(2),
        ]);

        Attendance::factory()->create([
            'pegawai_id' => $this->pegawai->id,
            'user_id' => $this->user->id,
            'unit_kerja_id' => $this->unitKerja->id,
            'tanggal' => today()->subMonth(),
        ]);

        expect(Attendance::thisMonth()->count())->toBe(3);
    });

    it('can filter by status', function () {
        Attendance::factory()->create([
            'pegawai_id' => $this->pegawai->id,
            'user_id' => $this->user->id,
            'unit_kerja_id' => $this->unitKerja->id,
            'tanggal' => today(),
            'status_kehadiran' => 'hadir',
        ]);

        Attendance::factory()->create([
            'pegawai_id' => $this->pegawai->id,
            'user_id' => $this->user->id,
            'unit_kerja_id' => $this->unitKerja->id,
            'tanggal' => today()->subDay(),
            'status_kehadiran' => 'terlambat',
        ]);

        expect(Attendance::byStatus('hadir')->count())->toBe(1)
            ->and(Attendance::byStatus('terlambat')->count())->toBe(1);
    });

    it('can filter late arrivals', function () {
        Attendance::factory()->create([
            'pegawai_id' => $this->pegawai->id,
            'user_id' => $this->user->id,
            'unit_kerja_id' => $this->unitKerja->id,
            'check_in_time' => '08:15:00',
            'status_kehadiran' => 'terlambat',
        ]);

        Attendance::factory()->create([
            'pegawai_id' => $this->pegawai->id,
            'user_id' => $this->user->id,
            'unit_kerja_id' => $this->unitKerja->id,
            'check_in_time' => '07:45:00',
            'status_kehadiran' => 'hadir',
        ]);

        expect(Attendance::late()->count())->toBe(1);
    });

    it('can filter offsite check-ins', function () {
        Attendance::factory()->create([
            'pegawai_id' => $this->pegawai->id,
            'user_id' => $this->user->id,
            'unit_kerja_id' => $this->unitKerja->id,
            'check_in_is_offsite' => true,
        ]);

        Attendance::factory()->create([
            'pegawai_id' => $this->pegawai->id,
            'user_id' => $this->user->id,
            'unit_kerja_id' => $this->unitKerja->id,
            'check_in_is_offsite' => false,
        ]);

        expect(Attendance::offsite()->count())->toBe(1);
    });
});
