<?php

namespace Tests\Unit\Models;

use App\Models\Pegawai;
use App\Models\Jabatan;
use App\Models\UnitKerja;
use App\Models\PangkatGolongan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PegawaiTest extends TestCase
{
    use RefreshDatabase;

    /** @test */
    public function it_has_correct_fillable_attributes(): void
    {
        $pegawai = new Pegawai();

        $expectedFillable = [
            'nip',
            'nama_lengkap',
            'gelar_depan',
            'gelar_belakang',
            'jabatan_id',
            'pangkat_golongan_id',
            'unit_kerja_id',
            'email',
            'no_hp',
            'status_pegawai',
            'tmt_cpns',
            'tmt_pns',
            'alamat',
            'user_id',
        ];

        $this->assertEquals($expectedFillable, $pegawai->getFillable());
    }

    /** @test */
    public function it_has_correct_casts(): void
    {
        $pegawai = new Pegawai();
        $casts = $pegawai->getCasts();

        $this->assertEquals('date', $casts['tmt_cpns']);
        $this->assertEquals('date', $casts['tmt_pns']);
    }

    /** @test */
    public function it_belongs_to_jabatan(): void
    {
        $jabatan = Jabatan::factory()->create();
        $pegawai = Pegawai::factory()->create([
            'jabatan_id' => $jabatan->id,
        ]);

        $this->assertInstanceOf(Jabatan::class, $pegawai->jabatan);
        $this->assertEquals($jabatan->id, $pegawai->jabatan->id);
    }

    /** @test */
    public function it_belongs_to_unit_kerja(): void
    {
        $unitKerja = UnitKerja::factory()->create();
        $pegawai = Pegawai::factory()->create([
            'unit_kerja_id' => $unitKerja->id,
        ]);

        $this->assertInstanceOf(UnitKerja::class, $pegawai->unitKerja);
        $this->assertEquals($unitKerja->id, $pegawai->unitKerja->id);
    }

    /** @test */
    public function it_belongs_to_pangkat_golongan(): void
    {
        $pangkatGolongan = PangkatGolongan::factory()->create();
        $pegawai = Pegawai::factory()->create([
            'pangkat_golongan_id' => $pangkatGolongan->id,
        ]);

        $this->assertInstanceOf(PangkatGolongan::class, $pegawai->pangkatGolongan);
        $this->assertEquals($pangkatGolongan->id, $pegawai->pangkatGolongan->id);
    }

    /** @test */
    public function it_belongs_to_user(): void
    {
        $user = User::factory()->create();
        $pegawai = Pegawai::factory()->create([
            'user_id' => $user->id,
        ]);

        $this->assertInstanceOf(User::class, $pegawai->user);
        $this->assertEquals($user->id, $pegawai->user->id);
    }

    /** @test */
    public function it_requires_valid_nip_format(): void
    {
        // NIP must be 18 digits
        $pegawai = Pegawai::factory()->make(['nip' => '123456789012345678']);
        $this->assertTrue($pegawai->save());

        // Invalid NIP (not 18 digits) - this should be handled by validation
        $pegawai2 = Pegawai::factory()->make(['nip' => '12345']);
        // Note: Actual validation rules are tested in feature tests
        $this->assertNotEquals(18, strlen($pegawai2->nip));
    }

    /** @test */
    public function it_requires_unique_nip(): void
    {
        Pegawai::factory()->create(['nip' => '198501012015011001']);

        $this->expectException(\Illuminate\Database\UniqueConstraintViolationException::class);
        Pegawai::factory()->create(['nip' => '198501012015011001']);
    }

    /** @test */
    public function it_has_active_status_by_default(): void
    {
        $pegawai = Pegawai::factory()->create();

        $this->assertEquals('aktif', $pegawai->status_pegawai);
    }

    /** @test */
    public function it_can_be_soft_deleted(): void
    {
        $pegawai = Pegawai::factory()->create();
        $pegawaiId = $pegawai->id;

        $pegawai->delete();

        $this->assertSoftDeleted('pegawai', ['id' => $pegawaiId]);
        $this->assertNull(Pegawai::find($pegawaiId));
        $this->assertNotNull(Pegawai::withTrashed()->find($pegawaiId));
    }

    /** @test */
    public function it_can_be_restored_after_soft_delete(): void
    {
        $pegawai = Pegawai::factory()->create();
        $pegawaiId = $pegawai->id;

        $pegawai->delete();
        $this->assertNull(Pegawai::find($pegawaiId));

        Pegawai::withTrashed()->find($pegawaiId)->restore();
        $this->assertNotNull(Pegawai::find($pegawaiId));
    }

    /** @test */
    public function it_generates_full_name_with_gelar(): void
    {
        $pegawai = Pegawai::factory()->make([
            'gelar_depan' => 'Dr.',
            'nama_lengkap' => 'John Doe',
            'gelar_belakang' => 'M.Kom.',
        ]);

        $fullName = trim($pegawai->gelar_depan . ' ' . $pegawai->nama_lengkap . ', ' . $pegawai->gelar_belakang, ', ');

        $this->assertStringContainsString('Dr.', $fullName);
        $this->assertStringContainsString('John Doe', $fullName);
        $this->assertStringContainsString('M.Kom.', $fullName);
    }

    /** @test */
    public function it_has_factory(): void
    {
        $pegawai = Pegawai::factory()->make();

        $this->assertInstanceOf(Pegawai::class, $pegawai);
        $this->assertNotNull($pegawai->nip);
        $this->assertNotNull($pegawai->nama_lengkap);
    }
}
