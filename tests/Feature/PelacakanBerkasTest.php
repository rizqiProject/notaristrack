<?php

namespace Tests\Feature;

use App\Enums\StatusBerkas;
use App\Models\Berkas;
use App\Models\DokumenBerkas;
use App\Models\Layanan;
use App\Models\PanduanLayanan;
use App\Models\RiwayatBerkas;
use App\Models\User;
use App\Support\PenomoranBerkas;
use Database\Seeders\PanduanBahasaSeeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

// Database SQLite sementara disiapkan otomatis oleh Tests\TestCase.
class PelacakanBerkasTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Cache::flush();
    }

    private function account(string $role = 'klien'): User
    {
        $id = bin2hex(random_bytes(5));

        return User::create(['name' => 'IDENTITAS-RAHASIA-'.$id, 'username' => 'uji_'.$id, 'email' => $id.'@example.test', 'password' => 'hanya-database-uji-2026', 'role' => $role]);
    }

    private function record(?User $owner = null, StatusBerkas $status = StatusBerkas::Diterima): Berkas
    {
        return Berkas::create(['kode' => 'NTR-'.strtoupper(bin2hex(random_bytes(4))), 'pin' => '654321', 'klien_id' => ($owner ?? $this->account())->id, 'layanan_id' => Layanan::firstOrFail()->id, 'status' => $status, 'catatan_internal' => 'CATATAN-INTERNAL-RAHASIA']);
    }

    private function track(Berkas $record, array $changes = [])
    {
        return $this->from('/cek-status')->post('/cek-status', array_replace(['nomor' => $record->nomor_berkas, 'tahun' => (string) $record->tahun_berkas], $changes));
    }

    private function event(Berkas $record, StatusBerkas $status, bool $visible = true): void
    {
        RiwayatBerkas::create(['berkas_id' => $record->id, 'user_id' => $record->klien_id, 'status' => $status, 'catatan' => 'CATATAN-RIWAYAT-RAHASIA', 'tampil_ke_klien' => $visible]);
    }

    public function test_tracking_uses_number_and_year_without_pin(): void
    {
        $record = $this->record();
        $this->get('/cek-status')->assertOk()->assertSee('name="nomor"', false)->assertSee('name="tahun"', false)->assertDontSee('name="pin"', false);
        $this->track($record)->assertOk()->assertSee($record->nomor_berkas)->assertSee((string) $record->tahun_berkas)->assertSee('Berkas diterima');
        $this->track($record, ['nomor' => (string) (int) $record->nomor_berkas])->assertOk();
        $this->track($record, ['nomor' => strtolower($record->kode)])->assertOk();
        $this->track($record, ['tahun' => (string) ($record->tahun_berkas - 1)])->assertRedirect('/cek-status')->assertSessionHasErrors('nomor');
    }

    public function test_missing_or_invalid_year_is_rejected_and_old_pin_cannot_replace_it(): void
    {
        $record = $this->record();
        $this->track($record, ['tahun' => ''])->assertSessionHasErrors('tahun');
        $this->track($record, ['tahun' => '20xx'])->assertSessionHasErrors('tahun');
        $this->track($record, ['tahun' => (string) (now('Asia/Jakarta')->year + 1)])->assertSessionHasErrors('tahun');
        $this->post('/cek-status', ['kode' => $record->kode, 'pin' => '654321'])->assertSessionHasErrors(['nomor', 'tahun']);
        $this->track($record, ['nomor' => "' OR 1=1 --"])->assertSessionHasErrors('nomor');
    }

    public function test_public_result_never_contains_identity_documents_or_notes(): void
    {
        $owner = $this->account();
        $record = $this->record($owner);
        $this->event($record, StatusBerkas::Diterima);
        $record->update(['nomor_berkas_bpn' => 'BPN-PRIVAT-987654']);
        DokumenBerkas::create(['berkas_id' => $record->id, 'diunggah_oleh' => $owner->id, 'nama_asli' => 'KTP-RAHASIA.pdf', 'path' => 'private/rahasia.pdf', 'mime' => 'application/pdf', 'ukuran' => 120, 'keterangan' => 'NIK-RAHASIA']);
        $this->track($record)->assertOk()->assertHeader('Cache-Control', 'no-store, private')->assertHeader('X-Robots-Tag', 'noindex, nofollow')
            ->assertDontSee($owner->name)->assertDontSee($owner->email)->assertDontSee('CATATAN-INTERNAL-RAHASIA')->assertDontSee('CATATAN-RIWAYAT-RAHASIA')->assertDontSee('KTP-RAHASIA')->assertDontSee('BPN-PRIVAT');
        $this->track($record)->assertViewHas('pelacakan', fn ($result) => ! array_key_exists('klien', $result) && ! array_key_exists('dokumen', $result));
    }

    public function test_history_preserves_returns_to_waiting_and_does_not_invent_future_progress(): void
    {
        $record = $this->record(null, StatusBerkas::MenungguKlien);
        $this->event($record, StatusBerkas::Diterima);
        $this->event($record, StatusBerkas::Verifikasi);
        $this->event($record, StatusBerkas::Verifikasi);
        $this->event($record, StatusBerkas::Diproses);
        $this->event($record, StatusBerkas::MenungguKlien);
        $this->event($record, StatusBerkas::Instansi, false);
        $this->track($record)->assertOk()->assertViewHas('pelacakan', function ($result) {
            return array_column($result['riwayat'], 'kode') === [StatusBerkas::MenungguKlien->value, StatusBerkas::Diproses->value, StatusBerkas::Verifikasi->value, StatusBerkas::Diterima->value];
        })->assertDontSee('role="progressbar"', false)->assertDontSee('Dokumen diserahkan');
    }

    public function test_office_can_set_position_and_status_change_clears_stale_position(): void
    {
        $record = $this->record();
        $staff = $this->account('staf');
        $this->actingAs($staff)->put(route('berkas.info', $record), ['posisi_berkas' => 'kantor_pertanahan'])->assertRedirect();
        $this->assertSame('kantor_pertanahan', $record->fresh()->posisi_berkas);
        $this->track($record)->assertViewHas('pelacakan', fn ($r) => str_contains($r['posisi'], 'Kantor Pertanahan'));
        $this->put(route('berkas.info', $record), ['posisi_berkas' => '<script>'])->assertSessionHasErrors('posisi_berkas');
        $this->put(route('berkas.status', $record), ['status' => StatusBerkas::MenungguKlien->value, 'catatan' => 'Lengkapi dokumen', 'tampil_ke_klien' => 1])->assertRedirect();
        $this->assertNull($record->fresh()->posisi_berkas);
        $this->track($record)->assertViewHas('pelacakan', fn ($r) => str_contains(strtolower($r['posisi']), 'klien'));
    }

    public function test_numbering_is_unique_per_year_and_uses_jakarta_year_boundary(): void
    {
        $one = PenomoranBerkas::berikut(Carbon::parse('2030-12-31 16:59:59', 'UTC'));
        $two = PenomoranBerkas::berikut(Carbon::parse('2030-12-31 17:00:00', 'UTC'));
        $three = PenomoranBerkas::berikut(Carbon::parse('2031-01-01 00:00:00', 'Asia/Jakarta'));
        $this->assertSame(2030, $one['tahun']);
        $this->assertSame(2031, $two['tahun']);
        $this->assertSame('00001', $one['nomor']);
        $this->assertSame('00001', $two['nomor']);
        $this->assertSame('00002', $three['nomor']);
        $first = $this->record();
        $next = $this->record();
        $this->assertSame((int) $first->nomor_berkas + 1, (int) $next->nomor_berkas);
    }

    public function test_backfill_preserves_legacy_code_and_is_idempotent(): void
    {
        $record = $this->record();
        $code = $record->kode;
        DB::table('berkas')->where('id', $record->id)->update(['nomor_berkas' => null, 'tahun_berkas' => null]);
        $this->assertSame(1, PenomoranBerkas::lengkapi());
        $record->refresh();
        $pair = $record->nomorTampil();
        $this->assertSame($code, $record->kode);
        $this->assertNotNull($record->nomor_berkas);
        $this->assertSame(0, PenomoranBerkas::lengkapi());
        $this->assertSame($pair, $record->fresh()->nomorTampil());
        $this->track($record, ['nomor' => $code])->assertOk();
    }

    public function test_new_case_flash_contains_number_year_and_reset_pin_route_is_removed(): void
    {
        $owner = $this->account();
        $this->actingAs($this->account('staf'))->post(route('berkas.store'), ['klien_id' => $owner->id, 'layanan_id' => Layanan::where('aktif', true)->firstOrFail()->id])->assertRedirect();
        $record = Berkas::where('klien_id', $owner->id)->firstOrFail();
        $this->assertStringContainsString($record->nomorTampil(), session('sukses'));
        $this->assertNull(session('pin_baru'));
        $this->assertFalse(Route::has('berkas.resetpin'));
        $this->get(route('berkas.show', $record))->assertOk()->assertSee($record->nomorTampil())->assertDontSee('Reset PIN');
    }

    public function test_private_case_ownership_and_client_views_are_preserved(): void
    {
        $owner = $this->account();
        $other = $this->account();
        $record = $this->record($owner);
        $this->actingAs($owner)->get(route('klien.berkas.show', $record))->assertOk()->assertSee($record->nomorTampil())->assertDontSee('role="progressbar"', false);
        $this->get(route('klien.berkas.index'))->assertOk()->assertSee($record->nomorTampil());
        $this->actingAs($other)->get(route('klien.berkas.show', $record))->assertNotFound();
        $this->get(route('klien.berkas.index'))->assertDontSee($record->kode);
    }

    public function test_public_attempts_are_rate_limited(): void
    {
        $record = $this->record();
        for ($i = 0; $i < 10; $i++) {
            $this->track($record, ['tahun' => (string) ($record->tahun_berkas - 1)])->assertRedirect();
        }
        $this->track($record)->assertStatus(429);
    }

    public function test_public_pages_and_role_portals_render_with_the_new_layout(): void
    {
        foreach (['/', '/tentang', '/layanan', '/layanan?bidang=notaris', '/layanan?bidang=ppat', '/faq', '/artikel', '/masuk', '/daftar', '/lupa-password', '/panduan-layanan'] as $url) {
            $this->get($url)->assertOk();
        }
        foreach (['notaris', 'staf', 'klien'] as $role) {
            $this->actingAs($this->account($role))->get('/dashboard')->assertOk();
            $this->get('/profil')->assertOk();
            $this->get('/ganti-password')->assertOk();
            if ($role === 'klien') {
                $this->get('/berkas-saya')->assertOk();
                $this->get('/booking-saya/buat')->assertOk();
            } else {
                $this->get('/berkas')->assertOk();
                $this->get('/berkas/buat')->assertOk();
                $this->get('/kelola-booking')->assertOk();
                $this->get('/laporan')->assertOk();
            }
        }
    }

    public function test_service_consultation_preserves_choice(): void
    {
        $service = Layanan::where('aktif', true)->firstOrFail();
        $owner = $this->account();
        $this->actingAs($owner)->get(route('booking.mulai', ['layanan_id' => $service->id]))->assertRedirect(route('klien.booking.create', ['layanan_id' => $service->id]));
        $this->get(route('klien.booking.create', ['layanan_id' => $service->id]))->assertOk()->assertSee('value="'.$service->id.'"', false);
    }

    public function test_copy_update_only_changes_untouched_guides_and_keeps_office_edits(): void
    {
        $original = collect(json_decode(file_get_contents(database_path('data/panduan-layanan-asli-v1.json')), true))->keyBy('slug');
        $untouched = PanduanLayanan::where('slug', 'pendirian-pt')->firstOrFail();
        $edited = PanduanLayanan::where('slug', 'apostille-dokumen-indonesia')->firstOrFail();
        $reviewed = PanduanLayanan::where('slug', 'pemecahan-bidang-tanah')->firstOrFail();
        foreach ([$untouched, $edited, $reviewed] as $guide) {
            $before = $original->get($guide->slug);
            $guide->update(array_intersect_key($before, array_flip(['judul', 'kelompok', 'ringkasan', 'cakupan', 'body'])) + ['reviewed_at' => null, 'revision' => 1]);
        }
        $edited->update(['ringkasan' => 'Bahasa yang sudah disesuaikan kantor.']);
        $reviewed->update(['reviewed_at' => now()]);
        $old = $untouched->ringkasan;
        $this->seed(PanduanBahasaSeeder::class);
        $this->assertNotSame($old, $untouched->fresh()->ringkasan);
        $this->assertSame(2, $untouched->fresh()->revision);
        $this->assertSame('Bahasa yang sudah disesuaikan kantor.', $edited->fresh()->ringkasan);
        $this->assertSame(1, $reviewed->fresh()->revision);
        $this->seed(PanduanBahasaSeeder::class);
        $this->assertSame(2, $untouched->fresh()->revision);
    }
}
