<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Jabatan extends Model
{
    use HasFactory;
    protected $table = 'jabatan';

    protected $fillable = [
        'kode',
        'nama_jabatan',
        'nama_jabatan_en',
        'deskripsi',
        'parent_id',
        'level',
        'tunjangan_jabatan',
        'is_eselon',
        'eselon_level',
        'is_active',
        'sort_order',
        'metadata',
    ];
}
