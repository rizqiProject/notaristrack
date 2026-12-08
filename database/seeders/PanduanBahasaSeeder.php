<?php

namespace Database\Seeders;

use App\Models\PanduanLayanan;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class PanduanBahasaSeeder extends Seeder
{
    public function run(): void
    {
        $original = collect(json_decode(file_get_contents(database_path('data/panduan-layanan-asli-v1.json')), true, 512, JSON_THROW_ON_ERROR))->keyBy('slug');
        $next = json_decode(file_get_contents(database_path('data/panduan-layanan.json')), true, 512, JSON_THROW_ON_ERROR);
        $changed = 0;
        DB::transaction(function () use ($original, $next, &$changed) {
            foreach ($next as $row) {
                $guide = PanduanLayanan::where('slug', $row['slug'])->lockForUpdate()->first();
                $before = $original->get($row['slug']);
                if (! $guide || ! $before || $guide->reviewed_at || ! $guide->published) {
                    continue;
                }
                $keys = ['judul', 'kelompok', 'ringkasan', 'cakupan', 'body'];
                $untouched = true;
                foreach ($keys as $key) {
                    if ($before[$key] != $guide->$key) {
                        $untouched = false;
                    }
                }
                if (! $untouched) {
                    continue;
                }
                $updates = array_intersect_key($row, array_flip($keys));
                if (collect($updates)->every(fn ($value, $key) => $value == $guide->$key)) {
                    continue;
                }
                $updates['revision'] = $guide->revision + 1;
                $guide->update($updates);
                $changed++;
            }
        });
        $this->command?->info('Bahasa panduan diperbarui: '.$changed.'. Panduan yang telah diedit atau diperiksa kantor dipertahankan.');
    }
}
