<?php

use App\Enums\StatusBerkas;
use App\Models\Berkas;
use App\Models\RiwayatBerkas;
use App\Services\AiService;
use App\Support\JanjiKonsultasi;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('booking:hapus-kadaluarsa', function () {
    $jumlah = JanjiKonsultasi::kedaluwarsakan();
    $this->info('Permintaan konsultasi ditandai kedaluwarsa: '.$jumlah.'. Riwayat tetap tersimpan.');
})->purpose('Tandai permintaan yang waktu konsultasinya telah lewat; pertahankan riwayat');

Artisan::command('berkas:tandai-terlambat', function () {
    $selesai = [StatusBerkas::Selesai->value, StatusBerkas::Diserahkan->value];

    $daftar = Berkas::whereNotIn('status', $selesai)
        ->whereNotNull('target_selesai')
        ->whereDate('target_selesai', '<', today())
        ->get();

    $baru = 0;

    foreach ($daftar as $b) {
        $catatan = 'Sistem: berkas melewati target selesai ('.$b->target_selesai->format('d/m/Y').').';

        $sudah = RiwayatBerkas::where('berkas_id', $b->id)
            ->where('catatan', $catatan)
            ->exists();

        if ($sudah) {
            continue;
        }

        // Entri internal: tidak ditampilkan ke klien
        RiwayatBerkas::create([
            'berkas_id' => $b->id,
            'user_id' => null,
            'status' => $b->status->value,
            'catatan' => $catatan,
            'tampil_ke_klien' => false,
        ]);

        $baru++;
    }

    $this->info('Berkas terlambat yang baru ditandai: '.$baru.' (total terlambat: '.$daftar->count().')');
})->purpose('Tandai berkas yang melewati target selesai di timeline internal');

Schedule::command('booking:hapus-kadaluarsa')->everyFiveMinutes();
Schedule::command('berkas:tandai-terlambat')->dailyAt('07:00');

Artisan::command('ai:tes', function () {
    $ai = new AiService;

    if ($ai->tersedia() === false) {
        $this->error('GEMINI_API_KEY belum terisi di .env');

        return;
    }

    $h = $ai->kirim('Jawab singkat dalam bahasa Indonesia.', 'Balas hanya dengan kata: siap', false);

    if ($h['ok']) {
        $this->info('AI OK. Model: '.config('ai.gemini_model').'. Jawaban: '.$h['teks']);
    } else {
        $this->error('AI GAGAL: '.$h['galat']);
    }
})->purpose('Uji koneksi ke Gemini');
