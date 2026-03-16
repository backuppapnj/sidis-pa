<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Migration: Master data tables (jabatan, pangkat_golongan, unit_kerja)
 * SPBE Classification: INTERNAL - Master reference data
 * SPBE Compliance: Perpres 95/2018
 */
return new class extends Migration
{
    public function up(): void
    {
        // jabatan table
        Schema::create('jabatan', function (Blueprint $table) {
            $table->id();
            $table->string('kode', 20)->unique();
            $table->string('nama_jabatan', 100);
            $table->string('nama_jabatan_en', 100)->nullable();
            $table->text('deskripsi')->nullable();
            $table->foreignId('parent_id')->nullable()->constrained('jabatan')->onDelete('set null');
            $table->integer('level')->default(0);
            $table->decimal('tunjangan_jabatan', 15, 2)->default(0);
            $table->boolean('is_eselon')->default(false);
            $table->integer('eselon_level')->nullable();
            $table->boolean('is_active')->default(true);
            $table->integer('sort_order')->default(0);
            $table->json('metadata')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index('kode');
            $table->index('parent_id');
            $table->index('is_active');
        });

        // pangkat_golongan table
        Schema::create('pangkat_golongan', function (Blueprint $table) {
            $table->id();
            $table->string('kode', 10)->unique();
            $table->string('nama_pangkat', 100);
            $table->string('golongan', 5);
            $table->string('ruang', 2);
            $table->integer('level')->default(0);
            $table->decimal('gaji_pokok_min', 15, 2)->default(0);
            $table->decimal('gaji_pokok_max', 15, 2)->default(0);
            $table->text('syarat_kenaikan')->nullable();
            $table->integer('masa_kerja_min_tahun')->default(0);
            $table->boolean('is_active')->default(true);
            $table->integer('sort_order')->default(0);
            $table->json('metadata')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index('kode');
            $table->index('golongan');
            $table->index('ruang');
            $table->index('level');
        });

        // unit_kerja table
        Schema::create('unit_kerja', function (Blueprint $table) {
            $table->id();
            $table->string('kode', 20)->unique();
            $table->string('nama_unit_kerja', 150);
            $table->string('nama_unit_kerja_en', 150)->nullable();
            $table->text('deskripsi')->nullable();
            $table->foreignId('parent_id')->nullable()->constrained('unit_kerja')->onDelete('set null');
            $table->integer('level')->default(0);
            $table->string('jenis_unit', 30);
            $table->string('alamat', 255)->nullable();
            $table->string('telepon', 20)->nullable();
            $table->string('email', 100)->nullable();
            $table->string('website', 100)->nullable();
            $table->string('provinsi', 50)->nullable();
            $table->string('kota_kabupaten', 50)->nullable();
            $table->string('kecamatan', 50)->nullable();
            $table->string('kelurahan', 50)->nullable();
            $table->string('kode_pos', 10)->nullable();
            $table->decimal('latitude', 10, 8)->nullable();
            $table->decimal('longitude', 11, 8)->nullable();
            $table->integer('radius_presensi_meter')->default(100);
            $table->boolean('is_active')->default(true);
            $table->integer('sort_order')->default(0);
            $table->json('metadata')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index('kode');
            $table->index('parent_id');
            $table->index('jenis_unit');
            $table->index('provinsi');
            $table->index('kota_kabupaten');
            $table->index('is_active');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('unit_kerja');
        Schema::dropIfExists('pangkat_golongan');
        Schema::dropIfExists('jabatan');
    }
};
