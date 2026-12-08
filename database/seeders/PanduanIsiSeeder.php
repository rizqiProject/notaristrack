<?php

namespace Database\Seeders;

use App\Models\PanduanLayanan;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Memperbarui isi panduan (dokumen, catatan, tanya jawab) ke versi terbaru
 * pada database/data/panduan-layanan.json.
 *
 * Aturannya sama dengan PanduanBahasaSeeder: hanya panduan terbit yang belum
 * diperiksa kantor dan belum pernah diedit yang diperbarui. Panduan dianggap
 * belum diedit bila isinya masih sama dengan salah satu versi bawaan
 * sebelumnya (asli-v1, v2, v3, atau v4).
 */
class PanduanIsiSeeder extends Seeder
{
    private const KEYS = ['judul', 'kelompok', 'ringkasan', 'cakupan', 'body'];

    public function run(): void
    {
        $baca = fn (string $berkas) => json_decode(file_get_contents(database_path('data/'.$berkas)), true, 512, JSON_THROW_ON_ERROR);
        $bawaan = [
            collect($baca('panduan-layanan-asli-v1.json'))->keyBy('slug'),
            collect($baca('panduan-layanan-v2.json'))->keyBy('slug'),
            collect($baca('panduan-layanan-v3.json'))->keyBy('slug'),
            collect($baca('panduan-layanan-v4.json'))->keyBy('slug'),
        ];
        $next = $baca('panduan-layanan.json');
        $changed = 0;
        $kept = 0;

        DB::transaction(function () use ($bawaan, $next, &$changed, &$kept) {
            foreach ($next as $row) {
                $guide = PanduanLayanan::where('slug', $row['slug'])->lockForUpdate()->first();
                if (! $guide) {
                    continue;
                }
                $updates = array_intersect_key($row, array_flip(self::KEYS));
                if (collect($updates)->every(fn ($value, $key) => $value == $guide->$key)) {
                    continue;
                }
                $untouched = collect($bawaan)->contains(function ($versi) use ($guide) {
                    $before = $versi->get($guide->slug);

                    return $before && collect(self::KEYS)->every(fn ($key) => $before[$key] == $guide->$key);
                });
                if ($guide->reviewed_at || ! $guide->published || ! $untouched) {
                    $kept++;

                    continue;
                }
                $updates['revision'] = $guide->revision + 1;
                $guide->update($updates);
                $changed++;
            }
        });

        $this->command?->info("Isi panduan diperbarui: {$changed}. Dipertahankan karena sudah diedit, diperiksa, atau belum terbit: {$kept}.");
    }
}
