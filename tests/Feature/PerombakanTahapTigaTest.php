<?php

namespace Tests\Feature;

use App\Enums\StatusBerkas;
use App\Models\Berkas;
use App\Models\Layanan;
use App\Models\PanduanLayanan;
use App\Models\PersiapanLayanan;
use App\Models\User;
use Illuminate\Support\Str;
use Tests\TestCase;

class PerombakanTahapTigaTest extends TestCase
{
    private function account(string $role): User
    {
        $id = Str::lower(Str::random(12));

        return User::create(['name' => 'Uji '.$id, 'username' => $id, 'email' => $id.'@example.test', 'password' => 'uji-ui-saja-2026', 'role' => $role]);
    }

    private function reference(int $count = 2, bool $published = false): PanduanLayanan
    {
        $faq = [];
        for ($i = 0; $i < $count; $i++) {
            $faq[] = ['question' => 'Pertanyaan uji '.$i, 'answer' => 'Jawaban uji '.$i.($i === 1 ? ' KATA-DALAM-JAWABAN' : '')];
        }

        return PanduanLayanan::create(['slug' => 'rujukan-ahu-contoh-'.Str::lower(Str::random(8)), 'judul' => 'Rujukan AHU: Contoh — Bagian 1', 'kelompok' => 'notaris', 'ringkasan' => 'Bahan rujukan uji', 'cakupan' => 'Rujukan', 'body' => ['faq' => $faq, 'ahu_import' => ['category' => 'Contoh AHU'], 'sources' => [['name' => 'FAQ AHU', 'url' => 'https://portal.ahu.go.id/page/faq']]], 'revision' => 1, 'published' => $published]);
    }

    public function test_reference_library_is_only_available_to_office_roles(): void
    {
        $g = $this->reference();
        $this->get(route('kantor.rujukan'))->assertRedirect(route('login'));
        $this->actingAs($this->account('klien'))->get(route('kantor.rujukan'))->assertForbidden();
        $this->actingAs($this->account('staf'))->get(route('kantor.rujukan'))->assertOk()->assertSee('Pertanyaan uji 0')->assertDontSee('Gunakan sebagai bahan panduan')->assertHeader('Cache-Control', 'no-store, private');
        $this->actingAs($this->account('notaris'))->get(route('kantor.rujukan'))->assertOk()->assertSee('Gunakan sebagai bahan panduan');
    }

    public function test_reference_search_includes_answers_and_paginates_without_mutating_sources(): void
    {
        $g = $this->reference(19);
        $before = $g->fresh()->getRawOriginal();
        $this->actingAs($this->account('staf'))->get(route('kantor.rujukan'))->assertOk()->assertViewHas('items', fn ($p) => $p->total() === 19 && $p->count() === 12);
        $this->get(route('kantor.rujukan', ['page' => 2, 'kategori' => 'Contoh AHU']))->assertOk()->assertViewHas('items', fn ($p) => $p->total() === 19 && $p->count() === 7);
        $this->get(route('kantor.rujukan', ['q' => 'KATA-DALAM-JAWABAN']))->assertOk()->assertViewHas('items', fn ($p) => $p->total() === 1 && $p->first()['index'] === 1);
        $this->get(route('kantor.rujukan', ['kategori' => 'Kategori tidak ada']))->assertOk()->assertViewHas('items', fn ($p) => $p->total() === 0);
        $this->assertSame($before, $g->fresh()->getRawOriginal());
    }

    public function test_raw_import_is_not_public_even_if_previously_marked_published(): void
    {
        $g = $this->reference(2, true);
        $this->get(route('panduan.index', ['q' => 'Bahan rujukan uji']))->assertOk()->assertViewHas('items', fn ($items) => $items->isEmpty());
        $this->get(route('panduan.show', $g))->assertNotFound();
        $this->get(route('panduan.print', $g))->assertNotFound();
        $this->actingAs($this->account('klien'))->get(route('persiapan.create', $g))->assertNotFound();
        $this->post(route('persiapan.store', $g), ['judul' => 'Tidak boleh'])->assertNotFound();
        $this->assertSame(0, PersiapanLayanan::count());
        $this->assertTrue($g->fresh()->published); // Membaca data tidak pernah mengubah baris hasil impor di database.
    }

    public function test_owner_can_use_one_answer_as_material_without_publishing_or_creating_on_get(): void
    {
        $g = $this->reference();
        $before = PanduanLayanan::count();
        $this->actingAs($this->account('notaris'))->get(route('panduan.kelola.create', ['rujukan' => $g->slug, 'faq' => 1]))->assertOk()
            ->assertViewHas('panduan', fn ($p) => ! $p->exists && ! $p->published && count($p->body['faq']) === 1 && $p->body['faq'][0]['question'] === 'Pertanyaan uji 1' && empty($p->body['documents']));
        $this->assertSame($before, PanduanLayanan::count());
        $this->get(route('panduan.kelola.create', ['rujukan' => $g->slug, 'faq' => 99]))->assertNotFound();
        $this->get(route('panduan.kelola.edit', $g))->assertRedirect(route('kantor.rujukan'));
    }

    public function test_regular_guide_management_is_separate_from_imported_material(): void
    {
        $g = $this->reference();
        $this->actingAs($this->account('notaris'))->get(route('panduan.kelola.index'))->assertOk()->assertViewHas('rujukanCount', 1)->assertViewHas('items', fn ($p) => $p->count() === 12 && $p->total() === 70 && ! $p->contains('id', $g->id));
        $this->get(route('panduan.kelola.index', ['q' => 'Pendirian PT']))->assertOk()->assertViewHas('items', fn ($p) => $p->total() >= 1);
    }

    public function test_initial_catalog_limits_choices_and_filtered_search_remains_complete(): void
    {
        $r = $this->get(route('panduan.index'))->assertOk();
        $this->assertSame(4, substr_count($r->getContent(), 'class="record"'));
        $this->get(route('panduan.index', ['kelompok' => 'ppat']))->assertOk()->assertViewHas('items', fn ($items) => $items->count() === 8);
        $this->get(route('panduan.index', ['q' => 'balik nama']))->assertOk()->assertViewHas('items', fn ($items) => $items->isNotEmpty());
    }

    public function test_essential_requirements_are_visible_and_supporting_detail_uses_disclosures(): void
    {
        $g = PanduanLayanan::where('slug', 'pendirian-pt')->firstOrFail();
        $r = $this->get(route('panduan.show', $g))->assertOk();
        $dom = new \DOMDocument;
        @$dom->loadHTML('<?xml encoding="UTF-8">'.$r->getContent());
        $x = new \DOMXPath($dom);
        $this->assertSame(0, $x->query('//*[@id="persyaratan"]/ancestor::details')->length);
        $this->assertSame('details', $x->query('//*[@id="alur"]')->item(0)->tagName);
        $this->assertSame('details', $x->query('//*[@id="sumber"]')->item(0)->tagName);
    }

    public function test_next_action_is_specific_to_client_staff_and_notaris(): void
    {
        $client = $this->account('klien');
        $staff = $this->account('staf');
        $owner = $this->account('notaris');
        $b = Berkas::create(['kode' => 'UX-'.Str::random(8), 'pin' => '123456', 'klien_id' => $client->id, 'layanan_id' => Layanan::firstOrFail()->id, 'status' => StatusBerkas::Verifikasi, 'perlu_pemeriksaan_notaris' => true, 'status_pemeriksaan' => 'menunggu']);
        $this->actingAs($owner)->get(route('berkas.show', $b))->assertOk()->assertSee('tinjau bahan, lalu catat hasil')->assertDontSee('Kantor akan menghubungi Anda');
        $this->actingAs($staff)->get(route('berkas.show', $b))->assertOk()->assertSee('Bahan menunggu keputusan Notaris/PPAT');
        $this->actingAs($client)->get(route('klien.berkas.show', $b))->assertOk()->assertSee('Pantau pembaruan dari kantor di bagian Riwayat')->assertDontSee('Masuk ke portal')->assertDontSee('Bahan menunggu keputusan Notaris/PPAT');
    }
}
