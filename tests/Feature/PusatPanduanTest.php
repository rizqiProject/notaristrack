<?php

namespace Tests\Feature;

use App\Enums\StatusBerkas;
use App\Models\Berkas;
use App\Models\Layanan;
use App\Models\PanduanLayanan;
use App\Models\PersiapanLayanan;
use App\Models\User;
use Database\Seeders\PanduanLayananSeeder;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

// Database SQLite sementara disiapkan otomatis oleh Tests\TestCase.
class PusatPanduanTest extends TestCase
{
    private function account(string $role): User
    {
        $id = bin2hex(random_bytes(5));

        return User::create(['name' => 'QA '.$id, 'username' => 'qa_'.$id, 'email' => $id.'@example.test', 'password' => 'qa-test-only-2026', 'role' => $role]);
    }

    private function guide(): PanduanLayanan
    {
        return PanduanLayanan::where('slug', 'pendirian-pt')->firstOrFail();
    }

    private function prepare(User $owner, ?PanduanLayanan $guide = null): PersiapanLayanan
    {
        $guide = $guide ?? $this->guide();
        $this->actingAs($owner)->post(route('persiapan.store', $guide), ['judul' => 'Persiapan QA '.$owner->username, 'answers' => ['q1' => 'Data rahasia untuk QA'], 'ready' => ['d1' => 'siap']])->assertRedirect();

        return PersiapanLayanan::where('user_id', $owner->id)->latest('id')->firstOrFail();
    }

    private function reviewPayload(PersiapanLayanan $record): array
    {
        $payload = ['lock_version' => $record->lock_version, 'status' => 'persiapan', 'checklist' => [], 'stages' => []];
        foreach ($record->checklist as $key => $row) {
            $payload['checklist'][$key] = ['review' => 'belum', 'note' => ''];
        }
        foreach ($record->stages as $key => $row) {
            $payload['stages'][$key] = ['state' => 'belum', 'evidence' => ''];
        }

        return $payload;
    }

    private function editorPayload(PanduanLayanan $guide): array
    {
        $b = $guide->body;

        return ['judul' => $guide->judul, 'kelompok' => $guide->kelompok, 'ringkasan' => $guide->ringkasan, 'cakupan' => $guide->cakupan,
            'documents' => implode("\n", array_column(array_filter($b['documents'], fn ($d) => ! $d['conditional']), 'label')),
            'conditional' => implode("\n", array_column(array_filter($b['documents'], fn ($d) => $d['conditional']), 'label')),
            'stages' => implode("\n", array_map(fn ($s) => $s['label'].' | '.$s['actor'].' | '.$s['evidence'], $b['stages'])),
            'questions' => implode("\n", array_column($b['questions'], 'label')), 'outputs' => implode("\n", $b['outputs']),
            'notes' => implode("\n", $b['notes']), 'internal_notes' => implode("\n", $b['internal_notes']),
            'sources' => implode("\n", array_map(fn ($s) => $s['name'].' | '.$s['url'], $b['sources'])),
            'faq' => implode("\n", array_map(fn ($s) => $s['question'].' | '.$s['answer'], $b['faq'])),
            'published' => 1, 'reviewed' => 1, 'revision' => $guide->revision, 'research_date' => $b['research_date']];
    }

    public function test_all_70_guides_render_and_groups_are_separated(): void
    {
        $this->assertSame(70, PanduanLayanan::count());
        $this->get('/panduan-layanan')->assertOk()->assertSee('Apostille Dokumen Indonesia')->assertSee('Pemecahan Bidang Tanah');
        $ppat = $this->get('/panduan-layanan?kelompok=ppat')->assertOk()->assertSee('Akta Jual Beli (AJB)');
        // Menu layanan di kepala situs memuat semua layanan, jadi yang diuji daftar panduannya.
        $ppat->assertViewHas('items', fn ($items) => $items->count() === 8 && ! $items->contains('judul', 'Pendirian PT'));
        $this->get('/panduan-layanan?q=apostille')->assertViewHas('items', fn ($items) => $items->count() >= 1);
        foreach (PanduanLayanan::all() as $guide) {
            $this->get(route('panduan.show', $guide))->assertOk()->assertSee($guide->judul);
            $this->get(route('panduan.print', $guide))->assertOk()->assertSee('Data untuk konsultasi');
        }
    }

    public function test_private_routes_require_login_and_internal_notes_do_not_leak(): void
    {
        $g = $this->guide();
        $b = $g->body;
        $b['internal_notes'] = ['CATATAN-KHUSUS-RAHASIA'];
        $g->update(['body' => $b]);
        $this->get('/persiapan-layanan')->assertRedirect('/masuk');
        $this->get(route('panduan.show', $g))->assertOk()->assertDontSee('CATATAN-KHUSUS-RAHASIA');
        $this->actingAs($this->account('klien'))->get(route('panduan.show', $g))->assertDontSee('CATATAN-KHUSUS-RAHASIA');
        $this->actingAs($this->account('staf'))->get(route('panduan.show', $g))->assertSee('CATATAN-KHUSUS-RAHASIA')->assertHeader('Cache-Control', 'no-store, private');
    }

    public function test_client_cannot_see_other_preparations_or_print_them(): void
    {
        $one = $this->account('klien');
        $two = $this->account('klien');
        $r = $this->prepare($two);
        $this->actingAs($one)->get('/persiapan-layanan')->assertOk()->assertDontSee($r->judul);
        $this->get(route('persiapan.show', $r))->assertNotFound();
        $this->get(route('persiapan.print', $r))->assertNotFound();
        $this->put(route('persiapan.update', $r), ['lock_version' => 1, 'judul' => 'Tidak boleh'])->assertNotFound();
    }

    public function test_client_cannot_set_another_owner_or_link_foreign_case(): void
    {
        $one = $this->account('klien');
        $two = $this->account('klien');
        $guide = $this->guide();
        $berkas = Berkas::create(['kode' => 'QA-HUB-OTHER', 'pin' => '234567', 'klien_id' => $two->id, 'layanan_id' => Layanan::first()->id, 'status' => StatusBerkas::Diterima]);
        $this->actingAs($one)->post(route('persiapan.store', $guide), ['judul' => 'A', 'user_id' => $two->id])->assertForbidden();
        $this->post(route('persiapan.store', $guide), ['judul' => 'A', 'berkas_id' => $berkas->id])->assertNotFound();
        $this->get(route('persiapan.create', ['panduan' => $guide, 'berkas_id' => $berkas->id]))->assertNotFound();
    }

    public function test_client_readiness_is_separate_from_staff_verification_and_answers_are_encrypted(): void
    {
        $owner = $this->account('klien');
        $r = $this->prepare($owner);
        $this->assertSame('siap', $r->checklist['d1']['ready']);
        $this->assertSame('belum', $r->checklist['d1']['review']);
        $this->assertStringNotContainsString('Data rahasia', DB::table('persiapan_layanans')->where('id', $r->id)->value('answers'));
        $this->put(route('persiapan.review', $r), $this->reviewPayload($r))->assertForbidden();
        $this->put(route('persiapan.update', $r), ['judul' => $r->judul, 'lock_version' => 1, 'status' => 'selesai', 'internal_note' => 'FORGED', 'ready' => ['d1' => 'siap']])->assertRedirect();
        $this->assertSame('persiapan', $r->fresh()->status);
        $this->assertNull($r->fresh()->internal_note);
    }

    public function test_unknown_form_fields_are_rejected(): void
    {
        $this->actingAs($this->account('klien'))->post(route('persiapan.store', $this->guide()), ['judul' => 'QA', 'answers' => ['evil' => 'x']])->assertSessionHasErrors('answers');
        $this->post(route('persiapan.store', $this->guide()), ['judul' => 'QA', 'ready' => ['fake' => 'siap']])->assertSessionHasErrors('ready');
    }

    public function test_staff_can_create_for_client_and_link_only_owned_case(): void
    {
        $client = $this->account('klien');
        $other = $this->account('klien');
        $staff = $this->account('staf');
        $berkas = Berkas::create(['kode' => 'QA-HUB-OWN', 'pin' => '234567', 'klien_id' => $client->id, 'layanan_id' => Layanan::first()->id, 'status' => StatusBerkas::Diterima]);
        $this->actingAs($staff)->get(route('persiapan.create', ['panduan' => $this->guide(), 'berkas_id' => $berkas->id]))->assertOk()->assertViewHas('initialRecord', fn ($r) => $r->id === $berkas->id);
        $this->post(route('persiapan.store', $this->guide()), ['judul' => 'Untuk klien', 'user_id' => $other->id, 'berkas_id' => $berkas->id])->assertNotFound();
        $this->post(route('persiapan.store', $this->guide()), ['judul' => 'Untuk klien', 'user_id' => $client->id, 'berkas_id' => $berkas->id])->assertRedirect();
        $r = PersiapanLayanan::where('judul', 'Untuk klien')->firstOrFail();
        $this->assertSame($staff->id, $r->assigned_to);
        $this->assertSame($berkas->id, $r->berkas_id);
    }

    public function test_waiting_requires_stage_party_and_action_and_preserves_since_timestamp(): void
    {
        $r = $this->prepare($this->account('klien'));
        $staff = $this->account('staf');
        $p = $this->reviewPayload($r);
        $p['status'] = 'menunggu';
        $this->actingAs($staff)->put(route('persiapan.review', $r), $p)->assertSessionHasErrors(['active_stage', 'waiting_on', 'next_action']);
        $p += ['active_stage' => 's2', 'waiting_on' => 'klien', 'next_action' => 'Lengkapi data alamat', 'follow_up_at' => today()->toDateString(), 'assigned_to' => $staff->id];
        $this->put(route('persiapan.review', $r), $p)->assertRedirect();
        $r->refresh();
        $since = $r->waiting_since->toDateTimeString();
        $this->get('/persiapan-layanan?status=menunggu&waiting_on=klien&followup=due')->assertOk()->assertSee($r->judul);
        $p['lock_version'] = $r->lock_version;
        $this->put(route('persiapan.review', $r), $p)->assertRedirect();
        $this->assertSame($since, $r->fresh()->waiting_since->toDateTimeString());
    }

    public function test_missing_document_reason_or_stage_evidence_is_rejected(): void
    {
        $r = $this->prepare($this->account('klien'));
        $p = $this->reviewPayload($r);
        $p['checklist']['d1']['review'] = 'tidak_relevan';
        $p['stages']['s1']['state'] = 'selesai';
        $this->actingAs($this->account('staf'))->put(route('persiapan.review', $r), $p)->assertSessionHasErrors(['checklist.d1.note', 'stages.s1.evidence']);
    }

    public function test_cannot_close_unfinished_preparation_and_valid_completed_case_can_close(): void
    {
        $owner = $this->account('klien');
        $r = $this->prepare($owner);
        $p = $this->reviewPayload($r);
        $p['status'] = 'selesai';
        $this->actingAs($this->account('staf'))->put(route('persiapan.review', $r), $p)->assertSessionHasErrors('status');
        foreach ($p['checklist'] as &$doc) {
            $doc = ['review' => 'terverifikasi', 'note' => ''];
        }unset($doc);
        $this->put(route('persiapan.review', $r), $p)->assertSessionHasErrors('status');
        foreach ($p['stages'] as &$stage) {
            $stage = ['state' => 'selesai', 'evidence' => 'Bukti QA tercatat'];
        }unset($stage);
        $this->put(route('persiapan.review', $r), $p)->assertRedirect();
        $r->refresh();
        $this->assertSame('selesai', $r->status);
        $this->actingAs($owner)->put(route('persiapan.update', $r), ['judul' => $r->judul, 'lock_version' => $r->lock_version])->assertSessionHasErrors('status');
    }

    public function test_stale_version_cannot_overwrite_changes(): void
    {
        $owner = $this->account('klien');
        $r = $this->prepare($owner);
        $p = ['judul' => 'Perubahan satu', 'lock_version' => 1];
        $this->put(route('persiapan.update', $r), $p)->assertRedirect();
        $p['judul'] = 'Perubahan usang';
        $this->put(route('persiapan.update', $r), $p)->assertSessionHasErrors('lock_version');
        $this->assertSame('Perubahan satu', $r->fresh()->judul);
        $this->assertSame(2, $r->logs()->count());
    }

    public function test_ready_change_requires_reverification(): void
    {
        $owner = $this->account('klien');
        $r = $this->prepare($owner);
        $p = $this->reviewPayload($r);
        $p['checklist']['d1']['review'] = 'terverifikasi';
        $this->actingAs($this->account('staf'))->put(route('persiapan.review', $r), $p)->assertRedirect();
        $r->refresh();
        $this->actingAs($owner)->put(route('persiapan.update', $r), ['judul' => $r->judul, 'lock_version' => $r->lock_version, 'ready' => ['d1' => 'belum']])->assertRedirect();
        $this->assertSame('belum', $r->fresh()->checklist['d1']['review']);
    }

    public function test_internal_case_notes_and_audit_are_hidden_from_client_and_print(): void
    {
        $owner = $this->account('klien');
        $r = $this->prepare($owner);
        $p = $this->reviewPayload($r);
        $p['internal_note'] = 'INTERNAL-ONLY-QA';
        $this->actingAs($this->account('staf'))->put(route('persiapan.review', $r), $p)->assertRedirect();
        $this->get(route('persiapan.show', $r))->assertOk()->assertSee('INTERNAL-ONLY-QA')->assertSee('Riwayat perubahan');
        $this->actingAs($owner)->get(route('persiapan.show', $r))->assertOk()->assertDontSee('INTERNAL-ONLY-QA')->assertDontSee('Riwayat perubahan')->assertHeader('Cache-Control', 'no-store, private');
        $this->get(route('persiapan.print', $r))->assertOk()->assertDontSee('INTERNAL-ONLY-QA');
        $raw = DB::table('persiapan_layanan_logs')->where('persiapan_layanan_id', $r->id)->latest('id')->value('detail');
        $this->assertStringNotContainsString('INTERNAL-ONLY-QA', $raw);
    }

    public function test_notaris_edits_keep_existing_snapshot_and_reseeding_keeps_office_changes(): void
    {
        $r = $this->prepare($this->account('klien'));
        $guide = $this->guide();
        $payload = $this->editorPayload($guide);
        $payload['documents'] .= "\nDokumen tambahan versi kantor";
        $this->actingAs($this->account('notaris'))->put(route('panduan.kelola.update', $guide), $payload)->assertRedirect();
        $this->assertSame(2, $guide->fresh()->revision);
        $this->assertSame(1, $r->fresh()->snapshot['revision']);
        $this->assertCount(count($guide->body['documents']), $r->fresh()->checklist);
        $this->seed(PanduanLayananSeeder::class);
        $this->assertSame(2, $guide->fresh()->revision);
        $this->assertSame(70, PanduanLayanan::count());
        $this->put(route('panduan.kelola.update', $guide), $payload)->assertSessionHasErrors('revision');
    }

    public function test_staff_cannot_publish_and_drafts_are_hidden(): void
    {
        $guide = $this->guide();
        $guide->update(['published' => false]);
        $this->get(route('panduan.show', $guide))->assertNotFound();
        $this->actingAs($this->account('staf'))->get('/kelola-panduan')->assertForbidden();
        $this->get(route('panduan.show', $guide))->assertNotFound();
        $this->actingAs($this->account('notaris'))->get(route('panduan.show', $guide))->assertOk();
        $this->get('/kelola-panduan')->assertOk();
        $this->get('/kelola-panduan/buat')->assertOk();
        $this->get(route('panduan.kelola.edit', $guide))->assertOk();
    }

    public function test_notaris_can_add_guide_and_urls_and_markup_are_safe(): void
    {
        $p = $this->editorPayload($this->guide());
        $p['judul'] = 'Panduan baru QA';
        $p['sources'] = 'Tidak aman | javascript:alert(1)';
        $this->actingAs($this->account('notaris'))->post('/kelola-panduan', $p)->assertSessionHasErrors('sources');
        $p['sources'] = 'AHU | https://www.ahu.go.id';
        $p['ringkasan'] = '<script>alert("QA")</script>';
        $this->post('/kelola-panduan', $p)->assertRedirect();
        $g = PanduanLayanan::where('slug', 'panduan-baru-qa')->firstOrFail();
        $this->get(route('panduan.show', $g))->assertOk()->assertDontSee('<script>alert("QA")</script>', false)->assertSee('&lt;script&gt;', false);
    }

    public function test_user_deletion_preserves_case_for_office_without_breaking_existing_deletion(): void
    {
        $owner = $this->account('klien');
        $r = $this->prepare($owner);
        $owner->delete();
        $this->assertNull($r->fresh()->user_id);
        $this->actingAs($this->account('staf'))->get(route('persiapan.show', $r))->assertOk()->assertSee('Akun pemilik telah dihapus');
    }

    public function test_wrong_assignee_and_foreign_link_are_rejected_during_review(): void
    {
        $r = $this->prepare($this->account('klien'));
        $other = $this->account('klien');
        $p = $this->reviewPayload($r);
        $p['assigned_to'] = $other->id;
        $this->actingAs($this->account('staf'))->put(route('persiapan.review', $r), $p)->assertNotFound();
        $berkas = Berkas::create(['kode' => 'QA-HUB-LINK', 'pin' => '234567', 'klien_id' => $other->id, 'layanan_id' => Layanan::first()->id, 'status' => StatusBerkas::Diterima]);
        unset($p['assigned_to']);
        $p['berkas_id'] = $berkas->id;
        $this->put(route('persiapan.review', $r), $p)->assertNotFound();
    }
}
