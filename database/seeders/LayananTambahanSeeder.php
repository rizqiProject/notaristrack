<?php

namespace Database\Seeders;

use App\Models\Kategori;
use App\Models\Layanan;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class LayananTambahanSeeder extends Seeder
{
    public function run(): void
    {
        // DATA CONTOH umum notaris/PPAT. Semua PERLU DIKONFIRMASI KE KANTOR (nama, estimasi hari).
        $data = [
            'Badan Usaha' => [['Pendirian Yayasan', 14], ['Pendirian Perkumpulan', 14], ['Pendirian Koperasi', 21]],
            'Pertanahan (PPAT)' => [['Akta Jual Beli (AJB)', 14], ['Akta Hibah', 14], ['Pembagian Hak Bersama', 14], ['Akta Pemberian Hak Tanggungan (APHT)', 30]],
            'Perjanjian' => [['Perjanjian Sewa-Menyewa', 5], ['Perjanjian Kredit', 7], ['Akta Kuasa', 3], ['Perjanjian Kerja Sama', 7]],
            'Jaminan' => [['SKMHT', 3]],
            'Waris' => [['Bantuan Administrasi Waris', 30]],
        ];

        foreach ($data as $namaKategori => $daftar) {
            $kategori = Kategori::firstOrCreate(['nama' => $namaKategori]);

            foreach ($daftar as [$nama, $hari]) {
                Layanan::firstOrCreate(
                    ['slug' => Str::slug($nama)],
                    [
                        'kategori_id' => $kategori->id,
                        'nama' => $nama,
                        'deskripsi' => 'Data contoh - perlu dikonfirmasi ke kantor.',
                        'estimasi_hari' => $hari,
                        'aktif' => true,
                        'bidang' => $nama === 'SKMHT' ? 'notaris_ppat' : ($namaKategori === 'Pertanahan (PPAT)' ? 'ppat' : 'notaris'),
                    ]
                );
            }
        }
    }
}
