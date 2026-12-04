<?php

use App\Http\Controllers\DemoController;
use App\Http\Controllers\ErdController;
use Illuminate\Support\Facades\Route;

Route::get('/', fn () => redirect()->route('login'));
Route::get('/frontoffice', fn () => redirect('/frontoffice/'));
Route::get('/login', [DemoController::class, 'login'])->name('login');
Route::post('/login', [DemoController::class, 'authenticate'])->name('login.submit');
Route::post('/logout', [DemoController::class, 'logout'])->name('logout');

Route::middleware('demo.auth')->prefix('admin')->group(function () {
    Route::get('/', [ErdController::class, 'dashboard'])->name('admin.dashboard');
    Route::get('/pesanan/export', [ErdController::class, 'exportOrders'])->name('admin.export.orders');
    Route::post('/pesanan/{id}/confirm-payment', [ErdController::class, 'confirmPayment'])
        ->whereNumber('id')
        ->name('admin.orders.confirm-payment');

    $modules = 'wisata|paket-tiket|oleh-oleh|produk|paket-anggaran|lokasi-paket|pesanan|pickup-hub|pengguna|group-trip|trip-anggota|pengeluaran-trip|tagihan-anggota';

    Route::get('/{module}', [ErdController::class, 'index'])
        ->where('module', $modules)
        ->name('admin.module');
    Route::post('/{module}', [ErdController::class, 'store'])
        ->where('module', $modules)
        ->name('admin.module.store');
    Route::put('/{module}/{id}', [ErdController::class, 'update'])
        ->where('module', $modules)
        ->name('admin.module.update');
    Route::delete('/{module}/{id}', [ErdController::class, 'destroy'])
        ->where('module', $modules)
        ->name('admin.module.destroy');
});
