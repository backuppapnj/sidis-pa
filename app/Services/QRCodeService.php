<?php

namespace App\Services;

use App\Models\Event;
use App\Models\UnitKerja;
use Illuminate\Support\Str;
use Carbon\Carbon;

/**
 * QR Code Service for SIKADIS
 *
 * Handles QR code generation and validation for:
 * - Daily attendance (check-in/check-out)
 * - Event attendance
 *
 * SPBE Compliance: Perpres 95/2018
 * Classification: INTERNAL - Attendance management
 */
class QRCodeService
{
    /**
     * Token length for QR codes
     */
    protected int $tokenLength = 32;

    /**
     * Default QR code expiration in minutes
     */
    protected int $defaultExpirationMinutes = 30;

    /**
     * Generate a rotating token for an event.
     *
     * @param Event $event
     * @return string The generated token
     */
    public function generateRotatingToken(Event $event): string
    {
        $token = $this->generateSecureToken();

        // Update event with new token
        $event->update([
            'qr_code_token' => $token,
            'qr_code_expires_at' => now()->addMinutes($event->qr_code_refresh_interval ?? $this->defaultExpirationMinutes),
        ]);

        return $token;
    }

    /**
     * Validate a QR token for an event.
     *
     * @param Event $event
     * @param string $token
     * @return bool
     */
    public function validateToken(Event $event, string $token): bool
    {
        // Check if QR code is enabled for this event
        if (!$event->qr_code_enabled) {
            return false;
        }

        // Check if token matches
        if ($event->qr_code_token !== $token) {
            return false;
        }

        // Check if token is expired
        if ($event->qr_code_expires_at && $event->qr_code_expires_at->isPast()) {
            return false;
        }

        return true;
    }

    /**
     * Refresh an event's QR token.
     *
     * @param Event $event
     * @return string The new token
     */
    public function refreshEventToken(Event $event): string
    {
        return $this->generateRotatingToken($event);
    }

    /**
     * Generate QR data for daily attendance.
     *
     * @param int $unitKerjaId
     * @param string $tanggal Format: Y-m-d
     * @return array
     */
    public function generateAttendanceQRData(int $unitKerjaId, string $tanggal): array
    {
        $token = $this->generateSecureToken();
        $expiresAt = now()->addMinutes($this->defaultExpirationMinutes);

        return [
            'unit_kerja_id' => $unitKerjaId,
            'tanggal' => $tanggal,
            'token' => $token,
            'expires_at' => $expiresAt->toIso8601String(),
            'checksum' => $this->generateChecksum($unitKerjaId, $tanggal, $token),
        ];
    }

    /**
     * Validate attendance QR data.
     *
     * @param array $data
     * @return bool
     */
    public function validateAttendanceQRData(array $data): bool
    {
        // Check required fields
        if (!isset($data['unit_kerja_id'], $data['tanggal'], $data['token'], $data['checksum'])) {
            return false;
        }

        // Validate checksum
        $expectedChecksum = $this->generateChecksum(
            $data['unit_kerja_id'],
            $data['tanggal'],
            $data['token']
        );

        if ($data['checksum'] !== $expectedChecksum) {
            return false;
        }

        // Check expiration if provided
        if (isset($data['expires_at'])) {
            $expiresAt = Carbon::parse($data['expires_at']);
            if ($expiresAt->isPast()) {
                return false;
            }
        }

        return true;
    }

    /**
     * Generate a static QR token for an event.
     *
     * @param Event $event
     * @return string
     */
    public function generateStaticToken(Event $event): string
    {
        // Static tokens don't expire - they're valid for the entire event duration
        $token = $this->generateSecureToken();

        $event->update([
            'qr_code_token' => $token,
            'qr_code_type' => 'static',
        ]);

        return $token;
    }

    /**
     * Generate a secure random token.
     *
     * @return string
     */
    protected function generateSecureToken(): string
    {
        return Str::random($this->tokenLength);
    }

    /**
     * Generate a checksum for data validation.
     *
     * @param int $unitKerjaId
     * @param string $tanggal
     * @param string $token
     * @return string
     */
    protected function generateChecksum(int $unitKerjaId, string $tanggal, string $token): string
    {
        $data = implode('|', [
            $unitKerjaId,
            $tanggal,
            $token,
            config('app.key', 'sikadis-secret-key'),
        ]);

        return hash('sha256', $data);
    }
}
