<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DemoBersihSeeder extends Seeder
{
    public function run(): void
    {
        DemoSeeder::bersihkan();
        $this->command->info('Data demo dihapus. Akun dan data asli tidak disentuh.');
    }
}
