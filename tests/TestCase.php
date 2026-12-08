<?php

namespace Tests;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Support\Facades\Http;
use Tests\Support\DatabaseSeeder;

abstract class TestCase extends BaseTestCase
{
    use RefreshDatabase;

    protected $seed = true;

    protected $seeder = DatabaseSeeder::class;

    public function createApplication()
    {
        $app = parent::createApplication();

        // Berhenti sebelum RefreshDatabase berjalan jika konfigurasi cache
        // atau variabel mesin masih menunjuk database kerja kantor.
        if (! $app->environment('testing')
            || config('database.default') !== 'sqlite'
            || config('database.connections.sqlite.database') !== ':memory:'
            || ! empty(config('database.connections.sqlite.url'))) {
            throw new \LogicException('Tes hanya boleh memakai SQLite :memory:. Jalankan php artisan config:clear lalu ulangi php artisan test.');
        }

        return $app;
    }

    protected function setUp(): void
    {
        parent::setUp();

        // Kunci Gemini bisa ikut terbaca dari environment shell (~/.zshrc) dan
        // mengalahkan phpunit.xml. Matikan AI dan larang panggilan HTTP keluar
        // agar tes tidak memanggil API sungguhan.
        config(['ai.gemini_key' => '']);
        Http::preventStrayRequests();
    }
}
