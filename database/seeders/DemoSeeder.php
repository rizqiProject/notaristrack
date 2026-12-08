<?php

namespace Database\Seeders;

use App\Enums\StatusBerkas;
use App\Models\Berkas;
use App\Models\BookingKonsultasi;
use App\Models\Layanan;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

// DATA DEMO. Semua nama, kode, dan jadwal di sini fiktif.
// Aman dijalankan ulang: data demo lama dihapus dulu (hanya yang bertanda [DEMO]).
class DemoSeeder extends Seeder
{
    public const TAG = '[DEMO]';

    public static function bersihkan(): void
    {
        $idBerkas = Berkas::where('catatan_internal', 'like', self::TAG.'%')->pluck('id');

        DB::table('riwayat_berkas')->whereIn('berkas_id', $idBerkas)->delete();
        Berkas::whereIn('id', $idBerkas)->delete();
        BookingKonsultasi::where('catatan', 'like', self::TAG.'%')->delete();
        User::where('email', 'like', 'demo.%@contoh.test')->delete();
    }

    public function run(): void
    {
        $layanans = Layanan::where('aktif', true)->orderBy('id')->get();
        $staf = User::where('role', 'staf')->first() ?? User::where('role', 'notaris')->first();

        if ($layanans->count() === 0 || $staf === null) {
            $this->command->error('Butuh minimal satu layanan aktif dan satu akun staf atau Notaris/PPAT.');

            return;
        }

        self::bersihkan();

        // Klien fiktif
        $klien = [];
        $akun = [];
        foreach (['Andi Demo', 'Sari Demo', 'Rudi Demo', 'Maya Demo', 'Tono Demo'] as $i => $nama) {
            $depan = Str::slug(Str::before($nama, ' '));
            $sandi = Str::random(10);
            $klien[] = User::create([
                'name' => $nama,
                'username' => 'demo_'.$depan,
                'email' => 'demo.'.$depan.'@contoh.test',
                'password' => $sandi,
                'role' => 'klien',
                'no_telp' => '0800000000'.$i,
            ]);
            $akun[] = ['demo_'.$depan, $sandi];
        }

        // Akun "klien" bawaan ikut kebagian data, supaya login klien demo langsung terlihat hidup
        $klienBawaan = User::where('username', 'klien')->first();
        if ($klienBawaan instanceof User) {
            array_unshift($klien, $klienBawaan);
        }

        $urutan = ['diterima', 'verifikasi', 'menunggu_klien', 'diproses', 'penandatanganan', 'instansi', 'selesai', 'diserahkan'];
        $catatanRiwayat = [
            'diterima' => 'Berkas diterima dan dicatat oleh kantor.',
            'verifikasi' => 'Dokumen sedang diperiksa oleh staf.',
            'menunggu_klien' => 'Ada dokumen yang perlu dilengkapi. Silakan unggah atau hubungi kantor.',
            'diproses' => 'Berkas sedang diproses.',
            'penandatanganan' => 'Jadwal penandatanganan sedang diatur bersama pihak terkait.',
            'instansi' => 'Berkas sedang diurus di instansi terkait.',
            'selesai' => 'Proses selesai. Silakan hubungi kantor untuk penyerahan.',
            'diserahkan' => 'Berkas sudah diserahkan kepada Anda.',
        ];

        // klien, layanan, status, mulai (hari lalu), status terakhir sejak (hari lalu), target (hari dari hari ini), pernah menunggu klien, ada penanggung jawab
        $daftar = [
            [0, 0, 'diterima', 0, 0, 14, false, false],
            [1, 1, 'verifikasi', 2, 1, 12, false, true],
            [2, 2, 'menunggu_klien', 7, 4, 6, false, true],
            [3, 3, 'menunggu_klien', 3, 1, 9, false, true],
            [4, 4, 'diproses', 10, 3, 8, true, true],
            [0, 5, 'diproses', 24, 6, -5, false, true],
            [1, 6, 'instansi', 30, 4, -2, false, true],
            [2, 7, 'penandatanganan', 12, 1, 2, false, true],
            [3, 8, 'instansi', 20, 2, 3, false, true],
            [4, 9, 'selesai', 16, 5, -4, false, true],
            [0, 10, 'selesai', 32, 14, -15, true, true],
            [1, 11, 'diserahkan', 45, 19, -20, false, true],
            [2, 12, 'diserahkan', 40, 16, -18, false, true],
            [5, 13, 'verifikasi', 1, 0, 10, false, false],
        ];

        $baris = [];
        foreach ($daftar as [$k, $l, $status, $mulai, $terakhir, $target, $lewat, $adaStaf]) {
            $klienIni = $klien[$k % count($klien)];
            $layananIni = $layanans[$l % $layanans->count()];
            $pin = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);
            $kode = $this->kodeBerkas();

            $batas = array_search($status, $urutan, true);
            $bolehMenunggu = ($status === 'menunggu_klien') || $lewat;
            $langkah = [];
            foreach ($urutan as $i => $s) {
                if ($i > $batas) {
                    break;
                }
                if ($s === 'menunggu_klien' && $bolehMenunggu === false) {
                    continue;
                }
                $langkah[] = $s;
            }

            $awal = now()->subDays($mulai)->subHours(2)->timestamp;
            $akhir = max($awal, now()->subDays($terakhir)->subHour()->timestamp);
            $jumlah = count($langkah);
            $waktu = [];
            foreach ($langkah as $idx => $s) {
                $waktu[$idx] = Carbon::createFromTimestamp($awal + intdiv(($akhir - $awal) * $idx, max(1, $jumlah - 1)));
            }

            $selesaiAt = null;
            $posisiSelesai = array_search('selesai', $langkah, true);
            if (is_int($posisiSelesai)) {
                $selesaiAt = $waktu[$posisiSelesai];
            }

            $berkas = Berkas::create([
                'kode' => $kode,
                'pin' => $pin,
                'klien_id' => $klienIni->id,
                'layanan_id' => $layananIni->id,
                'staf_id' => $adaStaf ? $staf->id : null,
                'status' => $status,
                'target_selesai' => today()->addDays($target)->toDateString(),
                'selesai_at' => $selesaiAt,
                'catatan_internal' => self::TAG.' data contoh untuk demonstrasi',
            ]);

            DB::table('berkas')->where('id', $berkas->id)->update([
                'created_at' => $waktu[0],
                'updated_at' => $waktu[$jumlah - 1],
            ]);

            foreach ($langkah as $idx => $s) {
                DB::table('riwayat_berkas')->insert([
                    'berkas_id' => $berkas->id,
                    'user_id' => $staf->id,
                    'status' => $s,
                    'catatan' => $catatanRiwayat[$s],
                    'tampil_ke_klien' => true,
                    'created_at' => $waktu[$idx],
                    'updated_at' => $waktu[$idx],
                ]);
            }

            $baris[] = [$kode, $pin, $layananIni->nama, $klienIni->username, StatusBerkas::from($status)->label()];
        }

        // klien, layanan, status, tanggal (hari dari hari ini), jam, dibuat (jam lalu), catatan notaris
        $jadwal = [
            [0, 0, 'menunggu', 3, '10:00', 2, null],
            [1, 1, 'menunggu', 5, '13:30', 9, null],
            [2, 2, 'dikonfirmasi', 2, '09:30', 48, 'Dikonfirmasi. Mohon datang 10 menit lebih awal.'],
            [3, 3, 'dikonfirmasi', 6, '14:00', 24, 'Dikonfirmasi.'],
            [4, 4, 'selesai', -5, '11:00', 200, 'Konsultasi selesai.'],
            [0, 5, 'selesai', -12, '10:30', 360, 'Konsultasi selesai.'],
            [1, 6, 'ditolak', 1, '15:00', 72, 'Jadwal tidak tersedia. Silakan ajukan jadwal lain.'],
            [2, 7, 'dibatalkan', 4, '09:00', 96, null],
        ];

        foreach ($jadwal as [$k, $l, $status, $hari, $jam, $jamLalu, $catatanAdmin]) {
            $booking = BookingKonsultasi::create([
                'kode' => $this->kodeBooking(),
                'user_id' => $klien[$k % count($klien)]->id,
                'layanan_id' => $layanans[$l % $layanans->count()]->id,
                'tanggal' => today()->addDays($hari)->toDateString(),
                'jam' => $jam,
                'status' => $status,
                'catatan' => self::TAG.' contoh janji konsultasi',
                'catatan_admin' => $catatanAdmin,
                'ditangani_oleh' => $catatanAdmin === null ? null : $staf->id,
            ]);

            $dibuat = now()->subHours($jamLalu);
            DB::table('booking_konsultasis')->where('id', $booking->id)->update([
                'created_at' => $dibuat,
                'updated_at' => $dibuat,
            ]);
        }

        $this->command->info('Data demo dibuat: '.count($daftar).' berkas dan '.count($jadwal).' janji konsultasi.');
        $this->command->newLine();
        $this->command->info('BERKAS DEMO (untuk uji halaman Cek Status). PIN hanya tampil sekarang:');
        $this->command->table(['Kode', 'PIN', 'Layanan', 'Klien', 'Status'], $baris);
        $this->command->info('AKUN KLIEN DEMO (password acak, hanya tampil sekarang):');
        $this->command->table(['Username', 'Password'], $akun);
        $this->command->warn('Permintaan yang waktunya telah lewat dapat ditandai kedaluwarsa. Riwayat permintaan tetap tersimpan.');
    }

    private function kodeBerkas(): string
    {
        $huruf = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';

        do {
            $acak = '';
            for ($i = 0; $i < 6; $i++) {
                $acak .= $huruf[random_int(0, strlen($huruf) - 1)];
            }
            $kode = 'NTR-'.$acak;
        } while (Berkas::where('kode', $kode)->exists());

        return $kode;
    }

    private function kodeBooking(): string
    {
        do {
            $kode = 'BKG-'.strtoupper(Str::random(6));
        } while (BookingKonsultasi::where('kode', $kode)->exists());

        return $kode;
    }
}
