<?php

namespace App\Support;

use App\Enums\StatusBerkas;

class StatusPelacakan
{
    public const POSISI = [
        'kantor' => 'Kantor Notaris / PPAT',
        'klien' => 'Menunggu kelengkapan dari klien',
        'notaris' => 'Pemeriksaan atau penandatanganan oleh Notaris / PPAT',
        'kantor_pertanahan' => 'Kantor Pertanahan',
        'ahu' => 'Direktorat Jenderal AHU',
        'oss' => 'Sistem OSS',
        'bank' => 'Bank terkait',
        'instansi_lain' => 'Instansi terkait',
        'siap_diambil' => 'Siap diserahkan di kantor',
        'diserahkan' => 'Sudah diserahkan kepada klien',
    ];

    public static function label(StatusBerkas $status): string
    {
        return match ($status) {
            StatusBerkas::Diterima => 'Berkas diterima',
            StatusBerkas::Verifikasi => 'Dokumen diperiksa',
            StatusBerkas::MenungguKlien => 'Menunggu kelengkapan',
            StatusBerkas::Diproses => 'Sedang diproses',
            StatusBerkas::Penandatanganan => 'Tahap penandatanganan',
            StatusBerkas::Instansi => 'Diproses di instansi',
            StatusBerkas::Selesai => 'Pengurusan selesai',
            StatusBerkas::Diserahkan => 'Dokumen diserahkan',
        };
    }

    public static function posisi(StatusBerkas $status, ?string $pilihan): string
    {
        if ($status === StatusBerkas::Diserahkan) {
            return self::POSISI['diserahkan'];
        }
        if (isset(self::POSISI[$pilihan])) {
            return self::POSISI[$pilihan];
        }

        return match ($status) {
            StatusBerkas::Selesai => self::POSISI['siap_diambil'],
            StatusBerkas::MenungguKlien => self::POSISI['klien'],
            StatusBerkas::Instansi => self::POSISI['instansi_lain'],
            StatusBerkas::Penandatanganan => self::POSISI['notaris'],
            default => self::POSISI['kantor'],
        };
    }

    public static function penjelasan(StatusBerkas $status): string
    {
        return match ($status) {
            StatusBerkas::Diterima => 'Berkas telah dicatat oleh kantor dan akan masuk ke pemeriksaan awal.',
            StatusBerkas::Verifikasi => 'Kantor sedang memeriksa data, dokumen, dan persyaratan pengurusan.',
            StatusBerkas::MenungguKlien => 'Ada dokumen atau informasi yang perlu dilengkapi sebelum proses dilanjutkan.',
            StatusBerkas::Diproses => 'Kantor sedang menyiapkan akta atau menjalankan pengurusan sesuai penugasan.',
            StatusBerkas::Penandatanganan => 'Pengurusan berada pada tahap persiapan atau pelaksanaan penandatanganan.',
            StatusBerkas::Instansi => 'Permohonan sedang ditindaklanjuti pada instansi yang menangani pengurusan ini.',
            StatusBerkas::Selesai => 'Hasil pengurusan telah selesai. Hubungi kantor untuk mengatur penyerahan dokumen.',
            StatusBerkas::Diserahkan => 'Dokumen hasil pengurusan telah diserahkan kepada pihak yang berhak.',
        };
    }

    public static function langkah(StatusBerkas $status): string
    {
        return match ($status) {
            StatusBerkas::MenungguKlien => 'Masuk ke portal untuk melihat dokumen yang kurang, atau hubungi staf kantor.',
            StatusBerkas::Penandatanganan => 'Konfirmasikan jadwal dan dokumen asli yang perlu dibawa kepada kantor.',
            StatusBerkas::Selesai => 'Konfirmasikan jadwal pengambilan atau penyerahan dokumen kepada kantor.',
            StatusBerkas::Diserahkan => 'Simpan dokumen hasil pengurusan. Hubungi kantor jika memerlukan penjelasan lebih lanjut.',
            default => 'Pantau pembaruan berikutnya. Kantor akan menghubungi Anda jika diperlukan dokumen atau konfirmasi.',
        };
    }
}
