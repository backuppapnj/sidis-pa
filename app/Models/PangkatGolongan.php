<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class PangkatGolongan extends Model
{
    use HasFactory;
    protected $table = 'pangkat_golongan';

    protected $fillable = [
        'kode',
        'nama_pangkat',
        'golongan',
        'ruang',
        'level',
        'gaji_pokok_min',
        'gaji_pokok_max',
        'syarat_kenaikan',
        'masa_kerja_min_tahun',
        'is_active',
        'sort_order',
        'metadata',
    ];
}
