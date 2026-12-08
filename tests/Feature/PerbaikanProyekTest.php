<?php

namespace Tests\Feature;

use App\Enums\StatusBerkas;
use App\Models\Berkas;
use App\Models\DokumenBerkas;
use App\Models\Layanan;
use App\Models\PanduanLayanan;
use App\Models\User;
use App\Services\AiService;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Mockery\MockInterface;
use Tests\TestCase;

class PerbaikanProyekTest extends TestCase
{
    private function akun(string $role = 'klien'): User
    {
        $key = Str::lower(Str::random(12));

        return User::create([
            'name' => 'Pengguna uji '.$key,
            'username' => 'uji_'.$key,
            'email' => $key.'@example.test',
            'password' => 'khusus-pengujian-aplikasi',
            'role' => $role,
        ]);
    }

    private function berkas(User $owner, StatusBerkas $status): Berkas
    {
        return Berkas::create([
            'kode' => 'QA-'.Str::upper(Str::random(8)),
            'pin' => '123456',
            'klien_id' => $owner->id,
            'layanan_id' => Layanan::firstOrFail()->id,
            'status' => $status,
        ]);
    }

    public function test_service_cards_link_to_their_published_document_guide(): void
    {
        $guide = PanduanLayanan::where('slug', 'pendirian-pt')->firstOrFail();
        $this->assertNotNull($guide->layanan_id);

        $this->get('/layanan')->assertOk()
            ->assertSee('href="'.route('panduan.show', $guide).'"', false)
            ->assertSee('Syarat Dokumen');
    }

    public function test_draft_document_guides_are_not_linked_from_service_cards(): void
    {
        $guide = PanduanLayanan::where('slug', 'pendirian-pt')->firstOrFail();
        $guide->update(['published' => false]);

        $this->get('/layanan')->assertOk()
            ->assertDontSee('href="'.route('panduan.show', $guide).'"', false);
    }

    public function test_public_catalogue_does_not_publish_unconfirmed_example_durations(): void
    {
        Layanan::where('slug', 'pendirian-pt')->update(['estimasi_hari' => 123]);

        $this->get('/layanan')->assertOk()->assertDontSee('Estimasi ~123');
    }

    public function test_public_pages_load_local_styles_fonts_and_svg_icons(): void
    {
        foreach (['/', '/layanan', '/panduan-layanan', '/tentang', '/masuk'] as $url) {
            $this->get($url)->assertOk()
                ->assertSee('css/ui.css')
                ->assertDontSee('cdn.tailwindcss.com', false)
                ->assertDontSee('fonts.googleapis.com', false);
        }
    }

    public function test_search_finds_a_guide_beyond_the_six_card_group_preview(): void
    {
        $guide = PanduanLayanan::published()->where('kelompok', 'notaris')
            ->orderBy('judul')->skip(6)->firstOrFail();

        $this->get('/panduan-layanan?q='.rawurlencode($guide->judul))->assertOk()
            ->assertSee($guide->judul)
            ->assertSee('href="'.route('panduan.show', $guide).'"', false);
    }

    public function test_client_explanation_uses_stage_without_invented_percentage(): void
    {
        $owner = $this->akun();
        $record = $this->berkas($owner, StatusBerkas::Diproses);
        $this->mock(AiService::class, function (MockInterface $mock) {
            $mock->shouldReceive('tanya')->once()->withArgs(function ($system, $facts) {
                return str_contains($facts, 'Tahap saat ini: Sedang diproses')
                    && ! str_contains($facts, 'persen')
                    && ! str_contains($facts, '%');
            })->andReturn(null);
        });

        $this->actingAs($owner)->post(route('klien.berkas.ringkasan', $record))
            ->assertOk()->assertSee('Sedang diproses')
            ->assertDontSee('progres 50 persen');
    }

    public function test_fresh_example_ppat_services_are_classified_correctly(): void
    {
        $this->assertSame('ppat', Layanan::where('slug', 'akta-jual-beli-ajb')->firstOrFail()->bidang->value);
        $this->assertSame('notaris_ppat', Layanan::where('slug', 'skmht')->firstOrFail()->bidang->value);
        $this->get('/layanan/ppat')->assertOk()->assertSee('Akta Jual Beli (AJB)');
    }

    public function test_staff_cannot_draft_a_completed_notice_for_an_active_case(): void
    {
        $record = $this->berkas($this->akun(), StatusBerkas::Diproses);

        $this->actingAs($this->akun('staf'))->post(route('asisten.staf.wa'), [
            'berkas_id' => $record->id,
            'jenis' => 'selesai',
        ])->assertSessionHasErrors('jenis');
    }

    public function test_staff_cannot_draft_a_missing_document_notice_for_a_different_stage(): void
    {
        $record = $this->berkas($this->akun(), StatusBerkas::Diproses);

        $this->actingAs($this->akun('staf'))->post(route('asisten.staf.wa'), [
            'berkas_id' => $record->id,
            'jenis' => 'kelengkapan',
        ])->assertSessionHasErrors('jenis');
    }

    public function test_completed_cases_are_available_for_a_matching_notice(): void
    {
        $record = $this->berkas($this->akun(), StatusBerkas::Selesai);

        $this->actingAs($this->akun('staf'))->get(route('asisten.staf.index'))
            ->assertOk()->assertViewHas('berkasList', fn ($rows) => $rows->contains('id', $record->id));
        $this->post(route('asisten.staf.wa'), ['berkas_id' => $record->id, 'jenis' => 'selesai'])
            ->assertOk()->assertSee('telah selesai diproses.');
    }

    public function test_handed_over_case_is_not_described_as_waiting_for_pickup(): void
    {
        $record = $this->berkas($this->akun(), StatusBerkas::Diserahkan);

        $this->actingAs($this->akun('staf'))->post(route('asisten.staf.wa'), [
            'berkas_id' => $record->id,
            'jenis' => 'selesai',
        ])->assertOk()->assertSee('dokumennya telah diserahkan.')
            ->assertDontSee('Silakan menghubungi kantor untuk pengambilan');
    }

    public function test_new_registration_returns_to_the_requested_booking_service(): void
    {
        $service = Layanan::where('aktif', true)->firstOrFail();
        $intended = route('booking.mulai', ['layanan_id' => $service->id]);

        $this->withSession(['url.intended' => $intended])->post('/daftar', [
            'name' => 'Klien Baru',
            'username' => 'klien_baru_uji',
            'email' => 'klien-baru@example.test',
            'password' => 'kata-sandi-khusus-uji',
            'password_confirmation' => 'kata-sandi-khusus-uji',
        ])->assertRedirect($intended);

        $this->assertAuthenticated();
        $this->get($intended)->assertRedirect(route('klien.booking.create', ['layanan_id' => $service->id]));
    }

    public function test_all_services_count_is_preserved_when_a_field_is_filtered(): void
    {
        $total = Layanan::where('aktif', true)->count();

        $this->get('/layanan/ppat')->assertOk()->assertSee('Semua Layanan ('.$total.')');
    }

    public function test_private_document_upload_download_and_removal_preserve_access_rules(): void
    {
        Storage::fake('local');
        $owner = $this->akun();
        $record = $this->berkas($owner, StatusBerkas::Diproses);

        $this->actingAs($owner)->post(route('klien.berkas.unggah', $record), [
            'dokumen' => UploadedFile::fake()->create('kelengkapan.pdf', 4, 'application/pdf'),
        ])->assertRedirect(route('klien.berkas.show', $record));

        $document = DokumenBerkas::where('berkas_id', $record->id)->firstOrFail();
        Storage::disk('local')->assertExists($document->path);
        $this->get(route('dokumen.unduh', $document))->assertDownload('kelengkapan.pdf');
        $this->actingAs($this->akun())->get(route('dokumen.unduh', $document))->assertForbidden();
        $this->actingAs($this->akun('staf'))->get(route('dokumen.unduh', $document))->assertDownload('kelengkapan.pdf');
        $this->delete(route('dokumen.hapus', $document))->assertRedirect(route('berkas.show', $record));
        Storage::disk('local')->assertMissing($document->path);
        $this->assertDatabaseMissing('dokumen_berkas', ['id' => $document->id]);
    }

    public function test_office_can_export_a_real_pdf_report_after_framework_upgrade(): void
    {
        $this->berkas($this->akun(), StatusBerkas::Diproses);

        $response = $this->actingAs($this->akun('staf'))->get(route('laporan.pdf'))
            ->assertOk()->assertHeader('Content-Type', 'application/pdf');
        $this->assertStringStartsWith('%PDF-', $response->getContent());
    }

    public function test_office_can_export_an_excel_report_after_framework_upgrade(): void
    {
        $this->berkas($this->akun(), StatusBerkas::Diproses);

        $this->actingAs($this->akun('staf'))->get(route('laporan.excel'))
            ->assertOk()->assertDownload('laporan-berkas-'.now()->year.'.xlsx');
    }
}
