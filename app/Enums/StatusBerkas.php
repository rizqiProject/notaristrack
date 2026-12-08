<?php

namespace App\Enums;

enum StatusBerkas: string
{
    case Diterima = 'diterima';
    case Verifikasi = 'verifikasi';
    case MenungguKlien = 'menunggu_klien';
    case Diproses = 'diproses';
    case Penandatanganan = 'penandatanganan';
    case Instansi = 'instansi';
    case Selesai = 'selesai';
    case Diserahkan = 'diserahkan';

    public function label(): string
    {
        return match ($this) {
            self::Diterima => 'Berkas diterima',
            self::Verifikasi => 'Dokumen diperiksa',
            self::MenungguKlien => 'Menunggu kelengkapan',
            self::Diproses => 'Sedang diproses',
            self::Penandatanganan => 'Tahap penandatanganan',
            self::Instansi => 'Diproses di instansi',
            self::Selesai => 'Selesai',
            self::Diserahkan => 'Dokumen diserahkan',
        };
    }
}
