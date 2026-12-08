<?php

namespace Database\Seeders;

use App\Models\Layanan;
use App\Models\PanduanLayanan;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class PanduanLayananSeeder extends Seeder
{
    public function run(): void
    {
        $rows = json_decode(file_get_contents(database_path('data/panduan-layanan.json')), true, 512, JSON_THROW_ON_ERROR);
        $added = 0;
        DB::transaction(function () use ($rows, &$added) {
            foreach ($rows as $row) {
                $legacy = $row['legacy_name'];
                unset($row['legacy_name']);
                $row['layanan_id'] = $legacy ? Layanan::where('nama', $legacy)->value('id') : null;
                $guide = PanduanLayanan::firstOrCreate(['slug' => $row['slug']], $row);
                if ($guide->wasRecentlyCreated) {
                    $added++;
                }
            }
        });
        $this->command?->info("Panduan ditambahkan: {$added}. Panduan yang sudah diedit kantor tetap dipertahankan.");
    }
}
