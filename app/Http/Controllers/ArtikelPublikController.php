<?php

namespace App\Http\Controllers;

use App\Models\Artikel;

class ArtikelPublikController extends Controller
{
    public function index()
    {
        $items = Artikel::terbit()->orderByDesc('diterbitkan_at')->paginate(9);

        return view('publik.artikel', ['items' => $items]);
    }

    public function show(string $slug)
    {
        $artikel = Artikel::terbit()->where('slug', $slug)->firstOrFail();

        return view('publik.artikel-show', ['artikel' => $artikel]);
    }
}
