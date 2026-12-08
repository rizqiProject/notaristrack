<?php

namespace Tests\Support;

use Database\Seeders\LayananTambahanSeeder;
use Database\Seeders\PanduanLayananSeeder;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            \Database\Seeders\DatabaseSeeder::class,
            LayananTambahanSeeder::class,
            PanduanLayananSeeder::class,
        ]);
    }
}
