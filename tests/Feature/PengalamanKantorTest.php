<?php

namespace Tests\Feature;

use App\Enums\StatusBerkas;
use App\Models\Berkas;
use App\Models\BookingKonsultasi;
use App\Models\Layanan;
use App\Models\PanduanLayanan;
use App\Models\PersiapanLayanan;
use App\Models\User;
use App\Support\JanjiKonsultasi;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;
use Tests\TestCase;

// Database SQLite sementara disiapkan otomatis oleh Tests\TestCase.
class PengalamanKantorTest extends TestCase
{
    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function akun(string $role = 'klien'): User
    {
        $key = bin2hex(random_bytes(6));

        return User::create(['name' => 'Pengguna uji '.$key, 'username' => 'ui_'.$key, 'email' => $key.'@example.test', 'password' => 'sandi-khusus-database-uji', 'role' => $role]);
    }

    private function janji(User $user, string $status = 'menunggu', int $umur = 0): BookingKonsultasi
    {
        $item = BookingKonsultasi::create(['kode' => 'QA-'.Str::upper(Str::random(8)), 'user_id' => $user->id, 'layanan_id' => Layanan::where('aktif', true)->firstOrFail()->id, 'tanggal' => today()->addDays(3), 'jam' => '10:00', 'status' => $status]);
        $item->created_at = now()->subHours($umur);
        $item->save();

        return $item;
    }

    private function berkas(User $owner, StatusBerkas $status): Berkas
    {
        return Berkas::create(['kode' => 'QA-'.Str::upper(Str::random(8)), 'pin' => '123456', 'klien_id' => $owner->id, 'layanan_id' => Layanan::firstOrFail()->id, 'status' => $status]);
    }

    private function persiapan(User $owner, bool $siap = true): PersiapanLayanan
    {
        $guide = PanduanLayanan::where('slug', 'pendirian-pt')->firstOrFail();
        $body = $guide->body;
        $body['documents'] = [['id' => 'wajib', 'label' => 'Dokumen awal', 'conditional' => false], ['id' => 'tambahan', 'label' => 'Dokumen kondisi khusus', 'conditional' => true]];

        return PersiapanLayanan::create(['uuid' => (string) Str::uuid(), 'user_id' => $owner->id, 'panduan_layanan_id' => $guide->id, 'judul' => 'Persiapan '.$owner->username, 'snapshot' => ['judul' => $guide->judul, 'kelompok' => $guide->kelompok, 'revision' => $guide->revision, 'body' => $body], 'answers' => [],
            'checklist' => ['wajib' => ['ready' => $siap ? 'siap' : 'belum', 'review' => 'belum', 'note' => ''], 'tambahan' => ['ready' => 'belum', 'review' => 'belum', 'note' => '']], 'stages' => [], 'status' => 'persiapan']);
    }

    public function test_expired_requests_are_retained_and_confirmed_requests_are_not_expired(): void
    {
        Carbon::setTestNow('2026-10-10 12:00:00');
        $user = $this->akun();
        $other = $this->akun();
        $old = $this->janji($user, 'menunggu', 25);
        $fresh = $this->janji($user, 'menunggu', 23);
        $confirmed = $this->janji($user, 'dikonfirmasi', 30);
        $else = $this->janji($other, 'menunggu', 25);
        $old->update(['tanggal' => today()->subDay()]);
        $else->update(['tanggal' => today()->subDay()]);
        $this->assertSame(1, JanjiKonsultasi::kedaluwarsakan($user->id));
        $this->assertSame('kedaluwarsa', $old->fresh()->status);
        $this->assertSame('menunggu', $fresh->fresh()->status);
        $this->assertSame('dikonfirmasi', $confirmed->fresh()->status);
        $this->assertSame('menunggu', $else->fresh()->status);
        $this->assertDatabaseHas('booking_konsultasis', ['id' => $old->id, 'kode' => $old->kode]);
        $this->assertSame(0, JanjiKonsultasi::kedaluwarsakan($user->id));
    }

    public function test_expiration_boundary_is_requested_time_and_scheduler_keeps_history(): void
    {
        Carbon::setTestNow('2026-10-10 12:00:00');
        $user = $this->akun();
        $item = $this->janji($user, 'menunggu', 24);
        $item->update(['tanggal' => today(), 'jam' => '12:00']);
        $this->artisan('booking:hapus-kadaluarsa')->assertSuccessful();
        $this->assertDatabaseHas('booking_konsultasis', ['id' => $item->id, 'status' => 'kedaluwarsa']);
    }

    public function test_office_cannot_confirm_an_expired_request(): void
    {
        $item = $this->janji($this->akun(), 'menunggu', 25);
        $item->update(['tanggal' => today()->subDay()]);
        $this->actingAs($this->akun('staf'))->put(route('booking.status', $item), ['status' => 'dikonfirmasi'])->assertRedirect()->assertSessionHas('gagal');
        $this->assertSame('kedaluwarsa', $item->fresh()->status);
    }

    public function test_expired_request_cannot_be_printed_or_cancelled_as_active(): void
    {
        $user = $this->akun();
        $item = $this->janji($user, 'menunggu', 25);
        $item->update(['tanggal' => today()->subDay()]);
        $this->actingAs($user)->get(route('klien.booking.bukti', $item))->assertRedirect(route('klien.booking.index'));
        $this->put(route('klien.booking.batal', $item))->assertRedirect()->assertSessionHas('gagal');
        $this->assertSame('kedaluwarsa', $item->fresh()->status);
    }

    public function test_expired_requests_release_pending_request_limit(): void
    {
        $user = $this->akun();
        foreach (range(1, 3) as $i) {
            $this->janji($user, 'menunggu', 25)->update(['tanggal' => today()->subDay()]);
        }
        // Geser ke hari kerja: layanan konsultasi hanya Senin–Jumat
        $tanggal = today()->addDays(4);
        while ($tanggal->isWeekend()) {
            $tanggal->addDay();
        }
        $this->actingAs($user)->post(route('klien.booking.store'), ['layanan_id' => Layanan::where('aktif', true)->firstOrFail()->id, 'tanggal' => $tanggal->toDateString(), 'jam' => '10:00'])->assertRedirect(route('klien.booking.index'))->assertSessionHas('sukses');
        $this->assertSame(1, BookingKonsultasi::where('user_id', $user->id)->where('status', 'menunggu')->count());
        $this->assertSame(3, BookingKonsultasi::where('user_id', $user->id)->where('status', 'kedaluwarsa')->count());
    }

    public function test_booking_time_is_checked_in_wib_when_server_uses_utc(): void
    {
        config(['app.timezone' => 'UTC']);
        Carbon::setTestNow(Carbon::parse('2026-10-11 18:30:00', 'UTC'));
        $user = $this->akun();
        $service = Layanan::where('aktif', true)->firstOrFail()->id;
        $this->actingAs($user)->post(route('klien.booking.store'), ['layanan_id' => $service, 'tanggal' => '2026-10-12', 'jam' => '01:00'])->assertSessionHasErrors('jam');
        $this->post(route('klien.booking.store'), ['layanan_id' => $service, 'tanggal' => '2026-10-12', 'jam' => '09:00'])->assertRedirect(route('klien.booking.index'))->assertSessionHas('sukses');
    }

    public function test_booking_rejects_a_date_that_has_passed_in_wib(): void
    {
        config(['app.timezone' => 'UTC']);
        Carbon::setTestNow(Carbon::parse('2026-10-10 18:30:00', 'UTC'));
        $this->actingAs($this->akun())->post(route('klien.booking.store'), ['layanan_id' => Layanan::where('aktif', true)->firstOrFail()->id, 'tanggal' => '2026-10-10', 'jam' => '22:00'])->assertSessionHasErrors('tanggal');
    }

    public function test_client_dashboard_actions_use_owner_and_actual_missing_documents(): void
    {
        $user = $this->akun();
        $other = $this->akun();
        $ready = $this->persiapan($user);
        $needed = $this->persiapan($user, false);
        $foreign = $this->persiapan($other, false);
        $wait = $this->berkas($user, StatusBerkas::MenungguKlien);
        $this->berkas($other, StatusBerkas::MenungguKlien);
        $this->janji($user);
        $this->actingAs($user)->get('/dashboard')->assertOk()->assertViewHas('actionCases', fn ($rows) => $rows->pluck('id')->all() === [$wait->id])
            ->assertViewHas('actionPreparations', fn ($rows) => $rows->contains('id', $needed->id) && ! $rows->contains('id', $ready->id) && ! $rows->contains('id', $foreign->id));
    }

    public function test_client_action_is_not_hidden_by_eight_recent_ready_preparations(): void
    {
        $user = $this->akun();
        $needed = $this->persiapan($user, false);
        $needed->updated_at = now()->subDays(2);
        $needed->save();
        foreach (range(1, 9) as $i) {
            $this->persiapan($user, true);
        }
        $this->actingAs($user)->get('/dashboard')->assertOk()->assertViewHas('actionPreparations', fn ($rows) => $rows->contains('id', $needed->id));
    }

    public function test_staff_review_request_is_an_action_even_when_document_was_marked_ready(): void
    {
        $user = $this->akun();
        $prep = $this->persiapan($user);
        $check = $prep->checklist;
        $check['wajib']['review'] = 'perbaiki';
        $prep->update(['checklist' => $check]);
        $this->actingAs($user)->get('/dashboard')->assertOk()->assertViewHas('actionPreparations', fn ($rows) => $rows->contains('id', $prep->id));
    }

    public function test_dashboard_followups_include_due_active_jobs_and_own_assignment_filter(): void
    {
        $staff = $this->akun('staf');
        $owner = $this->akun();
        $a = $this->persiapan($owner);
        $a->update(['assigned_to' => $staff->id, 'follow_up_at' => today(), 'status' => 'menunggu', 'waiting_on' => 'instansi', 'next_action' => 'Tanyakan hasil pemeriksaan']);
        $b = $this->persiapan($owner);
        $b->update(['follow_up_at' => today(), 'status' => 'diproses']);
        $done = $this->persiapan($owner);
        $done->update(['assigned_to' => $staff->id, 'follow_up_at' => today()->subDay(), 'status' => 'selesai']);
        $this->actingAs($staff)->get('/dashboard?saya=1')->assertOk()->assertViewHas('followups', fn ($rows) => $rows->pluck('id')->all() === [$a->id])->assertSee('Tanyakan hasil pemeriksaan');
    }

    public function test_client_case_filters_include_handed_over_cases_and_preserve_ownership(): void
    {
        $user = $this->akun();
        $done = $this->berkas($user, StatusBerkas::Diserahkan);
        $wait = $this->berkas($user, StatusBerkas::MenungguKlien);
        $foreign = $this->berkas($this->akun(), StatusBerkas::Diserahkan);
        $this->actingAs($user)->get('/berkas-saya?kondisi=selesai')->assertOk()->assertViewHas('items', fn ($items) => $items->pluck('id')->all() === [$done->id]);
        $this->get('/berkas-saya?kondisi=menunggu')->assertOk()->assertViewHas('items', fn ($items) => $items->pluck('id')->all() === [$wait->id]);
        $this->get('/berkas-saya?q='.$foreign->kode)->assertOk()->assertViewHas('items', fn ($items) => $items->isEmpty());
    }

    public function test_search_accepts_everyday_terms_and_active_catalogue_is_distinct(): void
    {
        $this->get('/panduan-layanan?q=pecah%20tanah')->assertOk()->assertSee('Pemecahan Bidang Tanah');
        $this->get('/panduan-layanan?q=bikin%20pt')->assertOk()->assertSee('Pendirian PT');
        $this->get('/panduan-layanan?ketersediaan=aktif')->assertOk()->assertViewHas('items', fn ($items) => $items->every(fn ($guide) => $guide->layanan?->aktif));
        $this->get('/panduan-layanan?ketersediaan=informasi')->assertOk()->assertViewHas('items', fn ($items) => $items->every(fn ($guide) => ! $guide->layanan?->aktif));
    }

    public function test_public_pages_use_local_styles_and_real_assets_without_tailwind_cdn(): void
    {
        $this->get('/')->assertOk()->assertSee('css/ui.css')->assertSee('images/foto-notaris.jpg');
        $this->get('/privasi')->assertOk()->assertSee('Cek berkas tanpa masuk akun')->assertSee('Nomor berkas dan tahun dapat digunakan orang lain');
        $this->get('/masuk')->assertOk()->assertSee('data-la-mata="password"', false);
    }
}
