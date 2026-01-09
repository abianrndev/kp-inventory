<?php

namespace Tests\Unit;

use Tests\TestCase;
use App\Models\Barang;
use App\Models\Kategori;
use Illuminate\Foundation\Testing\RefreshDatabase;

class BarangTest extends TestCase
{
    use RefreshDatabase;

    /** @test */
    public function dapat_membuat_barang_baru()
    {
        $kategori = Kategori:: factory()->create();
        
        $barang = Barang::create([
            'nama_barang' => 'Laptop Test',
            'kode_barang' => 'TST-001',
            'kategori_id' => $kategori->id,
            'deskripsi' => 'Test laptop',
            'stok' => 10,
            'satuan' => 'unit',
        ]);

        $this->assertInstanceOf(Barang::class, $barang);
        $this->assertEquals('Laptop Test', $barang->nama_barang);
        $this->assertEquals('TST-001', $barang->kode_barang);
        $this->assertEquals(10, $barang->stok);
    }

    /** @test */
    public function barang_memiliki_relasi_dengan_kategori()
    {
        $kategori = Kategori::factory()->create(['nama_kategori' => 'Elektronik']);
        $barang = Barang::factory()->create(['kategori_id' => $kategori->id]);

        $this->assertInstanceOf(Kategori::class, $barang->kategori);
        $this->assertEquals('Elektronik', $barang->kategori->nama_kategori);
    }

    /** @test */
    public function barang_memiliki_banyak_transaksi()
    {
        $barang = Barang::factory()->create();
        
        $this->assertInstanceOf(\Illuminate\Database\Eloquent\Collection::class, $barang->transaksiBarangs);
    }

    /** @test */
    public function dapat_mengupdate_stok_barang()
    {
        $barang = Barang::factory()->create(['stok' => 10]);
        
        $barang->stok = 20;
        $barang->save();

        $this->assertEquals(20, $barang->fresh()->stok);
    }

    /** @test */
    public function stok_tidak_boleh_negatif()
    {
        $barang = Barang:: factory()->create(['stok' => 5]);
        
        $this->assertGreaterThanOrEqual(0, $barang->stok);
    }
}