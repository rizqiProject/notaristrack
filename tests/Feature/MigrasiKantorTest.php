<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class MigrasiKantorTest extends TestCase
{
    public function test_legacy_accounts_and_linked_records_survive_upgrade(): void
    {
        config(['database.connections.legacy_check' => ['driver' => 'sqlite', 'database' => ':memory:', 'prefix' => '', 'foreign_key_constraints' => true]]);
        DB::setDefaultConnection('legacy_check');
        try {
            $files = glob(database_path('migrations/*.php'));
            sort($files);
            foreach ($files as $path) {
                if (! str_contains($path, '2026_10_16_010000')) {
                    (require $path)->up();
                }
            }
            $password = password_hash('sandi-lama-tetap', PASSWORD_BCRYPT);
            $now = '2026-10-15 10:00:00';
            $notaris = DB::table('users')->insertGetId(['name' => 'Pemilik kantor lama', 'username' => 'akun-lama', 'email' => 'lama@example.test', 'password' => $password, 'role' => 'notaris', 'created_at' => $now, 'updated_at' => $now]);
            $klien = DB::table('users')->insertGetId(['name' => 'Klien lama', 'username' => 'klien-lama', 'email' => 'klien-lama@example.test', 'password' => $password, 'role' => 'klien', 'created_at' => $now, 'updated_at' => $now]);
            $kategori = DB::table('kategoris')->insertGetId(['nama' => 'Kategori kantor']);
            $layanan = DB::table('layanans')->insertGetId(['kategori_id' => $kategori, 'nama' => 'Pengurusan lama', 'slug' => 'lama', 'estimasi_hari' => 4, 'aktif' => true]);
            $berkas = DB::table('berkas')->insertGetId(['kode' => 'WARISAN-KODE-UJI', 'pin' => $password, 'klien_id' => $klien, 'layanan_id' => $layanan, 'staf_id' => $notaris, 'status' => 'diproses', 'catatan_internal' => 'CATATAN-LAMA', 'nomor_berkas' => '00123', 'tahun_berkas' => 2026, 'created_at' => $now, 'updated_at' => $now]);
            DB::table('dokumen_berkas')->insert(['berkas_id' => $berkas, 'diunggah_oleh' => $klien, 'nama_asli' => 'dokumen-lama.pdf', 'path' => 'dokumen/legacy/file.pdf', 'mime' => 'application/pdf', 'ukuran' => 32]);
            DB::table('riwayat_berkas')->insert(['berkas_id' => $berkas, 'user_id' => $notaris, 'status' => 'diproses', 'catatan' => 'RIWAYAT-LAMA', 'tampil_ke_klien' => false]);
            $migration = require database_path('migrations/2026_10_16_010000_alur_kantor_dan_pemeriksaan.php');
            $migration->up();
            $this->assertSame('notaris', DB::table('users')->where('id', $notaris)->value('role'));
            $this->assertSame($password, DB::table('users')->where('id', $notaris)->value('password'));
            $this->assertSame('akun-lama', DB::table('users')->where('id', $notaris)->value('username'));
            $this->assertSame($klien, DB::table('berkas')->where('id', $berkas)->value('klien_id'));
            $this->assertSame($notaris, DB::table('berkas')->where('id', $berkas)->value('staf_id'));
            $this->assertSame('CATATAN-LAMA', DB::table('berkas')->where('id', $berkas)->value('catatan_internal'));
            $this->assertSame('dokumen/legacy/file.pdf', DB::table('dokumen_berkas')->value('path'));
            $this->assertSame('RIWAYAT-LAMA', DB::table('riwayat_berkas')->value('catatan'));
            $this->assertFalse((bool) DB::table('berkas')->where('id', $berkas)->value('perlu_pemeriksaan_notaris'));
            $this->assertSame([], DB::select('PRAGMA foreign_key_check'));
            $this->assertTrue(Schema::hasTable('pemeriksaan_berkas'));
            $migration->down();
            $this->assertSame('notaris', DB::table('users')->where('id', $notaris)->value('role'));
            $this->assertSame(1, DB::table('dokumen_berkas')->count());
            $this->assertSame([], DB::select('PRAGMA foreign_key_check'));
        } finally {
            DB::setDefaultConnection('sqlite');
            DB::purge('legacy_check');
        }
    }
}
