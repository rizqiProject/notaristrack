<?php

namespace App\Http\Controllers;

use App\Models\Berkas;
use App\Models\PanduanLayanan;
use App\Models\PersiapanLayanan;
use App\Models\User;
use App\Support\PanduanInput;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class PersiapanLayananController extends Controller
{
    private function staff(Request $request): bool
    {
        return $request->user()->isNotaris() || $request->user()->isStaf();
    }

    private function access(Request $request, PersiapanLayanan $persiapan): void
    {
        abort_unless($this->staff($request) || $persiapan->user_id === $request->user()->id, 404);
    }

    private function privateView($view, $data)
    {
        return response()->view($view, $data)->header('Cache-Control', 'no-store, private')->header('X-Robots-Tag', 'noindex, nofollow');
    }

    public function index(Request $request)
    {
        $v = PanduanInput::validate($request, ['status' => ['nullable', Rule::in(array_keys(PersiapanLayanan::STATUSES))], 'waiting_on' => ['nullable', Rule::in(array_keys(PersiapanLayanan::WAITING))], 'q' => 'nullable|string|max:120', 'followup' => 'nullable|in:due']);
        $staff = $this->staff($request);
        $query = PersiapanLayanan::visibleTo($request->user());
        $counts = (clone $query)->selectRaw('status, COUNT(*) as total')->groupBy('status')->pluck('total', 'status');
        $due = (clone $query)->whereDate('follow_up_at', '<=', now('Asia/Jakarta')->toDateString())->where('status', '!=', 'selesai')->count();
        $items = $query->with(['owner', 'assignee', 'panduan', 'berkas'])->when($v['status'] ?? '', fn ($q, $s) => $q->where('status', $s))
            ->when($v['waiting_on'] ?? '', fn ($q, $s) => $q->where('waiting_on', $s))
            ->when($v['followup'] ?? '', fn ($q) => $q->whereDate('follow_up_at', '<=', now('Asia/Jakarta')->toDateString())->where('status', '!=', 'selesai'))
            ->when(trim($v['q'] ?? '') !== '', fn ($q) => $q->where('judul', 'like', '%'.trim($v['q']).'%'))
            ->orderByDesc('updated_at')->paginate(15)->withQueryString();

        return $this->privateView('persiapan.index', compact('items', 'counts', 'due', 'staff'));
    }

    public function create(Request $request, PanduanLayanan $panduan)
    {
        abort_unless($panduan->published && ! $panduan->isRujukanAhu(), 404);
        $staff = $this->staff($request);
        $clients = $staff ? User::where('role', 'klien')->orderBy('name')->get(['id', 'name', 'username']) : collect();
        // Klien non-staf hanya boleh melihat berkas miliknya sendiri, bukan milik klien lain.
        $berkas = Berkas::query()->when(! $staff, fn ($q) => $q->where('klien_id', $request->user()->id))->orderByDesc('id')->get(['id', 'kode', 'klien_id']);
        $initialRecord = $request->filled('berkas_id') ? $berkas->firstWhere('id', (int) $request->input('berkas_id')) : null;
        if ($request->filled('berkas_id') && ! $initialRecord) {
            abort(404);
        }

        return $this->privateView('persiapan.create', compact('panduan', 'staff', 'clients', 'berkas', 'initialRecord'));
    }

    private function inputRules(array $body): array
    {
        $ids = array_column($body['questions'], 'id');
        $docs = array_column($body['documents'], 'id');
        $rules = ['judul' => 'required|string|max:180', 'answers' => ['nullable', 'array:'.implode(',', $ids)], 'ready' => ['nullable', 'array:'.implode(',', $docs)]];
        foreach ($ids as $id) {
            $rules['answers.'.$id] = 'nullable|string|max:2000';
        }
        foreach ($docs as $id) {
            $rules['ready.'.$id] = 'nullable|in:belum,siap';
        }

        return $rules;
    }

    public function store(Request $request, PanduanLayanan $panduan)
    {
        abort_unless($panduan->published && ! $panduan->isRujukanAhu(), 404);
        $staff = $this->staff($request);
        $v = PanduanInput::validate($request, $this->inputRules($panduan->body) + ['user_id' => 'nullable|integer', 'berkas_id' => 'nullable|integer']);
        $owner = $staff ? (isset($v['user_id']) ? User::where('role', 'klien')->findOrFail($v['user_id']) : $request->user()) : $request->user();
        if (! $staff && isset($v['user_id']) && (int) $v['user_id'] !== $owner->id) {
            abort(403);
        }
        $berkas = null;
        if (! empty($v['berkas_id'])) {
            $berkas = Berkas::where('klien_id', $owner->id)->findOrFail($v['berkas_id']);
        }
        $record = DB::transaction(function () use ($request, $panduan, $v, $owner, $berkas) {
            $check = [];
            $stages = [];
            foreach ($panduan->body['documents'] as $doc) {
                $check[$doc['id']] = ['ready' => $v['ready'][$doc['id']] ?? 'belum', 'review' => 'belum', 'note' => ''];
            }
            foreach ($panduan->body['stages'] as $stage) {
                $stages[$stage['id']] = ['state' => 'belum', 'evidence' => ''];
            }
            $record = PersiapanLayanan::create(['uuid' => (string) Str::uuid(), 'user_id' => $owner->id, 'assigned_to' => $this->staff($request) ? $request->user()->id : null, 'panduan_layanan_id' => $panduan->id, 'berkas_id' => $berkas?->id,
                'judul' => $v['judul'], 'snapshot' => ['judul' => $panduan->judul, 'kelompok' => $panduan->kelompok, 'revision' => $panduan->revision, 'body' => $panduan->body],
                'answers' => $v['answers'] ?? [], 'checklist' => $check, 'stages' => $stages]);
            $record->logs()->create(['user_id' => $request->user()->id, 'action' => 'Formulir dibuat', 'detail' => ['revision' => $panduan->revision]]);
            if ($berkas) {
                $current = Berkas::lockForUpdate()->findOrFail($berkas->id);
                if (! $current->isSelesai()) {
                    $current->bahanBerubah($request->user()->id, 'Daftar persiapan baru dihubungkan dengan pengurusan.');
                }
            }

            return $record;
        });

        return to_route('persiapan.show', $record)->with('sukses', 'Formulir persiapan tersimpan. Status siap belum berarti dokumen sudah diperiksa kantor.');
    }

    public function show(Request $request, PersiapanLayanan $persiapan)
    {
        $this->access($request, $persiapan);
        $staff = $this->staff($request);
        $persiapan->load(['owner', 'assignee', 'panduan', 'berkas']);
        $logs = $staff ? $persiapan->logs()->with('actor')->limit(30)->get() : collect();
        $records = $staff ? Berkas::where('klien_id', $persiapan->user_id)->orderByDesc('id')->get(['id', 'kode']) : collect();
        $assignees = $staff ? User::whereIn('role', ['notaris', 'staf'])->orderBy('name')->get(['id', 'name']) : collect();

        return $this->privateView('persiapan.show', compact('persiapan', 'staff', 'logs', 'records', 'assignees'));
    }

    private function mutate(Request $request, PersiapanLayanan $record, array $changes, string $action): void
    {
        DB::transaction(function () use ($request, $record, $changes, $action) {
            $current = PersiapanLayanan::whereKey($record->id)->lockForUpdate()->firstOrFail();
            if ((int) $request->input('lock_version') !== $current->lock_version) {
                throw ValidationException::withMessages(['lock_version' => 'Formulir sudah diperbarui pengguna lain. Muat ulang halaman sebelum menyimpan.']);
            }
            $before = [];
            foreach ($changes as $key => $value) {
                $before[$key] = $current->getAttribute($key);
            }
            $current->fill($changes);
            $current->lock_version++;
            $current->save();
            $bahanBerubah = false;
            foreach (['answers', 'checklist', 'berkas_id'] as $key) {
                if (array_key_exists($key, $changes) && ($before[$key] ?? null) != $changes[$key]) {
                    $bahanBerubah = true;
                }
            }
            if ($bahanBerubah) {
                foreach (array_unique(array_filter([$before['berkas_id'] ?? null, $current->berkas_id])) as $id) {
                    $berkas = Berkas::lockForUpdate()->find($id);
                    if ($berkas && ! $berkas->isSelesai()) {
                        $berkas->bahanBerubah($request->user()->id, 'Jawaban, kelengkapan, atau hubungan daftar persiapan diperbarui.');
                    }
                }
            }
            $current->logs()->create(['user_id' => $request->user()->id, 'action' => $action, 'detail' => ['before' => $before, 'after' => $changes]]);
        });
    }

    public function update(Request $request, PersiapanLayanan $persiapan)
    {
        $this->access($request, $persiapan);
        if ($persiapan->status === 'selesai') {
            throw ValidationException::withMessages(['status' => 'Pemeriksaan sudah ditutup. Minta kantor membuka kembali sebelum mengubah data persiapan.']);
        }
        $v = PanduanInput::validate($request, $this->inputRules($persiapan->snapshot['body']) + ['lock_version' => 'required|integer|min:1']);
        $check = $persiapan->checklist;
        foreach ($check as $id => &$row) {
            $ready = $v['ready'][$id] ?? 'belum';
            if ($row['ready'] !== $ready) {
                $row['ready'] = $ready;
                $row['review'] = 'belum';
                $row['note'] = '';
            }
        }
        unset($row);
        if ($persiapan->status === 'selesai' && $check !== $persiapan->checklist) {
            throw ValidationException::withMessages(['ready' => 'Pemeriksaan sudah ditutup. Minta kantor membuka kembali sebelum mengubah checklist.']);
        }
        $this->mutate($request, $persiapan, ['judul' => $v['judul'], 'answers' => $v['answers'] ?? [], 'checklist' => $check], 'Persiapan diperbarui');

        return back()->with('sukses', 'Data persiapan disimpan.');
    }

    public function review(Request $request, PersiapanLayanan $persiapan)
    {
        $body = $persiapan->snapshot['body'];
        $docs = array_column($body['documents'], 'id');
        $stageIds = array_column($body['stages'], 'id');
        $rules = ['lock_version' => 'required|integer|min:1', 'status' => ['required', Rule::in(array_keys(PersiapanLayanan::STATUSES))],
            'active_stage' => ['nullable', 'required_if:status,diproses,menunggu', Rule::in($stageIds)], 'waiting_on' => ['nullable', 'required_if:status,menunggu', Rule::in(array_keys(PersiapanLayanan::WAITING))],
            'next_action' => 'nullable|required_if:status,menunggu|string|max:2000', 'follow_up_at' => 'nullable|date_format:Y-m-d',
            'internal_note' => 'nullable|string|max:5000', 'berkas_id' => 'nullable|integer', 'assigned_to' => 'nullable|integer',
            'checklist' => ['required', 'array:'.implode(',', $docs)], 'stages' => ['required', 'array:'.implode(',', $stageIds)]];
        foreach ($docs as $id) {
            $rules['checklist.'.$id] = ['required', 'array:review,note'];
            $rules['checklist.'.$id.'.review'] = ['required', Rule::in(array_keys(PersiapanLayanan::REVIEWS))];
            $rules['checklist.'.$id.'.note'] = 'nullable|string|max:1000|required_if:checklist.'.$id.'.review,tidak_relevan,perbaiki';
        }
        foreach ($stageIds as $id) {
            $rules['stages.'.$id] = ['required', 'array:state,evidence'];
            $rules['stages.'.$id.'.state'] = ['required', Rule::in(array_keys(PersiapanLayanan::STAGES))];
            $rules['stages.'.$id.'.evidence'] = 'nullable|string|max:1000|required_if:stages.'.$id.'.state,selesai,tidak_relevan';
        }
        $v = PanduanInput::validate($request, $rules);
        if (! empty($v['assigned_to'])) {
            User::whereIn('role', ['notaris', 'staf'])->findOrFail($v['assigned_to']);
        }
        if (! empty($v['berkas_id'])) {
            Berkas::where('klien_id', $persiapan->user_id)->findOrFail($v['berkas_id']);
        }
        if ($v['status'] === 'selesai') {
            foreach ($v['checklist'] as $row) {
                if (! in_array($row['review'], ['terverifikasi', 'tidak_relevan'], true)) {
                    throw ValidationException::withMessages(['status' => 'Selesaikan pemeriksaan semua dokumen atau catat alasan dokumen tidak diperlukan.']);
                }
            }
            foreach ($v['stages'] as $row) {
                if (! in_array($row['state'], ['selesai', 'tidak_relevan'], true)) {
                    throw ValidationException::withMessages(['status' => 'Selesaikan tahapan dan catat hasilnya, atau jelaskan tahapan di luar penugasan.']);
                }
            }
        }
        $check = $persiapan->checklist;
        foreach ($v['checklist'] as $id => $row) {
            $check[$id] = ['ready' => $check[$id]['ready'], 'review' => $row['review'], 'note' => $row['note'] ?? ''];
        }
        $changes = ['checklist' => $check, 'stages' => $v['stages'], 'status' => $v['status'], 'active_stage' => $v['active_stage'] ?? null, 'assigned_to' => $v['assigned_to'] ?? null,
            'waiting_on' => $v['status'] === 'menunggu' ? $v['waiting_on'] : null, 'next_action' => $v['next_action'] ?? null,
            'waiting_since' => $v['status'] === 'menunggu' ? ($persiapan->waiting_on === ($v['waiting_on'] ?? null) && $persiapan->waiting_since ? $persiapan->waiting_since : now()) : null,
            'follow_up_at' => $v['status'] === 'selesai' ? null : ($v['follow_up_at'] ?? null), 'internal_note' => $v['internal_note'] ?? null, 'berkas_id' => $v['berkas_id'] ?? null];
        $this->mutate($request, $persiapan, $changes, 'Pemeriksaan dan tahapan diperbarui');

        return back()->with('sukses', 'Pemeriksaan disimpan. Status berkas utama dapat diperbarui melalui halaman berkas setelah hasil diperiksa.');
    }

    public function print(Request $request, PersiapanLayanan $persiapan)
    {
        $this->access($request, $persiapan);

        return $this->privateView('persiapan.print', compact('persiapan'));
    }
}
