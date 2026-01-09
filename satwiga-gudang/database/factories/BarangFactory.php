<?php

namespace Database\Factories;

use App\Models\Barang;
use App\Models\Kategori;
use Illuminate\Database\Eloquent\Factories\Factory;

class BarangFactory extends Factory
{
    protected $model = Barang::class;

    public function definition(): array
    {
        $kategori = Kategori::factory()->create();
        
        return [
            'nama_barang' => fake()->words(3, true),
            'kode_barang' => strtoupper(fake()->bothify('??? -###')),
            'kategori_id' => $kategori->id,
            'deskripsi' => fake()->sentence(),
            'stok' => fake()->numberBetween(5, 100),
            'satuan' => fake()->randomElement(['unit', 'pcs', 'box', 'kg']),
        ];
    }
}