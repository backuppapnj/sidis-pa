<?php

namespace Tests\Unit\Models;

use App\Models\Event;
use App\Models\EventAttendance;
use App\Models\Pegawai;
use App\Models\User;
use App\Models\UnitKerja;
use App\Models\Jabatan;
use App\Models\PangkatGolongan;

describe('Event Model', function () {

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

    it('can create an event', function () {
        $event = Event::factory()->create([
            'unit_kerja_id' => $this->unitKerja->id,
            'created_by' => $this->user->id,
        ]);

        expect($event)->toBeInstanceOf(Event::class)
            ->and($event->unit_kerja_id)->toBe($this->unitKerja->id)
            ->and($event->created_by)->toBe($this->user->id);
    });

    it('belongs to unit kerja', function () {
        $event = Event::factory()->create([
            'unit_kerja_id' => $this->unitKerja->id,
            'created_by' => $this->user->id,
        ]);

        expect($event->unitKerja)->toBeInstanceOf(UnitKerja::class)
            ->and($event->unitKerja->id)->toBe($this->unitKerja->id);
    });

    it('belongs to creator', function () {
        $event = Event::factory()->create([
            'unit_kerja_id' => $this->unitKerja->id,
            'created_by' => $this->user->id,
        ]);

        expect($event->creator)->toBeInstanceOf(User::class)
            ->and($event->creator->id)->toBe($this->user->id);
    });

    it('has many event attendances', function () {
        $event = Event::factory()->create([
            'unit_kerja_id' => $this->unitKerja->id,
            'created_by' => $this->user->id,
        ]);

        EventAttendance::factory()->create([
            'event_id' => $event->id,
            'pegawai_id' => $this->pegawai->id,
            'user_id' => $this->user->id,
        ]);

        expect($event->attendances)->toHaveCount(1)
            ->and($event->attendances->first())->toBeInstanceOf(EventAttendance::class);
    });

    it('casts dates correctly', function () {
        $event = Event::factory()->create([
            'unit_kerja_id' => $this->unitKerja->id,
            'created_by' => $this->user->id,
            'tanggal_mulai' => '2026-03-17',
            'tanggal_selesai' => '2026-03-18',
        ]);

        expect($event->tanggal_mulai)->toBeInstanceOf(\Carbon\CarbonInterface::class)
            ->and($event->tanggal_selesai)->toBeInstanceOf(\Carbon\CarbonInterface::class);
    });

    it('uses soft deletes', function () {
        $event = Event::factory()->create([
            'unit_kerja_id' => $this->unitKerja->id,
            'created_by' => $this->user->id,
        ]);

        $event->delete();

        expect(Event::find($event->id))->toBeNull()
            ->and(Event::withTrashed()->find($event->id))->not->toBeNull();
    });
});

describe('Event Scopes', function () {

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

    it('can filter by status', function () {
        Event::factory()->create([
            'unit_kerja_id' => $this->unitKerja->id,
            'created_by' => $this->user->id,
            'status' => 'published',
        ]);

        Event::factory()->create([
            'unit_kerja_id' => $this->unitKerja->id,
            'created_by' => $this->user->id,
            'status' => 'draft',
        ]);

        expect(Event::byStatus('published')->count())->toBe(1)
            ->and(Event::byStatus('draft')->count())->toBe(1);
    });

    it('can filter by tipe event', function () {
        Event::factory()->create([
            'unit_kerja_id' => $this->unitKerja->id,
            'created_by' => $this->user->id,
            'tipe_event' => 'apel_senin',
        ]);

        Event::factory()->create([
            'unit_kerja_id' => $this->unitKerja->id,
            'created_by' => $this->user->id,
            'tipe_event' => 'rapat',
        ]);

        expect(Event::byTipe('apel_senin')->count())->toBe(1)
            ->and(Event::byTipe('rapat')->count())->toBe(1);
    });

    it('can filter published events', function () {
        Event::factory()->create([
            'unit_kerja_id' => $this->unitKerja->id,
            'created_by' => $this->user->id,
            'status' => 'published',
        ]);

        Event::factory()->create([
            'unit_kerja_id' => $this->unitKerja->id,
            'created_by' => $this->user->id,
            'status' => 'draft',
        ]);

        expect(Event::published()->count())->toBe(1);
    });

    it('can filter upcoming events', function () {
        Event::factory()->create([
            'unit_kerja_id' => $this->unitKerja->id,
            'created_by' => $this->user->id,
            'tanggal_mulai' => today()->addDay(),
            'status' => 'published',
        ]);

        Event::factory()->create([
            'unit_kerja_id' => $this->unitKerja->id,
            'created_by' => $this->user->id,
            'tanggal_mulai' => today()->subDay(),
            'status' => 'published',
        ]);

        expect(Event::upcoming()->count())->toBe(1);
    });
});

describe('Event Status Checks', function () {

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

    it('determines if qr code is active', function () {
        $event = Event::factory()->create([
            'unit_kerja_id' => $this->unitKerja->id,
            'created_by' => $this->user->id,
            'qr_code_enabled' => true,
            'qr_code_expires_at' => now()->addHour(),
        ]);

        expect($event->isQrCodeActive)->toBeTrue();
    });

    it('determines if qr code is expired', function () {
        $event = Event::factory()->create([
            'unit_kerja_id' => $this->unitKerja->id,
            'created_by' => $this->user->id,
            'qr_code_enabled' => true,
            'qr_code_expires_at' => now()->subHour(),
        ]);

        expect($event->isQrCodeExpired)->toBeTrue();
    });

    it('determines if event is today', function () {
        $event = Event::factory()->create([
            'unit_kerja_id' => $this->unitKerja->id,
            'created_by' => $this->user->id,
            'tanggal_mulai' => today(),
        ]);

        expect($event->isToday)->toBeTrue();
    });
});
