<?php

namespace App\Http\Controllers;

use App\Enums\BidangLayanan;
use App\Enums\StatusBerkas;
use App\Exports\LaporanExport;
use App\Models\Berkas;
use App\Models\Layanan;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Maatwebsite\Excel\Facades\Excel;

class LaporanController extends Controller
{
    private const NAMA_BULAN = [
        1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
        5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
        9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember',
    ];

    public function index(Request $request)
    {
        $f = $this->filter($request);
        $data = $this->susun($f);

        $tahunIni = (int) now()->format('Y');
        $data['layanans'] = Layanan::orderBy('nama')->get(['id', 'nama', 'bidang']);
        $data['tahunList'] = range($tahunIni, $tahunIni - 3);
        $data['namaBulan'] = self::NAMA_BULAN;

        return view('laporan.index', $data);
    }

    public function pdf(Request $request)
    {
        $data = $this->susun($this->filter($request));

        $pdf = Pdf::loadView('laporan.pdf', $data)->setPaper('a4', 'landscape');

        return $pdf->download($this->namaFile($data['f']).'.pdf');
    }

    public function excel(Request $request)
    {
        $data = $this->susun($this->filter($request));

        return Excel::download(new LaporanExport($data), $this->namaFile($data['f']).'.xlsx');
    }

    private function filter(Request $request): array
    {
        $bidang = BidangLayanan::filter($request);
        $v = $request->validate([
            'tahun' => ['nullable', 'integer', 'min:2020', 'max:2100'],
            'bulan' => ['nullable', 'integer', 'between:1,12'],
            'layanan_id' => ['nullable', 'integer', 'exists:layanans,id'],
        ], [
            'tahun.integer' => 'Tahun tidak valid.',
            'bulan.between' => 'Bulan tidak valid.',
            'layanan_id.exists' => 'Layanan tidak ditemukan.',
        ]);

        return [
            'bidang' => $bidang,
            'tahun' => isset($v['tahun']) ? (int) $v['tahun'] : (int) now()->format('Y'),
            'bulan' => isset($v['bulan']) ? (int) $v['bulan'] : null,
            'layanan_id' => isset($v['layanan_id']) ? (int) $v['layanan_id'] : null,
        ];
    }

    private function susun(array $f): array
    {
        $items = Berkas::with(['klien', 'layanan', 'staf'])
            ->whereYear('created_at', $f['tahun'])
            ->when($f['bidang'] !== '', fn ($q) => $q->whereHas('layanan', fn ($l) => $l->untukBidang($f['bidang'])))
            ->when($f['bulan'], function ($q, $bulan) {
                $q->whereMonth('created_at', $bulan);
            })
            ->when($f['layanan_id'], function ($q, $id) {
                $q->where('layanan_id', $id);
            })
            ->orderBy('created_at')
            ->get();

        $ringkas = $this->hitung($items);

        $perLayanan = [];
        $kelompok = $items->groupBy(function ($b) {
            return $b->layanan->nama ?? '(layanan tidak ada)';
        });
        foreach ($kelompok as $nama => $g) {
            $perLayanan[] = array_merge(['nama' => (string) $nama, 'bidang' => $g->first()->layanan?->labelBidang() ?? 'Belum ditentukan'], $this->hitung($g));
        }
        usort($perLayanan, function ($a, $b) {
            return $b['total'] <=> $a['total'];
        });

        $perBulan = [];
        if ($f['bulan'] === null) {
            for ($i = 1; $i <= 12; $i++) {
                $g = $items->filter(function ($b) use ($i) {
                    return (int) $b->created_at->format('n') === $i;
                });
                $perBulan[] = array_merge(['bulan' => self::NAMA_BULAN[$i]], $this->hitung($g));
            }
        }

        $baris = [];
        foreach ($items as $b) {
            $baris[] = [
                'kode' => $b->kode,
                'klien' => $b->klien->name ?? '-',
                'layanan' => $b->layanan->nama ?? '-',
                'bidang' => $b->layanan?->labelBidang() ?? 'Belum ditentukan',
                'status' => $b->status->label(),
                'masuk' => $b->created_at->format('d/m/Y'),
                'target' => $b->target_selesai ? $b->target_selesai->format('d/m/Y') : '-',
                'selesai' => $b->selesai_at ? $b->selesai_at->format('d/m/Y') : '-',
                'staf' => $b->staf->name ?? '-',
                'terlambat' => $b->isTerlambat() ? 'Ya' : 'Tidak',
            ];
        }

        $periode = $f['bulan'] === null
            ? 'Tahun '.$f['tahun']
            : self::NAMA_BULAN[$f['bulan']].' '.$f['tahun'];

        $namaLayanan = $f['layanan_id'] === null
            ? 'Semua layanan'
            : (Layanan::find($f['layanan_id'])->nama ?? '-');

        return [
            'f' => $f,
            'periode' => $periode,
            'namaLayanan' => $namaLayanan,
            'namaBidang' => BidangLayanan::pilihanFilter()[$f['bidang']] ?? 'Semua bidang',
            'ringkas' => $ringkas,
            'perLayanan' => $perLayanan,
            'perBulan' => $perBulan,
            'baris' => $baris,
        ];
    }

    private function hitung($kumpulan): array
    {
        $total = $kumpulan->count();

        $selesai = $kumpulan->filter(function ($b) {
            return $b->isSelesai();
        })->count();

        $terlambat = $kumpulan->filter(function ($b) {
            return $b->isTerlambat();
        })->count();

        $menunggu = $kumpulan->filter(function ($b) {
            return $b->status === StatusBerkas::MenungguKlien;
        })->count();

        $punyaWaktuSelesai = $kumpulan->filter(function ($b) {
            return $b->selesai_at;
        });

        $rata = null;
        if ($punyaWaktuSelesai->count() > 0) {
            $rata = round((float) $punyaWaktuSelesai->avg(function ($b) {
                return (float) $b->created_at->diffInDays($b->selesai_at, true);
            }), 1);
        }

        return [
            'total' => $total,
            'selesai' => $selesai,
            'berjalan' => $total - $selesai,
            'terlambat' => $terlambat,
            'menunggu_klien' => $menunggu,
            'rata_hari' => $rata,
        ];
    }

    private function namaFile(array $f): string
    {
        $nama = 'laporan-berkas-'.$f['tahun'].($f['bidang'] !== '' ? '-'.$f['bidang'] : '');

        if ($f['bulan'] === null) {
            return $nama;
        }

        return $nama.'-'.sprintf('%02d', $f['bulan']);
    }
}
