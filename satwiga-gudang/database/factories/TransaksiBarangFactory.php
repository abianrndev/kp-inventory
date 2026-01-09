<?php

namespace Database\Factories;

use App\Models\TransaksiBarang;
use App\Models\Barang;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

class TransaksiBarangFactory extends Factory
{
    protected $model = TransaksiBarang::class;

    public function definition(): array
    {
        $barang = Barang::factory()->create();
        $user = User::factory()->create();
        
        return [
            'barang_id' => $barang->id,
            'user_id' => $user->id,
            'jenis_transaksi' => fake()->randomElement(['masuk', 'keluar']),
            'jumlah' => fake()->numberBetween(1, 10),
            'tanggal_transaksi' => fake()->date(),
            'keterangan' => fake()->sentence(),
        ];
    }
}