<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Barang;
use App\Models\TransaksiBarang;
use App\Exports\InventoryExport;
use App\Exports\TransaksiExport;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Maatwebsite\Excel\Facades\Excel;
use Barryvdh\DomPDF\Facade\Pdf;

class LaporanController extends Controller
{
    public function inventory(Request $request)
    {
        try {
            $query = Barang::with('kategori');

            // Filter berdasarkan kategori
            if ($request->has('kategori_id') && $request->kategori_id != '') {
                $query->where('kategori_id', $request->kategori_id);
            }

            // Filter stok rendah
            if ($request->has('stok_rendah') && $request->stok_rendah != '') {
                $query->where('stok', '<=', $request->stok_rendah);
            }

            $barangs = $query->get();

            // Statistik
            $statistik = [
                'total_barang' => $barangs->count(),
                'total_stok' => $barangs->sum('stok'),
                'barang_habis' => $barangs->where('stok', 0)->count(),
                'barang_stok_rendah' => $barangs->where('stok', '<=', 5)->count(),
            ];

            return response()->json([
                'status' => 'success',
                'data' => [
                    'barangs' => $barangs,
                    'statistik' => $statistik
                ]
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => 'Gagal memuat laporan inventory: ' . $e->getMessage()
            ], 500);
        }
    }

    public function transaksi(Request $request)
    {
        try {
            $query = TransaksiBarang::with(['barang.kategori', 'user']);

            // Filter untuk client - hanya transaksi sendiri
            if ($request->user()->isClient()) {
                $query->where('user_id', $request->user()->id);
            }

            // Filter berdasarkan tanggal
            if ($request->has('tanggal_mulai') && $request->tanggal_mulai != '') {
                $query->whereDate('tanggal_transaksi', '>=', $request->tanggal_mulai);
            }

            if ($request->has('tanggal_selesai') && $request->tanggal_selesai != '') {
                $query->whereDate('tanggal_transaksi', '<=', $request->tanggal_selesai);
            }

            // Filter berdasarkan jenis transaksi
            if ($request->has('jenis_transaksi') && $request->jenis_transaksi != '') {
                $query->where('jenis_transaksi', $request->jenis_transaksi);
            }

            // Filter berdasarkan barang
            if ($request->has('barang_id') && $request->barang_id != '') {
                $query->where('barang_id', $request->barang_id);
            }

            $transaksis = $query->orderBy('tanggal_transaksi', 'desc')->get();

            // Statistik
            $statistik = [
                'total_transaksi' => $transaksis->count(),
                'total_barang_masuk' => $transaksis->where('jenis_transaksi', 'masuk')->sum('jumlah'),
                'total_barang_keluar' => $transaksis->where('jenis_transaksi', 'keluar')->sum('jumlah'),
                'transaksi_masuk' => $transaksis->where('jenis_transaksi', 'masuk')->count(),
                'transaksi_keluar' => $transaksis->where('jenis_transaksi', 'keluar')->count(),
            ];

            return response()->json([
                'status' => 'success',
                'data' => [
                    'transaksis' => $transaksis,
                    'statistik' => $statistik
                ]
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => 'Gagal memuat laporan transaksi: ' . $e->getMessage()
            ], 500);
        }
    }

    public function exportInventory(Request $request)
    {
        try {
            $format = $request->get('format', 'excel');

            $query = Barang::with('kategori');

            if ($request->has('kategori_id') && $request->kategori_id != '') {
                $query->where('kategori_id', $request->kategori_id);
            }

            if ($request->has('stok_rendah') && $request->stok_rendah != '') {
                $query->where('stok', '<=', $request->stok_rendah);
            }

            $barangs = $query->get();

            if ($format === 'pdf') {
                return $this->exportInventoryPdf($barangs);
            }

            return $this->exportInventoryExcel($barangs);
        } catch (\Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => 'Gagal export inventory: ' . $e->getMessage()
            ], 500);
        }
    }

    public function exportTransaksi(Request $request)
    {
        try {
            $format = $request->get('format', 'excel');

            $query = TransaksiBarang::with(['barang.kategori', 'user']);

            if ($request->user()->isClient()) {
                $query->where('user_id', $request->user()->id);
            }

            if ($request->has('tanggal_mulai') && $request->tanggal_mulai != '') {
                $query->whereDate('tanggal_transaksi', '>=', $request->tanggal_mulai);
            }

            if ($request->has('tanggal_selesai') && $request->tanggal_selesai != '') {
                $query->whereDate('tanggal_transaksi', '<=', $request->tanggal_selesai);
            }

            if ($request->has('jenis_transaksi') && $request->jenis_transaksi != '') {
                $query->where('jenis_transaksi', $request->jenis_transaksi);
            }

            if ($request->has('barang_id') && $request->barang_id != '') {
                $query->where('barang_id', $request->barang_id);
            }

            $transaksis = $query->orderBy('tanggal_transaksi', 'desc')->get();

            if ($format === 'pdf') {
                return $this->exportTransaksiPdf($transaksis);
            }

            return $this->exportTransaksiExcel($transaksis);
        } catch (\Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => 'Gagal export transaksi: ' . $e->getMessage()
            ], 500);
        }
    }

    private function exportInventoryExcel($barangs)
    {
        return Excel::download(new InventoryExport($barangs), 'laporan-inventory-' . date('Y-m-d') . '.xlsx');
    }

    private function exportInventoryPdf($barangs)
    {
        $pdf = Pdf::loadView('laporan.inventory-pdf', compact('barangs'));
        return $pdf->download('laporan-inventory-' . date('Y-m-d') . '.pdf');
    }

    private function exportTransaksiExcel($transaksis)
    {
        return Excel::download(new TransaksiExport($transaksis), 'laporan-transaksi-' . date('Y-m-d') . '.xlsx');
    }

    private function exportTransaksiPdf($transaksis)
    {
        $pdf = Pdf::loadView('laporan.transaksi-pdf', compact('transaksis'));
        return $pdf->download('laporan-transaksi-' . date('Y-m-d') . '.pdf');
    }
}