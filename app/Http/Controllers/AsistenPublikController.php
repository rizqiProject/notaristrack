<?php

namespace App\Http\Controllers;

use App\Models\Layanan;
use App\Services\AiService;
use Illuminate\Http\Request;

class AsistenPublikController extends Controller
{
    public function form()
    {
        return view('publik.asisten', [
            'layanans' => $this->layananAktif(),
            'hasil' => null,
            'pertanyaan' => null,
        ]);
    }

    public function jawab(Request $request, AiService $ai)
    {
        $data = $request->validate([
            'pertanyaan' => ['required', 'string', 'min:5', 'max:300'],
            'layanan_id' => ['nullable', 'integer', 'exists:layanans,id'],
        ], [
            'pertanyaan.required' => 'Tulis pertanyaan atau kebutuhan Anda.',
            'pertanyaan.min' => 'Pertanyaan terlalu pendek.',
            'pertanyaan.max' => 'Pertanyaan maksimal 300 karakter.',
            'layanan_id.exists' => 'Layanan tidak ditemukan.',
        ]);

        // Teks yang dikirim ke AI sudah disamarkan (email dan angka panjang)
        $bersih = $ai->bersihkan($data['pertanyaan']);
        $layanans = $this->layananAktif();

        $saran = collect($this->cocokkan($bersih, $layanans));

        if (empty($data['layanan_id']) === false) {
            $dipilih = $layanans->firstWhere('id', (int) $data['layanan_id']);
            if ($dipilih !== null) {
                $saran = $saran->prepend($dipilih);
            }
        }
        $saran = $saran->unique('id')->take(3)->values();

        $konteks = [];
        foreach ($layanans as $l) {
            $konteks[] = '- '.$l->nama.': '.mb_substr((string) $l->deskripsi, 0, 150);
        }

        $sistem = 'Kamu asisten informasi umum di situs sebuah kantor notaris. Jawab dalam bahasa Indonesia sederhana, maksimal 150 kata, tanpa format markdown. '
            ."Gunakan hanya daftar layanan di bawah sebagai acuan nama layanan. Jelaskan secara umum dan sebut dokumen yang umumnya diperlukan dengan kata 'umumnya'. "
            .'Jangan memberi nasihat hukum, jangan menyebut biaya atau kepastian waktu, jangan meminta data pribadi. '
            .'Jika pertanyaan di luar layanan notaris, katakan tidak bisa membantu dan sarankan menghubungi kantor. '
            ."Akhiri dengan saran agar persyaratan pasti dikonfirmasi ke kantor.\n\nDaftar layanan:\n".implode("\n", $konteks);

        $pakai = $bersih;
        if ($saran->count() > 0 && empty($data['layanan_id']) === false) {
            $pakai .= "\n(Layanan yang dipilih pengunjung: ".$saran->first()->nama.')';
        }

        $teks = $ai->tanya($sistem, $pakai);
        $dariAi = $teks !== null;

        if ($dariAi === false) {
            if ($saran->count() > 0) {
                $teks = 'Asisten AI sedang tidak tersedia. Berikut layanan yang mungkin sesuai dengan kebutuhan Anda berdasarkan kata kunci. Untuk persyaratan dokumen yang pasti, silakan hubungi kantor atau buat booking konsultasi.';
            } else {
                $teks = 'Asisten AI sedang tidak tersedia dan kami belum menemukan layanan yang cocok dengan kata kunci Anda. Silakan hubungi kantor atau buat booking konsultasi.';
            }
        }

        return view('publik.asisten', [
            'layanans' => $layanans,
            'hasil' => ['teks' => $teks, 'ai' => $dariAi, 'saran' => $saran],
            'pertanyaan' => $data['pertanyaan'],
        ]);
    }

    private function layananAktif()
    {
        return Layanan::where('aktif', true)->orderBy('nama')->get(['id', 'nama', 'slug', 'deskripsi', 'estimasi_hari']);
    }

    // Pencocokan kata kunci sederhana (dipakai sebagai saran dan sebagai fallback)
    private function cocokkan(string $teks, $layanans): array
    {
        $abaikan = ['yang', 'untuk', 'dengan', 'dari', 'saya', 'ingin', 'bagaimana', 'apakah', 'cara', 'bisa', 'tidak', 'dalam', 'atau', 'pada', 'akan', 'perlu', 'buat', 'membuat', 'mengurus', 'urus'];

        $kata = preg_split('/[^\p{L}\p{N}]+/u', mb_strtolower($teks), -1, PREG_SPLIT_NO_EMPTY);
        $kata = array_values(array_unique(array_filter($kata, function ($k) use ($abaikan) {
            return mb_strlen($k) >= 4 && in_array($k, $abaikan, true) === false;
        })));

        $skor = [];
        foreach ($layanans as $l) {
            $gudang = mb_strtolower($l->nama.' '.$l->deskripsi);
            $n = 0;
            foreach ($kata as $k) {
                if (str_contains($gudang, $k)) {
                    $n++;
                }
            }
            if ($n > 0) {
                $skor[] = ['n' => $n, 'layanan' => $l];
            }
        }

        usort($skor, function ($a, $b) {
            return $b['n'] <=> $a['n'];
        });

        return array_map(function ($x) {
            return $x['layanan'];
        }, array_slice($skor, 0, 3));
    }
}
