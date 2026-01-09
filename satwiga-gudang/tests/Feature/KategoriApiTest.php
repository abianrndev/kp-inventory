<?php

namespace Tests\Feature;

use Tests\TestCase;
use App\Models\User;
use App\Models\Kategori;
use App\Models\Barang;
use Illuminate\Foundation\Testing\RefreshDatabase;

class KategoriApiTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @return $this
     */
    private function loginSebagaiAdmin()
    {
        /** @var User $admin */
        $admin = User::factory()->create(['role' => 'admin']);
        return $this->actingAs($admin, 'sanctum');
    }

    /**
     * @return $this
     */
    private function loginSebagaiClient()
    {
        /** @var User $client */
        $client = User::factory()->create(['role' => 'client']);
        return $this->actingAs($client, 'sanctum');
    }

    /** @test */
    public function dapat_melihat_daftar_semua_kategori()
    {
        Kategori::factory()->count(3)->create();

        $response = $this->loginSebagaiAdmin()
                         ->getJson('/api/kategoris');

        $response->assertStatus(200)
                 ->assertJsonStructure([
                     'status',
                     'data' => [
                         '*' => ['id', 'nama_kategori', 'deskripsi'],
                     ],
                 ])
                 ->assertJsonCount(3, 'data');
    }

    /** @test */
    public function admin_dapat_membuat_kategori_baru()
    {
        $response = $this->loginSebagaiAdmin()
                         ->postJson('/api/kategoris', [
                             'nama_kategori' => 'Elektronik',
                             'deskripsi' => 'Barang elektronik',
                         ]);

        $response->assertStatus(201)
                 ->assertJson([
                     'status' => 'success',
                     'data' => [
                         'nama_kategori' => 'Elektronik',
                     ],
                 ]);

        $this->assertDatabaseHas('kategoris', [
            'nama_kategori' => 'Elektronik',
        ]);
    }

    /** @test */
    public function client_tidak_dapat_membuat_kategori()
    {
        $response = $this->loginSebagaiClient()
                         ->postJson('/api/kategoris', [
                             'nama_kategori' => 'Elektronik',
                             'deskripsi' => 'Test',
                         ]);

        $response->assertStatus(403);
    }

    /** @test */
    public function admin_dapat_mengupdate_kategori()
    {
        $kategori = Kategori::factory()->create(['nama_kategori' => 'Nama Lama']);

        $response = $this->loginSebagaiAdmin()
                         ->putJson("/api/kategoris/{$kategori->id}", [
                             'nama_kategori' => 'Nama Baru',
                             'deskripsi' => 'Deskripsi baru',
                         ]);

        $response->assertStatus(200);
        $this->assertEquals('Nama Baru', $kategori->fresh()->nama_kategori);
    }

    /** @test */
    public function admin_dapat_menghapus_kategori_tanpa_barang()
    {
        $kategori = Kategori:: factory()->create();
        $kategoriId = $kategori->id;

        $response = $this->loginSebagaiAdmin()
                         ->deleteJson("/api/kategoris/{$kategori->id}");

        $response->assertStatus(200);
        $this->assertDatabaseMissing('kategoris', ['id' => $kategoriId]);
    }

    /** @test */
    public function tidak_dapat_menghapus_kategori_yang_masih_memiliki_barang()
    {
        $kategori = Kategori::factory()->create();
        Barang::factory()->create(['kategori_id' => $kategori->id]);

        $response = $this->loginSebagaiAdmin()
                         ->deleteJson("/api/kategoris/{$kategori->id}");

        $response->assertStatus(400)
                 ->assertJson([
                     'status' => 'error',
                 ]);

        $this->assertDatabaseHas('kategoris', ['id' => $kategori->id]);
    }

    /** @test */
    public function tidak_dapat_membuat_kategori_dengan_nama_duplikat()
    {
        Kategori::factory()->create(['nama_kategori' => 'Elektronik']);

        $response = $this->loginSebagaiAdmin()
                         ->postJson('/api/kategoris', [
                             'nama_kategori' => 'Elektronik',
                             'deskripsi' => 'Test',
                         ]);

        $response->assertStatus(422)
                 ->assertJsonValidationErrors(['nama_kategori']);
    }
}