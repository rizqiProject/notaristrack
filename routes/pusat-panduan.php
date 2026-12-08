<?php

use App\Http\Controllers\KelolaPanduanController;
use App\Http\Controllers\PersiapanLayananController;
use App\Http\Controllers\PusatPanduanController;
use Illuminate\Support\Facades\Route;

Route::get('/panduan-layanan', [PusatPanduanController::class, 'index'])->name('panduan.index');
Route::get('/panduan-layanan/{panduan}/cetak', [PusatPanduanController::class, 'print'])->name('panduan.print');
Route::get('/panduan-layanan/{panduan}', [PusatPanduanController::class, 'show'])->name('panduan.show');
Route::middleware(['auth', 'role:notaris,staf,klien'])->group(function () {
    Route::get('/persiapan-layanan', [PersiapanLayananController::class, 'index'])->name('persiapan.index');
    Route::get('/persiapan-layanan/buat/{panduan}', [PersiapanLayananController::class, 'create'])->name('persiapan.create');
    Route::post('/persiapan-layanan/buat/{panduan}', [PersiapanLayananController::class, 'store'])->middleware('throttle:20,1')->name('persiapan.store');
    Route::get('/persiapan-layanan/{persiapan}/cetak', [PersiapanLayananController::class, 'print'])->name('persiapan.print');
    Route::get('/persiapan-layanan/{persiapan}', [PersiapanLayananController::class, 'show'])->name('persiapan.show');
    Route::put('/persiapan-layanan/{persiapan}', [PersiapanLayananController::class, 'update'])->name('persiapan.update');
});
Route::put('/persiapan-layanan/{persiapan}/pemeriksaan', [PersiapanLayananController::class, 'review'])
    ->middleware(['auth', 'role:notaris,staf'])->name('persiapan.review');
Route::middleware(['auth', 'role:notaris'])->prefix('kelola-panduan')->name('panduan.kelola.')->group(function () {
    Route::get('/', [KelolaPanduanController::class, 'index'])->name('index');
    Route::get('/buat', [KelolaPanduanController::class, 'create'])->name('create');
    Route::post('/', [KelolaPanduanController::class, 'store'])->name('store');
    Route::get('/{panduan}/ubah', [KelolaPanduanController::class, 'edit'])->name('edit');
    Route::put('/{panduan}', [KelolaPanduanController::class, 'update'])->name('update');
});
