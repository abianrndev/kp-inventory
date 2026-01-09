<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\DashboardController;
use App\Http\Controllers\Api\KategoriController;
use App\Http\Controllers\Api\BarangController;
use App\Http\Controllers\Api\TransaksiBarangController;
use App\Http\Controllers\Api\LaporanController;
use Illuminate\Support\Facades\Route;

// ngetes api
Route::get('/test', function () {
    return response()->json([
        'message' => 'API Laravel 12 berfungsi!',
        'timestamp' => now(),
        'user' => 'abianrndev'
    ]);
});
// rutes publik
Route::post('/login', [AuthController::class, 'login'])->name('api.login');


Route::middleware('auth:sanctum')->group(function () {

    Route::post('/logout', [AuthController::class, 'logout'])->name('api.logout');
    Route::get('/me', [AuthController::class, 'me'])->name('api.me');

    // Dashboard
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('api.dashboard');

    // Kategori routes
    Route::apiResource('kategoris', KategoriController::class, ['as' => 'api']);

    // Barang routes
    Route::apiResource('barangs', BarangController::class, ['as' => 'api']);

    //generate kode
    Route::get('/barangs/next-kode', [BarangController:: class, 'getNextKode'])->name('api.barangs.next-kode');

    // Transaksi Barang routes
    Route::apiResource('transaksi-barangs', TransaksiBarangController::class, ['as' => 'api']);

    // Laporan routes
    Route::prefix('laporan')->name('api.laporan.')->group(function () {
        Route::get('/inventory', [LaporanController::class, 'inventory']);
        Route::get('/transaksi', [LaporanController::class, 'transaksi']);
        Route::get('/export/inventory', [LaporanController::class, 'exportInventory']);
        Route::post('/laporan/inventory/export', [LaporanController::class, 'exportInventory']);
        Route::get('/export/transaksi', [LaporanController::class, 'exportTransaksi']);
    });
});