<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class EventAttendance extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'event_attendance';

    protected $fillable = [
        'event_id',
        'pegawai_id',
        'user_id',
        'kehadiran',
        'status_kehadiran',
        'check_in_at',
        'check_in_method',
        'check_in_qr_token',
        'check_in_device_id',
        'check_in_ip_address',
        'check_in_latitude',
        'check_in_longitude',
        'check_in_accuracy',
        'check_in_is_offsite',
        'check_in_offsite_reason',
        'check_out_at',
        'check_out_method',
        'check_out_qr_token',
        'check_out_device_id',
        'check_out_ip_address',
        'check_out_latitude',
        'check_out_longitude',
        'check_out_accuracy',
        'check_out_is_offsite',
        'check_out_offsite_reason',
        'durasi_menit',
        'keterlambatan_menit',
        'pulang_cepat_menit',
        'approval_status',
        'approved_by',
        'approved_at',
        'rejection_reason',
        'is_corrected',
        'corrected_by',
        'corrected_at',
        'correction_reason',
        'catatan',
        'created_by',
        'updated_by',
        'metadata',
    ];

    protected function casts(): array
    {
        return [
            'check_in_at' => 'datetime',
            'check_out_at' => 'datetime',
            'approved_at' => 'datetime',
            'corrected_at' => 'datetime',
            'check_in_latitude' => 'decimal:8',
            'check_in_longitude' => 'decimal:8',
            'check_in_accuracy' => 'decimal:2',
            'check_out_latitude' => 'decimal:8',
            'check_out_longitude' => 'decimal:8',
            'check_out_accuracy' => 'decimal:2',
            'check_in_is_offsite' => 'boolean',
            'check_out_is_offsite' => 'boolean',
            'is_corrected' => 'boolean',
            'metadata' => 'array',
        ];
    }

    // Relationships

    public function event(): BelongsTo
    {
        return $this->belongsTo(Event::class, 'event_id');
    }

    public function pegawai(): BelongsTo
    {
        return $this->belongsTo(Pegawai::class, 'pegawai_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public function corrector(): BelongsTo
    {
        return $this->belongsTo(User::class, 'corrected_by');
    }

    // Scopes

    public function scopeByKehadiran($query, string $kehadiran)
    {
        return $query->where('kehadiran', $kehadiran);
    }

    public function scopePresent($query)
    {
        return $query->where('kehadiran', 'hadir');
    }

    public function scopeAbsent($query)
    {
        return $query->where('kehadiran', 'alfa');
    }

    public function scopeLate($query)
    {
        return $query->where('kehadiran', 'terlambat');
    }

    public function scopeApproved($query)
    {
        return $query->where('approval_status', 'approved');
    }

    public function scopePendingApproval($query)
    {
        return $query->where('approval_status', 'pending');
    }

    // Accessors

    public function getIsPresentAttribute(): bool
    {
        return in_array($this->kehadiran, ['hadir', 'terlambat', 'dispensasi']);
    }

    public function getIsAbsentAttribute(): bool
    {
        return $this->kehadiran === 'alfa';
    }

    public function getIsLateAttribute(): bool
    {
        return $this->kehadiran === 'terlambat';
    }

    public function getDurationHoursAttribute(): ?float
    {
        if (!$this->durasi_menit) {
            return null;
        }

        return round($this->durasi_menit / 60, 2);
    }
}
