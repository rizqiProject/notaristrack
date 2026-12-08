<?php

namespace App\Http\Controllers;

use App\Enums\StatusBerkas;
use App\Models\Berkas;
use App\Services\AiService;

class KlienRingkasanController extends Controller
{
    public function buat(Berkas $berkas, AiService $ai)
    {
        abort_unless((int) $berkas->klien_id === (int) auth()->id(), 404);

        $berkas->load('layanan');

        $layanan = $berkas->layanan->nama ?? 'layanan';
        $label = $berkas->status->label();
        $hariBerjalan = (int) $berkas->created_at->copy()->startOfDay()->diffInDays(today(), true);
        $menunggu = $berkas->status === StatusBerkas::MenungguKlien;

        if ($berkas->isSelesai()) {
            $jadwal = 'Berkas sudah selesai diproses.';
        } elseif ($berkas->target_selesai === null) {
            $jadwal = 'Perkiraan tanggal selesai belum ditentukan.';
        } else {
            $sisa = (int) today()->diffInDays($berkas->target_selesai->copy()->startOfDay(), false);
            if ($sisa < 0) {
                $jadwal = 'Perkiraan tanggal selesai sudah lewat '.abs($sisa).' hari.';
            } elseif ($sisa === 0) {
                $jadwal = 'Perkiraan selesai hari ini.';
            } else {
                $jadwal = 'Perkiraan selesai '.$sisa.' hari lagi.';
            }
        }

        // Hanya fakta anonim yang dikirim ke AI
        $fakta = [
            'Kode berkas: '.$berkas->kode,
            'Layanan: '.$layanan,
            'Tahap saat ini: '.$label,
            'Sudah berjalan '.$hariBerjalan.' hari sejak diterima',
            $jadwal,
        ];
        if ($menunggu) {
            $fakta[] = 'Kantor menunggu kelengkapan dokumen dari klien';
        }

        $sistem = 'Kamu asisten ramah di portal sebuah kantor notaris. Jelaskan status berkas kepada klien dalam bahasa Indonesia sederhana, 3 sampai 4 kalimat, tanpa format markdown. '
            .'Gunakan hanya fakta yang diberikan. Jelaskan tahapan tanpa persentase progres. Jangan menjanjikan waktu di luar fakta, jangan memberi nasihat hukum, jangan menebak penyebab keterlambatan. '
            .'Jika kantor menunggu kelengkapan dokumen, ajak klien membuka bagian Dokumen atau menghubungi kantor.';

        $teks = $ai->tanya($sistem, implode("\n", $fakta));
        $dariAi = $teks !== null;

        if ($dariAi === false) {
            $teks = 'Berkas '.$berkas->kode.' ('.$layanan.') saat ini berada pada tahap "'.$label.'". '.$jadwal;
            if ($menunggu) {
                $teks .= ' Kantor menunggu kelengkapan dokumen dari Anda. Silakan cek bagian Dokumen atau hubungi kantor bila ada yang kurang jelas.';
            }
        }

        return view('klien.ringkasan', ['berkas' => $berkas, 'teks' => $teks, 'dariAi' => $dariAi]);
    }
}
