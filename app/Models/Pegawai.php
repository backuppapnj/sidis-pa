<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

class Pegawai extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'pegawai';

    protected $fillable = [
        'nip',
        'nip_lama',
        'nama_lengkap',
        'gelar_depan',
        'gelar_belakang',
        'nama_display',
        'jabatan_id',
        'pangkat_golongan_id',
        'unit_kerja_id',
        'tempat_lahir',
        'tanggal_lahir',
        'jenis_kelamin',
        'agama',
        'status_perkawinan',
        'email',
        'email_kantor',
        'no_hp',
        'telepon_rumah',
        'alamat',
        'rt',
        'rw',
        'kelurahan',
        'kecamatan',
        'kota_kabupaten',
        'provinsi',
        'kode_pos',
        'status_pegawai',
        'jenis_kepegawaian',
        'tmt_cpns',
        'tmt_pns',
        'tmt_pangkat_akhir',
        'tmt_jabatan',
        'masa_kerja_tahun',
        'masa_kerja_bulan',
        'foto_path',
        'ttd_path',
        'emergency_nama',
        'emergency_hubungan',
        'emergency_telepon',
        'emergency_alamat',
        'is_active',
        'status_kepegawaian',
        'metadata',
        'custom_attributes',
        'keterangan',
    ];

    protected function casts(): array
    {
        return [
            'tanggal_lahir' => 'date',
            'tmt_cpns' => 'date',
            'tmt_pns' => 'date',
            'tmt_pangkat_akhir' => 'date',
            'tmt_jabatan' => 'date',
            'is_active' => 'boolean',
            'metadata' => 'array',
            'custom_attributes' => 'array',
        ];
    }

    // Relationships

    public function user(): HasOne
    {
        return $this->hasOne(User::class, 'pegawai_id');
    }

    public function jabatan(): BelongsTo
    {
        return $this->belongsTo(Jabatan::class);
    }

    public function pangkatGolongan(): BelongsTo
    {
        return $this->belongsTo(PangkatGolongan::class);
    }

    public function unitKerja(): BelongsTo
    {
        return $this->belongsTo(UnitKerja::class);
    }

    // Accessors

    public function getNamaLengkapAttribute(): string
    {
        $nama = '';
        if ($this->gelar_depan) {
            $nama .= $this->gelar_depan . ' ';
        }
        $nama .= $this->attributes['nama_lengkap'];
        if ($this->gelar_belakang) {
            $nama .= ', ' . $this->gelar_belakang;
        }
        return $nama;
    }
}
