<?php

namespace App\Support;

use App\Models\Kategori;
use App\Models\Layanan;
use Illuminate\Support\Collection;

/**
 * Data menu "Layanan" di kepala situs publik dan kartu layanan di beranda.
 * Dihitung sekali per permintaan karena kepala dan beranda memakai data yang sama.
 */
class MenuLayanan
{
    /** Kategori yang punya layanan aktif, lengkap dengan layanannya. */
    public static function kategori(): Collection
    {
        return once(fn () => Kategori::query()
            ->whereHas('layanans', fn ($q) => $q->where('aktif', true))
            ->with(['layanans' => fn ($q) => $q->where('aktif', true)->orderBy('nama')])
            ->orderBy('nama')
            ->get());
    }

    /** Jumlah layanan aktif per bidang; layanan bersama dihitung di keduanya. */
    public static function jumlahBidang(): array
    {
        return once(fn () => [
            'notaris' => Layanan::where('aktif', true)->untukBidang('notaris')->count(),
            'ppat' => Layanan::where('aktif', true)->untukBidang('ppat')->count(),
        ]);
    }

    /** Ikon kategori ditebak dari namanya, karena kategori dapat diubah kantor. */
    public static function ikon(string $nama): string
    {
        $nama = mb_strtolower($nama);

        return match (true) {
            str_contains($nama, 'tanah'), str_contains($nama, 'ppat') => 'map',
            str_contains($nama, 'usaha'), str_contains($nama, 'badan') => 'building',
            str_contains($nama, 'waris'), str_contains($nama, 'keluarga') => 'users',
            str_contains($nama, 'jaminan'), str_contains($nama, 'fidusia') => 'lock',
            str_contains($nama, 'legal'), str_contains($nama, 'waarmerk') => 'shield',
            str_contains($nama, 'perjanjian'), str_contains($nama, 'akta') => 'document',
            default => 'folder',
        };
    }

    /** Warna aksen kategori, ditebak dari namanya. Dipakai untuk ikon kartu layanan. */
    public static function warna(string $nama): string
    {
        $nama = mb_strtolower($nama);

        return match (true) {
            str_contains($nama, 'tanah'), str_contains($nama, 'ppat') => '#2F6B4F',       // hijau tanah
            str_contains($nama, 'usaha'), str_contains($nama, 'badan') => '#235C8A',       // biru
            str_contains($nama, 'waris'), str_contains($nama, 'keluarga') => '#9A5B36',    // terakota
            str_contains($nama, 'jaminan'), str_contains($nama, 'fidusia') => '#8A6420',   // emas / kuningan
            str_contains($nama, 'legal'), str_contains($nama, 'waarmerk') => '#2B7A78',    // teal
            str_contains($nama, 'perjanjian'), str_contains($nama, 'akta') => '#5B4C9A',   // ungu
            default => '#1B2F55',                                                           // biru segel
        };
    }
}
