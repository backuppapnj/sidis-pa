<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Attendance;
use App\Services\AttendanceService;
use App\Services\QRCodeService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * API Attendance Controller for SIKADIS
 *
 * Handles daily attendance operations for API/mobile clients:
 * - Check-in / Check-out via QR code
 * - Attendance status and history
 *
 * SPBE Compliance: Perpres 95/2018
 * Classification: TERBATAS - Attendance data
 */
class AttendanceController extends Controller
{
    protected AttendanceService $attendanceService;
    protected QRCodeService $qrCodeService;

    public function __construct(
        AttendanceService $attendanceService,
        QRCodeService $qrCodeService
    ) {
        $this->attendanceService = $attendanceService;
        $this->qrCodeService = $qrCodeService;
    }

    /**
     * Check-in with QR code.
     */
    public function checkIn(Request $request): JsonResponse
    {
        $request->validate([
            'qr_data' => ['required', 'array'],
            'qr_data.unit_kerja_id' => ['required', 'integer'],
            'qr_data.tanggal' => ['required', 'string'],
            'qr_data.token' => ['required', 'string'],
            'qr_data.checksum' => ['required', 'string'],
            'latitude' => ['nullable', 'numeric'],
            'longitude' => ['nullable', 'numeric'],
            'method' => ['required', 'string', 'in:qr_code,manual,mobile'],
        ]);

        $user = $request->user();
        $pegawai = $user->pegawai;

        if (!$pegawai) {
            return response()->json([
                'success' => false,
                'message' => 'Data pegawai tidak ditemukan.',
            ], 400);
        }

        $qrData = $request->input('qr_data');

        // Validate QR data
        if (!$this->qrCodeService->validateAttendanceQRData($qrData)) {
            return response()->json([
                'success' => false,
                'message' => 'QR code tidak valid atau sudah kedaluwarsa.',
            ], 400);
        }

        // Check unit kerja match
        if ($qrData['unit_kerja_id'] != $pegawai->unit_kerja_id) {
            return response()->json([
                'success' => false,
                'message' => 'QR code tidak sesuai dengan unit kerja Anda.',
            ], 400);
        }

        try {
            $attendance = $this->attendanceService->checkIn([
                'pegawai_id' => $pegawai->id,
                'user_id' => $user->id,
                'unit_kerja_id' => $pegawai->unit_kerja_id,
                'tanggal' => $qrData['tanggal'],
                'check_in_time' => now()->format('H:i:s'),
                'check_in_method' => $request->input('method'),
                'check_in_latitude' => $request->input('latitude'),
                'check_in_longitude' => $request->input('longitude'),
                'check_in_device_id' => $request->header('X-Device-Id'),
                'check_in_ip_address' => $request->ip(),
            ]);

            return response()->json([
                'success' => true,
                'message' => 'Check-in berhasil',
                'data' => $attendance,
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 400);
        }
    }

    /**
     * Check-out from attendance.
     */
    public function checkOut(Request $request): JsonResponse
    {
        $request->validate([
            'latitude' => ['nullable', 'numeric'],
            'longitude' => ['nullable', 'numeric'],
            'method' => ['required', 'string', 'in:qr_code,manual,mobile'],
        ]);

        $user = $request->user();
        $pegawai = $user->pegawai;

        if (!$pegawai) {
            return response()->json([
                'success' => false,
                'message' => 'Data pegawai tidak ditemukan.',
            ], 400);
        }

        // Get today's attendance
        $attendance = $this->attendanceService->getTodayAttendance($pegawai->id);

        if (!$attendance) {
            return response()->json([
                'success' => false,
                'message' => 'Anda belum melakukan check-in hari ini.',
            ], 400);
        }

        try {
            $attendance = $this->attendanceService->checkOut($attendance, [
                'check_out_time' => now()->format('H:i:s'),
                'check_out_method' => $request->input('method'),
                'check_out_latitude' => $request->input('latitude'),
                'check_out_longitude' => $request->input('longitude'),
                'check_out_device_id' => $request->header('X-Device-Id'),
                'check_out_ip_address' => $request->ip(),
            ]);

            return response()->json([
                'success' => true,
                'message' => 'Check-out berhasil',
                'data' => $attendance,
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 400);
        }
    }

    /**
     * Get today's attendance status.
     */
    public function status(Request $request): JsonResponse
    {
        $user = $request->user();
        $pegawai = $user->pegawai;

        if (!$pegawai) {
            return response()->json([
                'checked_in' => false,
                'checked_out' => false,
            ]);
        }

        $attendance = $this->attendanceService->getTodayAttendance($pegawai->id);

        return response()->json([
            'checked_in' => $attendance !== null,
            'checked_out' => $attendance?->check_out_time !== null,
            'attendance' => $attendance,
            'status_kehadiran' => $attendance?->status_kehadiran,
            'check_in_time' => $attendance?->check_in_time,
            'check_out_time' => $attendance?->check_out_time,
            'work_duration_minutes' => $attendance?->work_duration_minutes,
        ]);
    }

    /**
     * Get attendance history.
     */
    public function history(Request $request): JsonResponse
    {
        $request->validate([
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
            'month' => ['nullable', 'string', 'date_format:Y-m'],
        ]);

        $user = $request->user();
        $pegawai = $user->pegawai;

        if (!$pegawai) {
            return response()->json([
                'data' => [],
            ]);
        }

        $perPage = $request->input('per_page', 15);
        $month = $request->input('month');

        if ($month) {
            $attendances = $this->attendanceService->getMonthlyAttendance($pegawai->id, $month);
            return response()->json([
                'data' => $attendances,
            ]);
        }

        // Get recent attendance with pagination
        $attendances = Attendance::where('pegawai_id', $pegawai->id)
            ->orderBy('tanggal', 'desc')
            ->paginate($perPage);

        return response()->json($attendances);
    }
}
