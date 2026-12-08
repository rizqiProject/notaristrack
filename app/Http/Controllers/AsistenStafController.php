<?php

namespace App\Http\Controllers;

use App\Enums\StatusBerkas;
use App\Models\Berkas;
use App\Models\BookingKonsultasi;
use App\Models\RiwayatBerkas;
use App\Services\AiService;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class AsistenStafController extends Controller
{
    public function index()
    {
        return $this->tampil(null, []);
    }

    public function ringkasanPagi(AiService $ai)
    {
        $selesai = [StatusBerkas::Selesai->value, StatusBerkas::Diserahkan->value];

        $berjalan = Berkas::whereNotIn('status', $selesai)->count();
        $menunggu = Berkas::where('status', StatusBerkas::MenungguKlien->value)->count();
        $booking = BookingKonsultasi::where('status', 'menunggu')->count();

        $terlambatQ = Berkas::whereNotIn('status', $selesai)
            ->whereNotNull('target_selesai')
            ->whereDate('target_selesai', '<', today());
        $terlambat = (clone $terlambatQ)->count();

        $jatuhTempo = Berkas::whereNotIn('status', $selesai)
            ->whereNotNull('target_selesai')
            ->whereDate('target_selesai', '>=', today())
            ->whereDate('target_selesai', '<=', today()->addDays(3))
            ->count();

        $daftar = (clone $terlambatQ)->with('layanan')->orderBy('target_selesai')->take(5)->get();
        $baris = [];
        foreach ($daftar as $b) {
            $hari = (int) $b->target_selesai->copy()->startOfDay()->diffInDays(today(), true);
            $baris[] = '- '.$b->kode.' ('.($b->layanan->nama ?? 'layanan').') terlambat '.$hari.' hari';
        }

        $fakta = [
            'Tanggal: '.now()->format('d/m/Y'),
            'Berkas masih berjalan: '.$berjalan,
            'Berkas terlambat: '.$terlambat,
            'Berkas jatuh tempo 3 hari ke depan: '.$jatuhTempo,
            'Berkas menunggu kelengkapan klien: '.$menunggu,
            'Booking konsultasi menunggu konfirmasi: '.$booking,
        ];
        if (count($baris) > 0) {
            $fakta[] = 'Berkas terlambat paling lama:';
            $fakta = array_merge($fakta, $baris);
        }

        $sistem = 'Kamu asisten internal sebuah kantor notaris. Tulis ringkasan pagi untuk staf dalam bahasa Indonesia, maksimal 120 kata, tanpa format markdown, nada ramah dan langsung ke inti. '
            .'Sebutkan prioritas hari ini berdasarkan data. Jangan mengarang angka.';

        $h = $ai->kirim($sistem, implode("\n", $fakta));

        if ($h['ok']) {
            $teks = $h['teks'];
        } else {
            $teks = 'Ringkasan pagi '.now()->format('d/m/Y')."\n"
                .'Berkas berjalan: '.$berjalan."\n"
                .'Terlambat: '.$terlambat."\n"
                .'Jatuh tempo 3 hari ke depan: '.$jatuhTempo."\n"
                .'Menunggu kelengkapan klien: '.$menunggu."\n"
                .'Booking menunggu konfirmasi: '.$booking;
            if (count($baris) > 0) {
                $teks .= "\n\nTerlambat paling lama:\n".implode("\n", $baris);
            }
        }

        return $this->tampil(['jenis' => 'pagi', 'teks' => $teks, 'ai' => $h['ok'], 'galat' => $h['galat']], []);
    }

    public function pesanWa(Request $request, AiService $ai)
    {
        $data = $request->validate([
            'berkas_id' => ['required', 'integer', 'exists:berkas,id'],
            'jenis' => ['required', Rule::in(['kelengkapan', 'progres', 'selesai'])],
        ], [
            'berkas_id.required' => 'Pilih berkas.',
            'berkas_id.exists' => 'Berkas tidak ditemukan.',
            'jenis.required' => 'Pilih jenis pesan.',
            'jenis.in' => 'Jenis pesan tidak valid.',
        ]);

        $berkas = Berkas::with(['layanan', 'klien'])->findOrFail($data['berkas_id']);
        if ($data['jenis'] === 'selesai' && ! $berkas->isSelesai()) {
            throw ValidationException::withMessages(['jenis' => 'Berkas belum selesai. Pilih kabar perkembangan sesuai tahap saat ini.']);
        }
        if ($data['jenis'] === 'kelengkapan' && $berkas->status !== StatusBerkas::MenungguKlien) {
            throw ValidationException::withMessages(['jenis' => 'Pengingat kelengkapan hanya tersedia untuk berkas yang sedang menunggu kelengkapan klien.']);
        }
        $layanan = $berkas->layanan->nama ?? 'layanan';
        $label = $berkas->status->label();

        $namaJenis = [
            'kelengkapan' => 'pengingat agar klien melengkapi dokumen',
            'progres' => 'kabar perkembangan berkas',
            'selesai' => $berkas->status === StatusBerkas::Diserahkan
                ? 'konfirmasi bahwa dokumen telah diserahkan'
                : 'pemberitahuan berkas sudah selesai dan bisa diambil',
        ];

        // Hanya data anonim: tanpa nama klien, tanpa kontak, tanpa catatan berkas
        $fakta = [
            'Kode berkas: '.$berkas->kode,
            'Layanan: '.$layanan,
            'Tahap saat ini: '.$label,
            'Jenis pesan: '.$namaJenis[$data['jenis']],
        ];

        if ($data['jenis'] === 'kelengkapan') {
            $sejak = RiwayatBerkas::where('berkas_id', $berkas->id)
                ->where('status', StatusBerkas::MenungguKlien->value)
                ->max('created_at');
            if ($sejak !== null) {
                $fakta[] = 'Sudah menunggu kelengkapan selama '.(int) Carbon::parse($sejak)->diffInDays(now(), true).' hari';
            }
        }

        $sistem = 'Kamu membantu staf sebuah kantor notaris menulis pesan WhatsApp singkat dan sopan kepada klien dalam bahasa Indonesia. '
            .'Awali dengan "Yth. Bapak/Ibu" tanpa menyebut nama. Maksimal 70 kata, tanpa format markdown. Sebut kode berkas dan layanan. '
            .'Jangan memberi nasihat hukum dan jangan menjanjikan tanggal. Akhiri dengan ucapan terima kasih dari Kantor Notaris.';

        $h = $ai->kirim($sistem, implode("\n", $fakta));

        if ($h['ok']) {
            $teks = $h['teks'];
        } else {
            $awal = 'Yth. Bapak/Ibu, kami dari Kantor Notaris menginformasikan bahwa berkas '.$berkas->kode.' ('.$layanan.') ';
            if ($data['jenis'] === 'kelengkapan') {
                $teks = $awal.'masih menunggu kelengkapan dokumen dari Anda. Mohon melengkapi dokumen yang diminta agar proses dapat dilanjutkan. Terima kasih.';
            } elseif ($data['jenis'] === 'selesai') {
                $teks = $berkas->status === StatusBerkas::Diserahkan
                    ? $awal.'telah selesai dan dokumennya telah diserahkan. Terima kasih.'
                    : $awal.'telah selesai diproses. Silakan menghubungi kantor untuk pengambilan atau penyerahan. Terima kasih.';
            } else {
                $teks = $awal.'saat ini berada pada tahap "'.$label.'". Kami akan mengabari bila ada perkembangan berikutnya. Terima kasih.';
            }
        }

        // Nomor hanya dipakai di sini untuk tautan wa.me, tidak dikirim ke AI
        $digit = preg_replace('/\D+/', '', (string) ($berkas->klien->no_telp ?? ''));
        if ($digit !== '' && substr($digit, 0, 1) === '0') {
            $digit = '62'.substr($digit, 1);
        } elseif ($digit !== '' && substr($digit, 0, 1) === '8') {
            $digit = '62'.$digit;
        }

        return $this->tampil([
            'jenis' => 'wa',
            'teks' => $teks,
            'ai' => $h['ok'],
            'galat' => $h['galat'],
            'nomor' => $digit,
        ], ['berkas_id' => $berkas->id, 'jenis' => $data['jenis']]);
    }

    public function artikel(Request $request, AiService $ai)
    {
        $data = $request->validate([
            'topik' => ['required', 'string', 'min:5', 'max:150'],
        ], [
            'topik.required' => 'Tulis topik artikel.',
            'topik.min' => 'Topik terlalu pendek.',
            'topik.max' => 'Topik maksimal 150 karakter.',
        ]);

        $topik = $ai->bersihkan($data['topik']);

        $sistem = 'Kamu penulis konten edukasi untuk sebuah kantor notaris. Tulis artikel edukasi umum dalam bahasa Indonesia sederhana, 250 sampai 350 kata, tanpa format markdown, '
            .'dengan judul di baris pertama, lalu pendahuluan, beberapa paragraf isi, dan penutup. Bersifat edukasi umum: jangan mempromosikan kantor, jangan membandingkan dengan kantor lain, '
            .'jangan menyebut tarif, dan jangan memberi nasihat hukum. Akhiri dengan catatan bahwa informasi bersifat umum dan perlu dikonfirmasi ke notaris.';

        $h = $ai->kirim($sistem, 'Topik artikel: '.$topik);

        if ($h['ok']) {
            $teks = $h['teks'];
        } else {
            $teks = 'Judul: '.$topik."\n\n"
                ."Pendahuluan: jelaskan secara singkat apa itu topik ini dan mengapa penting.\n\n"
                ."Isi 1: pengertian dan dasar umumnya.\n"
                ."Isi 2: dokumen yang umumnya diperlukan.\n"
                ."Isi 3: tahapan prosesnya secara garis besar.\n"
                ."Isi 4: kesalahan umum yang perlu dihindari.\n\n"
                .'Penutup: informasi bersifat umum, konfirmasikan kebutuhan Anda ke notaris.';
        }

        return $this->tampil(['jenis' => 'artikel', 'teks' => $teks, 'ai' => $h['ok'], 'galat' => $h['galat']], ['topik' => $data['topik']]);
    }

    private function tampil($hasil, array $input)
    {
        $berkasList = Berkas::with(['layanan', 'klien'])
            ->latest('id')
            ->take(100)
            ->get();

        return view('asisten.staf', ['hasil' => $hasil, 'input' => $input, 'berkasList' => $berkasList]);
    }
}
