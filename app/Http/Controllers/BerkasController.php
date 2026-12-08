<?php

namespace App\Http\Controllers;

use App\Enums\BidangLayanan;
use App\Enums\StatusBerkas;
use App\Models\Berkas;
use App\Models\Layanan;
use App\Models\RiwayatBerkas;
use App\Models\User;
use App\Support\PenomoranBerkas;
use App\Support\StatusPelacakan;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class BerkasController extends Controller
{
    public function index(Request $request)
    {
        $bidang = BidangLayanan::filter($request);
        $q = trim((string) $request->query('q', ''));
        $status = (string) $request->query('status', '');
        $layananId = $request->query('layanan_id');
        $terlambat = $request->boolean('terlambat');
        $selesai = [StatusBerkas::Selesai->value, StatusBerkas::Diserahkan->value];

        $items = Berkas::with(['klien', 'layanan', 'staf'])
            ->when($bidang !== '', fn ($s) => $s->whereHas('layanan', fn ($l) => $l->untukBidang($bidang)))
            ->when($q != '', function ($s) use ($q) {
                $s->where(function ($w) use ($q) {
                    $w->where('kode', 'like', "%$q%")
                        ->orWhere('nomor_berkas', 'like', "%$q%")
                        ->orWhereHas('klien', fn ($k) => $k->where('name', 'like', "%$q%"));
                    // UI-PELACAKAN: cari nomor tahun
                    if (preg_match('/^([0-9]{1,12})\s*\/\s*([0-9]{4})$/', $q, $m)) {
                        $w->orWhere(fn ($n) => $n->where('nomor_berkas', PenomoranBerkas::normalisasi($m[1]))->where('tahun_berkas', (int) $m[2]));
                    }
                });
            })
            ->when(StatusBerkas::tryFrom($status) != null, fn ($s) => $s->where('status', $status))
            ->when($layananId, fn ($s) => $s->where('layanan_id', $layananId))
            ->when($terlambat, function ($s) use ($selesai) {
                $s->whereNotIn('status', $selesai)
                    ->whereNotNull('target_selesai')
                    ->whereDate('target_selesai', '<', today());
            })
            ->latest('id')
            ->paginate(10)
            ->withQueryString();

        return view('berkas.index', [
            'items' => $items,
            'bidang' => $bidang,
            'q' => $q,
            'status' => $status,
            'layananId' => $layananId,
            'terlambat' => $terlambat,
            'statuses' => StatusBerkas::cases(),
            'layanans' => Layanan::orderBy('nama')->get(),
        ]);
    }

    public function create()
    {
        return view('berkas.create', [
            'kliens' => User::where('role', 'klien')->orderBy('name')->get(),
            'layanans' => Layanan::where('aktif', true)->orderBy('nama')->get(),
            'stafs' => User::whereIn('role', ['notaris', 'staf'])->orderBy('name')->get(),
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'klien_id' => ['required', Rule::exists('users', 'id')->where('role', 'klien')],
            'layanan_id' => ['required', Rule::exists('layanans', 'id')->where('aktif', true)],
            'staf_id' => ['nullable', Rule::exists('users', 'id')->whereIn('role', ['notaris', 'staf'])],
            'target_selesai' => ['nullable', 'date', 'after_or_equal:today'],
            'catatan' => ['nullable', 'string', 'max:1000'],
        ], [
            'klien_id.required' => 'Pilih klien.',
            'klien_id.exists' => 'Klien tidak valid.',
            'layanan_id.required' => 'Pilih layanan.',
            'layanan_id.exists' => 'Layanan tidak valid atau tidak aktif.',
            'staf_id.exists' => 'Penanggung jawab tidak valid.',
            'target_selesai.date' => 'Format tanggal belum benar.',
            'target_selesai.after_or_equal' => 'Target selesai tidak boleh sebelum hari ini.',
            'catatan.max' => 'Catatan maksimal 1000 karakter.',
        ]);

        $layanan = Layanan::findOrFail($data['layanan_id']);
        $target = $data['target_selesai'] ?? null;
        $pin = $this->buatPin();
        $kode = $this->buatKode();

        $berkas = DB::transaction(function () use ($data, $target, $pin, $kode, $layanan) {
            $b = Berkas::create([
                'kode' => $kode,
                'pin' => $pin,
                'klien_id' => $data['klien_id'],
                'layanan_id' => $data['layanan_id'],
                'staf_id' => $data['staf_id'] ?? null,
                'status' => StatusBerkas::Diterima,
                'target_selesai' => $target,
                'perlu_pemeriksaan_notaris' => $layanan->perlu_pemeriksaan_notaris,
            ]);

            RiwayatBerkas::create([
                'berkas_id' => $b->id,
                'user_id' => auth()->id(),
                'status' => StatusBerkas::Diterima,
                'catatan' => empty($data['catatan']) ? 'Berkas diterima oleh kantor.' : $data['catatan'],
                'tampil_ke_klien' => true,
            ]);

            return $b;
        });

        return redirect()->route('berkas.show', $berkas)
            ->with('sukses', 'Berkas '.$berkas->nomorTampil().' berhasil dicatat. Berikan nomor dan tahun ini kepada klien.');
    }

    public function show(Berkas $berkas)
    {
        $berkas->load(['klien', 'layanan', 'staf', 'dokumen.pengunggah', 'pemeriksaan.user', 'pemeriksa']);

        return view('berkas.show', [
            'berkas' => $berkas,
            'riwayat' => RiwayatBerkas::with('user')->where('berkas_id', $berkas->id)->orderByDesc('id')->get(),
            'statuses' => StatusBerkas::cases(),
            'stafs' => User::whereIn('role', ['notaris', 'staf'])->orderBy('name')->get(),
        ]);
    }

    public function updateStatus(Request $request, Berkas $berkas)
    {
        $data = $request->validate([
            'status' => ['required', Rule::enum(StatusBerkas::class)],
            'catatan' => [
                Rule::requiredIf($request->input('status') === StatusBerkas::MenungguKlien->value),
                'nullable', 'string', 'max:1000',
            ],
        ], [
            'status.required' => 'Pilih status.',
            'catatan.required' => 'Untuk status Menunggu Klien, tulis dokumen apa yang masih kurang.',
            'catatan.max' => 'Catatan maksimal 1000 karakter.',
        ]);

        $baru = StatusBerkas::from($data['status']);
        $catatan = trim((string) ($data['catatan'] ?? ''));

        if ($baru === $berkas->status && $catatan === '') {
            return back()->withInput()->withErrors(['catatan' => 'Status belum berubah. Isi catatan kalau hanya ingin menambah keterangan.']);
        }

        DB::transaction(function () use ($berkas, $baru, $catatan, $request) {
            $berkas = Berkas::lockForUpdate()->findOrFail($berkas->id);
            if ($berkas->isSelesai() && ! in_array($baru, [StatusBerkas::Selesai, StatusBerkas::Diserahkan], true)) {
                if (! $request->user()->isNotaris() || $catatan === '') {
                    throw ValidationException::withMessages(['status' => 'Pembukaan kembali pengurusan memerlukan Notaris/PPAT dan alasan pada catatan.']);
                }
                $berkas->bahanBerubah($request->user()->id, 'Pengurusan dibuka kembali: '.$catatan);
            }
            if ($berkas->perlu_pemeriksaan_notaris && in_array($baru, [StatusBerkas::Penandatanganan, StatusBerkas::Instansi, StatusBerkas::Selesai, StatusBerkas::Diserahkan], true) && ! $berkas->pemeriksaanBerlaku()) {
                throw ValidationException::withMessages(['status' => 'Versi bahan terbaru perlu disetujui Notaris/PPAT sebelum melanjutkan ke tahap ini.']);
            }
            if ($baru === StatusBerkas::Diserahkan && $berkas->status !== StatusBerkas::Diserahkan) {
                if ($berkas->status !== StatusBerkas::Selesai || $catatan === '') {
                    throw ValidationException::withMessages(['status' => 'Tandai pengurusan selesai terlebih dahulu, lalu catat penerima dan keterangan penyerahan.']);
                }
            }
            if ($berkas->status !== $baru) {
                $berkas->posisi_berkas = null;
            }
            $berkas->status = $baru;

            if ($baru === StatusBerkas::Selesai || $baru === StatusBerkas::Diserahkan) {
                $berkas->selesai_at = $berkas->selesai_at ?? now();
            } else {
                $berkas->selesai_at = null;
            }
            $berkas->save();

            RiwayatBerkas::create([
                'berkas_id' => $berkas->id,
                'user_id' => auth()->id(),
                'status' => $baru,
                'catatan' => $catatan === '' ? null : $catatan,
                'tampil_ke_klien' => $request->boolean('tampil_ke_klien'),
            ]);
        });

        return redirect()->route('berkas.show', $berkas)->with('sukses', 'Status berkas diperbarui.');
    }

    public function updateInfo(Request $request, Berkas $berkas)
    {
        $data = $request->validate([
            'staf_id' => ['nullable', Rule::exists('users', 'id')->whereIn('role', ['notaris', 'staf'])],
            'target_selesai' => ['nullable', 'date'],
            'catatan_internal' => ['nullable', 'string', 'max:2000'],
            'posisi_berkas' => ['nullable', Rule::in(array_keys(StatusPelacakan::POSISI))],
            'nomor_berkas_bpn' => ['nullable', 'string', 'max:50', 'regex:/^[A-Za-z0-9\/\-\.\s]+$/'],
        ], [
            'staf_id.exists' => 'Penanggung jawab tidak valid.',
            'target_selesai.date' => 'Format tanggal belum benar.',
            'catatan_internal.max' => 'Catatan internal maksimal 2000 karakter.',
            'posisi_berkas.in' => 'Pilih posisi pengurusan yang tersedia.',
            'nomor_berkas_bpn.max' => 'Nomor berkas BPN maksimal 50 karakter.',
            'nomor_berkas_bpn.regex' => 'Nomor berkas BPN hanya boleh berisi huruf, angka, spasi, titik, garis miring, dan strip.',
        ]);

        $catatanRiwayat = [];

        $stafBaru = $data['staf_id'] ?? null;
        if ((int) $stafBaru !== (int) $berkas->staf_id) {
            $nama = $stafBaru ? User::find($stafBaru)->name : 'belum ditentukan';
            $catatanRiwayat[] = 'Penanggung jawab diubah menjadi '.$nama.'.';
        }

        $targetBaru = $data['target_selesai'] ?? null;
        $targetLama = $berkas->target_selesai ? $berkas->target_selesai->toDateString() : null;
        if ($targetBaru !== $targetLama) {
            $teks = $targetBaru ? Carbon::parse($targetBaru)->format('d/m/Y') : 'belum ditentukan';
            $catatanRiwayat[] = 'Target selesai diubah menjadi '.$teks.'.';
        }

        DB::transaction(function () use ($berkas, $stafBaru, $targetBaru, $data, $catatanRiwayat) {
            $berkas->update([
                'staf_id' => $stafBaru,
                'target_selesai' => $targetBaru,
                'catatan_internal' => $data['catatan_internal'] ?? null,
                'posisi_berkas' => array_key_exists('posisi_berkas', $data) ? ($data['posisi_berkas'] ?: null) : $berkas->posisi_berkas,
                'nomor_berkas_bpn' => ($data['nomor_berkas_bpn'] ?? null) !== null ? trim($data['nomor_berkas_bpn']) : null,
            ]);

            foreach ($catatanRiwayat as $teks) {
                RiwayatBerkas::create([
                    'berkas_id' => $berkas->id,
                    'user_id' => auth()->id(),
                    'status' => $berkas->status,
                    'catatan' => $teks,
                    'tampil_ke_klien' => false,
                ]);
            }
        });

        return redirect()->route('berkas.show', $berkas)->with('sukses', 'Informasi berkas disimpan.');
    }

    public function hapus(Request $request, Berkas $berkas)
    {
        $request->validate([
            'konfirmasi' => ['required', 'in:'.$berkas->kode],
        ], [
            'konfirmasi.required' => 'Ketik kode berkas untuk mengonfirmasi penghapusan.',
            'konfirmasi.in' => 'Kode yang diketik tidak sama dengan kode berkas. Berkas tidak dihapus.',
        ]);

        $kode = $berkas->kode;
        $paths = $berkas->dokumen()->pluck('path')->all();

        // Riwayat dan dokumen di database ikut terhapus lewat cascade
        DB::transaction(function () use ($berkas) {
            $berkas->delete();
        });

        // File fisik dokumen dihapus dari penyimpanan privat
        foreach ($paths as $p) {
            try {
                Storage::disk('local')->delete($p);
            } catch (\Throwable $e) {
                // dilewati; berkas di database sudah terhapus
            }
        }

        return redirect()->route('berkas.index')->with('sukses', 'Berkas '.$kode.' dan '.count($paths).' dokumennya telah dihapus permanen.');
    }

    private function buatPin(): string
    {
        return str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);
    }

    private function buatKode(): string
    {
        $huruf = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';

        do {
            $acak = '';
            for ($i = 0; $i < 6; $i++) {
                $acak .= $huruf[random_int(0, strlen($huruf) - 1)];
            }
            $kode = 'NTR-'.$acak;
        } while (Berkas::where('kode', $kode)->exists());

        return $kode;
    }
}
