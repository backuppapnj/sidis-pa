<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Attendance Model - SIKADIS
 *
 * SPBE Classification: TERBATAS
 * Contains attendance records and work patterns
 *
 * @property int $id
 * @property int $pegawai_id
 * @property int $user_id
 * @property int $unit_kerja_id
 * @property \Carbon\Carbon $tanggal
 * @property string|null $check_in_time
 * @property string|null $check_out_time
 * @property int|null $work_duration_minutes
 * @property string $status_kehadiran
 * @property string|null $check_in_method
 * @property string|null $check_in_qr_token
 * @property string|null $check_in_device_id
 * @property string|null $check_in_device_type
 * @property string|null $check_in_ip_address
 * @property float|null $check_in_latitude
 * @property float|null $check_in_longitude
 * @property float|null $check_in_accuracy
 * @property bool $check_in_is_offsite
 * @property string|null $check_in_offsite_reason
 * @property string|null $check_out_method
 * @property string|null $check_out_qr_token
 * @property string|null $check_out_device_id
 * @property string|null $check_out_device_type
 * @property string|null $check_out_ip_address
 * @property float|null $check_out_latitude
 * @property float|null $check_out_longitude
 * @property float|null $check_out_accuracy
 * @property bool $check_out_is_offsite
 * @property string|null $check_out_offsite_reason
 * @property int $overtime_minutes
 * @property string|null $overtime_reason
 * @property bool $overtime_approved
 * @property int|null $overtime_approved_by
 * @property \Carbon\Carbon|null $overtime_approved_at
 * @property bool $is_corrected
 * @property int|null $corrected_by
 * @property \Carbon\Carbon|null $corrected_at
 * @property string|null $correction_reason
 * @property array|null $original_values
 * @property string|null $catatan
 * @property string $created_by
 * @property string $updated_by
 */
class Attendance extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'attendance';

    protected $fillable = [
        'pegawai_id',
        'user_id',
        'unit_kerja_id',
        'tanggal',
        'check_in_time',
        'check_out_time',
        'work_duration_minutes',
        'status_kehadiran',
        'check_in_method',
        'check_in_qr_token',
        'check_in_device_id',
        'check_in_device_type',
        'check_in_ip_address',
        'check_in_latitude',
        'check_in_longitude',
        'check_in_accuracy',
        'check_in_is_offsite',
        'check_in_offsite_reason',
        'check_out_method',
        'check_out_qr_token',
        'check_out_device_id',
        'check_out_device_type',
        'check_out_ip_address',
        'check_out_latitude',
        'check_out_longitude',
        'check_out_accuracy',
        'check_out_is_offsite',
        'check_out_offsite_reason',
        'overtime_minutes',
        'overtime_reason',
        'overtime_approved',
        'overtime_approved_by',
        'overtime_approved_at',
        'is_corrected',
        'corrected_by',
        'corrected_at',
        'correction_reason',
        'original_values',
        'catatan',
        'created_by',
        'updated_by',
    ];

    protected function casts(): array
    {
        return [
            'tanggal' => 'date',
            'check_in_latitude' => 'decimal:8',
            'check_in_longitude' => 'decimal:8',
            'check_in_accuracy' => 'decimal:2',
            'check_in_is_offsite' => 'boolean',
            'check_out_latitude' => 'decimal:8',
            'check_out_longitude' => 'decimal:8',
            'check_out_accuracy' => 'decimal:2',
            'check_out_is_offsite' => 'boolean',
            'overtime_minutes' => 'integer',
            'overtime_approved' => 'boolean',
            'overtime_approved_at' => 'datetime',
            'is_corrected' => 'boolean',
            'corrected_at' => 'datetime',
            'original_values' => 'array',
        ];
    }

    // ============================================
    // Relationships
    // ============================================

    public function pegawai(): BelongsTo
    {
        return $this->belongsTo(Pegawai::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function unitKerja(): BelongsTo
    {
        return $this->belongsTo(UnitKerja::class);
    }

    public function overtimeApprover(): BelongsTo
    {
        return $this->belongsTo(User::class, 'overtime_approved_by');
    }

    public function corrector(): BelongsTo
    {
        return $this->belongsTo(User::class, 'corrected_by');
    }

    // ============================================
    // Scopes
    // ============================================

    public function scopeToday($query)
    {
        return $query->where('tanggal', today());
    }

    public function scopeThisWeek($query)
    {
        return $query->whereBetween('tanggal', [
            now()->startOfWeek(),
            now()->endOfWeek(),
        ]);
    }

    public function scopeThisMonth($query)
    {
        return $query->whereMonth('tanggal', now()->month)
            ->whereYear('tanggal', now()->year);
    }

    public function scopeByStatus($query, string $status)
    {
        return $query->where('status_kehadiran', $status);
    }

    public function scopeLate($query)
    {
        return $query->whereIn('status_kehadiran', ['terlambat', 'sangat_terlambat']);
    }

    public function scopeOnTime($query)
    {
        return $query->where('status_kehadiran', 'hadir');
    }

    public function scopeOffsite($query)
    {
        return $query->where('check_in_is_offsite', true);
    }

    public function scopeWithOvertime($query)
    {
        return $query->where('overtime_minutes', '>', 0);
    }

    public function scopeCorrected($query)
    {
        return $query->where('is_corrected', true);
    }

    public function scopeForPegawai($query, int $pegawaiId)
    {
        return $query->where('pegawai_id', $pegawaiId);
    }

    public function scopeDateRange($query, $startDate, $endDate)
    {
        return $query->whereBetween('tanggal', [$startDate, $endDate]);
    }

    // ============================================
    // Accessors
    // ============================================

    /**
     * Get work duration in hours.
     */
    public function getWorkDurationHoursAttribute(): ?float
    {
        return $this->work_duration_minutes ? round($this->work_duration_minutes / 60, 2) : null;
    }

    /**
     * Calculate effective work minutes (excluding lunch break).
     */
    public function getEffectiveWorkMinutesAttribute(): ?int
    {
        if (!$this->work_duration_minutes) {
            return null;
        }

        // Subtract 1 hour lunch break if worked more than 5 hours
        $lunchBreak = $this->work_duration_minutes > 300 ? 60 : 0;

        return $this->work_duration_minutes - $lunchBreak;
    }

    /**
     * Check if check-in was on time (before or at 08:00).
     */
    public function getIsOnTimeAttribute(): bool
    {
        if (!$this->check_in_time) {
            return false;
        }

        return $this->check_in_time <= '08:00:00';
    }

    /**
     * Check if check-in was late (after 08:00 but before 08:30).
     */
    public function getIsLateAttribute(): bool
    {
        if (!$this->check_in_time) {
            return false;
        }

        return $this->check_in_time > '08:00:00' && $this->check_in_time <= '08:30:00';
    }

    /**
     * Check if check-in was very late (after 08:30).
     */
    public function getIsVeryLateAttribute(): bool
    {
        if (!$this->check_in_time) {
            return false;
        }

        return $this->check_in_time > '08:30:00';
    }

    /**
     * Check if check-out was early (before 16:00).
     */
    public function getIsEarlyCheckoutAttribute(): bool
    {
        if (!$this->check_out_time) {
            return false;
        }

        return $this->check_out_time < '16:00:00';
    }

    /**
     * Check if there was overtime (after 16:30).
     */
    public function getIsOvertimeAttribute(): bool
    {
        if (!$this->check_out_time) {
            return false;
        }

        return $this->check_out_time > '16:30:00';
    }

    /**
     * Get overtime minutes based on check-out time.
     */
    public function getCalculatedOvertimeMinutesAttribute(): int
    {
        if (!$this->check_out_time || $this->check_out_time <= '16:30:00') {
            return 0;
        }

        // Calculate minutes after 16:30
        $checkOutParts = explode(':', $this->check_out_time);
        $checkOutMinutes = ((int) $checkOutParts[0] * 60) + (int) $checkOutParts[1];
        $standardEndMinutes = (16 * 60) + 30; // 16:30 = 990 minutes

        return max(0, $checkOutMinutes - $standardEndMinutes);
    }

    /**
     * Get late minutes based on check-in time.
     */
    public function getLateMinutesAttribute(): int
    {
        if (!$this->check_in_time || $this->check_in_time <= '08:00:00') {
            return 0;
        }

        // Calculate minutes after 08:00
        $checkInParts = explode(':', $this->check_in_time);
        $checkInMinutes = ((int) $checkInParts[0] * 60) + (int) $checkInParts[1];
        $standardStartMinutes = 8 * 60; // 08:00 = 480 minutes

        return max(0, $checkInMinutes - $standardStartMinutes);
    }

    /**
     * Get status badge color for UI.
     */
    public function getStatusBadgeColorAttribute(): string
    {
        return match ($this->status_kehadiran) {
            'hadir' => 'green',
            'terlambat' => 'yellow',
            'sangat_terlambat' => 'red',
            'pulang_cepat' => 'orange',
            'izin', 'sakit', 'cuti' => 'blue',
            'dinas_luar' => 'purple',
            'alpa' => 'gray',
            default => 'gray',
        };
    }

    /**
     * Get status label in Indonesian.
     */
    public function getStatusLabelAttribute(): string
    {
        return match ($this->status_kehadiran) {
            'hadir' => 'Hadir',
            'terlambat' => 'Terlambat',
            'sangat_terlambat' => 'Sangat Terlambat',
            'pulang_cepat' => 'Pulang Cepat',
            'izin' => 'Izin',
            'sakit' => 'Sakit',
            'cuti' => 'Cuti',
            'dinas_luar' => 'Dinas Luar',
            'alpa' => 'Tanpa Keterangan',
            default => $this->status_kehadiran,
        };
    }

    // ============================================
    // Helper Methods
    // ============================================

    /**
     * Determine attendance status based on check-in time.
     */
    public static function determineStatus(?string $checkInTime): string
    {
        if (!$checkInTime) {
            return 'alpa';
        }

        if ($checkInTime <= '08:00:00') {
            return 'hadir';
        }

        if ($checkInTime <= '08:30:00') {
            return 'terlambat';
        }

        return 'sangat_terlambat';
    }

    /**
     * Calculate work duration in minutes between check-in and check-out.
     */
    public static function calculateWorkDuration(?string $checkInTime, ?string $checkOutTime): ?int
    {
        if (!$checkInTime || !$checkOutTime) {
            return null;
        }

        $checkInParts = explode(':', $checkInTime);
        $checkOutParts = explode(':', $checkOutTime);

        $checkInMinutes = ((int) $checkInParts[0] * 60) + (int) $checkInParts[1];
        $checkOutMinutes = ((int) $checkOutParts[0] * 60) + (int) $checkOutParts[1];

        return max(0, $checkOutMinutes - $checkInMinutes);
    }
}
