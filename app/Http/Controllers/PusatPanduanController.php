<?php

namespace App\Http\Controllers;

use App\Models\PanduanLayanan;
use App\Support\PanduanInput;
use App\Support\PencarianPanduan;
use Illuminate\Http\Request;

class PusatPanduanController extends Controller
{
    public function index(Request $request)
    {
        $v = PanduanInput::validate($request, [
            'q' => 'nullable|string|max:120',
            'kelompok' => 'nullable|in:'.implode(',', array_keys(PanduanLayanan::GROUPS)),
            'ketersediaan' => 'nullable|in:aktif,informasi',
        ]);
        $q = trim($v['q'] ?? '');
        $group = $v['kelompok'] ?? '';
        $availability = $v['ketersediaan'] ?? '';
        $query = PanduanLayanan::published()->with('layanan')->when($group, fn ($query) => $query->where('kelompok', $group));
        if ($q !== '') {
            $terms = PencarianPanduan::istilah($q);
            $query->where(function ($sub) use ($terms) {
                foreach ($terms as $term) {
                    $sub->orWhere('judul', 'like', '%'.$term.'%')->orWhere('ringkasan', 'like', '%'.$term.'%');
                }
            });
        }
        if ($availability === 'aktif') {
            $query->whereHas('layanan', fn ($l) => $l->where('aktif', true));
        }
        if ($availability === 'informasi') {
            $query->whereDoesntHave('layanan', fn ($l) => $l->where('aktif', true));
        }
        $items = $query->orderBy('kelompok')->orderBy('judul')->get();
        $counts = PanduanLayanan::published()->selectRaw('kelompok, COUNT(*) as total')->groupBy('kelompok')->pluck('total', 'kelompok');

        return view('panduan.index', compact('items', 'counts', 'q', 'group', 'availability'));
    }

    private function check(PanduanLayanan $panduan): void
    {
        abort_unless(! $panduan->isRujukanAhu() && ($panduan->published || auth()->user()?->isNotaris()), 404);
    }

    public function show(PanduanLayanan $panduan)
    {
        $this->check($panduan);
        $panduan->load('layanan');
        $related = PanduanLayanan::published()->where('kelompok', $panduan->kelompok)->whereKeyNot($panduan->id)->orderBy('judul')->limit(3)->get();

        return response()->view('panduan.show', compact('panduan', 'related'))->header('Cache-Control', 'no-store, private');
    }

    public function print(PanduanLayanan $panduan)
    {
        $this->check($panduan);

        return response()->view('panduan.print', compact('panduan'))->header('Cache-Control', 'no-store, private');
    }
}
