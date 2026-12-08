<?php

namespace Tests\Feature;

use App\Support\JamKantor;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class JamKantorTest extends TestCase
{
    private function pada(string $waktu): array
    {
        return JamKantor::data(Carbon::parse($waktu, 'Asia/Jakarta'));
    }

    protected function setUp(): void
    {
        parent::setUp();
        config(['kantor.agenda' => ['hari' => [1, 2, 3, 4, 5], 'buka' => '08:00', 'tutup' => '17:00', 'libur' => ['2026-11-10']]]);
    }

    public function test_status_mengikuti_jam_dan_hari_layanan(): void
    {
        // 2026-11-09 adalah Senin
        $this->assertSame('Belum buka', $this->pada('2026-11-09 07:30')['status']['label']);
        $this->assertSame(['buka' => true, 'label' => 'Sedang buka', 'ket' => 'Tutup pukul 17.00 WIB'], $this->pada('2026-11-09 10:00')['status']);
        $this->assertFalse($this->pada('2026-11-09 17:00')['status']['buka']);
        // Jumat sore: buka lagi Senin, bukan Sabtu
        $this->assertSame('Buka Senin, 9 November pukul 08.00 WIB', $this->pada('2026-11-06 18:00')['status']['ket']);
    }

    public function test_tanggal_tutup_dilewati_dan_ditampilkan(): void
    {
        // Senin malam: Selasa 10 November tutup, jadi buka lagi Rabu
        $data = $this->pada('2026-11-09 20:00');
        $this->assertSame('Buka Rabu, 11 November pukul 08.00 WIB', $data['status']['ket']);
        $this->assertSame(['Selasa, 10 November 2026'], $data['libur']);
        $this->assertFalse($this->pada('2026-11-10 10:00')['status']['buka']);
        $this->assertSame([], $this->pada('2026-11-11 10:00')['libur']);
    }

    public function test_jadwal_sepekan_menandai_hari_ini(): void
    {
        $minggu = $this->pada('2026-11-07 10:00')['minggu'];
        $this->assertCount(7, $minggu);
        $this->assertSame(['Sabtu'], collect($minggu)->where('hari_ini', true)->pluck('nama')->all());
        $this->assertNull($minggu[5]['jam']);
        $this->assertSame('08.00–17.00', $minggu[0]['jam']);
    }

    public function test_beranda_dan_halaman_kantor_menampilkan_jam_layanan(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-11-09 10:00', 'Asia/Jakarta'));
        $this->get('/')->assertOk()->assertSee('hours-status', false)->assertSee('Kantor tutup');
        $this->get('/tentang')->assertOk()->assertSee('Jam layanan')->assertSee('hours-week', false);
    }
}
