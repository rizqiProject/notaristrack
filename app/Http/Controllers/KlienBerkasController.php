<?php

namespace App\Http\Controllers;

use App\Enums\BidangLayanan;
use App\Enums\StatusBerkas;
use App\Models\Berkas;
use App\Models\RiwayatBerkas;
use App\Services\DokumenBerkasService;
use Illuminate\Http\Request;

class KlienBerkasController extends Controller
{
    public function index(Request $request)
    {
        $v = $request->validate(['q' => 'nullable|string|max:120', 'kondisi' => 'nullable|in:aktif,menunggu,selesai']);
        $q = trim($v['q'] ?? '');
        $kondisi = $v['kondisi'] ?? '';
        $selesai = [StatusBerkas::Selesai->value, StatusBerkas::Diserahkan->value];
        $bidang = BidangLayanan::filter($request);
        $items = Berkas::with(['layanan', 'staf'])
            ->where('klien_id', auth()->id())
            ->when($bidang !== '', fn ($s) => $s->whereHas('layanan', fn ($l) => $l->untukBidang($bidang)))
            ->when($kondisi === 'aktif', fn ($s) => $s->whereNotIn('status', $selesai))
            ->when($kondisi === 'selesai', fn ($s) => $s->whereIn('status', $selesai))
            ->when($kondisi === 'menunggu', fn ($s) => $s->where('status', StatusBerkas::MenungguKlien->value))
            ->when($q !== '', fn ($s) => $s->where(function ($w) use ($q) {
                $w->where('nomor_berkas', 'like', '%'.$q.'%')->orWhere('kode', 'like', '%'.$q.'%')
                    ->orWhereHas('layanan', fn ($l) => $l->where('nama', 'like', '%'.$q.'%'));
            }))
            ->latest('id')
            ->paginate(10)->withQueryString();

        return view('klien.index', compact('items', 'bidang', 'q', 'kondisi'));
    }

    public function show(Berkas $berkas)
    {
        $this->pastikanMilik($berkas);

        $berkas->load(['layanan', 'staf', 'dokumen' => fn ($q) => $q->where('untuk_klien', true)->with('pengunggah')]);

        $riwayat = RiwayatBerkas::with('user')
            ->where('berkas_id', $berkas->id)
            ->where('tampil_ke_klien', true)
            ->orderByDesc('id')
            ->get();

        $catatanKurang = null;
        if ($berkas->status === StatusBerkas::MenungguKlien) {
            $catatanKurang = RiwayatBerkas::where('berkas_id', $berkas->id)
                ->where('status', StatusBerkas::MenungguKlien->value)
                ->where('tampil_ke_klien', true)
                ->whereNotNull('catatan')
                ->latest('id')
                ->value('catatan');
        }

        return view('klien.show', [
            'berkas' => $berkas,
            'riwayat' => $riwayat,
            'catatanKurang' => $catatanKurang,
        ]);
    }

    public function unggah(Request $request, Berkas $berkas)
    {
        $this->pastikanMilik($berkas);

        if ($berkas->isSelesai()) {
            return back()->with('gagal', 'Berkas ini sudah selesai, jadi dokumen tidak bisa ditambah lagi.');
        }

        $request->validate([
            'dokumen' => ['required', 'file', 'mimes:pdf,jpg,jpeg,png,webp,doc,docx,xls,xlsx,zip', 'max:20480'],
            'keterangan' => ['nullable', 'string', 'max:150'],
            'menggantikan_id' => ['nullable', 'integer'],
        ], [
            'dokumen.required' => 'Pilih file yang akan diunggah.',
            'dokumen.uploaded' => 'Unggahan gagal. Ukuran file mungkin terlalu besar.',
            'dokumen.mimes' => 'Format didukung: PDF, gambar (JPG, PNG, WEBP), dokumen Office (DOC, DOCX, XLS, XLSX), atau ZIP.',
            'dokumen.max' => 'Ukuran file maksimal 20 MB.',
            'keterangan.max' => 'Keterangan maksimal 150 karakter.',
        ]);

        app(DokumenBerkasService::class)->simpan($berkas, $request->file('dokumen'), auth()->id(), $request->input('keterangan'), $request->filled('menggantikan_id') ? (int) $request->input('menggantikan_id') : null, true);

        return redirect()->route('klien.berkas.show', $berkas)->with('sukses', 'Dokumen berhasil diunggah. Kami akan memeriksanya.');
    }

    private function pastikanMilik(Berkas $berkas): void
    {
        abort_unless((int) $berkas->klien_id === (int) auth()->id(), 404);
    }
}
