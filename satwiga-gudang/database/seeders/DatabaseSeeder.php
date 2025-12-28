<?php

namespace Database\Seeders;

use App\Models\User;
use App\Models\Kategori;
use App\Models\Barang;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // Buat user admin
        User::create([
            'name' => 'Admin Gudang',
            'email' => 'admin@gudang.com',
            'password' => bcrypt('password'),
            'role' => 'admin',
        ]);

        // Buat user client
        User::create([
            'name' => 'Staff',
            'email' => 'client@gudang.com',
            'password' => bcrypt('password'),
            'role' => 'client',
        ]);

        // Buat kategori
        $kategoris = [
            ['nama_kategori' => 'Elektronik', 'deskripsi' => 'Barang elektronik dan gadget'],
            ['nama_kategori' => 'Furniture', 'deskripsi' => 'Perabotan dan furniture kantor'],
            ['nama_kategori' => 'Alat Tulis', 'deskripsi' => 'Perlengkapan tulis menulis dan kantor'],
            ['nama_kategori' => 'Komputer', 'deskripsi' => 'Perangkat komputer dan aksesoris'],
        ];

        foreach ($kategoris as $kategori) {
            Kategori::create($kategori);
        }

        // Buat beberapa barang sample
        $barangs = [
            [
                'nama_barang' => 'Laptop Dell Inspiron 15',
                'kode_barang' => 'ELK001',
                'kategori_id' => 1,
                'deskripsi' => 'Laptop Dell Inspiron 15 - Intel Core i5',
                'stok' => 10,
                'satuan' => 'unit',
            ],
            [
                'nama_barang' => 'Kursi Kantor Ergonomis',
                'kode_barang' => 'FUR001',
                'kategori_id' => 2,
                'deskripsi' => 'Kursi kantor dengan sandaran ergonomis',
                'stok' => 15,
                'satuan' => 'unit',
            ],
            [
                'nama_barang' => 'Pulpen Pilot',
                'kode_barang' => 'ATK001',
                'kategori_id' => 3,
                'deskripsi' => 'Pulpen pilot warna biru',
                'stok' => 100,
                'satuan' => 'pcs',
            ],
            [
                'nama_barang' => 'Mouse Wireless',
                'kode_barang' => 'KMP001',
                'kategori_id' => 4,
                'deskripsi' => 'Mouse wireless Logitech',
                'stok' => 25,
                'satuan' => 'unit',
            ],
        ];

        foreach ($barangs as $barang) {
            Barang::create($barang);
        }
    }
}