<?php

namespace App\Http\Controllers;

use App\Models\BookingKonsultasi;
use App\Models\Layanan;
use App\Support\AgendaKonsultasi;
use App\Support\JanjiKonsultasi;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use SimpleSoftwareIO\QrCode\Facades\QrCode;

class KlienBookingController extends Controller
{
    // Pintu masuk tombol Booking (publik). Pengunjung tanpa login diblokir + diberi notifikasi.
    public function mulai(Request $request)
    {
        $v = $request->validate(['layanan_id' => ['nullable', 'integer']]);
        $pilihan = isset($v['layanan_id']) ? ['layanan_id' => (int) $v['layanan_id']] : [];
        if (auth()->guest()) {
            return redirect()->guest(route('login'))
                ->with('gagal', 'Silakan masuk atau daftar dulu untuk membuat janji konsultasi.');
        }

        if (auth()->user()->isKlien()) {
            return redirect()->route('klien.booking.create', $pilihan);
        }

        return redirect()->route('dashboard')
            ->with('gagal', 'Janji konsultasi dibuat oleh klien. Staf mengelolanya lewat menu Janji Konsultasi.');
    }

    public function index()
    {
        JanjiKonsultasi::kedaluwarsakan(auth()->id());
        $items = BookingKonsultasi::with('layanan')
            ->where('user_id', auth()->id())
            ->orderByRaw("CASE WHEN status = 'usulan_ulang' THEN 0 WHEN status = 'menunggu' THEN 1 WHEN status = 'dikonfirmasi' THEN 2 ELSE 3 END")->latest('id')
            ->paginate(10);

        return view('klien.booking.index', ['items' => $items]);
    }

    public function create(Request $request)
    {
        $layanans = Layanan::where('aktif', true)->orderBy('nama')->get(['id', 'nama', 'estimasi_hari', 'bidang']);

        return view('klien.booking.create', [
            'layanans' => $layanans,
            'dipilih' => $request->query('layanan_id'),
        ]);
    }

    public function store(Request $request)
    {
        JanjiKonsultasi::kedaluwarsakan(auth()->id());
        $hariIni = now('Asia/Jakarta')->toDateString();
        $data = $request->validate([
            'layanan_id' => ['required', Rule::exists('layanans', 'id')->where('aktif', true)],
            'tanggal' => ['required', 'date_format:Y-m-d', 'after_or_equal:'.$hariIni],
            'jam' => ['required', 'date_format:H:i'],
            'catatan' => ['nullable', 'string', 'max:300'],
        ], [
            'layanan_id.required' => 'Pilih layanan yang ingin dikonsultasikan.',
            'layanan_id.exists' => 'Layanan tidak tersedia.',
            'tanggal.required' => 'Pilih tanggal konsultasi.',
            'tanggal.date' => 'Format tanggal belum benar.',
            'tanggal.date_format' => 'Pilih tanggal dengan format yang tersedia pada formulir.',
            'tanggal.after_or_equal' => 'Tanggal tidak boleh sebelum hari ini.',
            'jam.required' => 'Pilih jam konsultasi.',
            'jam.date_format' => 'Format jam belum benar.',
            'catatan.max' => 'Catatan maksimal 300 karakter.',
        ]);

        $waktu = Carbon::createFromFormat('!Y-m-d H:i', $data['tanggal'].' '.$data['jam'], 'Asia/Jakarta');
        if ($waktu->lessThanOrEqualTo(now('Asia/Jakarta'))) {
            return back()->withInput()->withErrors(['jam' => 'Jam sudah lewat. Pilih jam yang masih akan datang.']);
        }

        AgendaKonsultasi::waktu($data['tanggal'], $data['jam']);
        $menunggu = BookingKonsultasi::where('user_id', auth()->id())->whereIn('status', ['menunggu', 'usulan_ulang'])->count();
        if ($menunggu >= 3) {
            return back()->withInput()->with('gagal', 'Anda masih punya 3 janji yang menunggu konfirmasi. Tunggu konfirmasi dari kami, atau batalkan salah satu.');
        }

        do {
            $kode = 'BKG-'.strtoupper(Str::random(6));
        } while (BookingKonsultasi::where('kode', $kode)->exists());

        BookingKonsultasi::create([
            'kode' => $kode,
            'user_id' => auth()->id(),
            'layanan_id' => $data['layanan_id'],
            'tanggal' => $data['tanggal'],
            'jam' => $data['jam'],
            'status' => 'menunggu',
            'catatan' => $data['catatan'] ?? null,
        ]);

        return redirect()->route('klien.booking.index')
            ->with('sukses', 'Permintaan konsultasi '.$kode.' telah diterima. Jadwal menunggu konfirmasi kantor.');
    }

    public function bukti(BookingKonsultasi $booking)
    {
        $this->pastikanMilik($booking);
        JanjiKonsultasi::kedaluwarsakan(auth()->id());
        $booking->refresh();

        if (in_array($booking->status, ['menunggu', 'dikonfirmasi', 'selesai'], true) === false) {
            return redirect()->route('klien.booking.index')
                ->with('gagal', 'Bukti hanya tersedia untuk janji yang masih aktif atau sudah selesai.');
        }

        $booking->load(['layanan', 'user']);

        // QR hanya berisi kode booking. Kalau pembuatan QR gagal, halaman tetap tampil tanpa gambar QR.
        try {
            $qr = QrCode::size(150)->margin(1)->generate($booking->kode);
        } catch (\Throwable $e) {
            $qr = null;
        }

        return view('klien.booking.bukti', ['booking' => $booking, 'qr' => $qr]);
    }

    public function batal(BookingKonsultasi $booking)
    {
        $this->pastikanMilik($booking);
        JanjiKonsultasi::kedaluwarsakan(auth()->id());
        $booking->refresh();

        if (in_array($booking->status, ['menunggu', 'usulan_ulang', 'dikonfirmasi'], true) === false) {
            return back()->with('gagal', 'Janji ini tidak bisa dibatalkan.');
        }

        if (! BookingKonsultasi::whereKey($booking->id)->whereIn('status', ['menunggu', 'usulan_ulang', 'dikonfirmasi'])->update(['status' => 'dibatalkan', 'updated_at' => now()])) {
            return back()->with('gagal', 'Permintaan sudah berubah. Muat ulang halaman.');
        }

        return back()->with('sukses', 'Janji '.$booking->kode.' dibatalkan.');
    }

    public function setujuiUsulan(Request $request, BookingKonsultasi $booking)
    {
        $this->pastikanMilik($booking);
        $v = $request->validate(['usulan_tanggal' => 'required|date_format:Y-m-d', 'usulan_jam' => 'required|date_format:H:i']);
        AgendaKonsultasi::konfirmasi($booking, auth()->id(), null, $booking->durasi_menit, true, $v['usulan_tanggal'], $v['usulan_jam']);

        return back()->with('sukses', 'Usulan waktu telah Anda setujui. Jadwal konsultasi dikonfirmasi.');
    }

    private function pastikanMilik(BookingKonsultasi $booking): void
    {
        abort_unless((int) $booking->user_id === (int) auth()->id(), 404);
    }
}
