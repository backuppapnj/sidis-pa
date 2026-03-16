<?php

namespace App\Services;

use App\Models\Attendance;
use App\Models\Pegawai;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * Attendance Service for SIKADIS
 *
 * Handles daily attendance operations:
 * - Check-in / Check-out
 * - Work duration calculation
 * - Status determination (on-time, late, early checkout, overtime)
 *
 * SPBE Compliance: Perpres 95/2018
 * Classification: TERBATAS - Attendance data
 */
class AttendanceService
{
    /**
     * Standard work start time (08:00)
     */
    protected string $workStartTime = '08:00:00';

    /**
     * Standard work end time (16:00)
     */
    protected string $workEndTime = '16:00:00';

    /**
     * Overtime threshold time (17:00)
     */
    protected string $overtimeThreshold = '17:00:00';

    /**
     * Break time duration in minutes (60 minutes)
     */
    protected int $breakDurationMinutes = 60;

    /**
     * Late tolerance in minutes (15 minutes)
     */
    protected int $lateToleranceMinutes = 15;

    /**
     * Perform check-in for a pegawai.
     *
     * @param array $data
     * @return Attendance
     * @throws \Exception
     */
    public function checkIn(array $data): Attendance
    {
        // Check for existing attendance today
        $existing = Attendance::where('pegawai_id', $data['pegawai_id'])
            ->where('tanggal', $data['tanggal'])
            ->first();

        if ($existing) {
            throw new \Exception('Sudah melakukan check-in hari ini.');
        }

        // Determine status kehadiran based on check-in time
        $checkInTime = Carbon::parse($data['check_in_time']);
        $workStart = Carbon::parse($this->workStartTime);

        $statusKehadiran = 'hadir';
        if ($checkInTime->gt($workStart->addMinutes($this->lateToleranceMinutes))) {
            $statusKehadiran = 'terlambat';
        } elseif ($checkInTime->gt($workStart)) {
            $statusKehadiran = 'terlambat_sedikit';
        }

        $data['status_kehadiran'] = $data['status_kehadiran'] ?? $statusKehadiran;
        $data['created_by'] = $data['created_by'] ?? 'system';

        return Attendance::create($data);
    }

    /**
     * Perform check-out for an attendance record.
     *
     * @param Attendance $attendance
     * @param array $data
     * @return Attendance
     * @throws \Exception
     */
    public function checkOut(Attendance $attendance, array $data): Attendance
    {
        // Check if already checked out
        if ($attendance->check_out_time) {
            throw new \Exception('Sudah melakukan check-out hari ini.');
        }

        $checkOutTime = Carbon::parse($data['check_out_time']);
        $workEnd = Carbon::parse($this->workEndTime);
        $overtimeThreshold = Carbon::parse($this->overtimeThreshold);

        // Calculate work duration
        $checkInTime = Carbon::parse($attendance->check_in_time);
        $totalMinutes = $checkInTime->diffInMinutes($checkOutTime);

        // Calculate effective work duration (excluding break)
        $effectiveMinutes = max(0, $totalMinutes - $this->breakDurationMinutes);

        // Determine if early checkout
        $isEarlyCheckout = $checkOutTime->lt($workEnd);

        // Determine if overtime
        $isOvertime = $checkOutTime->gt($overtimeThreshold);
        $overtimeMinutes = $isOvertime ? $overtimeThreshold->diffInMinutes($checkOutTime) : 0;

        $attendance->update([
            'check_out_time' => $data['check_out_time'],
            'check_out_method' => $data['check_out_method'] ?? 'manual',
            'check_out_latitude' => $data['check_out_latitude'] ?? null,
            'check_out_longitude' => $data['check_out_longitude'] ?? null,
            'check_out_accuracy' => $data['check_out_accuracy'] ?? null,
            'check_out_is_offsite' => $data['check_out_is_offsite'] ?? false,
            'check_out_offsite_reason' => $data['check_out_offsite_reason'] ?? null,
            'check_out_device_id' => $data['check_out_device_id'] ?? null,
            'check_out_ip_address' => $data['check_out_ip_address'] ?? null,
            'work_duration_minutes' => $totalMinutes,
            'is_early_checkout' => $isEarlyCheckout,
            'is_overtime' => $isOvertime,
            'calculated_overtime_minutes' => $overtimeMinutes,
            'updated_by' => 'system',
        ]);

        return $attendance->fresh();
    }

    /**
     * Get today's attendance for a pegawai.
     *
     * @param int $pegawaiId
     * @return Attendance|null
     */
    public function getTodayAttendance(int $pegawaiId): ?Attendance
    {
        return Attendance::where('pegawai_id', $pegawaiId)
            ->where('tanggal', today())
            ->first();
    }

    /**
     * Get monthly attendance for a pegawai.
     *
     * @param int $pegawaiId
     * @param string|null $month Format: Y-m (e.g., 2026-03)
     * @return \Illuminate\Database\Eloquent\Collection
     */
    public function getMonthlyAttendance(int $pegawaiId, ?string $month = null)
    {
        $month = $month ?? today()->format('Y-m');
        $startOfMonth = Carbon::parse($month . '-01')->startOfMonth();
        $endOfMonth = Carbon::parse($month . '-01')->endOfMonth();

        return Attendance::where('pegawai_id', $pegawaiId)
            ->whereBetween('tanggal', [$startOfMonth, $endOfMonth])
            ->orderBy('tanggal')
            ->get();
    }

    /**
     * Calculate work duration for an attendance record.
     *
     * @param Attendance $attendance
     * @return int Duration in minutes
     */
    public function calculateWorkDuration(Attendance $attendance): int
    {
        if (!$attendance->check_in_time || !$attendance->check_out_time) {
            return 0;
        }

        $checkIn = Carbon::parse($attendance->check_in_time);
        $checkOut = Carbon::parse($attendance->check_out_time);

        return (int) $checkIn->diffInMinutes($checkOut);
    }

    /**
     * Calculate effective work duration (excluding break time).
     *
     * @param int $totalMinutes
     * @return int
     */
    public function calculateEffectiveWorkDuration(int $totalMinutes): int
    {
        return max(0, $totalMinutes - $this->breakDurationMinutes);
    }

    /**
     * Determine if check-in is late.
     *
     * @param string $checkInTime
     * @return bool
     */
    public function isLate(string $checkInTime): bool
    {
        $checkIn = Carbon::parse($checkInTime);
        $workStart = Carbon::parse($this->workStartTime);

        return $checkIn->gt($workStart->addMinutes($this->lateToleranceMinutes));
    }

    /**
     * Determine if check-out is early.
     *
     * @param string $checkOutTime
     * @return bool
     */
    public function isEarlyCheckout(string $checkOutTime): bool
    {
        $checkOut = Carbon::parse($checkOutTime);
        $workEnd = Carbon::parse($this->workEndTime);

        return $checkOut->lt($workEnd);
    }

    /**
     * Calculate overtime minutes.
     *
     * @param string $checkOutTime
     * @return int
     */
    public function calculateOvertimeMinutes(string $checkOutTime): int
    {
        $checkOut = Carbon::parse($checkOutTime);
        $overtimeThreshold = Carbon::parse($this->overtimeThreshold);

        if ($checkOut->lte($overtimeThreshold)) {
            return 0;
        }

        return (int) $overtimeThreshold->diffInMinutes($checkOut);
    }

    /**
     * Get attendance statistics for a period.
     *
     * @param int $pegawaiId
     * @param string $startDate
     * @param string $endDate
     * @return array
     */
    public function getAttendanceStats(int $pegawaiId, string $startDate, string $endDate): array
    {
        $attendances = Attendance::where('pegawai_id', $pegawaiId)
            ->whereBetween('tanggal', [$startDate, $endDate])
            ->get();

        $totalDays = $attendances->count();
        $totalWorkMinutes = $attendances->sum('work_duration_minutes');
        $lateCount = $attendances->where('status_kehadiran', 'terlambat')->count();
        $earlyCheckoutCount = $attendances->where('is_early_checkout', true)->count();
        $overtimeMinutes = $attendances->sum('calculated_overtime_minutes');

        return [
            'total_days' => $totalDays,
            'total_work_hours' => round($totalWorkMinutes / 60, 2),
            'late_count' => $lateCount,
            'early_checkout_count' => $earlyCheckoutCount,
            'overtime_hours' => round($overtimeMinutes / 60, 2),
            'average_work_hours' => $totalDays > 0 ? round(($totalWorkMinutes / 60) / $totalDays, 2) : 0,
        ];
    }
}
