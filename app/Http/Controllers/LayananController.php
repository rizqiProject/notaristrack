<?php

namespace App\Http\Controllers;

use App\Enums\BidangLayanan;
use App\Models\Kategori;
use App\Models\Layanan;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class LayananController extends Controller
{
    public function index(Request $request)
    {
        $bidang = BidangLayanan::filter($request);
        $q = trim((string) $request->query('q', ''));
        $kategoriId = $request->query('kategori_id');

        $items = Layanan::with('kategori')
            ->withCount('berkas')
            ->untukBidang($bidang)
            ->when($q !== '', fn ($s) => $s->where('nama', 'like', "%$q%"))
            ->when($kategoriId, fn ($s) => $s->where('kategori_id', $kategoriId))
            ->orderBy('kategori_id')
            ->orderBy('nama')
            ->paginate(10)
            ->withQueryString();

        return view('kantor.layanan.index', [
            'items' => $items,
            'bidang' => $bidang,
            'kategoris' => Kategori::orderBy('nama')->get(),
            'q' => $q,
            'kategoriId' => $kategoriId,
        ]);
    }

    public function create()
    {
        return view('kantor.layanan.form', ['layanan' => null, 'kategoris' => Kategori::orderBy('nama')->get()]);
    }

    public function store(Request $request)
    {
        $data = $this->validasi($request);
        $data['slug'] = $this->buatSlug($data['nama']);
        $data['aktif'] = $request->boolean('aktif');

        Layanan::create($data);

        return redirect()->route('kantor.layanan.index')->with('sukses', 'Layanan berhasil ditambahkan.');
    }

    public function edit(Layanan $layanan)
    {
        return view('kantor.layanan.form', ['layanan' => $layanan, 'kategoris' => Kategori::orderBy('nama')->get()]);
    }

    public function update(Request $request, Layanan $layanan)
    {
        $data = $this->validasi($request);
        $data['aktif'] = $request->boolean('aktif');

        if ($data['nama'] !== $layanan->nama) {
            $data['slug'] = $this->buatSlug($data['nama'], $layanan->id);
        }

        $layanan->update($data);

        return redirect()->route('kantor.layanan.index')->with('sukses', 'Layanan berhasil diubah.');
    }

    public function destroy(Layanan $layanan)
    {
        if ($layanan->berkas()->exists()) {
            return back()->with('gagal', 'Layanan sudah dipakai berkas, tidak bisa dihapus. Nonaktifkan saja lewat menu Ubah.');
        }

        try {
            $layanan->delete();
        } catch (QueryException $e) {
            return back()->with('gagal', 'Layanan tidak bisa dihapus karena masih terkait data lain.');
        }

        return redirect()->route('kantor.layanan.index')->with('sukses', 'Layanan berhasil dihapus.');
    }

    private function validasi(Request $request): array
    {
        return $request->validate([
            'bidang' => ['required', Rule::enum(BidangLayanan::class)],
            'kategori_id' => ['required', 'exists:kategoris,id'],
            'nama' => ['required', 'string', 'max:150'],
            'deskripsi' => ['nullable', 'string', 'max:2000'],
            'estimasi_hari' => ['required', 'integer', 'min:1', 'max:365'],
            'perlu_pemeriksaan_notaris' => ['sometimes', 'boolean'],
        ], [
            'bidang.required' => 'Pilih bidang layanan.',
            'bidang.enum' => 'Bidang layanan tidak valid.',
            'kategori_id.required' => 'Pilih kategori.',
            'kategori_id.exists' => 'Kategori tidak ditemukan.',
            'nama.required' => 'Nama layanan wajib diisi.',
            'nama.max' => 'Nama layanan maksimal 150 karakter.',
            'estimasi_hari.required' => 'Isi estimasi lama pengerjaan (hari).',
            'estimasi_hari.integer' => 'Estimasi harus berupa angka bulat.',
            'estimasi_hari.min' => 'Estimasi minimal 1 hari.',
            'estimasi_hari.max' => 'Estimasi maksimal 365 hari.',
        ]);
    }

    private function buatSlug(string $nama, ?int $abaikanId = null): string
    {
        $dasar = Str::slug($nama);
        if ($dasar === '') {
            $dasar = 'layanan';
        }

        $slug = $dasar;
        $i = 2;
        while (Layanan::where('slug', $slug)->when($abaikanId, fn ($s) => $s->where('id', '<>', $abaikanId))->exists()) {
            $slug = $dasar.'-'.$i;
            $i++;
        }

        return $slug;
    }
}
