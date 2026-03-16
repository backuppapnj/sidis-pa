<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Migration: attendance table
 * SPBE Classification: TERBATAS - Contains attendance records and work patterns
 * SPBE Compliance: Perpres 95/2018 - Data Protection (Pasal 9)
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('attendance', function (Blueprint $table) {
            $table->id();

            // Foreign keys
            $table->foreignId('pegawai_id')->constrained('pegawai')->onDelete('cascade');
            $table->foreignId('user_id')->constrained('users')->onDelete('cascade');
            $table->foreignId('unit_kerja_id')->constrained('unit_kerja')->onDelete('restrict');

            // Date and time
            $table->date('tanggal');
            $table->time('check_in_time')->nullable();
            $table->time('check_out_time')->nullable();
            $table->integer('work_duration_minutes')->nullable();

            // Status
            $table->enum('status_kehadiran', [
                'hadir',
                'terlambat',
                'sangat_terlambat',
                'pulang_cepat',
                'izin',
                'sakit',
                'cuti',
                'dinas_luar',
                'alpa'
            ])->default('hadir');

            // Check-in details
            $table->enum('check_in_method', ['qr_code', 'manual', 'admin', 'mobile'])->nullable();
            $table->string('check_in_qr_token', 255)->nullable()->index();
            $table->string('check_in_device_id', 100)->nullable();
            $table->string('check_in_device_type', 50)->nullable();
            $table->string('check_in_ip_address', 45)->nullable();
            $table->decimal('check_in_latitude', 10, 8)->nullable();
            $table->decimal('check_in_longitude', 11, 8)->nullable();
            $table->decimal('check_in_accuracy', 8, 2)->nullable();
            $table->boolean('check_in_is_offsite')->default(false);
            $table->string('check_in_offsite_reason', 255)->nullable();

            // Check-out details
            $table->enum('check_out_method', ['qr_code', 'manual', 'admin', 'mobile'])->nullable();
            $table->string('check_out_qr_token', 255)->nullable()->index();
            $table->string('check_out_device_id', 100)->nullable();
            $table->string('check_out_device_type', 50)->nullable();
            $table->string('check_out_ip_address', 45)->nullable();
            $table->decimal('check_out_latitude', 10, 8)->nullable();
            $table->decimal('check_out_longitude', 11, 8)->nullable();
            $table->decimal('check_out_accuracy', 8, 2)->nullable();
            $table->boolean('check_out_is_offsite')->default(false);
            $table->string('check_out_offsite_reason', 255)->nullable();

            // Overtime
            $table->integer('overtime_minutes')->default(0);
            $table->string('overtime_reason', 255)->nullable();
            $table->boolean('overtime_approved')->default(false);
            $table->foreignId('overtime_approved_by')->nullable()->constrained('users')->onDelete('set null');
            $table->timestamp('overtime_approved_at')->nullable();

            // Correction
            $table->boolean('is_corrected')->default(false);
            $table->foreignId('corrected_by')->nullable()->constrained('users')->onDelete('set null');
            $table->timestamp('corrected_at')->nullable();
            $table->text('correction_reason')->nullable();
            $table->json('original_values')->nullable();

            // Notes
            $table->text('catatan')->nullable();
            $table->string('created_by', 50)->default('system');
            $table->string('updated_by', 50)->default('system');

            $table->timestamps();
            $table->softDeletes();

            // Indexes
            $table->index('pegawai_id');
            $table->index('user_id');
            $table->index('unit_kerja_id');
            $table->index('tanggal');
            $table->unique(['pegawai_id', 'tanggal']);
            $table->index(['pegawai_id', 'tanggal']);
            $table->index('status_kehadiran');
            $table->index('check_in_time');
            $table->index('check_out_time');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('attendance');
    }
};
