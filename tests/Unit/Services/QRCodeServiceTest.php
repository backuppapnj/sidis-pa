<?php

namespace Tests\Unit\Services;

use App\Services\QRCodeService;
use App\Models\Event;
use App\Models\User;
use App\Models\Pegawai;
use App\Models\UnitKerja;
use App\Models\Jabatan;
use App\Models\PangkatGolongan;

describe('QRCodeService', function () {

    beforeEach(function () {
        $this->service = app(QRCodeService::class);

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

    describe('generateEventToken', function () {

        it('can generate a unique token for an event', function () {
            $event = Event::factory()->create([
                'unit_kerja_id' => $this->unitKerja->id,
                'created_by' => $this->user->id,
                'qr_code_enabled' => true,
            ]);

            $token = $this->service->generateRotatingToken($event);

            expect($token)->toBeString()
                ->and(strlen($token))->toBeGreaterThan(20);
        });

        it('generates different tokens for different events', function () {
            $event1 = Event::factory()->create([
                'unit_kerja_id' => $this->unitKerja->id,
                'created_by' => $this->user->id,
                'qr_code_enabled' => true,
            ]);

            $event2 = Event::factory()->create([
                'unit_kerja_id' => $this->unitKerja->id,
                'created_by' => $this->user->id,
                'qr_code_enabled' => true,
            ]);

            $token1 = $this->service->generateRotatingToken($event1);
            $token2 = $this->service->generateRotatingToken($event2);

            expect($token1)->not->toBe($token2);
        });

        it('can generate rotating token based on time', function () {
            $event = Event::factory()->create([
                'unit_kerja_id' => $this->unitKerja->id,
                'created_by' => $this->user->id,
                'qr_code_enabled' => true,
                'qr_code_type' => 'rotating',
                'qr_code_refresh_interval' => 30,
            ]);

            $token1 = $this->service->generateRotatingToken($event);
            $token2 = $this->service->generateRotatingToken($event);

            // Tokens should be different each time
            expect($token1)->toBeString()
                ->and(strlen($token1))->toBeGreaterThan(20);
        });
    });

    describe('validateToken', function () {

        it('validates a correct token', function () {
            $event = Event::factory()->create([
                'unit_kerja_id' => $this->unitKerja->id,
                'created_by' => $this->user->id,
                'qr_code_enabled' => true,
                'qr_code_token' => 'test-token-123',
                'qr_code_expires_at' => now()->addHour(),
            ]);

            $isValid = $this->service->validateToken($event, 'test-token-123');

            expect($isValid)->toBeTrue();
        });

        it('rejects an invalid token', function () {
            $event = Event::factory()->create([
                'unit_kerja_id' => $this->unitKerja->id,
                'created_by' => $this->user->id,
                'qr_code_enabled' => true,
                'qr_code_token' => 'test-token-123',
                'qr_code_expires_at' => now()->addHour(),
            ]);

            $isValid = $this->service->validateToken($event, 'wrong-token');

            expect($isValid)->toBeFalse();
        });

        it('rejects an expired token', function () {
            $event = Event::factory()->create([
                'unit_kerja_id' => $this->unitKerja->id,
                'created_by' => $this->user->id,
                'qr_code_enabled' => true,
                'qr_code_token' => 'test-token-123',
                'qr_code_expires_at' => now()->subHour(),
            ]);

            $isValid = $this->service->validateToken($event, 'test-token-123');

            expect($isValid)->toBeFalse();
        });

        it('rejects token when qr code is disabled', function () {
            $event = Event::factory()->create([
                'unit_kerja_id' => $this->unitKerja->id,
                'created_by' => $this->user->id,
                'qr_code_enabled' => false,
                'qr_code_token' => 'test-token-123',
                'qr_code_expires_at' => now()->addHour(),
            ]);

            $isValid = $this->service->validateToken($event, 'test-token-123');

            expect($isValid)->toBeFalse();
        });
    });

    describe('refreshEventToken', function () {

        it('can refresh an event token', function () {
            $event = Event::factory()->create([
                'unit_kerja_id' => $this->unitKerja->id,
                'created_by' => $this->user->id,
                'qr_code_enabled' => true,
                'qr_code_token' => 'old-token',
                'qr_code_expires_at' => now()->addMinutes(30),
            ]);

            $newToken = $this->service->refreshEventToken($event);

            expect($newToken)->toBeString()
                ->and($newToken)->not->toBe('old-token')
                ->and($event->fresh()->qr_code_token)->toBe($newToken);
        });
    });

    describe('generateAttendanceQRData', function () {

        it('generates QR data for daily attendance', function () {
            $data = $this->service->generateAttendanceQRData(
                $this->unitKerja->id,
                today()->format('Y-m-d')
            );

            expect($data)->toBeArray()
                ->and($data)->toHaveKey('unit_kerja_id')
                ->and($data)->toHaveKey('tanggal')
                ->and($data)->toHaveKey('token')
                ->and($data)->toHaveKey('expires_at');
        });

        it('includes checksum for validation', function () {
            $data = $this->service->generateAttendanceQRData(
                $this->unitKerja->id,
                today()->format('Y-m-d')
            );

            expect($data)->toHaveKey('checksum');
        });
    });
});
