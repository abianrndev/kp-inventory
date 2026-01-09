<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Barang;
use App\Models\Kategori;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;

class BarangController extends Controller
{
    public function index(Request $request)
    {
        $query = Barang::with('kategori');

        if ($request->has('kategori_id')) {
            $query->where('kategori_id', $request->kategori_id);
        }

        if ($request->has('search')) {
            $search = $request->search;
            $query->where(function($q) use ($search) {
                $q->where('nama_barang', 'like', "%{$search}%")
                  ->orWhere('kode_barang', 'like', "%{$search}%");
            });
        }

        $barangs = $query->get();

        return response()->json([
            'status' => 'success',
            'data' => $barangs
        ]);
    }

    /**
     * Generate kode barang otomatis berdasarkan kategori
     * Format: [3_HURUF_KATEGORI]-[NOMOR_URUT]
     * Contoh: ELK-001, FRN-002, ATK-015
     */
    private function generateKodeBarang($kategori_id)
    {
        $kategori = Kategori:: find($kategori_id);
        
        if (!$kategori) {
            return 'BRG-001';
        }

        // Ambil 3 huruf pertama dari nama kategori dan uppercase
        $prefix = strtoupper(substr($kategori->nama_kategori, 0, 3));
        
        // Cari kode barang terakhir dengan prefix yang sama
        $lastBarang = Barang::where('kode_barang', 'like', $prefix . '-%')
            ->orderBy('kode_barang', 'desc')
            ->first();

        if ($lastBarang) {
            // Extract nomor dari kode terakhir
            $lastNumber = (int) substr($lastBarang->kode_barang, strlen($prefix) + 1);
            $newNumber = $lastNumber + 1;
        } else {
            $newNumber = 1;
        }

        // Format:  PREFIX-001, PREFIX-002, dst
        return $prefix . '-' .  str_pad($newNumber, 3, '0', STR_PAD_LEFT);
    }

    /**
     * Get next kode barang (untuk preview di frontend)
     */
    public function getNextKode(Request $request)
    {
        if (!$request->has('kategori_id')) {
            return response()->json([
                'status' => 'error',
                'message' => 'Kategori ID required'
            ], 400);
        }

        $kodeBarang = $this->generateKodeBarang($request->kategori_id);

        return response()->json([
            'status' => 'success',
            'kode_barang' => $kodeBarang
        ]);
    }

    public function store(Request $request)
    {
        if (!$request->user()->isAdmin()) {
            return response()->json([
                'status' => 'error',
                'message' => 'Akses ditolak.  Hanya admin yang dapat menambah barang.'
            ], 403);
        }

        $validator = Validator::make($request->all(), [
            'nama_barang' => 'required|string|max:255',
            'kategori_id' => 'required|exists:kategoris,id',
            'deskripsi' => 'nullable|string',
            'stok' => 'required|integer|min:0',
            'satuan' => 'required|string|max:50',
        ], [
            'nama_barang.required' => 'Nama barang wajib diisi',
            'kategori_id. required' => 'Kategori wajib dipilih',
            'kategori_id.exists' => 'Kategori tidak valid',
            'stok.required' => 'Stok wajib diisi',
            'stok.min' => 'Stok tidak boleh negatif',
            'satuan.required' => 'Satuan wajib diisi',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status' => 'error',
                'message' => 'Validasi gagal',
                'errors' => $validator->errors()
            ], 422);
        }

        // Generate kode barang otomatis
        $kodeBarang = $this->generateKodeBarang($request->kategori_id);

        // Cek apakah kode sudah ada (double check)
        $attempts = 0;
        while (Barang::where('kode_barang', $kodeBarang)->exists() && $attempts < 10) {
            $kodeBarang = $this->generateKodeBarang($request->kategori_id);
            $attempts++;
        }

        $barang = Barang::create([
            'nama_barang' => $request->nama_barang,
            'kode_barang' => $kodeBarang,
            'kategori_id' => $request->kategori_id,
            'deskripsi' => $request->deskripsi,
            'stok' => $request->stok,
            'satuan' => $request->satuan,
        ]);

        $barang->load('kategori');

        return response()->json([
            'status' => 'success',
            'message' => 'Barang berhasil ditambahkan dengan kode: ' . $kodeBarang,
            'data' => $barang
        ], 201);
    }

    public function show($id)
    {
        $barang = Barang:: with('kategori')->find($id);

        if (!$barang) {
            return response()->json([
                'status' => 'error',
                'message' => 'Barang tidak ditemukan'
            ], 404);
        }

        return response()->json([
            'status' => 'success',
            'data' => $barang
        ]);
    }

    public function update(Request $request, $id)
    {
        if (!$request->user()->isAdmin()) {
            return response()->json([
                'status' => 'error',
                'message' => 'Akses ditolak. Hanya admin yang dapat mengubah barang.'
            ], 403);
        }

        $barang = Barang::find($id);

        if (!$barang) {
            return response()->json([
                'status' => 'error',
                'message' => 'Barang tidak ditemukan'
            ], 404);
        }

        $validator = Validator::make($request->all(), [
            'nama_barang' => 'required|string|max:255',
            'kategori_id' => 'required|exists:kategoris,id',
            'deskripsi' => 'nullable|string',
            'stok' => 'required|integer|min:0',
            'satuan' => 'required|string|max:50',
        ], [
            'nama_barang.required' => 'Nama barang wajib diisi',
            'kategori_id. required' => 'Kategori wajib dipilih',
            'kategori_id.exists' => 'Kategori tidak valid',
            'stok. required' => 'Stok wajib diisi',
            'stok.min' => 'Stok tidak boleh negatif',
            'satuan.required' => 'Satuan wajib diisi',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status' => 'error',
                'message' => 'Validasi gagal',
                'errors' => $validator->errors()
            ], 422);
        }

        // Jika kategori berubah, generate kode baru
        if ($request->kategori_id != $barang->kategori_id) {
            $kodeBarang = $this->generateKodeBarang($request->kategori_id);
            $barang->kode_barang = $kodeBarang;
        }

        $barang->update([
            'nama_barang' => $request->nama_barang,
            'kategori_id' => $request->kategori_id,
            'deskripsi' => $request->deskripsi,
            'stok' => $request->stok,
            'satuan' => $request->satuan,
        ]);

        $barang->load('kategori');

        return response()->json([
            'status' => 'success',
            'message' => 'Barang berhasil diubah',
            'data' => $barang
        ]);
    }

    public function destroy(Request $request, $id)
    {
        if (!$request->user()->isAdmin()) {
            return response()->json([
                'status' => 'error',
                'message' => 'Akses ditolak. Hanya admin yang dapat menghapus barang.'
            ], 403);
        }

        $barang = Barang::find($id);

        if (!$barang) {
            return response()->json([
                'status' => 'error',
                'message' => 'Barang tidak ditemukan'
            ], 404);
        }

        if ($barang->transaksiBarangs()->count() > 0) {
            return response()->json([
                'status' => 'error',
                'message' => 'Barang tidak dapat dihapus karena masih memiliki transaksi'
            ], 400);
        }

        $barang->delete();

        return response()->json([
            'status' => 'success',
            'message' => 'Barang berhasil dihapus'
        ]);
    }
}