<?php

namespace Tests\Unit;

use Tests\TestCase;
use App\Models\Kategori;
use App\Models\Barang;
use Illuminate\Foundation\Testing\RefreshDatabase;

class KategoriTest extends TestCase
{
    use RefreshDatabase;

    /** @test */
    public function dapat_membuat_kategori_baru()
    {
        $kategori = Kategori::create([
            'nama_kategori' => 'Elektronik',
            'deskripsi' => 'Barang elektronik',
        ]);

        $this->assertInstanceOf(Kategori::class, $kategori);
        $this->assertEquals('Elektronik', $kategori->nama_kategori);
        $this->assertDatabaseHas('kategoris', [
            'nama_kategori' => 'Elektronik',
        ]);
    }

    /** @test */
    public function kategori_memiliki_banyak_barang()
    {
        $kategori = Kategori::factory()->create();
        Barang::factory()->count(3)->create(['kategori_id' => $kategori->id]);

        $this->assertCount(3, $kategori->barangs);
        $this->assertInstanceOf(Barang::class, $kategori->barangs->first());
    }

    /** @test */
    public function dapat_menghapus_kategori()
    {
        $kategori = Kategori::factory()->create();
        $kategoriId = $kategori->id;

        $kategori->delete();

        $this->assertDatabaseMissing('kategoris', ['id' => $kategoriId]);
    }

    /** @test */
    public function nama_kategori_wajib_diisi()
    {
        $this->expectException(\Illuminate\Database\QueryException::class);
        
        Kategori::create([
            'nama_kategori' => null,
            'deskripsi' => 'Test',
        ]);
    }
}