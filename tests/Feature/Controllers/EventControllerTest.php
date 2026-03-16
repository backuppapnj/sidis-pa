<?php

namespace Tests\Feature\Controllers;

use App\Models\User;
use App\Models\Pegawai;
use App\Models\UnitKerja;
use App\Models\Jabatan;
use App\Models\PangkatGolongan;
use App\Models\Event;
use App\Models\EventAttendance;
use App\Services\EventService;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    // Create master data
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

describe('EventController API', function () {

    describe('index', function () {

        it('lists events for user unit kerja', function () {
            // Create events for user's unit kerja
            Event::factory()->create([
                'unit_kerja_id' => $this->unitKerja->id,
                'created_by' => $this->user->id,
                'status' => 'published',
                'tanggal_mulai' => today()->addDay(),
            ]);
            Event::factory()->create([
                'unit_kerja_id' => $this->unitKerja->id,
                'created_by' => $this->user->id,
                'status' => 'published',
                'tanggal_mulai' => today()->addDays(2),
            ]);

            $response = $this->actingAs($this->user)
                ->getJson('/api/events');

            $response->assertStatus(200)
                ->assertJsonCount(2, 'data');
        });

        it('filters events by status', function () {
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

            $response = $this->actingAs($this->user)
                ->getJson('/api/events?status=published');

            $response->assertStatus(200)
                ->assertJsonCount(1, 'data');
        });

        it('filters upcoming events', function () {
            Event::factory()->create([
                'unit_kerja_id' => $this->unitKerja->id,
                'created_by' => $this->user->id,
                'status' => 'published',
                'tanggal_mulai' => today()->addDay(),
            ]);
            Event::factory()->create([
                'unit_kerja_id' => $this->unitKerja->id,
                'created_by' => $this->user->id,
                'status' => 'published',
                'tanggal_mulai' => today()->subDay(),
            ]);

            $response = $this->actingAs($this->user)
                ->getJson('/api/events?filter=upcoming');

            $response->assertStatus(200)
                ->assertJsonCount(1, 'data');
        });
    });

    describe('show', function () {

        it('shows event details', function () {
            $event = Event::factory()->create([
                'unit_kerja_id' => $this->unitKerja->id,
                'created_by' => $this->user->id,
                'status' => 'published',
            ]);

            $response = $this->actingAs($this->user)
                ->getJson("/api/events/{$event->id}");

            $response->assertStatus(200)
                ->assertJson([
                    'data' => [
                        'id' => $event->id,
                        'nama_event' => $event->nama_event,
                    ],
                ]);
        });

        it('includes attendance stats for completed events', function () {
            $event = Event::factory()->create([
                'unit_kerja_id' => $this->unitKerja->id,
                'created_by' => $this->user->id,
                'status' => 'completed',
                'expected_participants' => 10,
            ]);

            // Create some attendance records
            EventAttendance::factory()->count(7)->create([
                'event_id' => $event->id,
                'pegawai_id' => $this->pegawai->id,
                'user_id' => $this->user->id,
                'kehadiran' => 'hadir',
            ]);

            $response = $this->actingAs($this->user)
                ->getJson("/api/events/{$event->id}");

            $response->assertStatus(200)
                ->assertJsonPath('data.stats.present_count', 7);
        });
    });

    describe('store', function () {

        it('creates a new event', function () {
            $eventData = [
                'nama_event' => 'Rapat Koordinasi',
                'tipe_event' => 'rapat',
                'unit_kerja_id' => $this->unitKerja->id,
                'tanggal_mulai' => today()->addDay()->format('Y-m-d'),
                'waktu_mulai' => '09:00:00',
                'waktu_selesai' => '11:00:00',
                'lokasi' => 'Ruang Rapat Lt. 2',
            ];

            $response = $this->actingAs($this->user)
                ->postJson('/api/events', $eventData);

            $response->assertStatus(201)
                ->assertJson([
                    'success' => true,
                    'message' => 'Event berhasil dibuat',
                ]);

            $this->assertDatabaseHas('events', [
                'nama_event' => 'Rapat Koordinasi',
                'status' => 'draft',
                'created_by' => $this->user->id,
            ]);
        });

        it('validates required fields', function () {
            $response = $this->actingAs($this->user)
                ->postJson('/api/events', []);

            $response->assertStatus(422)
                ->assertJsonValidationErrors([
                    'nama_event',
                    'tipe_event',
                    'unit_kerja_id',
                    'tanggal_mulai',
                    'waktu_mulai',
                ]);
        });

        it('validates tanggal_mulai is not in the past', function () {
            $response = $this->actingAs($this->user)
                ->postJson('/api/events', [
                    'nama_event' => 'Test Event',
                    'tipe_event' => 'rapat',
                    'unit_kerja_id' => $this->unitKerja->id,
                    'tanggal_mulai' => today()->subDay()->format('Y-m-d'),
                    'waktu_mulai' => '09:00:00',
                ]);

            $response->assertStatus(422)
                ->assertJsonValidationErrors(['tanggal_mulai']);
        });
    });

    describe('update', function () {

        it('updates a draft event', function () {
            $event = Event::factory()->create([
                'unit_kerja_id' => $this->unitKerja->id,
                'created_by' => $this->user->id,
                'status' => 'draft',
            ]);

            $response = $this->actingAs($this->user)
                ->putJson("/api/events/{$event->id}", [
                    'nama_event' => 'Updated Event Name',
                    'tipe_event' => $event->tipe_event,
                    'unit_kerja_id' => $event->unit_kerja_id,
                    'tanggal_mulai' => $event->tanggal_mulai->format('Y-m-d'),
                    'waktu_mulai' => '09:00:00',
                ]);

            $response->assertStatus(200)
                ->assertJson([
                    'success' => true,
                    'message' => 'Event berhasil diperbarui',
                ]);

            $this->assertDatabaseHas('events', [
                'id' => $event->id,
                'nama_event' => 'Updated Event Name',
            ]);
        });

        it('cannot update published event', function () {
            $event = Event::factory()->create([
                'unit_kerja_id' => $this->unitKerja->id,
                'created_by' => $this->user->id,
                'status' => 'published',
            ]);

            $response = $this->actingAs($this->user)
                ->putJson("/api/events/{$event->id}", [
                    'nama_event' => 'Updated Event Name',
                ]);

            $response->assertStatus(400)
                ->assertJson([
                    'success' => false,
                ]);
        });
    });

    describe('publish', function () {

        it('publishes a draft event', function () {
            $event = Event::factory()->create([
                'unit_kerja_id' => $this->unitKerja->id,
                'created_by' => $this->user->id,
                'status' => 'draft',
            ]);

            $response = $this->actingAs($this->user)
                ->postJson("/api/events/{$event->id}/publish");

            $response->assertStatus(200)
                ->assertJson([
                    'success' => true,
                    'message' => 'Event berhasil dipublish',
                ]);

            $this->assertDatabaseHas('events', [
                'id' => $event->id,
                'status' => 'published',
            ]);
        });

        it('cannot publish non-draft event', function () {
            $event = Event::factory()->create([
                'unit_kerja_id' => $this->unitKerja->id,
                'created_by' => $this->user->id,
                'status' => 'published',
            ]);

            $response = $this->actingAs($this->user)
                ->postJson("/api/events/{$event->id}/publish");

            $response->assertStatus(400)
                ->assertJson([
                    'success' => false,
                ]);
        });
    });

    describe('start', function () {

        it('starts a published event', function () {
            $event = Event::factory()->create([
                'unit_kerja_id' => $this->unitKerja->id,
                'created_by' => $this->user->id,
                'status' => 'published',
                'tanggal_mulai' => today(),
            ]);

            $response = $this->actingAs($this->user)
                ->postJson("/api/events/{$event->id}/start");

            $response->assertStatus(200)
                ->assertJson([
                    'success' => true,
                    'message' => 'Event berhasil dimulai',
                ]);

            $this->assertDatabaseHas('events', [
                'id' => $event->id,
                'status' => 'ongoing',
            ]);
        });
    });

    describe('complete', function () {

        it('completes an ongoing event', function () {
            $event = Event::factory()->create([
                'unit_kerja_id' => $this->unitKerja->id,
                'created_by' => $this->user->id,
                'status' => 'ongoing',
            ]);

            $response = $this->actingAs($this->user)
                ->postJson("/api/events/{$event->id}/complete");

            $response->assertStatus(200)
                ->assertJson([
                    'success' => true,
                    'message' => 'Event berhasil diselesaikan',
                ]);

            $this->assertDatabaseHas('events', [
                'id' => $event->id,
                'status' => 'completed',
            ]);
        });
    });

    describe('cancel', function () {

        it('cancels an event with reason', function () {
            $event = Event::factory()->create([
                'unit_kerja_id' => $this->unitKerja->id,
                'created_by' => $this->user->id,
                'status' => 'published',
            ]);

            $response = $this->actingAs($this->user)
                ->postJson("/api/events/{$event->id}/cancel", [
                    'reason' => 'Kondisi darurat',
                ]);

            $response->assertStatus(200)
                ->assertJson([
                    'success' => true,
                    'message' => 'Event berhasil dibatalkan',
                ]);

            $this->assertDatabaseHas('events', [
                'id' => $event->id,
                'status' => 'cancelled',
                'cancellation_reason' => 'Kondisi darurat',
            ]);
        });
    });

    describe('attend', function () {

        it('records event attendance with valid QR', function () {
            $event = Event::factory()->create([
                'unit_kerja_id' => $this->unitKerja->id,
                'created_by' => $this->user->id,
                'status' => 'ongoing',
                'qr_code_enabled' => true,
                'qr_code_token' => 'test-token-123',
                'qr_code_expires_at' => now()->addHour(),
            ]);

            $response = $this->actingAs($this->user)
                ->postJson("/api/events/{$event->id}/attend", [
                    'token' => 'test-token-123',
                    'method' => 'qr_code',
                ]);

            $response->assertStatus(200)
                ->assertJson([
                    'success' => true,
                    'message' => 'Kehadiran berhasil dicatat',
                ]);

            $this->assertDatabaseHas('event_attendance', [
                'event_id' => $event->id,
                'pegawai_id' => $this->pegawai->id,
                'kehadiran' => 'hadir',
            ]);
        });

        it('rejects invalid QR token', function () {
            $event = Event::factory()->create([
                'unit_kerja_id' => $this->unitKerja->id,
                'created_by' => $this->user->id,
                'status' => 'ongoing',
                'qr_code_enabled' => true,
                'qr_code_token' => 'valid-token',
                'qr_code_expires_at' => now()->addHour(),
            ]);

            $response = $this->actingAs($this->user)
                ->postJson("/api/events/{$event->id}/attend", [
                    'token' => 'invalid-token',
                    'method' => 'qr_code',
                ]);

            $response->assertStatus(400)
                ->assertJson([
                    'success' => false,
                ]);
        });

        it('rejects duplicate attendance', function () {
            $event = Event::factory()->create([
                'unit_kerja_id' => $this->unitKerja->id,
                'created_by' => $this->user->id,
                'status' => 'ongoing',
                'qr_code_enabled' => true,
                'qr_code_token' => 'test-token-123',
                'qr_code_expires_at' => now()->addHour(),
            ]);

            // First attendance
            EventAttendance::factory()->create([
                'event_id' => $event->id,
                'pegawai_id' => $this->pegawai->id,
                'user_id' => $this->user->id,
            ]);

            // Try again
            $response = $this->actingAs($this->user)
                ->postJson("/api/events/{$event->id}/attend", [
                    'token' => 'test-token-123',
                    'method' => 'qr_code',
                ]);

            $response->assertStatus(400)
                ->assertJson([
                    'success' => false,
                ]);
        });
    });

    describe('attendance', function () {

        it('lists event attendance', function () {
            $event = Event::factory()->create([
                'unit_kerja_id' => $this->unitKerja->id,
                'created_by' => $this->user->id,
                'status' => 'ongoing',
            ]);

            // Create pegawais and users for attendance
            for ($i = 0; $i < 5; $i++) {
                $pegawai = Pegawai::factory()->create([
                    'jabatan_id' => $this->jabatan->id,
                    'pangkat_golongan_id' => $this->pangkatGolongan->id,
                    'unit_kerja_id' => $this->unitKerja->id,
                ]);
                $user = User::factory()->create(['pegawai_id' => $pegawai->id]);

                EventAttendance::factory()->create([
                    'event_id' => $event->id,
                    'pegawai_id' => $pegawai->id,
                    'user_id' => $user->id,
                ]);
            }

            $response = $this->actingAs($this->user)
                ->getJson("/api/events/{$event->id}/attendance");

            $response->assertStatus(200)
                ->assertJsonCount(5, 'data');
        });
    });
});
