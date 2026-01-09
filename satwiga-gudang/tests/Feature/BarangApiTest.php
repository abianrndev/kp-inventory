<?php

namespace Tests\Feature;

use Tests\TestCase;
use App\Models\User;
use App\Models\Barang;
use App\Models\Kategori;
use Illuminate\Foundation\Testing\RefreshDatabase;

class BarangApiTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        // Seed data yang diperlukan untuk setiap test
    }

    private function loginSebagaiAdmin()
    {
        /** @var User $admin */
        $admin = User::factory()->create(['role' => 'admin']);
        return $this->actingAs($admin, 'sanctum');
    }

    private function loginSebagaiClient()
    {
        /** @var User $client */
        $client = User:: factory()->create(['role' => 'client']);
        return $this->actingAs($client, 'sanctum');
    }

    /** @test */
    public function dapat_melihat_daftar_semua_barang()
    {
        // Buat kategori dulu
        $kategori = Kategori::factory()->create();
        
        // Buat barang dengan kategori yang sudah ada
        Barang:: factory()->count(5)->create([
            'kategori_id' => $kategori->id
        ]);

        $response = $this->loginSebagaiAdmin()
                         ->getJson('/api/barangs');

        $response->assertStatus(200)
                 ->assertJsonStructure([
                     'status',
                     'data' => [
                         '*' => ['id', 'nama_barang', 'kode_barang', 'stok', 'satuan'],
                     ],
                 ]);
    }

    /** @test */
    public function admin_dapat_membuat_barang_baru()
    {
        $kategori = Kategori::factory()->create();

        $response = $this->loginSebagaiAdmin()
                         ->postJson('/api/barangs', [
                             'nama_barang' => 'Laptop Dell',
                             'kategori_id' => $kategori->id,
                             'deskripsi' => 'Laptop untuk testing',
                             'stok' => 10,
                             'satuan' => 'unit',
                         ]);

        $response->assertStatus(201)
                 ->assertJsonPath('status', 'success')
                 ->assertJsonPath('data.nama_barang', 'Laptop Dell');

        $this->assertDatabaseHas('barangs', [
            'nama_barang' => 'Laptop Dell',
            'stok' => 10,
        ]);
    }

    /** @test */
    public function client_tidak_dapat_membuat_barang_baru()
    {
        $kategori = Kategori:: factory()->create();

        $response = $this->loginSebagaiClient()
                         ->postJson('/api/barangs', [
                             'nama_barang' => 'Laptop Dell',
                             'kategori_id' => $kategori->id,
                             'stok' => 10,
                             'satuan' => 'unit',
                         ]);

        $response->assertStatus(403);
    }

    /** @test */
    public function kode_barang_digenerate_otomatis()
    {
        $kategori = Kategori:: factory()->create(['nama_kategori' => 'Elektronik']);

        $response = $this->loginSebagaiAdmin()
                         ->postJson('/api/barangs', [
                             'nama_barang' => 'Laptop',
                             'kategori_id' => $kategori->id,
                             'stok' => 5,
                             'satuan' => 'unit',
                         ]);

        $response->assertStatus(201);
        
        $kodeBarang = $response->json('data.kode_barang');
        $this->assertNotEmpty($kodeBarang);
        // Cek format kode (3 huruf - 3 angka)
        $this->assertMatchesRegularExpression('/^[A-Z]{3}-\d{3}$/', $kodeBarang);
    }

    /** @test */
    public function admin_dapat_mengupdate_barang()
    {
        $kategori = Kategori::factory()->create();
        $barang = Barang::factory()->create([
            'nama_barang' => 'Nama Lama',
            'kategori_id' => $kategori->id
        ]);

        $response = $this->loginSebagaiAdmin()
                         ->putJson("/api/barangs/{$barang->id}", [
                             'nama_barang' => 'Nama Baru',
                             'kategori_id' => $barang->kategori_id,
                             'stok' => 20,
                             'satuan' => 'unit',
                         ]);

        $response->assertStatus(200);
        
        $barang->refresh();
        $this->assertEquals('Nama Baru', $barang->nama_barang);
        $this->assertEquals(20, $barang->stok);
    }

    /** @test */
    public function client_tidak_dapat_mengupdate_barang()
    {
        $barang = Barang::factory()->create();

        $response = $this->loginSebagaiClient()
                         ->putJson("/api/barangs/{$barang->id}", [
                             'nama_barang' => 'Nama Baru',
                             'kategori_id' => $barang->kategori_id,
                             'stok' => 20,
                             'satuan' => 'unit',
                         ]);

        $response->assertStatus(403);
    }

    /** @test */
    public function admin_dapat_menghapus_barang_tanpa_transaksi()
    {
        $barang = Barang::factory()->create();
        $barangId = $barang->id;

        $response = $this->loginSebagaiAdmin()
                         ->deleteJson("/api/barangs/{$barang->id}");

        $response->assertStatus(200);
        $this->assertDatabaseMissing('barangs', ['id' => $barangId]);
    }

    /** @test */
    public function client_tidak_dapat_menghapus_barang()
    {
        $barang = Barang::factory()->create();

        $response = $this->loginSebagaiClient()
                         ->deleteJson("/api/barangs/{$barang->id}");

        $response->assertStatus(403);
    }

    /** @test */
    public function tidak_dapat_membuat_barang_tanpa_nama()
    {
        $kategori = Kategori::factory()->create();

        $response = $this->loginSebagaiAdmin()
                         ->postJson('/api/barangs', [
                             'nama_barang' => '',
                             'kategori_id' => $kategori->id,
                             'stok' => 10,
                             'satuan' => 'unit',
                         ]);

        $response->assertStatus(422)
                 ->assertJsonValidationErrors(['nama_barang']);
    }

    /** @test */
    public function tidak_dapat_membuat_barang_dengan_stok_negatif()
    {
        $kategori = Kategori::factory()->create();

        $response = $this->loginSebagaiAdmin()
                         ->postJson('/api/barangs', [
                             'nama_barang' => 'Test',
                             'kategori_id' => $kategori->id,
                             'stok' => -5,
                             'satuan' => 'unit',
                         ]);

        $response->assertStatus(422)
                 ->assertJsonValidationErrors(['stok']);
    }
}