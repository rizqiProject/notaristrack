<?php

namespace App\Http\Controllers;

use App\Models\Berkas;
use App\Models\BookingKonsultasi;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PemeriksaanBerkasController extends Controller
{
    public function index(Request $request)
    {
        $v = $request->validate(['q' => 'nullable|string|max:120', 'pemeriksaan' => 'nullable|in:menunggu,perlu_perbaikan,disetujui,belum_diajukan', 'berkas' => 'nullable|integer|min:1']);
        $q = trim($v['q'] ?? '');
        $filter = $v['pemeriksaan'] ?? 'menunggu';
        $base = Berkas::with(['layanan', 'klien', 'staf'])->where('perlu_pemeriksaan_notaris', true);
        $items = (clone $base)->where('status_pemeriksaan', $filter)
            ->when($q !== '', fn ($query) => $query->where(fn ($w) => $w->where('nomor_berkas', 'like', '%'.$q.'%')->orWhereHas('klien', fn ($k) => $k->where('name', 'like', '%'.$q.'%'))))
            ->orderBy('diajukan_at')->orderBy('id')->paginate(12)->withQueryString();
        $stats = [
            'menunggu' => (clone $base)->where('status_pemeriksaan', 'menunggu')->count(),
            'perlu_perbaikan' => (clone $base)->where('status_pemeriksaan', 'perlu_perbaikan')->count(),
            'disetujui' => (clone $base)->where('status_pemeriksaan', 'disetujui')->whereColumn('versi_disetujui', 'versi_bahan')->count(),
        ];
        $jadwal = BookingKonsultasi::with(['user', 'layanan'])->where('status', 'dikonfirmasi')->whereDate('tanggal', '>=', now('Asia/Jakarta')->toDateString())->orderBy('tanggal')->orderBy('jam')->limit(5)->get();

        // Berkas terpilih diambil dari daftar yang sudah tersaring di halaman ini, bukan dari sembarang id.
        $selected = $items->firstWhere('id', (int) ($v['berkas'] ?? 0)) ?? $items->first();
        $selected?->loadMissing(['dokumen', 'pemeriksaan.user', 'pemeriksa']);

        return view('notaris.pemeriksaan', compact('items', 'stats', 'q', 'filter', 'jadwal', 'selected'));
    }

    public function ajukan(Request $request, Berkas $berkas)
    {
        $v = $request->validate([
            'versi_bahan' => 'required|integer|min:1',
            'ringkasan' => 'required|string|max:2000',
            'kelengkapan' => 'accepted',
        ], ['kelengkapan.accepted' => 'Periksa kelengkapan administratif sebelum mengajukan bahan.', 'ringkasan.required' => 'Tulis ringkasan dan bahan yang perlu diperiksa Notaris/PPAT.']);

        DB::transaction(function () use ($berkas, $v, $request) {
            $current = Berkas::lockForUpdate()->findOrFail($berkas->id);
            $this->pastikanVersi($current, (int) $v['versi_bahan']);
            if ($current->isSelesai()) {
                $this->tolak('Pengurusan sudah selesai. Buka kembali melalui Notaris/PPAT sebelum mengajukan pemeriksaan.');
            }
            if ($current->status_pemeriksaan === 'menunggu') {
                $this->tolak('Bahan ini sudah berada dalam antrean pemeriksaan.');
            }
            if ($current->pemeriksaanBerlaku()) {
                $this->tolak('Versi bahan ini sudah disetujui.');
            }
            if ($current->dokumen()->whereNotIn('hasil_pemeriksaan', ['diterima', 'diganti'])->exists()) {
                $this->tolak('Selesaikan pemeriksaan unggahan dokumen terlebih dahulu.');
            }
            foreach ($current->persiapan as $persiapan) {
                foreach ($persiapan->checklist ?? [] as $row) {
                    if (! in_array($row['review'] ?? 'belum', ['terverifikasi', 'tidak_relevan'], true)) {
                        $this->tolak('Selesaikan pemeriksaan daftar persiapan yang terhubung atau catat alasan dokumen tidak diperlukan.');
                    }
                }
            }
            // Setiap pengajuan memuat ringkasan baru dan memperoleh versi tersendiri.
            $current->versi_bahan++;
            $current->save();
            $current->update(['perlu_pemeriksaan_notaris' => true, 'status_pemeriksaan' => 'menunggu', 'versi_diajukan' => $current->versi_bahan, 'versi_disetujui' => null, 'diajukan_at' => now(), 'diperiksa_at' => null, 'diperiksa_oleh' => null, 'catatan_pemeriksaan' => null]);
            $current->pemeriksaan()->create(['user_id' => $request->user()->id, 'versi_bahan' => $current->versi_bahan, 'tindakan' => 'diajukan', 'catatan' => $v['ringkasan']]);
        });

        return back()->with('sukses', 'Bahan pengurusan telah diajukan untuk pemeriksaan Notaris/PPAT.');
    }

    public function putuskan(Request $request, Berkas $berkas)
    {
        abort_unless($request->user()->isNotaris(), 403);
        $v = $request->validate(['versi_bahan' => 'required|integer|min:1', 'keputusan' => 'required|in:disetujui,perbaiki', 'catatan' => 'required|string|max:2000'], ['catatan.required' => 'Catat arahan atau hasil pemeriksaan untuk staf.']);
        DB::transaction(function () use ($request, $berkas, $v) {
            $current = Berkas::lockForUpdate()->findOrFail($berkas->id);
            $this->pastikanVersi($current, (int) $v['versi_bahan']);
            if ($current->status_pemeriksaan !== 'menunggu' || $current->versi_diajukan !== $current->versi_bahan) {
                $this->tolak('Bahan tidak lagi berada dalam antrean pada versi ini. Muat ulang halaman.');
            }
            if ($current->isSelesai()) {
                $this->tolak('Pengurusan sudah ditutup.');
            }
            $disetujui = $v['keputusan'] === 'disetujui';
            $current->update(['status_pemeriksaan' => $disetujui ? 'disetujui' : 'perlu_perbaikan', 'versi_disetujui' => $disetujui ? $current->versi_bahan : null, 'diperiksa_at' => now(), 'diperiksa_oleh' => $request->user()->id, 'catatan_pemeriksaan' => $v['catatan']]);
            $current->pemeriksaan()->create(['user_id' => $request->user()->id, 'versi_bahan' => $current->versi_bahan, 'tindakan' => $v['keputusan'], 'catatan' => $v['catatan']]);
        });

        return back()->with('sukses', 'Hasil pemeriksaan tersimpan dan dapat ditindaklanjuti staf.');
    }

    private function pastikanVersi(Berkas $berkas, int $versi): void
    {
        if ($berkas->versi_bahan !== $versi) {
            $this->tolak('Bahan telah diperbarui pengguna lain. Muat ulang halaman sebelum melanjutkan.');
        }
    }

    private function tolak(string $pesan): never
    {
        throw ValidationException::withMessages(['pemeriksaan' => $pesan]);
    }
}
