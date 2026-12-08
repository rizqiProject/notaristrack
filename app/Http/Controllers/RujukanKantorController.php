<?php

namespace App\Http\Controllers;

use App\Models\PanduanLayanan;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;

class RujukanKantorController extends Controller
{
    public function index(Request $request)
    {
        $v = $request->validate(['q' => 'nullable|string|max:120', 'kategori' => 'nullable|string|max:100', 'page' => 'nullable|integer|min:1']);
        $q = trim($v['q'] ?? '');
        $kategori = $v['kategori'] ?? '';
        $guides = PanduanLayanan::where('slug', 'like', 'rujukan-ahu-%')->orderBy('judul')->get();
        $all = $guides->flatMap(function ($guide) {
            $category = $guide->body['ahu_import']['category'] ?? preg_replace('/ — Bagian \d+$/u', '', str_replace('Rujukan AHU: ', '', $guide->judul));

            return collect($guide->body['faq'] ?? [])->map(fn ($faq, $i) => [
                'category' => $category, 'question' => $faq['question'], 'answer' => $faq['answer'],
                'guide' => $guide, 'index' => $i, 'sources' => $guide->body['sources'] ?? [],
            ]);
        });
        $categories = $all->pluck('category')->unique()->sort()->values();
        $filtered = $all->filter(function ($item) use ($q, $kategori) {
            return ($kategori === '' || $item['category'] === $kategori) && ($q === '' ||
                mb_stripos($item['question'].' '.$item['answer'].' '.$item['category'], $q) !== false);
        })->values();
        $page = (int) ($v['page'] ?? 1);
        $items = new LengthAwarePaginator($filtered->forPage($page, 12)->values(), $filtered->count(), 12, $page, [
            'path' => $request->url(), 'query' => $request->query(),
        ]);

        return response()->view('kantor.rujukan', compact('items', 'categories', 'q', 'kategori'))->header('Cache-Control', 'no-store, private');
    }
}
