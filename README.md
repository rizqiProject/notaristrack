# NotarisTrack

**Sistem Informasi Monitoring Berkas dan Booking Konsultasi Kantor Notaris dan PPAT Berbasis Web**

Proyek akhir mata kuliah **Pemrograman Web Laravel (Web Programming II)** · Kelas 12.8A.12 · Kelompok 2 · Universitas Nusa Mandiri

Studi kasus: Kantor Notaris dan PPAT Aries Buwana, Jakarta Barat. Seluruh data klien pada aplikasi ini adalah data contoh (dummy).

![Beranda](docs/screenshot/beranda.png)

## Anggota Kelompok

| No | Nama | NIM | Peran |
| --- | --- | --- | --- |
| 1 | Muhammad Rizqi Saputra | 12250158 | Koordinator, pengembang backend |
| 2 | Dian Nur Cahya | 12250162 | Analis kebutuhan, pengembang antarmuka |
| 3 | Dicky Handia | 12250161 | Perancang diagram, penguji sistem |

## Latar Belakang Singkat

Kantor notaris belum memiliki pemantauan berkas secara daring. Klien harus bertanya lewat telepon untuk mengetahui perkembangan berkasnya, staf sulit melacak berkas yang tertunda, dan jadwal konsultasi belum memiliki bukti. NotarisTrack menyediakan pengecekan status berkas dengan nomor dan tahun tanpa membuka data pribadi, panduan persyaratan dokumen, booking konsultasi, serta pengelolaan berkas untuk staf dan Notaris/PPAT.

## Fitur per Peran

| Peran | Fitur |
| --- | --- |
| Pengunjung | Melihat layanan dan 70 panduan persyaratan, mencetak daftar persiapan, mengecek status berkas (nomor + tahun), mendaftar akun klien |
| Klien | Memantau berkas milik sendiri, mengunggah dokumen, memesan konsultasi, mencetak bukti janji (kode QR), mengubah profil |
| Staf | Mencatat klien dan berkas, memperbarui tahap berkas (8 status), memeriksa dokumen, mencatat tindak lanjut, mengelola booking, laporan PDF/Excel |
| Notaris/PPAT | Semua fitur staf, memutuskan pemeriksaan bahan berkas, mengelola pengguna, layanan, kategori, dan panduan |

Aturan sistem yang penting:

- Hak akses dibatasi middleware peran (`role:klien`, `role:staf`, `role:notaris`).
- Cek status publik dibatasi 10 percobaan per menit dan hanya menampilkan layanan, status, posisi, riwayat yang dibagikan, serta perkiraan selesai.
- Klien maksimal memiliki 3 janji yang menunggu; janji yang tidak dikonfirmasi sampai waktunya lewat menjadi kedaluwarsa.
- Unggahan dokumen: PDF, JPG, PNG, WEBP, DOC/DOCX, XLS/XLSX, ZIP, maksimal 20 MB, disimpan di penyimpanan privat.
- Persetujuan Notaris/PPAT otomatis batal bila bahan berkas berubah.

## Teknologi

| Komponen | Versi |
| --- | --- |
| PHP | 8.2 |
| Laravel | 12 |
| Basis data | MySQL 8 / MariaDB 10.4 |
| Tampilan | Blade, CSS dan JavaScript lokal (tanpa CDN) |
| Laporan | barryvdh/laravel-dompdf, maatwebsite/excel |
| Kode QR | simplesoftwareio/simple-qrcode |
| Pengujian | PHPUnit (110 tes) |

## Instalasi

```bash
git clone <tautan-repositori> notaristrack
cd notaristrack
composer install
cp .env.example .env
php artisan key:generate
```

Buat basis data `db_notaris` (misalnya lewat phpMyAdmin XAMPP), sesuaikan `DB_*` pada `.env`, lalu jalankan migrasi dan data awal:

```bash
php artisan migrate
php artisan db:seed
php artisan db:seed --class=LayananTambahanSeeder
php artisan db:seed --class=LayananPpatLengkapSeeder
php artisan db:seed --class=LayananBadanUsahaLengkapSeeder
php artisan db:seed --class=KategoriBadanHukumSeeder
php artisan db:seed --class=PanduanLayananSeeder
php artisan db:seed --class=PanduanIsiSeeder
php artisan db:seed --class=PanduanBahasaSeeder
php artisan db:seed --class=DemoSeeder      # opsional: data contoh
php artisan serve
```

Buka `http://localhost:8000`. Seeder membuat akun `notaris`, `staf`, dan `klien` dengan kata sandi acak. Atur kata sandi awal melalui Tinker:

```bash
php artisan tinker --execute 'App\Models\User::where("username","notaris")->first()->update(["password" => "kata-sandi-baru"]);'
```

Untuk pengingat otomatis (janji kedaluwarsa dan berkas terlambat), jalankan juga `php artisan schedule:work`.

## Pengujian

```bash
php artisan test
```

Pengujian memakai SQLite di memori sehingga tidak menyentuh basis data kerja.

## Struktur Penting

| Lokasi | Isi |
| --- | --- |
| `routes/web.php` | Seluruh rute, dikelompokkan per hak akses |
| `app/Http/Middleware/CekRole.php` | Pembatasan akses berdasarkan peran |
| `app/Http/Controllers` | Controller (berkas, booking, cek status, laporan, dan lainnya) |
| `app/Models` | Model Eloquent dan relasinya |
| `database/migrations` | Struktur tabel |
| `database/seeders` | Data awal layanan dan panduan |
| `resources/views` | Tampilan Blade |
| `tests` | Pengujian fitur dan unit |

## Perancangan

| Diagram | Berkas |
| --- | --- |
| Use Case | [use-case.png](docs/diagram/use-case.png) |
| Activity: pengurusan berkas | [activity-pengurusan-berkas.png](docs/diagram/activity-pengurusan-berkas.png) |
| Activity: booking konsultasi | [activity-booking.png](docs/diagram/activity-booking.png) |
| Activity: unggah dokumen | [activity-unggah-dokumen.png](docs/diagram/activity-unggah-dokumen.png) |
| Sequence: catat berkas | [sequence-catat-berkas.png](docs/diagram/sequence-catat-berkas.png) |
| Sequence: pemeriksaan Notaris/PPAT | [sequence-pemeriksaan.png](docs/diagram/sequence-pemeriksaan.png) |
| Sequence: cek status | [sequence-cek-status.png](docs/diagram/sequence-cek-status.png) |
| Sequence: booking | [sequence-booking.png](docs/diagram/sequence-booking.png) |
| ERD | [erd.png](docs/diagram/erd.png) |

Sumber diagram (PlantUML) ada di `docs/diagram/sumber`.

![Use Case Diagram](docs/diagram/use-case.png)

## Tangkapan Layar

| Cek status berkas | Hasil penelusuran |
| --- | --- |
| ![Cek status](docs/screenshot/cek-status.png) | ![Hasil](docs/screenshot/cek-status-hasil.png) |
| **Dashboard klien** | **Booking konsultasi** |
| ![Dashboard klien](docs/screenshot/klien-dashboard.png) | ![Booking](docs/screenshot/klien-booking-buat.png) |
| **Dashboard staf** | **Detail berkas** |
| ![Dashboard staf](docs/screenshot/staf-dashboard.png) | ![Detail berkas](docs/screenshot/berkas-detail.png) |
| **Pemeriksaan Notaris/PPAT** | **Laporan** |
| ![Pemeriksaan](docs/screenshot/pemeriksaan.png) | ![Laporan](docs/screenshot/laporan.png) |
