<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Migration: pegawai table and users table update
 * SPBE Classification: TERBATAS - Contains PII and sensitive employee data
 */
return new class extends Migration
{
    public function up(): void
    {
        // pegawai table
        Schema::create('pegawai', function (Blueprint $table) {
            $table->id();
            $table->string('nip', 18)->unique();
            $table->string('nip_lama', 18)->nullable()->index();
            $table->string('nama_lengkap', 100);
            $table->string('gelar_depan', 20)->nullable();
            $table->string('gelar_belakang', 20)->nullable();
            $table->string('nama_display', 150)->nullable();

            $table->foreignId('jabatan_id')->constrained('jabatan')->onDelete('restrict');
            $table->foreignId('pangkat_golongan_id')->constrained('pangkat_golongan')->onDelete('restrict');
            $table->foreignId('unit_kerja_id')->constrained('unit_kerja')->onDelete('restrict');

            $table->string('tempat_lahir', 50)->nullable();
            $table->date('tanggal_lahir')->nullable();
            $table->enum('jenis_kelamin', ['L', 'P'])->nullable();
            $table->string('agama', 20)->nullable();
            $table->string('status_perkawinan', 20)->nullable();

            $table->string('email', 100)->nullable();
            $table->string('email_kantor', 100)->nullable();
            $table->string('no_hp', 15)->nullable();
            $table->string('telepon_rumah', 20)->nullable();

            $table->text('alamat')->nullable();
            $table->string('rt', 5)->nullable();
            $table->string('rw', 5)->nullable();
            $table->string('kelurahan', 50)->nullable();
            $table->string('kecamatan', 50)->nullable();
            $table->string('kota_kabupaten', 50)->nullable();
            $table->string('provinsi', 50)->nullable();
            $table->string('kode_pos', 10)->nullable();

            $table->enum('status_pegawai', ['PNS', 'PPPK', 'PTT', 'HL', 'THL'])->default('PNS');
            $table->enum('jenis_kepegawaian', ['pns_polri', 'pns_tni', 'pns_umum'])->nullable();
            $table->date('tmt_cpns')->nullable();
            $table->date('tmt_pns')->nullable();
            $table->date('tmt_pangkat_akhir')->nullable();
            $table->date('tmt_jabatan')->nullable();
            $table->integer('masa_kerja_tahun')->default(0);
            $table->integer('masa_kerja_bulan')->default(0);

            $table->string('foto_path', 255)->nullable();
            $table->string('ttd_path', 255)->nullable();

            $table->string('emergency_nama', 100)->nullable();
            $table->string('emergency_hubungan', 30)->nullable();
            $table->string('emergency_telepon', 20)->nullable();
            $table->string('emergency_alamat', 255)->nullable();

            $table->boolean('is_active')->default(true);
            $table->string('status_kepegawaian', 20)->default('aktif');
            $table->json('metadata')->nullable();
            $table->json('custom_attributes')->nullable();
            $table->text('keterangan')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index('nama_lengkap');
            $table->index('jabatan_id');
            $table->index('pangkat_golongan_id');
            $table->index('unit_kerja_id');
            $table->index('status_pegawai');
            $table->index('is_active');
        });

        // Update users table
        Schema::table('users', function (Blueprint $table) {
            $table->foreignId('pegawai_id')->nullable()->after('id')->constrained('pegawai')->onDelete('set null');
            $table->string('username', 50)->nullable()->unique()->after('email');
            $table->string('nip', 18)->nullable()->unique()->after('username');
            $table->string('phone', 20)->nullable()->after('nip');
            $table->string('avatar', 255)->nullable()->after('phone');
            $table->json('roles_cached')->nullable()->after('avatar');
            $table->json('permissions_cached')->nullable()->after('roles_cached');
            $table->timestamp('last_login_at')->nullable()->after('remember_token');
            $table->string('last_login_ip', 45)->nullable()->after('last_login_at');
            $table->integer('failed_login_attempts')->default(0)->after('last_login_ip');
            $table->timestamp('locked_until')->nullable()->after('failed_login_attempts');
            $table->string('session_id', 100)->nullable()->after('locked_until');
            $table->boolean('is_locked')->default(false)->after('session_id');
            $table->boolean('force_password_change')->default(false)->after('is_locked');
            $table->timestamp('last_password_change')->nullable()->after('force_password_change');
            $table->timestamp('password_expires_at')->nullable()->after('last_password_change');
            $table->boolean('is_active')->default(true)->after('password_expires_at');
            $table->string('status', 20)->default('pending')->after('is_active');
            $table->text('suspension_reason')->nullable()->after('status');
            $table->json('preferences')->nullable()->after('suspension_reason');
            $table->json('metadata')->nullable()->after('preferences');
            $table->softDeletes();

            $table->index('pegawai_id');
            $table->index('nip');
            $table->index('username');
            $table->index('last_login_at');
            $table->index('is_active');
            $table->index('status');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropForeign(['pegawai_id']);
            $table->dropColumn([
                'pegawai_id', 'username', 'nip', 'phone', 'avatar', 'roles_cached', 'permissions_cached',
                'last_login_at', 'last_login_ip', 'failed_login_attempts', 'locked_until',
                'session_id', 'is_locked', 'force_password_change', 'last_password_change',
                'password_expires_at', 'is_active', 'status', 'suspension_reason',
                'preferences', 'metadata', 'deleted_at'
            ]);
        });

        Schema::dropIfExists('pegawai');
    }
};
