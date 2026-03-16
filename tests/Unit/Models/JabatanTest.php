<?php

namespace Tests\Unit\Models;

use App\Models\Jabatan;
use App\Models\Pegawai;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class JabatanTest extends TestCase
{
    use RefreshDatabase;

    /** @test */
    public function it_has_correct_fillable_attributes(): void
    {
        $jabatan = new Jabatan();

        $this->assertEquals(
            ['nama', 'level', 'deskripsi'],
            $jabatan->getFillable()
        );
    }

    /** @test */
    public function it_has_many_pegawai(): void
    {
        $jabatan = Jabatan::factory()->create();
        Pegawai::factory()->count(3)->create(['jabatan_id' => $jabatan->id]);

        $this->assertCount(3, $jabatan->pegawai);
        $this->assertInstanceOf(Pegawai::class, $jabatan->pegawai->first());
    }

    /** @test */
    public function it_can_be_ordered_by_level(): void
    {
        Jabatan::factory()->create(['nama' => 'Staf', 'level' => 10]);
        Jabatan::factory()->create(['nama' => 'Ketua', 'level' => 1]);
        Jabatan::factory()->create(['nama' => 'Hakim', 'level' => 4]);

        $ordered = Jabatan::orderBy('level')->get();

        $this->assertEquals('Ketua', $ordered[0]->nama);
        $this->assertEquals('Hakim', $ordered[1]->nama);
        $this->assertEquals('Staf', $ordered[2]->nama);
    }

    /** @test */
    public function it_requires_unique_nama(): void
    {
        Jabatan::factory()->create(['nama' => 'Ketua Pengadilan']);

        $this->expectException(\Illuminate\Database\UniqueConstraintViolationException::class);
        Jabatan::factory()->create(['nama' => 'Ketua Pengadilan']);
    }

    /** @test */
    public function it_has_factory(): void
    {
        $jabatan = Jabatan::factory()->make();

        $this->assertInstanceOf(Jabatan::class, $jabatan);
        $this->assertNotNull($jabatan->nama);
        $this->assertNotNull($jabatan->level);
    }
}
