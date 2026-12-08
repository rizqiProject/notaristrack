<?php

namespace App\Http\Controllers;

use App\Models\Berkas;
use App\Models\DokumenBerkas;
use App\Services\DokumenBerkasService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class DokumenBerkasController extends Controller
{
    public function store(Request $request, Berkas $berkas)
    {
        $request->validate([
            'dokumen' => ['required', 'file', 'mimes:pdf,jpg,jpeg,png,webp,doc,docx,xls,xlsx,zip', 'max:20480'],
            'keterangan' => ['nullable', 'string', 'max:150'],
            'menggantikan_id' => ['nullable', 'integer'],
            'untuk_klien' => ['sometimes', 'boolean'],
        ], [
            'dokumen.required' => 'Pilih file yang akan diunggah.',
            'dokumen.uploaded' => 'Unggahan gagal. Ukuran file mungkin terlalu besar.',
            'dokumen.mimes' => 'Format didukung: PDF, gambar (JPG, PNG, WEBP), dokumen Office (DOC, DOCX, XLS, XLSX), atau ZIP.',
            'dokumen.max' => 'Ukuran file maksimal 20 MB.',
            'keterangan.max' => 'Keterangan maksimal 150 karakter.',
        ]);

        app(DokumenBerkasService::class)->simpan($berkas, $request->file('dokumen'), auth()->id(), $request->input('keterangan'), $request->filled('menggantikan_id') ? (int) $request->input('menggantikan_id') : null, $request->boolean('untuk_klien'));

        return redirect()->route('berkas.show', $berkas)->with('sukses', 'Dokumen berhasil diunggah.');
    }

    public function unduh(DokumenBerkas $dokumen)
    {
        $user = auth()->user();
        $boleh = $user->isKantor() || ((int) $dokumen->berkas->klien_id === (int) $user->id && $dokumen->untuk_klien);

        abort_unless($boleh, 403, 'Anda tidak punya akses ke dokumen ini.');
        abort_unless(Storage::disk('local')->exists($dokumen->path), 404, 'File tidak ditemukan.');

        return Storage::disk('local')->download($dokumen->path, $dokumen->nama_asli);
    }

    public function destroy(DokumenBerkas $dokumen)
    {
        $berkas = $dokumen->berkas;

        app(DokumenBerkasService::class)->hapus($dokumen, auth()->id());

        return redirect()->route('berkas.show', $berkas)->with('sukses', 'Dokumen dihapus.');
    }

    public function periksa(Request $request, DokumenBerkas $dokumen)
    {
        $v = $request->validate(['hasil' => 'required|in:diterima,perbaiki', 'catatan' => 'nullable|required_if:hasil,perbaiki|string|max:500', 'untuk_klien' => 'sometimes|boolean'], ['catatan.required_if' => 'Jelaskan bagian dokumen yang perlu diperbaiki.']);
        app(DokumenBerkasService::class)->periksa($dokumen, $request->user()->id, $v['hasil'], $v['catatan'] ?? null, $request->has('untuk_klien') ? $request->boolean('untuk_klien') : null);

        return back()->with('sukses', 'Hasil pemeriksaan dokumen tersimpan.');
    }
}
