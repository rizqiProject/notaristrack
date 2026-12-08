<?php

namespace App\Http\Controllers;

use App\Models\Artikel;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class ArtikelController extends Controller
{
    public function index()
    {
        $items = Artikel::with('penulis')->latest('id')->paginate(10);

        return view('artikel.index', ['items' => $items]);
    }

    public function create()
    {
        return view('artikel.form', ['artikel' => new Artikel(['status' => 'draf'])]);
    }

    public function store(Request $request)
    {
        $data = $this->validasi($request);
        $status = $this->tentukanStatus($data['status']);

        Artikel::create([
            'judul' => $data['judul'],
            'slug' => $this->buatSlug($data['judul']),
            'ringkasan' => $data['ringkasan'] ?? null,
            'isi' => $data['isi'],
            'status' => $status,
            'diterbitkan_at' => $status === 'terbit' ? now() : null,
            'penulis_id' => auth()->id(),
            'dibuat_dengan_ai' => false,
        ]);

        return redirect()->route('artikel.kelola.index')->with('sukses', 'Artikel disimpan.'.$this->catatanStatus($data['status'], $status));
    }

    public function edit(Artikel $artikel)
    {
        $this->pastikanBoleh($artikel);

        return view('artikel.form', ['artikel' => $artikel]);
    }

    public function update(Request $request, Artikel $artikel)
    {
        $this->pastikanBoleh($artikel);

        $data = $this->validasi($request);
        $status = $this->tentukanStatus($data['status']);

        $terbitPada = $artikel->diterbitkan_at;
        if ($status === 'terbit' && $terbitPada === null) {
            $terbitPada = now();
        }
        if ($status === 'draf') {
            $terbitPada = null;
        }

        $artikel->update([
            'judul' => $data['judul'],
            'ringkasan' => $data['ringkasan'] ?? null,
            'isi' => $data['isi'],
            'status' => $status,
            'diterbitkan_at' => $terbitPada,
        ]);

        return redirect()->route('artikel.kelola.index')->with('sukses', 'Artikel diperbarui.'.$this->catatanStatus($data['status'], $status));
    }

    public function simpanDariAi(Request $request)
    {
        $data = $request->validate([
            'teks' => ['required', 'string', 'min:20', 'max:20000'],
        ], [
            'teks.required' => 'Tidak ada teks yang disimpan.',
            'teks.min' => 'Teks terlalu pendek untuk dijadikan artikel.',
            'teks.max' => 'Teks terlalu panjang.',
        ]);

        $baris = preg_split('/\R/u', trim($data['teks']));
        $judul = trim((string) array_shift($baris));
        $judul = trim((string) preg_replace('/^judul\s*:\s*/iu', '', $judul));
        $judul = trim($judul, "# *\t");
        $judul = mb_substr($judul, 0, 150);
        if (mb_strlen($judul) < 5) {
            $judul = 'Draf artikel dari AI';
        }

        $isi = trim(implode("\n", $baris));
        if ($isi === '') {
            $isi = trim($data['teks']);
        }

        $artikel = Artikel::create([
            'judul' => $judul,
            'slug' => $this->buatSlug($judul),
            'ringkasan' => null,
            'isi' => $isi,
            'status' => 'draf',
            'diterbitkan_at' => null,
            'penulis_id' => auth()->id(),
            'dibuat_dengan_ai' => true,
        ]);

        return redirect()->route('artikel.kelola.edit', $artikel)->with('sukses', 'Draf tersimpan. Periksa dan ubah isinya sebelum diterbitkan.');
    }

    public function destroy(Artikel $artikel)
    {
        $artikel->delete();

        return redirect()->route('artikel.kelola.index')->with('sukses', 'Artikel dihapus.');
    }

    private function validasi(Request $request): array
    {
        return $request->validate([
            'judul' => ['required', 'string', 'min:5', 'max:150'],
            'ringkasan' => ['nullable', 'string', 'max:300'],
            'isi' => ['required', 'string', 'min:20', 'max:20000'],
            'status' => ['required', 'in:draf,terbit'],
        ], [
            'judul.required' => 'Judul wajib diisi.',
            'judul.min' => 'Judul terlalu pendek.',
            'judul.max' => 'Judul maksimal 150 karakter.',
            'ringkasan.max' => 'Ringkasan maksimal 300 karakter.',
            'isi.required' => 'Isi artikel wajib diisi.',
            'isi.min' => 'Isi artikel terlalu pendek.',
            'isi.max' => 'Isi artikel terlalu panjang.',
            'status.required' => 'Pilih status artikel.',
            'status.in' => 'Status tidak valid.',
        ]);
    }

    // Hanya notaris yang boleh menerbitkan; staf selalu menyimpan sebagai draf
    private function tentukanStatus(string $diminta): string
    {
        if ($diminta === 'terbit' && auth()->user()->isNotaris()) {
            return 'terbit';
        }

        return 'draf';
    }

    private function catatanStatus(string $diminta, string $hasil): string
    {
        if ($diminta === 'terbit' && $hasil === 'draf') {
            return ' Hanya notaris yang dapat menerbitkan, jadi artikel disimpan sebagai draf.';
        }

        return '';
    }

    // Staf tidak boleh mengubah artikel yang sudah terbit
    private function pastikanBoleh(Artikel $artikel): void
    {
        if ($artikel->status === 'terbit' && auth()->user()->isNotaris() === false) {
            abort(403);
        }
    }

    private function buatSlug(string $judul): string
    {
        $dasar = Str::slug(Str::limit($judul, 80, ''));
        if ($dasar === '') {
            $dasar = 'artikel';
        }

        $slug = $dasar;
        $i = 2;
        while (Artikel::where('slug', $slug)->exists()) {
            $slug = $dasar.'-'.$i;
            $i++;
        }

        return $slug;
    }
}
