<?php

namespace App\Support;

use Illuminate\Support\Carbon;

/**
 * Jam layanan untuk ditampilkan di situs publik. Sumbernya sama dengan
 * pemeriksaan jadwal konsultasi (config kantor.agenda), sehingga keterangan
 * di situs tidak berbeda dari jadwal yang dapat dipilih klien.
 */
class JamKantor
{
    private const HARI = [1 => 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu', 'Minggu'];

    public static function data(?Carbon $sekarang = null): array
    {
        $sekarang = ($sekarang ?? now())->copy()->setTimezone('Asia/Jakarta')->locale('id');
        $hariKerja = config('kantor.agenda.hari', [1, 2, 3, 4, 5]);
        $buka = config('kantor.agenda.buka', '08:00');
        $tutup = config('kantor.agenda.tutup', '17:00');
        $jam = fn (string $j) => str_replace(':', '.', $j);

        $minggu = [];
        foreach (self::HARI as $iso => $nama) {
            $minggu[] = [
                'nama' => $nama,
                'jam' => in_array($iso, $hariKerja, true) ? $jam($buka).'–'.$jam($tutup) : null,
                'hari_ini' => $sekarang->dayOfWeekIso === $iso,
            ];
        }

        $libur = collect(config('kantor.agenda.libur', []))
            ->map(fn ($t) => Carbon::parse($t, 'Asia/Jakarta')->locale('id'))
            ->filter(fn ($t) => $t->betweenIncluded($sekarang->copy()->startOfDay(), $sekarang->copy()->addDays(60)))
            ->sort()->values();

        return [
            'minggu' => $minggu,
            'libur' => $libur->map(fn ($t) => $t->translatedFormat('l, j F Y'))->all(),
            'status' => self::status($sekarang, $hariKerja, $buka, $tutup, $jam),
        ];
    }

    private static function status(Carbon $sekarang, array $hariKerja, string $buka, string $tutup, \Closure $jam): array
    {
        $libur = config('kantor.agenda.libur', []);
        $hariLayanan = fn (Carbon $t) => in_array($t->dayOfWeekIso, $hariKerja, true) && ! in_array($t->toDateString(), $libur, true);
        $pada = fn (Carbon $t, string $j) => $t->copy()->setTimeFromTimeString($j);

        if ($hariLayanan($sekarang) && $sekarang->between($pada($sekarang, $buka), $pada($sekarang, $tutup), false)) {
            return ['buka' => true, 'label' => 'Sedang buka', 'ket' => 'Tutup pukul '.$jam($tutup).' WIB'];
        }

        if ($hariLayanan($sekarang) && $sekarang->lt($pada($sekarang, $buka))) {
            return ['buka' => false, 'label' => 'Belum buka', 'ket' => 'Buka hari ini pukul '.$jam($buka).' WIB'];
        }

        for ($i = 1; $i <= 30; $i++) {
            $hari = $sekarang->copy()->addDays($i);
            if ($hariLayanan($hari)) {
                $kapan = $i === 1 ? 'besok' : $hari->translatedFormat('l, j F');

                return ['buka' => false, 'label' => 'Sedang tutup', 'ket' => 'Buka '.$kapan.' pukul '.$jam($buka).' WIB'];
            }
        }

        return ['buka' => false, 'label' => 'Sedang tutup', 'ket' => 'Hubungi kantor untuk jadwal layanan'];
    }
}
