<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Migration: events and event_attendance tables
 * SPBE Classification: TERBATAS - Event attendance data
 * SPBE Compliance: Perpres 95/2018
 */
return new class extends Migration
{
    public function up(): void
    {
        // events table
        Schema::create('events', function (Blueprint $table) {
            $table->id();

            $table->string('kode_event', 50)->unique();
            $table->string('nama_event', 200);
            $table->text('deskripsi')->nullable();

            $table->enum('tipe_event', [
                'apel_senin',
                'apel_jumat',
                'briefing',
                'rapat',
                'dinas_luar',
                'pelatihan',
                'workshop',
                'seminar',
                'lainnya'
            ]);
            $table->string('kategori', 50)->nullable();

            $table->foreignId('unit_kerja_id')->constrained('unit_kerja')->onDelete('restrict');
            $table->string('lokasi', 255)->nullable();
            $table->text('alamat_lengkap')->nullable();
            $table->decimal('latitude', 10, 8)->nullable();
            $table->decimal('longitude', 11, 8)->nullable();
            $table->integer('radius_presensi_meter')->default(100);

            $table->date('tanggal_mulai');
            $table->date('tanggal_selesai')->nullable();
            $table->time('waktu_mulai');
            $table->time('waktu_selesai')->nullable();
            $table->integer('durasi_menit')->nullable();

            $table->boolean('qr_code_enabled')->default(true);
            $table->string('qr_code_token', 255)->nullable()->index();
            $table->timestamp('qr_code_expires_at')->nullable();
            $table->integer('qr_code_refresh_interval')->default(30);
            $table->enum('qr_code_type', ['static', 'rotating'])->default('rotating');

            $table->integer('check_in_window_before')->default(30);
            $table->integer('check_in_window_after')->default(30);
            $table->integer('check_out_window_before')->default(30);
            $table->integer('check_out_window_after')->default(60);
            $table->boolean('mandatory_check_out')->default(false);
            $table->boolean('allow_remote_attendance')->default(false);
            $table->boolean('require_approval')->default(false);

            $table->enum('participant_type', ['all', 'specific', 'unit'])->default('all');
            $table->integer('expected_participants')->nullable();
            $table->integer('min_participants')->nullable();

            $table->foreignId('created_by')->constrained('users')->onDelete('restrict');
            $table->foreignId('updated_by')->nullable()->constrained('users')->onDelete('set null');
            $table->string('penyelenggara', 200)->nullable();
            $table->string('kontak_penyelenggara', 100)->nullable();

            $table->enum('status', ['draft', 'published', 'ongoing', 'completed', 'cancelled', 'postponed'])->default('draft');
            $table->text('cancellation_reason')->nullable();
            $table->timestamp('published_at')->nullable();
            $table->timestamp('started_at')->nullable();
            $table->timestamp('completed_at')->nullable();

            $table->text('catatan')->nullable();
            $table->json('attachments')->nullable();
            $table->json('custom_fields')->nullable();
            $table->json('metadata')->nullable();

            $table->timestamps();
            $table->softDeletes();

            $table->index('kode_event');
            $table->index('tipe_event');
            $table->index('kategori');
            $table->index('unit_kerja_id');
            $table->index('tanggal_mulai');
            $table->index('tanggal_selesai');
            $table->index('status');
            $table->index('created_by');
            $table->index(['tanggal_mulai', 'status']);
            $table->index(['unit_kerja_id', 'status']);
        });

        // event_attendance table
        Schema::create('event_attendance', function (Blueprint $table) {
            $table->id();

            $table->foreignId('event_id')->constrained('events')->onDelete('cascade');
            $table->foreignId('pegawai_id')->constrained('pegawai')->onDelete('cascade');
            $table->foreignId('user_id')->constrained('users')->onDelete('cascade');

            $table->enum('kehadiran', ['hadir', 'izin', 'sakit', 'alfa', 'terlambat', 'dispensasi'])->default('alfa');
            $table->enum('status_kehadiran', ['required', 'optional', 'invited'])->default('required');

            $table->timestamp('check_in_at')->nullable();
            $table->enum('check_in_method', ['qr_code', 'manual', 'admin', 'mobile'])->nullable();
            $table->string('check_in_qr_token', 255)->nullable()->index();
            $table->string('check_in_device_id', 100)->nullable();
            $table->string('check_in_ip_address', 45)->nullable();
            $table->decimal('check_in_latitude', 10, 8)->nullable();
            $table->decimal('check_in_longitude', 11, 8)->nullable();
            $table->decimal('check_in_accuracy', 8, 2)->nullable();
            $table->boolean('check_in_is_offsite')->default(false);
            $table->string('check_in_offsite_reason', 255)->nullable();

            $table->timestamp('check_out_at')->nullable();
            $table->enum('check_out_method', ['qr_code', 'manual', 'admin', 'mobile'])->nullable();
            $table->string('check_out_qr_token', 255)->nullable()->index();
            $table->string('check_out_device_id', 100)->nullable();
            $table->string('check_out_ip_address', 45)->nullable();
            $table->decimal('check_out_latitude', 10, 8)->nullable();
            $table->decimal('check_out_longitude', 11, 8)->nullable();
            $table->decimal('check_out_accuracy', 8, 2)->nullable();
            $table->boolean('check_out_is_offsite')->default(false);
            $table->string('check_out_offsite_reason', 255)->nullable();

            $table->integer('durasi_menit')->nullable();
            $table->integer('keterlambatan_menit')->default(0);
            $table->integer('pulang_cepat_menit')->default(0);

            $table->enum('approval_status', ['pending', 'approved', 'rejected'])->default('approved');
            $table->foreignId('approved_by')->nullable()->constrained('users')->onDelete('set null');
            $table->timestamp('approved_at')->nullable();
            $table->text('rejection_reason')->nullable();

            $table->boolean('is_corrected')->default(false);
            $table->foreignId('corrected_by')->nullable()->constrained('users')->onDelete('set null');
            $table->timestamp('corrected_at')->nullable();
            $table->text('correction_reason')->nullable();
            $table->json('original_values')->nullable();

            $table->text('catatan')->nullable();
            $table->string('created_by', 50)->default('system');
            $table->string('updated_by', 50)->default('system');
            $table->json('metadata')->nullable();

            $table->timestamps();
            $table->softDeletes();

            $table->index('event_id');
            $table->index('pegawai_id');
            $table->index('user_id');
            $table->index(['event_id', 'pegawai_id']);
            $table->index('kehadiran');
            $table->index('check_in_at');
            $table->index('check_out_at');
            $table->index('approval_status');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('event_attendance');
        Schema::dropIfExists('events');
    }
};
