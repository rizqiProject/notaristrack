<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\WithMultipleSheets;

class LaporanExport implements WithMultipleSheets
{
    private array $data;

    public function __construct(array $data)
    {
        $this->data = $data;
    }

    public function sheets(): array
    {
        $d = $this->data;
        $r = $d['ringkas'];

        $ringkasan = [
            ['Periode', $d['periode']],
            ['Layanan', $d['namaLayanan']],
            ['Bidang', $d['namaBidang']],
            ['Total berkas', $r['total']],
            ['Selesai atau diserahkan', $r['selesai']],
            ['Masih berjalan', $r['berjalan']],
            ['Terlambat', $r['terlambat']],
            ['Menunggu kelengkapan klien', $r['menunggu_klien']],
            ['Rata-rata hari penyelesaian', $r['rata_hari'] === null ? '-' : $r['rata_hari']],
            ['Dibuat pada', now()->format('d/m/Y H:i')],
        ];

        $sheets = [];
        $sheets[] = new LaporanSheet('Ringkasan', ['Keterangan', 'Nilai'], $ringkasan);

        $layanan = [];
        foreach ($d['perLayanan'] as $x) {
            $layanan[] = [$x['nama'], $x['bidang'], $x['total'], $x['selesai'], $x['berjalan'], $x['terlambat']];
        }
        $sheets[] = new LaporanSheet('Per Layanan', ['Layanan', 'Bidang', 'Total', 'Selesai', 'Berjalan', 'Terlambat'], $layanan);

        if (count($d['perBulan']) > 0) {
            $bulan = [];
            foreach ($d['perBulan'] as $x) {
                $bulan[] = [$x['bulan'], $x['total'], $x['selesai'], $x['berjalan'], $x['terlambat']];
            }
            $sheets[] = new LaporanSheet('Per Bulan', ['Bulan', 'Total', 'Selesai', 'Berjalan', 'Terlambat'], $bulan);
        }

        $detail = [];
        foreach ($d['baris'] as $x) {
            $detail[] = array_values($x);
        }
        $sheets[] = new LaporanSheet(
            'Detail Berkas',
            ['Kode', 'Klien', 'Layanan', 'Bidang', 'Status', 'Tanggal Masuk', 'Target Selesai', 'Tanggal Selesai', 'Penanggung Jawab', 'Terlambat'],
            $detail
        );

        return $sheets;
    }
}
