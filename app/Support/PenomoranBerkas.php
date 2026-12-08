<?php

namespace App\Support;

use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class PenomoranBerkas
{
    public static function berikut($tanggal = null): array
    {
        $tahun = Carbon::parse($tanggal ?? now())->timezone('Asia/Jakarta')->year;

        return DB::transaction(function () use ($tahun) {
            DB::table('penomoran_berkas')->insertOrIgnore(['tahun' => $tahun, 'terakhir' => 0]);
            $counter = DB::table('penomoran_berkas')->where('tahun', $tahun)->lockForUpdate()->first();
            $next = (int) $counter->terakhir;
            do {
                $next++;
                $nomor = str_pad((string) $next, 5, '0', STR_PAD_LEFT);
            } while (DB::table('berkas')->where('tahun_berkas', $tahun)->where('nomor_berkas', $nomor)->exists());
            DB::table('penomoran_berkas')->where('tahun', $tahun)->update(['terakhir' => $next]);

            return ['nomor' => $nomor, 'tahun' => $tahun];
        }, 5);
    }

    public static function lengkapi(): int
    {
        $jumlah = 0;
        DB::table('berkas')->where(fn ($q) => $q->whereNull('nomor_berkas')->orWhereNull('tahun_berkas'))
            ->orderBy('id')->chunkById(100, function ($rows) use (&$jumlah) {
                foreach ($rows as $row) {
                    DB::transaction(function () use ($row, &$jumlah) {
                        $current = DB::table('berkas')->where('id', $row->id)->lockForUpdate()->first();
                        if (! $current || ($current->nomor_berkas !== null && $current->tahun_berkas !== null)) {
                            return;
                        }
                        $pair = self::berikut($current->created_at ?? now());
                        DB::table('berkas')->where('id', $row->id)->update(['nomor_berkas' => $pair['nomor'], 'tahun_berkas' => $pair['tahun']]);
                        $jumlah++;
                    }, 5);
                }
            });

        return $jumlah;
    }

    public static function normalisasi(string $nomor): string
    {
        $nomor = strtoupper(trim($nomor));
        if (ctype_digit($nomor)) {
            return str_pad(ltrim($nomor, '0') ?: '0', 5, '0', STR_PAD_LEFT);
        }

        return $nomor;
    }
}
