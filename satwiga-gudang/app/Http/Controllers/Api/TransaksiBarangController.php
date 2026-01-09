<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\TransaksiBarang;
use App\Models\Barang;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Log;

class TransaksiBarangController extends Controller
{
    public function index(Request $request)
    {
        try {
            // Pastikan eager loading benar dengan nested relationship
            $transaksis = TransaksiBarang::with([
                'barang' => function($query) {
                    $query->with('kategori');
                },
                'user'
            ])->orderBy('created_at', 'desc')->get();

            return response()->json([
                'status' => 'success',
                'data' => $transaksis
            ]);
        } catch (\Exception $e) {
            Log:: error('Error fetching transaksis: ' . $e->getMessage());
            Log::error('Stack trace: ' . $e->getTraceAsString());
            
            return response()->json([
                'status' => 'error',
                'message' => $e->getMessage()
            ], 500);
        }
    }

    public function store(Request $request)
    {
        try {
            $validator = Validator::make($request->all(), [
                'barang_id' => 'required|exists:barangs,id',
                'jenis_transaksi' => 'required|in:masuk,keluar',
                'jumlah' => 'required|integer|min: 1',
                'tanggal_transaksi' => 'required|date',
                'keterangan' => 'nullable|string',
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'Validasi gagal',
                    'errors' => $validator->errors()
                ], 422);
            }

            $barang = Barang::findOrFail($request->barang_id);

            // Validasi stok
            if ($request->jenis_transaksi === 'keluar' && $barang->stok < $request->jumlah) {
                return response()->json([
                    'status' => 'error',
                    'message' => "Stok tidak mencukupi!  Stok tersedia: {$barang->stok} {$barang->satuan}"
                ], 400);
            }

            DB::beginTransaction();

            // Buat transaksi
            $transaksi = TransaksiBarang::create([
                'barang_id' => $request->barang_id,
                'user_id' => $request->user()->id,
                'jenis_transaksi' => $request->jenis_transaksi,
                'jumlah' => $request->jumlah,
                'tanggal_transaksi' => $request->tanggal_transaksi,
                'keterangan' => $request->keterangan,
            ]);

            // Update stok
            if ($request->jenis_transaksi === 'masuk') {
                $barang->increment('stok', $request->jumlah);
            } else {
                $barang->decrement('stok', $request->jumlah);
            }

            DB::commit();

            // Load relationships dengan nested
            $transaksi->load([
                'barang' => function($query) {
                    $query->with('kategori');
                },
                'user'
            ]);

            return response()->json([
                'status' => 'success',
                'message' => 'Transaksi berhasil disimpan',
                'data' => $transaksi
            ], 201);

        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Error storing transaksi: ' .  $e->getMessage());
            Log::error('Stack trace: ' . $e->getTraceAsString());
            
            return response()->json([
                'status' => 'error',
                'message' => $e->getMessage()
            ], 500);
        }
    }

    public function show($id)
    {
        try {
            $transaksi = TransaksiBarang::with([
                'barang' => function($query) {
                    $query->with('kategori');
                },
                'user'
            ])->findOrFail($id);

            return response()->json([
                'status' => 'success',
                'data' => $transaksi
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => 'Transaksi tidak ditemukan'
            ], 404);
        }
    }

    public function update(Request $request, $id)
    {
        if (! $request->user()->isAdmin()) {
            return response()->json([
                'status' => 'error',
                'message' => 'Akses ditolak'
            ], 403);
        }

        try {
            $transaksi = TransaksiBarang::findOrFail($id);
            
            $validator = Validator::make($request->all(), [
                'barang_id' => 'required|exists:barangs,id',
                'jenis_transaksi' => 'required|in:masuk,keluar',
                'jumlah' => 'required|integer|min: 1',
                'tanggal_transaksi' => 'required|date',
                'keterangan' => 'nullable|string',
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'Validasi gagal',
                    'errors' => $validator->errors()
                ], 422);
            }

            DB::beginTransaction();

            // Kembalikan stok lama
            $barangLama = Barang::findOrFail($transaksi->barang_id);
            if ($transaksi->jenis_transaksi === 'masuk') {
                $barangLama->decrement('stok', $transaksi->jumlah);
            } else {
                $barangLama->increment('stok', $transaksi->jumlah);
            }

            // Update transaksi
            $transaksi->update([
                'barang_id' => $request->barang_id,
                'jenis_transaksi' => $request->jenis_transaksi,
                'jumlah' => $request->jumlah,
                'tanggal_transaksi' => $request->tanggal_transaksi,
                'keterangan' => $request->keterangan,
            ]);

            // Update stok baru
            $barangBaru = Barang::findOrFail($request->barang_id);
            
            // Validasi stok untuk transaksi keluar
            if ($request->jenis_transaksi === 'keluar' && $barangBaru->stok < $request->jumlah) {
                DB::rollBack();
                return response()->json([
                    'status' => 'error',
                    'message' => "Stok tidak mencukupi!  Stok tersedia: {$barangBaru->stok} {$barangBaru->satuan}"
                ], 400);
            }

            if ($request->jenis_transaksi === 'masuk') {
                $barangBaru->increment('stok', $request->jumlah);
            } else {
                $barangBaru->decrement('stok', $request->jumlah);
            }

            DB::commit();

            // Load relationships
            $transaksi->load([
                'barang' => function($query) {
                    $query->with('kategori');
                },
                'user'
            ]);

            return response()->json([
                'status' => 'success',
                'message' => 'Transaksi berhasil diupdate',
                'data' => $transaksi
            ]);

        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Error updating transaksi: ' .  $e->getMessage());
            Log::error('Stack trace: ' .  $e->getTraceAsString());
            
            return response()->json([
                'status' => 'error',
                'message' => $e->getMessage()
            ], 500);
        }
    }

    public function destroy(Request $request, $id)
    {
        if (!$request->user()->isAdmin()) {
            return response()->json([
                'status' => 'error',
                'message' => 'Akses ditolak'
            ], 403);
        }

        try {
            $transaksi = TransaksiBarang::findOrFail($id);

            DB::beginTransaction();

            // Kembalikan stok
            $barang = Barang::findOrFail($transaksi->barang_id);
            if ($transaksi->jenis_transaksi === 'masuk') {
                $barang->decrement('stok', $transaksi->jumlah);
            } else {
                $barang->increment('stok', $transaksi->jumlah);
            }

            $transaksi->delete();

            DB::commit();

            return response()->json([
                'status' => 'success',
                'message' => 'Transaksi berhasil dihapus'
            ]);

        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Error deleting transaksi: ' . $e->getMessage());
            Log::error('Stack trace: ' . $e->getTraceAsString());
            
            return response()->json([
                'status' => 'error',
                'message' => $e->getMessage()
            ], 500);
        }
    }
}