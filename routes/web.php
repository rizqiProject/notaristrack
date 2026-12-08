<?php

use App\Http\Controllers\AkunController;
use App\Http\Controllers\ArtikelController;
use App\Http\Controllers\ArtikelPublikController;
use App\Http\Controllers\AsistenPublikController;
use App\Http\Controllers\AsistenStafController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\BerkasController;
use App\Http\Controllers\BookingController;
use App\Http\Controllers\CekStatusController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DokumenBerkasController;
use App\Http\Controllers\InfoPublikController;
use App\Http\Controllers\KategoriController;
use App\Http\Controllers\KlienBerkasController;
use App\Http\Controllers\KlienBookingController;
use App\Http\Controllers\KlienRingkasanController;
use App\Http\Controllers\KontakKlienController;
use App\Http\Controllers\LaporanController;
use App\Http\Controllers\LayananController;
use App\Http\Controllers\LupaPasswordController;
use App\Http\Controllers\PemeriksaanBerkasController;
use App\Http\Controllers\PublikController;
use App\Http\Controllers\UserController;
use Illuminate\Support\Facades\Route;

Route::get('/', [PublikController::class, 'beranda'])->name('home');
Route::get('/layanan/notaris', [PublikController::class, 'layanan'])->defaults('bidang', 'notaris')->name('publik.layanan.notaris');
Route::get('/layanan/ppat', [PublikController::class, 'layanan'])->defaults('bidang', 'ppat')->name('publik.layanan.ppat');
Route::get('/layanan', [PublikController::class, 'layanan'])->name('publik.layanan');
Route::get('/layanan/{layanan:slug}', [PublikController::class, 'detailLayanan'])->name('publik.layanan.show');
Route::get('/tentang', [InfoPublikController::class, 'tentang'])->name('publik.tentang');
Route::get('/faq', [InfoPublikController::class, 'faq'])->name('publik.faq');
Route::get('/artikel', [ArtikelPublikController::class, 'index'])->name('publik.artikel');
Route::get('/artikel/{slug}', [ArtikelPublikController::class, 'show'])->name('publik.artikel.show');

// Publik (tanpa login): cek status berkas, dibatasi 10 percobaan per menit
Route::get('/cek-status', [CekStatusController::class, 'form'])->name('cek-status');
Route::post('/cek-status', [CekStatusController::class, 'periksa'])->middleware('throttle:10,1')->name('cek-status.periksa');

// Publik: tombol Booking. Pengunjung tanpa login diarahkan ke halaman masuk dengan notifikasi.
Route::get('/booking', [KlienBookingController::class, 'mulai'])->name('booking.mulai');

Route::middleware('guest')->group(function () {
    Route::get('/masuk', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/masuk', [AuthController::class, 'login']);
    Route::get('/daftar', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/daftar', [AuthController::class, 'register'])->middleware('throttle:10,1');
    Route::get('/lupa-password', [LupaPasswordController::class, 'formMinta'])->name('password.request');
    Route::post('/lupa-password', [LupaPasswordController::class, 'kirimLink'])->middleware('throttle:5,1')->name('password.email');
    Route::get('/reset-password/{token}', [LupaPasswordController::class, 'formReset'])->name('password.reset');
    Route::post('/reset-password', [LupaPasswordController::class, 'simpan'])->middleware('throttle:5,1')->name('password.update');
});

Route::middleware('auth')->group(function () {
    Route::post('/keluar', [AuthController::class, 'logout'])->name('logout');
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    Route::get('/profil', [AkunController::class, 'profil'])->name('profil');
    Route::put('/profil', [AkunController::class, 'updateProfil'])->name('profil.update');
    Route::get('/ganti-password', [AkunController::class, 'formPassword'])->name('password.ubah');
    Route::put('/ganti-password', [AkunController::class, 'updatePassword'])->name('password.perbarui');

    // Unduh dokumen: hak akses dicek di dalam controller (staf/notaris atau klien pemilik berkas)
    Route::get('/dokumen/{dokumen}/unduh', [DokumenBerkasController::class, 'unduh'])->name('dokumen.unduh');
});

// Portal klien: khusus KLIEN (kepemilikan dicek di controller)
Route::middleware(['auth', 'role:klien'])->group(function () {
    Route::get('/berkas-saya', [KlienBerkasController::class, 'index'])->name('klien.berkas.index');
    Route::get('/berkas-saya/{berkas}', [KlienBerkasController::class, 'show'])->name('klien.berkas.show');
    Route::post('/berkas-saya/{berkas}/dokumen', [KlienBerkasController::class, 'unggah'])->name('klien.berkas.unggah');

    Route::get('/booking-saya', [KlienBookingController::class, 'index'])->name('klien.booking.index');
    Route::get('/booking-saya/buat', [KlienBookingController::class, 'create'])->name('klien.booking.create');
    Route::post('/booking-saya', [KlienBookingController::class, 'store'])->name('klien.booking.store');
    Route::get('/booking-saya/{booking}/bukti', [KlienBookingController::class, 'bukti'])->name('klien.booking.bukti');
    Route::put('/booking-saya/{booking}/batal', [KlienBookingController::class, 'batal'])->name('klien.booking.batal');
    Route::put('/booking-saya/{booking}/setujui-usulan', [KlienBookingController::class, 'setujuiUsulan'])->name('klien.booking.setujui');
});

// Data master: khusus NOTARIS/PPAT
Route::middleware(['auth', 'role:notaris'])->prefix('pengaturan')->name('kantor.')->group(function () {
    Route::resource('kategori', KategoriController::class)->except('show')->parameters(['kategori' => 'kategori']);
    Route::resource('layanan', LayananController::class)->except('show')->parameters(['layanan' => 'layanan']);
    Route::resource('pengguna', UserController::class)->except('show')->parameters(['pengguna' => 'user']);
});

// Monitoring berkas dan kelola booking: NOTARIS/PPAT dan STAF
Route::middleware(['auth', 'role:notaris,staf'])->group(function () {
    Route::get('/klien/buat', [KontakKlienController::class, 'create'])->name('kantor.klien.create');
    Route::post('/klien', [KontakKlienController::class, 'store'])->name('kantor.klien.store');
    Route::get('/berkas', [BerkasController::class, 'index'])->name('berkas.index');
    Route::get('/berkas/buat', [BerkasController::class, 'create'])->name('berkas.create');
    Route::post('/berkas', [BerkasController::class, 'store'])->name('berkas.store');
    Route::get('/berkas/{berkas}', [BerkasController::class, 'show'])->name('berkas.show');
    Route::put('/berkas/{berkas}/status', [BerkasController::class, 'updateStatus'])->name('berkas.status');
    Route::put('/berkas/{berkas}/info', [BerkasController::class, 'updateInfo'])->name('berkas.info');
    Route::post('/berkas/{berkas}/dokumen', [DokumenBerkasController::class, 'store'])->name('dokumen.simpan');
    Route::delete('/dokumen/{dokumen}', [DokumenBerkasController::class, 'destroy'])->name('dokumen.hapus');
    Route::put('/dokumen/{dokumen}/pemeriksaan', [DokumenBerkasController::class, 'periksa'])->name('dokumen.periksa');
    Route::post('/berkas/{berkas}/ajukan-pemeriksaan', [PemeriksaanBerkasController::class, 'ajukan'])->name('berkas.pemeriksaan.ajukan');

    Route::get('/kelola-booking', [BookingController::class, 'index'])->name('booking.index');
    Route::put('/kelola-booking/{booking}/status', [BookingController::class, 'updateStatus'])->name('booking.status');
    Route::put('/kelola-booking/{booking}/usulan', [BookingController::class, 'usulkan'])->name('booking.usulan');
});

Route::middleware(['auth', 'role:notaris'])->group(function () {
    Route::get('/pemeriksaan-berkas', [PemeriksaanBerkasController::class, 'index'])->name('pemeriksaan.index');
    Route::put('/berkas/{berkas}/keputusan-pemeriksaan', [PemeriksaanBerkasController::class, 'putuskan'])->name('berkas.pemeriksaan.putuskan');
});

// Laporan: NOTARIS/PPAT dan STAF
Route::middleware(['auth', 'role:notaris,staf'])->prefix('laporan')->name('laporan.')->group(function () {
    Route::get('/', [LaporanController::class, 'index'])->name('index');
    Route::get('/pdf', [LaporanController::class, 'pdf'])->name('pdf');
    Route::get('/excel', [LaporanController::class, 'excel'])->name('excel');
});

// Asisten AI (Tahap 9)
Route::get('/asisten', [AsistenPublikController::class, 'form'])->name('asisten');
Route::post('/asisten', [AsistenPublikController::class, 'jawab'])->middleware('throttle:6,1')->name('asisten.jawab');

Route::middleware(['auth', 'role:klien'])->group(function () {
    Route::post('/berkas-saya/{berkas}/ringkasan', [KlienRingkasanController::class, 'buat'])->middleware('throttle:6,1')->name('klien.berkas.ringkasan');
});

Route::middleware(['auth', 'role:notaris,staf'])->prefix('asisten-staf')->name('asisten.staf.')->group(function () {
    Route::get('/', [AsistenStafController::class, 'index'])->name('index');
    Route::post('/ringkasan-pagi', [AsistenStafController::class, 'ringkasanPagi'])->middleware('throttle:6,1')->name('pagi');
    Route::post('/pesan-wa', [AsistenStafController::class, 'pesanWa'])->middleware('throttle:6,1')->name('wa');
    Route::post('/artikel', [AsistenStafController::class, 'artikel'])->middleware('throttle:6,1')->name('artikel');
});

// Artikel edukasi (Tahap 10C): kelola oleh notaris dan staf, hapus hanya notaris
Route::middleware(['auth', 'role:notaris,staf'])->prefix('kelola-artikel')->name('artikel.kelola.')->group(function () {
    Route::get('/', [ArtikelController::class, 'index'])->name('index');
    Route::get('/buat', [ArtikelController::class, 'create'])->name('create');
    Route::post('/', [ArtikelController::class, 'store'])->name('store');
    Route::post('/dari-ai', [ArtikelController::class, 'simpanDariAi'])->name('dari-ai');
    Route::get('/{artikel}/ubah', [ArtikelController::class, 'edit'])->name('edit');
    Route::put('/{artikel}', [ArtikelController::class, 'update'])->name('update');
});

Route::middleware(['auth', 'role:notaris'])->prefix('kelola-artikel')->name('artikel.kelola.')->group(function () {
    Route::delete('/{artikel}', [ArtikelController::class, 'destroy'])->name('destroy');
});

// Hapus berkas (Tahap 10D): hanya notaris
Route::middleware(['auth', 'role:notaris'])->group(function () {
    Route::delete('/berkas/{berkas}', [BerkasController::class, 'hapus'])->name('berkas.hapus');
});
// PUSAT-PANDUAN: routes
require __DIR__.'/pusat-panduan.php';

// PENGALAMAN-KANTOR: informasi privasi
Route::view('/privasi', 'publik.privasi')->name('publik.privasi');

// Keterangan umum: halaman statis berisi penjelasan, tanpa data dari database
Route::view('/informasi', 'publik.informasi.index')->name('publik.informasi');
Route::view('/informasi/pajak-jual-beli-tanah', 'publik.informasi.pajak-jual-beli')->name('publik.informasi.pajak');
Route::view('/informasi/sertipikat-elektronik', 'publik.informasi.sertipikat-elektronik')->name('publik.informasi.sertipikat');
Route::view('/informasi/pt-perorangan', 'publik.informasi.pt-perorangan')->name('publik.informasi.pt');
Route::view('/informasi/badan-usaha-badan-hukum', 'publik.informasi.badan-usaha-badan-hukum')->name('publik.informasi.badan');
Route::view('/informasi/data-klien', 'publik.informasi.data-klien')->name('publik.informasi.data');
Route::view('/informasi/kunjungan', 'publik.informasi.kunjungan')->name('publik.informasi.kunjungan');
Route::view('/informasi/istilah', 'publik.informasi.istilah')->name('publik.informasi.istilah');

require __DIR__.'/pengalaman-ringkas.php';
