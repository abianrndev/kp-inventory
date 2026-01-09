<?php

namespace Tests\Feature;

use Tests\TestCase;
use App\Models\User;
use App\Models\Barang;
use App\Models\Kategori;
use App\Models\TransaksiBarang;
use Illuminate\Foundation\Testing\RefreshDatabase;

class TransaksiBarangApiTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @return $this
     */
    private function loginSebagaiAdmin()
    {
        /** @var User $admin */
        $admin = User::factory()->createOne(['role' => 'admin']);
        
        return $this->actingAs($admin, 'sanctum');
    }

    /**
     * @return $this
     */
    private function loginSebagaiClient()
    {
        /** @var User $client */
        $client = User::factory()->createOne(['role' => 'client']);
        
        return $this->actingAs($client, 'sanctum');
    }

    /** @test */
    public function dapat_melihat_daftar_semua_transaksi()
    {
        $kategori = Kategori::factory()->create();
        $barang = Barang::factory()->create(['kategori_id' => $kategori->id]);
        $user = User::factory()->create();

        TransaksiBarang:: factory()->count(5)->create([
            'barang_id' => $barang->id,
            'user_id' => $user->id,
        ]);

        $response = $this->loginSebagaiAdmin()
                         ->getJson('/api/transaksi-barangs');

        $response->assertStatus(200)
                 ->assertJsonStructure([
                     'status',
                     'data' => [
                         '*' => ['id', 'jenis_transaksi', 'jumlah'],
                     ],
                 ]);
    }

    /** @test */
    public function dapat_membuat_transaksi_masuk_dan_menambah_stok()
    {
        $kategori = Kategori::factory()->create();
        $barang = Barang::factory()->create([
            'kategori_id' => $kategori->id,
            'stok' => 10
        ]);

        $response = $this->loginSebagaiAdmin()
                         ->postJson('/api/transaksi-barangs', [
                             'barang_id' => $barang->id,
                             'jenis_transaksi' => 'masuk',
                             'jumlah' => 5,
                             'tanggal_transaksi' => now()->format('Y-m-d'),
                             'keterangan' => 'Pembelian barang baru',
                         ]);

        $response->assertStatus(201);

        $barang->refresh();
        $this->assertEquals(15, $barang->stok);
    }

    /** @test */
    public function dapat_membuat_transaksi_keluar_dan_mengurangi_stok()
    {
        $kategori = Kategori::factory()->create();
        $barang = Barang::factory()->create([
            'kategori_id' => $kategori->id,
            'stok' => 10
        ]);

        $response = $this->loginSebagaiAdmin()
                         ->postJson('/api/transaksi-barangs', [
                             'barang_id' => $barang->id,
                             'jenis_transaksi' => 'keluar',
                             'jumlah' => 3,
                             'tanggal_transaksi' => now()->format('Y-m-d'),
                             'keterangan' => 'Barang keluar',
                         ]);

        $response->assertStatus(201);
        
        $barang->refresh();
        $this->assertEquals(7, $barang->stok);
    }

    /** @test */
    public function tidak_dapat_membuat_transaksi_keluar_jika_stok_tidak_cukup()
    {
        $kategori = Kategori:: factory()->create();
        $barang = Barang::factory()->create([
            'kategori_id' => $kategori->id,
            'stok' => 5
        ]);

        $response = $this->loginSebagaiAdmin()
                         ->postJson('/api/transaksi-barangs', [
                             'barang_id' => $barang->id,
                             'jenis_transaksi' => 'keluar',
                             'jumlah' => 10,
                             'tanggal_transaksi' => now()->format('Y-m-d'),
                         ]);

        $response->assertStatus(400);
        
        $barang->refresh();
        $this->assertEquals(5, $barang->stok);
    }

    /** @test */
    public function admin_dapat_menghapus_transaksi_dan_mengembalikan_stok()
    {
        $kategori = Kategori::factory()->create();
        $barang = Barang::factory()->create([
            'kategori_id' => $kategori->id,
            'stok' => 10
        ]);
        
        /** @var User $admin */
        $admin = User::factory()->createOne(['role' => 'admin']);
        
        $transaksi = TransaksiBarang::create([
            'barang_id' => $barang->id,
            'user_id' => $admin->id,
            'jenis_transaksi' => 'masuk',
            'jumlah' => 5,
            'tanggal_transaksi' => now(),
            'keterangan' => 'Test',
        ]);

        $barang->increment('stok', 5);

        $response = $this->actingAs($admin, 'sanctum')
                         ->deleteJson("/api/transaksi-barangs/{$transaksi->id}");

        $response->assertStatus(200);
        
        $barang->refresh();
        $this->assertEquals(10, $barang->stok);
    }

    /** @test */
    public function client_tidak_dapat_menghapus_transaksi()
    {
        $kategori = Kategori::factory()->create();
        $barang = Barang::factory()->create(['kategori_id' => $kategori->id]);
        $user = User::factory()->create();
        
        $transaksi = TransaksiBarang::factory()->create([
            'barang_id' => $barang->id,
            'user_id' => $user->id,
        ]);

        $response = $this->loginSebagaiClient()
                         ->deleteJson("/api/transaksi-barangs/{$transaksi->id}");

        $response->assertStatus(403);
    }

    /** @test */
    public function tidak_dapat_membuat_transaksi_tanpa_barang()
    {
        $response = $this->loginSebagaiAdmin()
                         ->postJson('/api/transaksi-barangs', [
                             'jenis_transaksi' => 'masuk',
                             'jumlah' => 5,
                             'tanggal_transaksi' => now()->format('Y-m-d'),
                         ]);

        $response->assertStatus(422)
                 ->assertJsonValidationErrors(['barang_id']);
    }

    /** @test */
    public function tidak_dapat_membuat_transaksi_dengan_jumlah_nol()
    {
        $kategori = Kategori::factory()->create();
        $barang = Barang::factory()->create(['kategori_id' => $kategori->id]);

        $response = $this->loginSebagaiAdmin()
                         ->postJson('/api/transaksi-barangs', [
                             'barang_id' => $barang->id,
                             'jenis_transaksi' => 'masuk',
                             'jumlah' => 0,
                             'tanggal_transaksi' => now()->format('Y-m-d'),
                         ]);

        $response->assertStatus(422)
                 ->assertJsonValidationErrors(['jumlah']);
    }

    /** @test */
    // public function client_hanya_dapat_melihat_transaksi_milik_sendiri()
    // {
    //     /** @var User $client */
    //     $client = User::factory()->createOne(['role' => 'client']);
        
    //     /** @var User $adminUser */
    //     $adminUser = User::factory()->createOne(['role' => 'admin']);

    //     $kategori = Kategori:: factory()->create();
    //     $barang = Barang::factory()->create(['kategori_id' => $kategori->id]);

    //     TransaksiBarang::factory()->count(2)->create([
    //         'user_id' => $client->id,
    //         'barang_id' => $barang->id,
    //     ]);
        
    //     TransaksiBarang:: factory()->count(3)->create([
    //         'user_id' => $adminUser->id,
    //         'barang_id' => $barang->id,
    //     ]);

    //     $response = $this->actingAs($client, 'sanctum')
    //                      ->getJson('/api/transaksi-barangs');

    //     $response->assertStatus(200)
    //              ->assertJsonCount(2, 'data');
    // }
}