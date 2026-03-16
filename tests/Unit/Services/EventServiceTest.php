<?php

namespace Tests\Unit\Services;

use App\Services\EventService;
use App\Models\Event;
use App\Models\EventAttendance;
use App\Models\User;
use App\Models\Pegawai;
use App\Models\UnitKerja;
use App\Models\Jabatan;
use App\Models\PangkatGolongan;
use Carbon\Carbon;

describe('EventService', function () {

    beforeEach(function () {
        $this->service = app(EventService::class);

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

    describe('createEvent', function () {

        it('can create a new event', function () {
            $event = $this->service->createEvent([
                'nama_event' => 'Rapat Koordinasi',
                'tipe_event' => 'rapat',
                'unit_kerja_id' => $this->unitKerja->id,
                'tanggal_mulai' => today()->addDay()->format('Y-m-d'),
                'waktu_mulai' => '09:00:00',
                'waktu_selesai' => '11:00:00',
                'created_by' => $this->user->id,
            ]);

            expect($event)->toBeInstanceOf(Event::class)
                ->and($event->nama_event)->toBe('Rapat Koordinasi')
                ->and($event->status)->toBe('draft');
        });

        it('generates unique event code', function () {
            $event1 = $this->service->createEvent([
                'nama_event' => 'Event 1',
                'tipe_event' => 'rapat',
                'unit_kerja_id' => $this->unitKerja->id,
                'tanggal_mulai' => today()->addDay(),
                'waktu_mulai' => '09:00:00',
                'created_by' => $this->user->id,
            ]);

            $event2 = $this->service->createEvent([
                'nama_event' => 'Event 2',
                'tipe_event' => 'rapat',
                'unit_kerja_id' => $this->unitKerja->id,
                'tanggal_mulai' => today()->addDay(),
                'waktu_mulai' => '14:00:00',
                'created_by' => $this->user->id,
            ]);

            expect($event1->kode_event)->not->toBe($event2->kode_event);
        });

        it('enables qr code by default', function () {
            $event = $this->service->createEvent([
                'nama_event' => 'Event Test',
                'tipe_event' => 'rapat',
                'unit_kerja_id' => $this->unitKerja->id,
                'tanggal_mulai' => today()->addDay(),
                'waktu_mulai' => '09:00:00',
                'created_by' => $this->user->id,
            ]);

            expect($event->qr_code_enabled)->toBeTrue();
        });
    });

    describe('publishEvent', function () {

        it('can publish a draft event', function () {
            $event = Event::factory()->create([
                'unit_kerja_id' => $this->unitKerja->id,
                'created_by' => $this->user->id,
                'status' => 'draft',
            ]);

            $published = $this->service->publishEvent($event);

            expect($published->status)->toBe('published')
                ->and($published->published_at)->not->toBeNull();
        });

        it('throws exception when publishing non-draft event', function () {
            $event = Event::factory()->create([
                'unit_kerja_id' => $this->unitKerja->id,
                'created_by' => $this->user->id,
                'status' => 'published',
            ]);

            expect(fn() => $this->service->publishEvent($event))
                ->toThrow(\Exception::class);
        });
    });

    describe('startEvent', function () {

        it('can start a published event', function () {
            $event = Event::factory()->create([
                'unit_kerja_id' => $this->unitKerja->id,
                'created_by' => $this->user->id,
                'status' => 'published',
                'tanggal_mulai' => today(),
            ]);

            $started = $this->service->startEvent($event);

            expect($started->status)->toBe('ongoing')
                ->and($started->started_at)->not->toBeNull();
        });
    });

    describe('completeEvent', function () {

        it('can complete an ongoing event', function () {
            $event = Event::factory()->create([
                'unit_kerja_id' => $this->unitKerja->id,
                'created_by' => $this->user->id,
                'status' => 'ongoing',
            ]);

            $completed = $this->service->completeEvent($event);

            expect($completed->status)->toBe('completed')
                ->and($completed->completed_at)->not->toBeNull();
        });
    });

    describe('cancelEvent', function () {

        it('can cancel an event with reason', function () {
            $event = Event::factory()->create([
                'unit_kerja_id' => $this->unitKerja->id,
                'created_by' => $this->user->id,
                'status' => 'published',
            ]);

            $cancelled = $this->service->cancelEvent($event, 'Kondisi darurat');

            expect($cancelled->status)->toBe('cancelled')
                ->and($cancelled->cancellation_reason)->toBe('Kondisi darurat');
        });
    });

    describe('getUpcomingEvents', function () {

        it('returns upcoming events for unit kerja', function () {
            // Future event
            Event::factory()->create([
                'unit_kerja_id' => $this->unitKerja->id,
                'created_by' => $this->user->id,
                'status' => 'published',
                'tanggal_mulai' => today()->addDay(),
            ]);

            // Past event
            Event::factory()->create([
                'unit_kerja_id' => $this->unitKerja->id,
                'created_by' => $this->user->id,
                'status' => 'published',
                'tanggal_mulai' => today()->subDay(),
            ]);

            $upcoming = $this->service->getUpcomingEvents($this->unitKerja->id);

            expect($upcoming)->toHaveCount(1);
        });
    });

    describe('getTodayEvents', function () {

        it('returns events scheduled for today', function () {
            Event::factory()->create([
                'unit_kerja_id' => $this->unitKerja->id,
                'created_by' => $this->user->id,
                'status' => 'published',
                'tanggal_mulai' => today(),
            ]);

            Event::factory()->create([
                'unit_kerja_id' => $this->unitKerja->id,
                'created_by' => $this->user->id,
                'status' => 'published',
                'tanggal_mulai' => today()->addDay(),
            ]);

            $todayEvents = $this->service->getTodayEvents($this->unitKerja->id);

            expect($todayEvents)->toHaveCount(1);
        });
    });

    describe('recordAttendance', function () {

        it('can record event attendance', function () {
            $event = Event::factory()->create([
                'unit_kerja_id' => $this->unitKerja->id,
                'created_by' => $this->user->id,
                'status' => 'ongoing',
            ]);

            $attendance = $this->service->recordAttendance($event, [
                'pegawai_id' => $this->pegawai->id,
                'user_id' => $this->user->id,
                'kehadiran' => 'hadir',
                'check_in_at' => now(),
                'check_in_method' => 'qr_code',
            ]);

            expect($attendance)->toBeInstanceOf(EventAttendance::class)
                ->and($attendance->kehadiran)->toBe('hadir');
        });

        it('throws exception for duplicate attendance', function () {
            $event = Event::factory()->create([
                'unit_kerja_id' => $this->unitKerja->id,
                'created_by' => $this->user->id,
                'status' => 'ongoing',
            ]);

            // First attendance
            $this->service->recordAttendance($event, [
                'pegawai_id' => $this->pegawai->id,
                'user_id' => $this->user->id,
                'kehadiran' => 'hadir',
                'check_in_at' => now(),
                'check_in_method' => 'qr_code',
            ]);

            // Duplicate
            expect(fn() => $this->service->recordAttendance($event, [
                'pegawai_id' => $this->pegawai->id,
                'user_id' => $this->user->id,
                'kehadiran' => 'hadir',
            ]))->toThrow(\Exception::class);
        });
    });

    describe('getEventStats', function () {

        it('calculates event attendance statistics', function () {
            $event = Event::factory()->create([
                'unit_kerja_id' => $this->unitKerja->id,
                'created_by' => $this->user->id,
                'status' => 'completed',
                'expected_participants' => 10,
            ]);

            // Create attendance records
            EventAttendance::factory()->count(7)->create([
                'event_id' => $event->id,
                'pegawai_id' => $this->pegawai->id,
                'user_id' => $this->user->id,
                'kehadiran' => 'hadir',
            ]);
            EventAttendance::factory()->count(2)->create([
                'event_id' => $event->id,
                'pegawai_id' => $this->pegawai->id,
                'user_id' => $this->user->id,
                'kehadiran' => 'terlambat',
            ]);
            EventAttendance::factory()->count(1)->create([
                'event_id' => $event->id,
                'pegawai_id' => $this->pegawai->id,
                'user_id' => $this->user->id,
                'kehadiran' => 'alfa',
            ]);

            $stats = $this->service->getEventStats($event);

            expect($stats['total_attendees'])->toBe(10)
                ->and($stats['present_count'])->toBe(7)
                ->and($stats['late_count'])->toBe(2)
                ->and($stats['absent_count'])->toBe(1)
                ->and($stats['attendance_rate'])->toBe(90.0);
        });
    });
});
