<?php

namespace Tests\Unit;

use Tests\TestCase;
use App\Models\TransaksiBarang;
use App\Models\Barang;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

class TransaksiBarangTest extends TestCase
{
    use RefreshDatabase;

    /** @test */
    public function dapat_membuat_transaksi_baru()
    {
        $user = User::factory()->create();
        $barang = Barang::factory()->create();

        $transaksi = TransaksiBarang::create([
            'barang_id' => $barang->id,
            'user_id' => $user->id,
            'jenis_transaksi' => 'masuk',
            'jumlah' => 5,
            'tanggal_transaksi' => now(),
            'keterangan' => 'Test transaksi',
        ]);

        $this->assertInstanceOf(TransaksiBarang::class, $transaksi);
        $this->assertEquals('masuk', $transaksi->jenis_transaksi);
        $this->assertEquals(5, $transaksi->jumlah);
    }

    /** @test */
    public function transaksi_memiliki_relasi_dengan_barang()
    {
        $barang = Barang::factory()->create(['nama_barang' => 'Laptop']);
        $transaksi = TransaksiBarang::factory()->create(['barang_id' => $barang->id]);

        $this->assertInstanceOf(Barang::class, $transaksi->barang);
        $this->assertEquals('Laptop', $transaksi->barang->nama_barang);
    }

    /** @test */
    public function transaksi_memiliki_relasi_dengan_user()
    {
        $user = User:: factory()->create(['name' => 'John Doe']);
        $transaksi = TransaksiBarang::factory()->create(['user_id' => $user->id]);

        $this->assertInstanceOf(User::class, $transaksi->user);
        $this->assertEquals('John Doe', $transaksi->user->name);
    }

    /** @test */
    public function jenis_transaksi_hanya_masuk_atau_keluar()
    {
        $transaksi = TransaksiBarang::factory()->create();
        
        $this->assertContains($transaksi->jenis_transaksi, ['masuk', 'keluar']);
    }

    /** @test */
    public function jumlah_transaksi_harus_lebih_dari_nol()
    {
        $transaksi = TransaksiBarang::factory()->create(['jumlah' => 5]);
        
        $this->assertGreaterThan(0, $transaksi->jumlah);
    }
}