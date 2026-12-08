<?php

namespace App\Http\Controllers;

use App\Enums\BidangLayanan;
use App\Models\Kategori;
use App\Models\Layanan;
use App\Models\PanduanLayanan;
use App\Support\MenuLayanan;
use Illuminate\Http\Request;

class PublikController extends Controller
{
    public function beranda()
    {
        $layanans = Layanan::with('kategori')->where('aktif', true)->orderBy('nama')->get();
        $slugs = array_column(config('pengalaman-kantor.pilihan_awal', []), 'slug');
        $panduanPilihan = PanduanLayanan::published()->whereIn('slug', $slugs)->get()
            ->sortBy(fn ($item) => array_search($item->slug, $slugs))->values();

        return view('publik.beranda', [
            'layanans' => $layanans, 'jumlah' => $layanans->count(), 'panduanPilihan' => $panduanPilihan,
            'jumlahPanduan' => PanduanLayanan::published()
                ->selectRaw('kelompok, COUNT(*) as total')->groupBy('kelompok')->pluck('total', 'kelompok'),
            'layananNotaris' => $layanans->filter(fn ($l) => in_array($l->bidang?->value, ['notaris', 'notaris_ppat'], true)),
            'layananPpat' => $layanans->filter(fn ($l) => in_array($l->bidang?->value, ['ppat', 'notaris_ppat'], true)),
            'kategoriLayanan' => MenuLayanan::kategori(),
        ]);
    }

    public function layanan(Request $request, ?string $bidang = null)
    {
        $bidang = $bidang ?? BidangLayanan::filter($request);
        $v = $request->validate(['kategori' => ['nullable', 'integer', 'min:0', 'exists:kategoris,id']]);
        $pilih = (int) ($v['kategori'] ?? 0);
        $kategoris = Kategori::whereHas('layanans', fn ($q) => $q->where('aktif', true)->untukBidang($bidang))->orderBy('nama')->get();
        $layanans = Layanan::with('kategori')->where('aktif', true)->untukBidang($bidang)
            ->when($pilih > 0, fn ($q) => $q->where('kategori_id', $pilih))->orderBy('nama')->get();
        $panduanTerkait = PanduanLayanan::published()->whereIn('layanan_id', $layanans->pluck('id'))->get()->keyBy('layanan_id');
        $totalLayanan = Layanan::where('aktif', true)->count();

        return view('publik.layanan', compact('kategoris', 'layanans', 'pilih', 'bidang', 'panduanTerkait', 'totalLayanan'));
    }

    public function detailLayanan(Layanan $layanan)
    {
        abort_unless($layanan->aktif, 404);
        $panduan = PanduanLayanan::published()->where('layanan_id', $layanan->id)->first();

        return view('publik.layanan-show', compact('layanan', 'panduan'));
    }
}
