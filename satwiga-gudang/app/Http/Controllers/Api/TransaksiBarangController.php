<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\TransaksiBarang;
use App\Models\Barang;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

class TransaksiBarangController extends Controller
{
    public function index(Request $request)
    {
        $query = TransaksiBarang::with(['barang.kategori', 'user']);

        // Filter untuk client - hanya melihat transaksi sendiri
        if ($request->user()->isClient()) {
            $query->where('user_id', $request->user()->id);
        }

        // Filter berdasarkan jenis transaksi
        if ($request->has('jenis_transaksi')) {
            $query->where('jenis_transaksi', $request->jenis_transaksi);
        }

        // Filter berdasarkan tanggal
        if ($request->has('tanggal_mulai')) {
            $query->whereDate('tanggal_transaksi', '>=', $request->tanggal_mulai);
        }

        if ($request->has('tanggal_selesai')) {
            $query->whereDate('tanggal_transaksi', '<=', $request->tanggal_selesai);
        }

        $transaksis = $query->orderBy('created_at', 'desc')->get();

        return response()->json([
            'status' => 'success',
            'data' => $transaksis
        ]);
    }

    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'barang_id' => 'required|exists:barangs,id',
            'jenis_transaksi' => 'required|in:masuk,keluar',
            'jumlah' => 'required|integer|min:1',
            'tanggal_transaksi' => 'required|date',
            'keterangan' => 'nullable|string',
        ], [
            'barang_id.required' => 'Barang wajib dipilih',
            'barang_id.exists' => 'Barang tidak valid',
            'jenis_transaksi.required' => 'Jenis transaksi wajib dipilih',
            'jenis_transaksi.in' => 'Jenis transaksi harus masuk atau keluar',
            'jumlah.required' => 'Jumlah wajib diisi',
            'jumlah.min' => 'Jumlah minimal 1',
            'tanggal_transaksi.required' => 'Tanggal transaksi wajib diisi',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status' => 'error',
                'message' => 'Validasi gagal',
                'errors' => $validator->errors()
            ], 422);
        }

        $barang = Barang::find($request->barang_id);

        // Validasi stok untuk transaksi keluar
        if ($request->jenis_transaksi === 'keluar') {
            if ($barang->stok < $request->jumlah) {
                return response()->json([
                    'status' => 'error',
                    'message' => "Stok tidak mencukupi. Stok tersedia: {$barang->stok} {$barang->satuan}"
                ], 400);
            }
        }

        DB::beginTransaction();
        try {
            // Buat transaksi
            $transaksi = TransaksiBarang::create([
                'barang_id' => $request->barang_id,
                'user_id' => $request->user()->id,
                'jenis_transaksi' => $request->jenis_transaksi,
                'jumlah' => $request->jumlah,
                'tanggal_transaksi' => $request->tanggal_transaksi,
                'keterangan' => $request->keterangan,
            ]);

            // Update stok barang
            if ($request->jenis_transaksi === 'masuk') {
                $barang->increment('stok', $request->jumlah);
            } else {
                $barang->decrement('stok', $request->jumlah);
            }

            DB::commit();

            $transaksi->load(['barang.kategori', 'user']);

            return response()->json([
                'status' => 'success',
                'message' => 'Transaksi berhasil dicatat',
                'data' => $transaksi
            ], 201);

        } catch (\Exception $e) {
            DB::rollback();
            return response()->json([
                'status' => 'error',
                'message' => 'Terjadi kesalahan saat menyimpan transaksi'
            ], 500);
        }
    }

    public function show($id)
    {
        $transaksi = TransaksiBarang::with(['barang.kategori', 'user'])->find($id);

        if (!$transaksi) {
            return response()->json([
                'status' => 'error',
                'message' => 'Transaksi tidak ditemukan'
            ], 404);
        }

        return response()->json([
            'status' => 'success',
            'data' => $transaksi
        ]);
    }

    public function update(Request $request, $id)
    {
        // Hanya admin yang bisa edit transaksi
        if (!$request->user()->isAdmin()) {
            return response()->json([
                'status' => 'error',
                'message' => 'Akses ditolak. Hanya admin yang dapat mengubah transaksi.'
            ], 403);
        }

        $transaksi = TransaksiBarang::find($id);

        if (!$transaksi) {
            return response()->json([
                'status' => 'error',
                'message' => 'Transaksi tidak ditemukan'
            ], 404);
        }

        $validator = Validator::make($request->all(), [
            'keterangan' => 'nullable|string',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status' => 'error',
                'message' => 'Validasi gagal',
                'errors' => $validator->errors()
            ], 422);
        }

        // Hanya keterangan yang bisa diubah untuk menjaga integritas stok
        $transaksi->update([
            'keterangan' => $request->keterangan
        ]);

        $transaksi->load(['barang.kategori', 'user']);

        return response()->json([
            'status' => 'success',
            'message' => 'Transaksi berhasil diubah',
            'data' => $transaksi
        ]);
    }

    public function destroy(Request $request, $id)
    {
        // Hanya admin yang bisa hapus transaksi
        if (!$request->user()->isAdmin()) {
            return response()->json([
                'status' => 'error',
                'message' => 'Akses ditolak. Hanya admin yang dapat menghapus transaksi.'
            ], 403);
        }

        $transaksi = TransaksiBarang::with('barang')->find($id);

        if (!$transaksi) {
            return response()->json([
                'status' => 'error',
                'message' => 'Transaksi tidak ditemukan'
            ], 404);
        }

        DB::beginTransaction();
        try {
            // Kembalikan stok
            if ($transaksi->jenis_transaksi === 'masuk') {
                $transaksi->barang->decrement('stok', $transaksi->jumlah);
            } else {
                $transaksi->barang->increment('stok', $transaksi->jumlah);
            }

            $transaksi->delete();
            DB::commit();

            return response()->json([
                'status' => 'success',
                'message' => 'Transaksi berhasil dihapus dan stok dikembalikan'
            ]);

        } catch (\Exception $e) {
            DB::rollback();
            return response()->json([
                'status' => 'error',
                'message' => 'Terjadi kesalahan saat menghapus transaksi'
            ], 500);
        }
    }
}