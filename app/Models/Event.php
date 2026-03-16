<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Event extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'events';

    protected $fillable = [
        'kode_event',
        'nama_event',
        'deskripsi',
        'tipe_event',
        'kategori',
        'unit_kerja_id',
        'lokasi',
        'alamat_lengkap',
        'latitude',
        'longitude',
        'radius_presensi_meter',
        'tanggal_mulai',
        'tanggal_selesai',
        'waktu_mulai',
        'waktu_selesai',
        'durasi_menit',
        'qr_code_enabled',
        'qr_code_token',
        'qr_code_expires_at',
        'qr_code_refresh_interval',
        'qr_code_type',
        'check_in_window_before',
        'check_in_window_after',
        'check_out_window_before',
        'check_out_window_after',
        'mandatory_check_out',
        'allow_remote_attendance',
        'require_approval',
        'participant_type',
        'expected_participants',
        'min_participants',
        'created_by',
        'updated_by',
        'penyelenggara',
        'kontak_penyelenggara',
        'status',
        'cancellation_reason',
        'published_at',
        'started_at',
        'completed_at',
        'catatan',
        'attachments',
        'custom_fields',
        'metadata',
    ];

    protected function casts(): array
    {
        return [
            'tanggal_mulai' => 'date',
            'tanggal_selesai' => 'date',
            'waktu_mulai' => 'datetime:H:i:s',
            'waktu_selesai' => 'datetime:H:i:s',
            'qr_code_enabled' => 'boolean',
            'qr_code_expires_at' => 'datetime',
            'mandatory_check_out' => 'boolean',
            'allow_remote_attendance' => 'boolean',
            'require_approval' => 'boolean',
            'published_at' => 'datetime',
            'started_at' => 'datetime',
            'completed_at' => 'datetime',
            'latitude' => 'decimal:8',
            'longitude' => 'decimal:8',
            'attachments' => 'array',
            'custom_fields' => 'array',
            'metadata' => 'array',
        ];
    }

    // Relationships

    public function unitKerja(): BelongsTo
    {
        return $this->belongsTo(UnitKerja::class, 'unit_kerja_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function updater(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    public function attendances(): HasMany
    {
        return $this->hasMany(EventAttendance::class, 'event_id');
    }

    // Scopes

    public function scopeByStatus($query, string $status)
    {
        return $query->where('status', $status);
    }

    public function scopeByTipe($query, string $tipe)
    {
        return $query->where('tipe_event', $tipe);
    }

    public function scopePublished($query)
    {
        return $query->where('status', 'published');
    }

    public function scopeUpcoming($query)
    {
        return $query->where('tanggal_mulai', '>=', today())
            ->whereIn('status', ['published', 'ongoing']);
    }

    public function scopeToday($query)
    {
        return $query->whereDate('tanggal_mulai', today());
    }

    public function scopeOngoing($query)
    {
        return $query->where('status', 'ongoing');
    }

    public function scopeCompleted($query)
    {
        return $query->where('status', 'completed');
    }

    public function scopeQrCodeEnabled($query)
    {
        return $query->where('qr_code_enabled', true);
    }

    // Accessors

    public function getIsQrCodeActiveAttribute(): bool
    {
        if (!$this->qr_code_enabled) {
            return false;
        }

        if ($this->qr_code_expires_at && $this->qr_code_expires_at->isPast()) {
            return false;
        }

        return true;
    }

    public function getIsQrCodeExpiredAttribute(): bool
    {
        if (!$this->qr_code_enabled || !$this->qr_code_expires_at) {
            return false;
        }

        return $this->qr_code_expires_at->isPast();
    }

    public function getIsTodayAttribute(): bool
    {
        return $this->tanggal_mulai->isToday();
    }

    public function getIsUpcomingAttribute(): bool
    {
        return $this->tanggal_mulai->isFuture() && in_array($this->status, ['published', 'ongoing']);
    }

    public function getIsOngoingAttribute(): bool
    {
        return $this->status === 'ongoing';
    }

    public function getIsCompletedAttribute(): bool
    {
        return $this->status === 'completed';
    }

    public function getIsCancelledAttribute(): bool
    {
        return $this->status === 'cancelled';
    }
}
