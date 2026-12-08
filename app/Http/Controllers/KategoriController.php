<?php

namespace App\Http\Controllers;

use App\Models\Kategori;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class KategoriController extends Controller
{
    public function index()
    {
        $items = Kategori::withCount('layanans')->orderBy('nama')->paginate(10);

        return view('kantor.kategori.index', ['items' => $items]);
    }

    public function create()
    {
        return view('kantor.kategori.form', ['kategori' => null]);
    }

    public function store(Request $request)
    {
        Kategori::create($this->validasi($request));

        return redirect()->route('kantor.kategori.index')->with('sukses', 'Kategori berhasil ditambahkan.');
    }

    public function edit(Kategori $kategori)
    {
        return view('kantor.kategori.form', ['kategori' => $kategori]);
    }

    public function update(Request $request, Kategori $kategori)
    {
        $kategori->update($this->validasi($request, $kategori));

        return redirect()->route('kantor.kategori.index')->with('sukses', 'Kategori berhasil diubah.');
    }

    public function destroy(Kategori $kategori)
    {
        if ($kategori->layanans()->exists()) {
            return back()->with('gagal', 'Kategori masih memiliki layanan. Pindahkan atau hapus layanannya dulu.');
        }

        try {
            $kategori->delete();
        } catch (QueryException $e) {
            return back()->with('gagal', 'Kategori tidak bisa dihapus karena masih terkait data lain.');
        }

        return redirect()->route('kantor.kategori.index')->with('sukses', 'Kategori berhasil dihapus.');
    }

    private function validasi(Request $request, ?Kategori $kategori = null): array
    {
        return $request->validate([
            'nama' => ['required', 'string', 'max:100', Rule::unique('kategoris', 'nama')->ignore($kategori?->id)],
        ], [
            'nama.required' => 'Nama kategori wajib diisi.',
            'nama.max' => 'Nama kategori maksimal 100 karakter.',
            'nama.unique' => 'Nama kategori sudah ada.',
        ]);
    }
}
