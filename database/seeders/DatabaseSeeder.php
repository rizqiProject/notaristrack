<?php

namespace Database\Seeders;

use App\Models\Kategori;
use App\Models\Layanan;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        User::create([
            'name' => 'Notaris Contoh',
            'username' => 'notaris',
            'email' => 'notaris@notaris.test',
            'password' => Str::random(32),
            'role' => 'notaris',
        ]);

        User::create([
            'name' => 'Staf Contoh',
            'username' => 'staf',
            'email' => 'staf@notaris.test',
            'password' => Str::random(32),
            'role' => 'staf',
        ]);

        User::create([
            'name' => 'Klien Contoh',
            'username' => 'klien',
            'email' => 'klien@notaris.test',
            'password' => Str::random(32),
            'role' => 'klien',
        ]);

        // DATA CONTOH - ganti nanti lewat menu notaris sesuai layanan kantor yang sebenarnya
        $data = [
            'Badan Usaha' => [['Pendirian PT', 14], ['Pendirian CV', 7], ['Perubahan Anggaran Dasar', 14]],
            'Perjanjian' => [['Perjanjian Pengikatan Jual Beli', 7], ['Perjanjian Kawin (Pranikah)', 5], ['Akta Wasiat', 5]],
            'Legalisasi' => [['Legalisasi dan Waarmerking', 2]],
            'Jaminan' => [['Akta Fidusia', 5]],
        ];

        foreach ($data as $namaKategori => $daftar) {
            $kategori = Kategori::create(['nama' => $namaKategori]);
            foreach ($daftar as [$nama, $hari]) {
                Layanan::create([
                    'kategori_id' => $kategori->id,
                    'nama' => $nama,
                    'slug' => Str::slug($nama),
                    'deskripsi' => 'Data contoh - ubah lewat pengaturan layanan kantor.',
                    'estimasi_hari' => $hari,
                ]);
            }
        }
    }
}
