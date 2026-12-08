<?php

namespace App\Http\Controllers;

use App\Models\Layanan;
use App\Models\PanduanLayanan;
use App\Support\PanduanInput;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class KelolaPanduanController extends Controller
{
    public function index(Request $request)
    {
        $v = $request->validate(['q' => 'nullable|string|max:120']);
        $q = trim($v['q'] ?? '');
        $items = PanduanLayanan::with('layanan')->where('slug', 'not like', 'rujukan-ahu-%')
            ->when($q !== '', fn ($query) => $query->where(fn ($w) => $w->where('judul', 'like', '%'.$q.'%')->orWhere('ringkasan', 'like', '%'.$q.'%')))
            ->orderBy('kelompok')->orderBy('judul')->paginate(12)->withQueryString();
        $rujukanCount = PanduanLayanan::where('slug', 'like', 'rujukan-ahu-%')->count();

        return view('panduan.manage', compact('items', 'q', 'rujukanCount'));
    }

    public function create(Request $request)
    {
        $v = $request->validate(['rujukan' => 'nullable|string|max:180', 'faq' => 'nullable|integer|min:0']);
        $body = [];
        if (! empty($v['rujukan'])) {
            $source = PanduanLayanan::where('slug', $v['rujukan'])->where('slug', 'like', 'rujukan-ahu-%')->firstOrFail();
            $faq = $source->body['faq'][$v['faq'] ?? 0] ?? null;
            abort_unless($faq, 404);
            $body = ['faq' => [$faq], 'sources' => $source->body['sources'] ?? [],
                'internal_notes' => ['Bahan dari '.$source->judul.'. Periksa kembali isi dan ketentuan terkini sebelum digunakan.'],
                'research_date' => $source->body['research_date'] ?? today()->toDateString()];
        }

        return $this->form(new PanduanLayanan(['published' => false, 'revision' => 1, 'body' => $body]));
    }

    public function edit(PanduanLayanan $panduan)
    {
        if ($panduan->isRujukanAhu()) {
            return to_route('kantor.rujukan');
        }

        return $this->form($panduan);
    }

    private function form($panduan)
    {
        return view('panduan.edit', ['panduan' => $panduan, 'layanans' => Layanan::orderBy('nama')->get(['id', 'nama'])]);
    }

    private function lines($text): array
    {
        return array_values(array_filter(array_map('trim', preg_split('/\R/u', trim($text ?? ''))), fn ($s) => $s !== ''));
    }

    private function data(Request $request): array
    {
        $v = PanduanInput::validate($request, ['judul' => 'required|string|max:180', 'kelompok' => ['required', Rule::in(array_keys(PanduanLayanan::GROUPS))],
            'ringkasan' => 'required|string|max:1000', 'cakupan' => 'required|string|max:3000', 'documents' => 'required|string|max:18000',
            'conditional' => 'nullable|string|max:18000', 'stages' => 'required|string|max:18000', 'questions' => 'required|string|max:12000',
            'outputs' => 'required|string|max:12000', 'notes' => 'nullable|string|max:12000', 'internal_notes' => 'nullable|string|max:12000',
            'sources' => 'required|string|max:12000', 'faq' => 'nullable|string|max:12000', 'layanan_id' => 'nullable|integer|exists:layanans,id',
            'published' => 'nullable|boolean', 'reviewed' => 'nullable|boolean', 'revision' => 'required|integer|min:1', 'research_date' => 'required|date_format:Y-m-d']);
        $body = ['documents' => [], 'stages' => [], 'questions' => [], 'outputs' => $this->lines($v['outputs']), 'notes' => $this->lines($v['notes'] ?? ''),
            'internal_notes' => $this->lines($v['internal_notes'] ?? ''), 'sources' => [], 'faq' => [], 'research_date' => $v['research_date']];
        foreach ([false => $v['documents'], true => $v['conditional'] ?? ''] as $conditional => $text) {
            foreach ($this->lines($text) as $label) {
                $body['documents'][] = ['id' => 'd'.(count($body['documents']) + 1), 'label' => $label, 'conditional' => (bool) $conditional];
            }
        }
        foreach ($this->lines($v['stages']) as $line) {
            $p = array_map('trim', explode('|', $line));
            if (count($p) !== 3 || in_array('', $p, true)) {
                throw ValidationException::withMessages(['stages' => 'Gunakan Tahap | Pihak utama | Hasil atau bukti, satu tahap per baris.']);
            }
            $body['stages'][] = ['id' => 's'.(count($body['stages']) + 1), 'label' => $p[0], 'actor' => $p[1], 'evidence' => $p[2]];
        }
        foreach ($this->lines($v['questions']) as $label) {
            $body['questions'][] = ['id' => 'q'.(count($body['questions']) + 1), 'label' => $label];
        }
        foreach ($this->lines($v['sources']) as $line) {
            $p = array_map('trim', explode('|', $line, 2));
            if (count($p) !== 2 || ! $p[0] || ! filter_var($p[1], FILTER_VALIDATE_URL) || ! in_array(parse_url($p[1], PHP_URL_SCHEME), ['http', 'https'], true)) {
                throw ValidationException::withMessages(['sources' => 'Gunakan Nama sumber | https://alamat-sumber, satu sumber per baris.']);
            }
            $body['sources'][] = ['name' => $p[0], 'url' => $p[1]];
        }
        foreach ($this->lines($v['faq'] ?? '') as $line) {
            $p = array_map('trim', explode('|', $line, 2));
            if (count($p) !== 2 || in_array('', $p, true)) {
                throw ValidationException::withMessages(['faq' => 'Gunakan Pertanyaan | Jawaban, satu pasang per baris.']);
            }
            $body['faq'][] = ['question' => $p[0], 'answer' => $p[1]];
        }
        foreach (['documents' => 60, 'stages' => 30, 'questions' => 20, 'sources' => 20, 'faq' => 15] as $key => $limit) {
            if (count($body[$key]) > $limit) {
                throw ValidationException::withMessages([$key => 'Jumlah baris melebihi batas '.$limit.'.']);
            }
        }

        return ['judul' => $v['judul'], 'kelompok' => $v['kelompok'], 'ringkasan' => $v['ringkasan'], 'cakupan' => $v['cakupan'], 'body' => $body,
            'layanan_id' => $v['layanan_id'] ?? null, 'published' => $request->boolean('published'), 'reviewed_by' => $request->boolean('reviewed') ? $request->user()->id : null,
            'reviewed_at' => $request->boolean('reviewed') ? now() : null];
    }

    public function store(Request $request)
    {
        $data = $this->data($request);
        $slug = Str::slug($data['judul']);
        if (! $slug) {
            throw ValidationException::withMessages(['judul' => 'Gunakan judul yang memiliki huruf atau angka.']);
        }
        $suffix = 1;
        $base = $slug;
        while (PanduanLayanan::where('slug', $slug)->exists()) {
            $slug = $base.'-'.(++$suffix);
        }
        $guide = PanduanLayanan::create($data + ['slug' => $slug, 'revision' => 1]);

        return to_route('panduan.kelola.edit', $guide)->with('sukses', 'Panduan baru disimpan.');
    }

    public function update(Request $request, PanduanLayanan $panduan)
    {
        $data = $this->data($request);
        if ($panduan->isRujukanAhu()) {
            $data['published'] = false;
        }
        DB::transaction(function () use ($request, $panduan, $data) {
            $current = PanduanLayanan::whereKey($panduan->id)->lockForUpdate()->firstOrFail();
            if ((int) $request->input('revision') !== $current->revision) {
                throw ValidationException::withMessages(['revision' => 'Panduan sudah diperbarui. Muat ulang sebelum menyimpan.']);
            }
            $current->fill($data);
            $current->revision++;
            $current->save();
        });

        return back()->with('sukses', 'Panduan diperbarui. Formulir yang sudah dibuat tetap memakai versi saat dibuat.');
    }
}
