<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Barang;
use App\Models\Kategori;
use App\Models\TransaksiBarang;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    public function index()
    {
        // Statistik umum
        $totalBarang = Barang::count();
        $totalKategori = Kategori::count();
        $totalStok = Barang::sum('stok');
        $barangHampirHabis = Barang::where('stok', '<=', 5)->count();

        // Transaksi hari ini
        $transaksiHariIni = TransaksiBarang::whereDate('tanggal_transaksi', today())
            ->count();

        // Barang dengan stok terendah
        $barangStokRendah = Barang::with('kategori')
            ->orderBy('stok', 'asc')
            ->limit(5)
            ->get();

        // Transaksi terbaru
        $transaksiTerbaru = TransaksiBarang::with(['barang', 'user'])
            ->orderBy('created_at', 'desc')
            ->limit(10)
            ->get();

        // Grafik transaksi 7 hari terakhir
        $transaksi7Hari = TransaksiBarang::select(
                DB::raw('DATE(tanggal_transaksi) as tanggal'),
                DB::raw('COUNT(*) as total'),
                'jenis_transaksi'
            )
            ->where('tanggal_transaksi', '>=', now()->subDays(7))
            ->groupBy('tanggal', 'jenis_transaksi')
            ->orderBy('tanggal')
            ->get();

        return response()->json([
            'status' => 'success',
            'data' => [
                'statistik' => [
                    'total_barang' => $totalBarang,
                    'total_kategori' => $totalKategori,
                    'total_stok' => $totalStok,
                    'barang_hampir_habis' => $barangHampirHabis,
                    'transaksi_hari_ini' => $transaksiHariIni,
                ],
                'barang_stok_rendah' => $barangStokRendah,
                'transaksi_terbaru' => $transaksiTerbaru,
                'grafik_transaksi' => $transaksi7Hari,
            ]
        ]);
    }
}