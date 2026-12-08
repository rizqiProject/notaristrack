<?php

namespace Database\Seeders;

use App\Models\Kategori;
use App\Models\Layanan;
use App\Models\PanduanLayanan;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Melengkapi daftar layanan PPAT agar sesuai kewenangan PPAT (PP 37/1998) dan
 * layanan pertanahan terkait yang panduannya sudah tersedia. Panduan persyaratan
 * tidak dibuat ulang di sini; seeder hanya menambah entri Layanan yang belum ada
 * lalu menautkannya ke panduan yang judulnya sama.
 *
 * Aman dijalankan berulang. Nama dan estimasi hari adalah data contoh dan tetap
 * perlu dikonfirmasi ke kantor melalui pengaturan layanan.
 *
 * Jalankan: php artisan db:seed --class=LayananPpatLengkapSeeder
 */
class LayananPpatLengkapSeeder extends Seeder
{
    public function run(): void
    {
        // Nama harus sama persis dengan judul panduan agar penautan berhasil.
        $kelompok = [
            // Akta PPAT (perbuatan hukum menurut PP 37/1998), yang belum punya entri layanan.
            'Pertanahan (PPAT)' => [
                ['Akta Tukar Menukar', 14],
                ['Pemasukan Tanah ke Dalam Perusahaan', 30],
                ['Pemberian HGB atau Hak Pakai di Atas Hak Milik', 30],
            ],
            // Layanan pendaftaran dan administrasi pertanahan yang dibantu kantor.
            'Administrasi Pertanahan' => [
                ['Peralihan Hak Karena Waris', 30],
                ['Roya Hak Tanggungan', 7],
                ['Roya Sebagian', 14],
                ['Pemecahan Bidang Tanah', 30],
                ['Pemisahan Sebagian Bidang Tanah', 30],
                ['Penggabungan Bidang Tanah', 30],
                ['Perubahan HGB Menjadi Hak Milik Rumah Tinggal', 30],
                ['Perpanjangan atau Pembaruan HGB', 30],
                ['Perpanjangan atau Pembaruan Hak Pakai', 30],
                ['Pendaftaran Tanah Pertama Kali', 90],
                ['Sertipikat Pengganti Karena Hilang', 40],
                ['Sertipikat Pengganti Karena Rusak', 30],
                ['Pengukuran atau Pengembalian Batas', 30],
                ['Pengecekan Sertipikat atau SKPT', 3],
            ],
        ];

        $dibuat = 0;
        $ditaut = 0;

        DB::transaction(function () use ($kelompok, &$dibuat, &$ditaut) {
            foreach ($kelompok as $namaKategori => $daftar) {
                $kategori = Kategori::firstOrCreate(['nama' => $namaKategori]);

                foreach ($daftar as [$nama, $hari]) {
                    $layanan = Layanan::firstOrCreate(
                        ['slug' => Str::slug($nama)],
                        [
                            'kategori_id' => $kategori->id,
                            'nama' => $nama,
                            'deskripsi' => 'Data contoh - perlu dikonfirmasi ke kantor.',
                            'estimasi_hari' => $hari,
                            'aktif' => true,
                            'bidang' => 'ppat',
                        ]
                    );
                    if ($layanan->wasRecentlyCreated) {
                        $dibuat++;
                    }

                    // Tautkan panduan yang judulnya sama ke layanan ini (bila belum).
                    $terhubung = PanduanLayanan::where('judul', $nama)
                        ->where(fn ($q) => $q->whereNull('layanan_id')->orWhere('layanan_id', '!=', $layanan->id))
                        ->update(['layanan_id' => $layanan->id]);
                    $ditaut += $terhubung;
                }
            }
        });

        $this->command?->info("Layanan PPAT ditambahkan: {$dibuat}. Panduan yang ditautkan: {$ditaut}.");
    }
}
