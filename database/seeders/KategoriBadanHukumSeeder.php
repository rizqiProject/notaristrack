<?php

namespace Database\Seeders;

use App\Models\Kategori;
use App\Models\Layanan;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Memisahkan pendirian badan hukum (PT, yayasan, perkumpulan, koperasi) dari
 * badan usaha bukan badan hukum (CV), sesuai permintaan kantor agar keduanya
 * dapat dibedakan. Aman dijalankan berulang (berdasarkan nama layanan).
 *
 * Jalankan: php artisan db:seed --class=KategoriBadanHukumSeeder
 */
class KategoriBadanHukumSeeder extends Seeder
{
    public function run(): void
    {
        $badanHukum = [
            'Pendirian PT',
            'Pendirian Yayasan',
            'Pendirian Perkumpulan',
            'Pendirian Koperasi',
            'Perubahan Anggaran Dasar',
        ];

        DB::transaction(function () use ($badanHukum) {
            $kategori = Kategori::firstOrCreate(['nama' => 'Badan Hukum']);
            Layanan::whereIn('nama', $badanHukum)->update(['kategori_id' => $kategori->id]);
        });

        $this->command?->info('Layanan badan hukum dipindahkan ke kategori "Badan Hukum". Sisanya (mis. CV) tetap di "Badan Usaha".');
    }
}
