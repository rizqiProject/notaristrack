<?php

namespace Database\Seeders;

use App\Models\Kategori;
use App\Models\Layanan;
use App\Models\PanduanLayanan;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Melengkapi kategori "Badan Usaha" (bukan badan hukum). Sebelumnya hanya CV,
 * padahal kantor juga membuat akta Firma dan Persekutuan Perdata, serta
 * perubahan dan pembubarannya. Panduan persyaratannya sudah ada; seeder ini
 * menambah entri Layanan lalu menautkannya ke panduan berjudul sama.
 *
 * Aman dijalankan berulang. Jalankan:
 * php artisan db:seed --class=LayananBadanUsahaLengkapSeeder
 */
class LayananBadanUsahaLengkapSeeder extends Seeder
{
    public function run(): void
    {
        $daftar = [
            ['Pendirian Firma', 7],
            ['Pendirian Persekutuan Perdata', 7],
            ['Perubahan CV, Firma, atau Persekutuan Perdata', 7],
            ['Pembubaran CV, Firma, atau Persekutuan Perdata', 14],
        ];

        $dibuat = 0;
        $ditaut = 0;

        DB::transaction(function () use ($daftar, &$dibuat, &$ditaut) {
            $kategori = Kategori::firstOrCreate(['nama' => 'Badan Usaha']);

            foreach ($daftar as [$nama, $hari]) {
                $layanan = Layanan::firstOrCreate(
                    ['slug' => Str::slug($nama)],
                    [
                        'kategori_id' => $kategori->id,
                        'nama' => $nama,
                        'deskripsi' => 'Data contoh - perlu dikonfirmasi ke kantor.',
                        'estimasi_hari' => $hari,
                        'aktif' => true,
                        'bidang' => 'notaris',
                    ]
                );
                if ($layanan->wasRecentlyCreated) {
                    $dibuat++;
                }

                $ditaut += PanduanLayanan::where('judul', $nama)
                    ->where(fn ($q) => $q->whereNull('layanan_id')->orWhere('layanan_id', '!=', $layanan->id))
                    ->update(['layanan_id' => $layanan->id]);
            }
        });

        $this->command?->info("Layanan badan usaha ditambahkan: {$dibuat}. Panduan ditautkan: {$ditaut}.");
    }
}
