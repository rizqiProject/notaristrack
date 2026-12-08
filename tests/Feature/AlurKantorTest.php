<?php

namespace Tests\Feature;

use App\Enums\StatusBerkas;
use App\Models\Berkas;
use App\Models\BookingKonsultasi;
use App\Models\Layanan;
use App\Models\PanduanLayanan;
use App\Models\User;
use App\Support\JanjiKonsultasi;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\TestCase;

class AlurKantorTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow(Carbon::parse('2026-10-19 09:00:00', 'Asia/Jakarta'));
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function akun(string $role = 'klien'): User
    {
        $id = Str::lower(Str::random(12));

        return User::create(['name' => 'Uji '.$id, 'username' => $id, 'email' => $id.'@example.test', 'password' => 'sandi-pengujian-2026', 'role' => $role]);
    }

    private function berkas(?User $owner = null): Berkas
    {
        return Berkas::create(['kode' => 'UJI-'.Str::upper(Str::random(8)), 'pin' => '123456', 'klien_id' => ($owner ?? $this->akun())->id, 'layanan_id' => Layanan::firstOrFail()->id, 'status' => StatusBerkas::Verifikasi, 'perlu_pemeriksaan_notaris' => true])->fresh();
    }

    private function ajukan(Berkas $b, ?User $staf = null): void
    {
        $this->actingAs($staf ?? $this->akun('staf'))->post(route('berkas.pemeriksaan.ajukan', $b), ['versi_bahan' => $b->fresh()->versi_bahan, 'kelengkapan' => 1, 'ringkasan' => 'Bahan administratif dan dokumen fisik telah diperiksa untuk pengurusan ini.'])->assertSessionHasNoErrors()->assertRedirect();
    }

    private function setujui(Berkas $b, ?User $notaris = null): void
    {
        $this->actingAs($notaris ?? $this->akun('notaris'))->put(route('berkas.pemeriksaan.putuskan', $b), ['versi_bahan' => $b->fresh()->versi_bahan, 'keputusan' => 'disetujui', 'catatan' => 'CATATAN-PEMERIKSAAN-INTERNAL-UJI'])->assertSessionHasNoErrors()->assertRedirect();
    }

    private function janji(User $owner, string $jam = '10:00', string $status = 'menunggu'): BookingKonsultasi
    {
        return BookingKonsultasi::create(['kode' => 'JANJI-'.Str::upper(Str::random(7)), 'user_id' => $owner->id, 'layanan_id' => Layanan::firstOrFail()->id, 'tanggal' => '2026-10-20', 'jam' => $jam, 'durasi_menit' => 30, 'status' => $status])->fresh();
    }

    public function test_only_notaris_can_manage_accounts_and_decide_reviews(): void
    {
        $b = $this->berkas();
        foreach (['klien', 'staf'] as $role) {
            $this->actingAs($this->akun($role))->get(route('kantor.pengguna.index'))->assertForbidden();
            $this->get(route('pemeriksaan.index'))->assertForbidden();
            $this->put(route('berkas.pemeriksaan.putuskan', $b), [])->assertForbidden();
        }
        $this->actingAs($this->akun('notaris'))->get(route('pemeriksaan.index'))->assertOk()->assertSee('Antrean pemeriksaan')->assertDontSee('Administrator');
        $this->get(route('kantor.pengguna.index'))->assertOk()->assertSee('Notaris/PPAT');
    }

    public function test_new_cases_require_review_without_inventing_a_completion_date(): void
    {
        $owner = $this->akun();
        $this->actingAs($this->akun('staf'))->post(route('berkas.store'), ['klien_id' => $owner->id, 'layanan_id' => Layanan::firstOrFail()->id])->assertSessionHasNoErrors()->assertRedirect();
        $b = Berkas::where('klien_id', $owner->id)->firstOrFail();
        $this->assertTrue($b->perlu_pemeriksaan_notaris);
        $this->assertNull($b->target_selesai);
        $this->put(route('berkas.status', $b), ['status' => 'penandatanganan'])->assertSessionHasErrors('status');
        $this->assertSame(StatusBerkas::Diterima, $b->fresh()->status);
    }

    public function test_unchecked_uploads_block_submission_until_staff_review(): void
    {
        Storage::fake('local');
        $b = $this->berkas();
        $staf = $this->akun('staf');
        $this->actingAs($staf)->post(route('dokumen.simpan', $b), ['dokumen' => UploadedFile::fake()->create('bahan.pdf', 10, 'application/pdf')])->assertSessionHasNoErrors();
        $this->post(route('berkas.pemeriksaan.ajukan', $b), ['versi_bahan' => $b->fresh()->versi_bahan, 'kelengkapan' => 1, 'ringkasan' => 'Dokumen untuk diperiksa.'])->assertSessionHasErrors('pemeriksaan');
        $d = $b->dokumen()->firstOrFail();
        $this->put(route('dokumen.periksa', $d), ['hasil' => 'diterima'])->assertSessionHasNoErrors();
        $this->ajukan($b, $staf);
        $this->assertSame('menunggu', $b->fresh()->status_pemeriksaan);
    }

    public function test_review_revision_and_changes_request_are_preserved(): void
    {
        $b = $this->berkas();
        $this->ajukan($b);
        $notaris = $this->akun('notaris');
        $this->actingAs($notaris)->put(route('berkas.pemeriksaan.putuskan', $b), ['versi_bahan' => $b->fresh()->versi_bahan, 'keputusan' => 'perbaiki', 'catatan' => 'Perjelas kewenangan pihak yang bertindak.'])->assertSessionHasNoErrors();
        $this->assertSame('perlu_perbaikan', $b->fresh()->status_pemeriksaan);
        $this->ajukan($b);
        $this->setujui($b, $notaris);
        $this->assertTrue($b->fresh()->pemeriksaanBerlaku());
        $this->assertSame(['diajukan', 'perbaiki', 'diajukan', 'disetujui'], $b->pemeriksaan()->reorder('id')->pluck('tindakan')->all());
        $this->actingAs($this->akun('staf'))->put(route('berkas.status', $b), ['status' => 'penandatanganan'])->assertSessionHasNoErrors();
    }

    public function test_upload_after_approval_invalidates_it_and_stale_decisions_are_rejected(): void
    {
        Storage::fake('local');
        $owner = $this->akun();
        $b = $this->berkas($owner);
        $this->ajukan($b);
        $this->setujui($b);
        $old = $b->fresh()->versi_bahan;
        $this->actingAs($owner)->post(route('klien.berkas.unggah', $b), ['dokumen' => UploadedFile::fake()->create('perubahan.pdf', 10, 'application/pdf')])->assertSessionHasNoErrors();
        $this->assertFalse($b->fresh()->pemeriksaanBerlaku());
        $this->assertGreaterThan($old, $b->fresh()->versi_bahan);
        $this->actingAs($this->akun('notaris'))->put(route('berkas.pemeriksaan.putuskan', $b), ['versi_bahan' => $old, 'keputusan' => 'disetujui', 'catatan' => 'Formulir lama.'])->assertSessionHasErrors('pemeriksaan');
        $this->actingAs($this->akun('staf'))->put(route('berkas.status', $b), ['status' => 'selesai'])->assertSessionHasErrors('status');
    }

    public function test_new_linked_preparation_invalidates_approval_and_unchecked_items_block_submission(): void
    {
        $owner = $this->akun();
        $b = $this->berkas($owner);
        $this->ajukan($b);
        $this->setujui($b);
        $guide = PanduanLayanan::where('slug', 'pendirian-pt')->firstOrFail();
        $this->actingAs($owner)->post(route('persiapan.store', $guide), ['judul' => 'Persiapan terkait', 'berkas_id' => $b->id])->assertSessionHasNoErrors();
        $this->assertFalse($b->fresh()->pemeriksaanBerlaku());
        $this->actingAs($this->akun('staf'))->post(route('berkas.pemeriksaan.ajukan', $b), ['versi_bahan' => $b->fresh()->versi_bahan, 'ringkasan' => 'Bahan pengurusan.', 'kelengkapan' => 1])->assertSessionHasErrors('pemeriksaan');
    }

    public function test_internal_review_notes_never_enter_client_or_public_views(): void
    {
        $owner = $this->akun();
        $b = $this->berkas($owner);
        $this->ajukan($b);
        $this->setujui($b);
        $this->actingAs($owner)->get(route('klien.berkas.show', $b))->assertOk()->assertDontSee('CATATAN-PEMERIKSAAN-INTERNAL-UJI')->assertDontSee('Arahan pemeriksaan');
        $this->post(route('cek-status.periksa'), ['nomor' => $b->nomor_berkas, 'tahun' => $b->tahun_berkas])->assertOk()->assertDontSee('CATATAN-PEMERIKSAAN-INTERNAL-UJI');
        $this->actingAs($this->akun('staf'))->get(route('berkas.show', $b))->assertOk()->assertSee('CATATAN-PEMERIKSAAN-INTERNAL-UJI');
    }

    public function test_handover_and_reopening_require_correct_events_and_authority(): void
    {
        $b = $this->berkas();
        $this->ajukan($b);
        $this->setujui($b);
        $staf = $this->akun('staf');
        $this->actingAs($staf)->put(route('berkas.status', $b), ['status' => 'diserahkan', 'catatan' => 'Diterima pihak berhak.'])->assertSessionHasErrors('status');
        $this->put(route('berkas.status', $b), ['status' => 'selesai'])->assertSessionHasNoErrors();
        $this->put(route('berkas.status', $b), ['status' => 'diserahkan', 'catatan' => 'Hasil diserahkan kepada pihak berhak di kantor.'])->assertSessionHasNoErrors();
        $this->put(route('berkas.status', $b), ['status' => 'diproses', 'catatan' => 'Perlu koreksi.'])->assertSessionHasErrors('status');
        $this->actingAs($this->akun('notaris'))->put(route('berkas.status', $b), ['status' => 'diproses', 'catatan' => 'Dibuka kembali untuk pemeriksaan koreksi.'])->assertSessionHasNoErrors();
        $this->assertFalse($b->fresh()->pemeriksaanBerlaku());
    }

    public function test_document_rejection_needs_reason_and_appears_as_client_action(): void
    {
        Storage::fake('local');
        $owner = $this->akun();
        $b = $this->berkas($owner);
        $this->actingAs($owner)->post(route('klien.berkas.unggah', $b), ['dokumen' => UploadedFile::fake()->create('identitas.pdf', 10, 'application/pdf')])->assertSessionHasNoErrors();
        $d = $b->dokumen()->firstOrFail();
        $this->actingAs($this->akun('staf'));
        $this->put(route('dokumen.periksa', $d), ['hasil' => 'perbaiki'])->assertSessionHasErrors('catatan');
        $this->put(route('dokumen.periksa', $d), ['hasil' => 'perbaiki', 'catatan' => 'Nomor identitas belum terbaca.'])->assertSessionHasNoErrors();
        $this->actingAs($owner)->get('/dashboard')->assertOk()->assertViewHas('actionCases', fn ($rows) => $rows->contains('id', $b->id));
        $this->get(route('klien.berkas.show', $b))->assertOk()->assertSee('Nomor identitas belum terbaca.');
    }

    public function test_staff_can_record_contact_without_giving_it_an_account_or_higher_role(): void
    {
        $staf = $this->akun('staf');
        $this->actingAs($staf)->post(route('kantor.klien.store'), ['name' => 'Kontak datang langsung', 'no_telp' => '08123456789', 'role' => 'notaris', 'login_aktif' => 1])->assertSessionHasNoErrors()->assertRedirect();
        $u = User::where('no_telp', '08123456789')->firstOrFail();
        $this->assertSame('klien', $u->role);
        $this->assertFalse($u->login_aktif);
        $this->assertNull($u->email);
        $this->get(route('berkas.create', ['klien_id' => $u->id]))->assertOk()->assertSee('Kontak datang langsung');
        $u->update(['password' => 'sandi-yang-diketahui']);
        $this->post('/keluar');
        $this->post('/masuk', ['login' => $u->username, 'password' => 'sandi-yang-diketahui'])->assertSessionHasErrors('login');
    }

    public function test_account_activation_requires_initial_password_and_disabled_sessions_end(): void
    {
        $u = $this->akun();
        $u->update(['login_aktif' => false]);
        $notaris = $this->akun('notaris');
        $data = ['name' => $u->name, 'username' => $u->username, 'email' => $u->email, 'role' => 'klien', 'login_aktif' => 1];
        $this->actingAs($notaris)->put(route('kantor.pengguna.update', $u), $data)->assertSessionHasErrors('password');
        $this->put(route('kantor.pengguna.update', $u), $data + ['password' => 'sandi-awal-baru'])->assertSessionHasNoErrors();
        $this->assertTrue($u->fresh()->login_aktif);
        $u = $u->fresh();
        $u->update(['login_aktif' => false]);
        $this->actingAs($u->fresh())->get('/dashboard')->assertRedirect(route('login'));
    }

    public function test_pending_requests_survive_closed_days_but_expire_at_requested_time(): void
    {
        $b = $this->janji($this->akun());
        $b->created_at = now()->subDays(4);
        $b->save();
        $this->assertSame(0, JanjiKonsultasi::kedaluwarsakan());
        Carbon::setTestNow(Carbon::parse('2026-10-20 10:00:00', 'Asia/Jakarta'));
        $this->assertSame(1, JanjiKonsultasi::kedaluwarsakan());
        $this->assertSame('kedaluwarsa', $b->fresh()->status);
        $this->assertDatabaseHas('booking_konsultasis', ['id' => $b->id]);
    }

    public function test_closed_days_and_times_are_rejected_without_changing_valid_requests(): void
    {
        $this->actingAs($this->akun());
        $payload = ['layanan_id' => Layanan::firstOrFail()->id, 'tanggal' => '2026-10-24', 'jam' => '10:00'];
        $this->post(route('klien.booking.store'), $payload)->assertSessionHasErrors('jadwal');
        $payload['tanggal'] = '2026-10-20';
        $payload['jam'] = '17:00';
        $this->post(route('klien.booking.store'), $payload)->assertSessionHasErrors('jadwal');
        $payload['jam'] = '10:00';
        $this->post(route('klien.booking.store'), $payload)->assertSessionHasNoErrors();
        $this->assertSame(1, BookingKonsultasi::where('user_id', auth()->id())->count());
    }

    public function test_overlapping_confirmations_are_rejected_and_adjacent_times_are_allowed(): void
    {
        $a = $this->janji($this->akun(), '10:00');
        $b = $this->janji($this->akun(), '10:30');
        $staf = $this->akun('staf');
        $this->actingAs($staf)->put(route('booking.status', $a), ['status' => 'dikonfirmasi', 'durasi_menit' => 60])->assertSessionHasNoErrors();
        $this->put(route('booking.status', $b), ['status' => 'dikonfirmasi', 'durasi_menit' => 30])->assertSessionHasErrors('jadwal');
        $b->update(['jam' => '11:00']);
        $this->put(route('booking.status', $b), ['status' => 'dikonfirmasi', 'durasi_menit' => 30])->assertSessionHasNoErrors();
        $this->assertSame('dikonfirmasi', $b->fresh()->status);
    }

    public function test_only_owner_can_accept_an_alternative_and_original_time_is_kept_in_history(): void
    {
        $owner = $this->akun();
        $b = $this->janji($owner);
        $this->actingAs($this->akun('staf'))->put(route('booking.usulan', $b), ['tanggal' => '2026-10-21', 'jam' => '11:00', 'durasi_menit' => 45, 'catatan' => 'Mohon menggunakan waktu pengganti ini.'])->assertSessionHasNoErrors();
        $this->assertSame('usulan_ulang', $b->fresh()->status);
        $this->actingAs($this->akun())->put(route('klien.booking.setujui', $b))->assertNotFound();
        $this->actingAs($owner)->get(route('klien.booking.index'))->assertOk()->assertSee('Setujui waktu ini');
        $this->put(route('klien.booking.setujui', $b), ['usulan_tanggal' => '2026-10-21', 'usulan_jam' => '11:00'])->assertSessionHasNoErrors();
        $this->assertSame('2026-10-21', $b->fresh()->tanggal->toDateString());
        $this->assertSame('dikonfirmasi', $b->fresh()->status);
        $this->assertSame('20/10/2026', $b->fresh()->riwayat_jadwal[0]['tanggal_sebelumnya']);
    }

    public function test_alternative_acceptance_rechecks_availability_and_keeps_proposal_when_occupied(): void
    {
        $owner = $this->akun();
        $a = $this->janji($owner);
        $other = $this->janji($this->akun(), '11:00');
        $staf = $this->akun('staf');
        $this->actingAs($staf)->put(route('booking.usulan', $a), ['tanggal' => '2026-10-20', 'jam' => '11:00', 'durasi_menit' => 30, 'catatan' => 'Pilihan waktu lain.'])->assertSessionHasNoErrors();
        $this->put(route('booking.status', $other), ['status' => 'dikonfirmasi', 'durasi_menit' => 30])->assertSessionHasNoErrors();
        $this->actingAs($owner)->put(route('klien.booking.setujui', $a), ['usulan_tanggal' => '2026-10-20', 'usulan_jam' => '11:00'])->assertSessionHasErrors('jadwal');
        $this->assertSame('usulan_ulang', $a->fresh()->status);
    }

    public function test_future_proposal_is_not_expired_due_to_original_date_and_is_visible_on_dashboard(): void
    {
        $owner = $this->akun();
        $b = $this->janji($owner);
        $b->update(['tanggal' => '2026-10-18', 'status' => 'usulan_ulang', 'usulan_tanggal' => '2026-10-21', 'usulan_jam' => '10:00']);
        $this->assertSame(0, JanjiKonsultasi::kedaluwarsakan());
        $this->actingAs($owner)->get('/dashboard')->assertOk()->assertSee('Tinjau usulan');
    }

    public function test_homepage_and_portals_load_new_local_design_without_false_completion_claims(): void
    {
        $this->get('/')->assertOk()->assertSee('css/ui.css')->assertSee('images/foto-notaris.jpg')->assertSee('Cari panduan');
        foreach (['klien', 'staf', 'notaris'] as $role) {
            $this->actingAs($this->akun($role))->get('/dashboard')->assertOk()->assertDontSee('Seluruh dokumen yang diperlukan telah lengkap')->assertDontSee('Administrator');
        }
    }

    public function test_internal_uploads_and_review_notes_are_hidden_until_explicitly_shared(): void
    {
        Storage::fake('local');
        $owner = $this->akun();
        $b = $this->berkas($owner);
        $staf = $this->akun('staf');
        $this->actingAs($staf)->post(route('dokumen.simpan', $b), ['dokumen' => UploadedFile::fake()->create('DRAF-INTERNAL.pdf', 10, 'application/pdf')])->assertSessionHasNoErrors();
        $d = $b->dokumen()->firstOrFail();
        $this->assertFalse($d->untuk_klien);
        $this->actingAs($owner)->get(route('klien.berkas.show', $b))->assertOk()->assertDontSee('DRAF-INTERNAL.pdf');
        $this->get(route('dokumen.unduh', $d))->assertForbidden();
        $this->actingAs($staf)->put(route('dokumen.periksa', $d), ['hasil' => 'diterima', 'catatan' => 'Versi untuk klien.', 'untuk_klien' => 1])->assertSessionHasNoErrors();
        $this->actingAs($owner)->get(route('klien.berkas.show', $b))->assertOk()->assertSee('DRAF-INTERNAL.pdf')->assertSee('Versi untuk klien.');
        $this->get(route('dokumen.unduh', $d))->assertDownload('DRAF-INTERNAL.pdf');
    }

    public function test_replacement_keeps_old_upload_without_blocking_review_after_correction(): void
    {
        Storage::fake('local');
        $owner = $this->akun();
        $b = $this->berkas($owner);
        $staf = $this->akun('staf');
        $this->actingAs($owner)->post(route('klien.berkas.unggah', $b), ['dokumen' => UploadedFile::fake()->create('lama.pdf', 10, 'application/pdf')]);
        $lama = $b->dokumen()->firstOrFail();
        $this->actingAs($staf)->put(route('dokumen.periksa', $lama), ['hasil' => 'perbaiki', 'catatan' => 'Nomor belum terbaca.'])->assertSessionHasNoErrors();
        $this->actingAs($owner)->post(route('klien.berkas.unggah', $b), ['menggantikan_id' => $lama->id, 'dokumen' => UploadedFile::fake()->create('baru.pdf', 10, 'application/pdf')])->assertSessionHasNoErrors();
        $baru = $b->dokumen()->where('menggantikan_id', $lama->id)->firstOrFail();
        $this->assertSame('diganti', $lama->fresh()->hasil_pemeriksaan);
        Storage::disk('local')->assertExists($lama->path);
        $this->actingAs($staf)->put(route('dokumen.periksa', $baru), ['hasil' => 'diterima'])->assertSessionHasNoErrors();
        $this->ajukan($b, $staf);
        $this->assertSame('menunggu', $b->fresh()->status_pemeriksaan);
    }

    public function test_replacement_cannot_target_another_case_or_a_private_office_file(): void
    {
        Storage::fake('local');
        $owner = $this->akun();
        $b = $this->berkas($owner);
        $foreign = $this->berkas();
        $this->actingAs($this->akun('staf'))->post(route('dokumen.simpan', $foreign), ['dokumen' => UploadedFile::fake()->create('asing.pdf', 10, 'application/pdf')]);
        $d = $foreign->dokumen()->firstOrFail();
        $this->actingAs($owner)->post(route('klien.berkas.unggah', $b), ['menggantikan_id' => $d->id, 'dokumen' => UploadedFile::fake()->create('salah.pdf', 10, 'application/pdf')])->assertNotFound();
        $this->assertSame('belum', $d->fresh()->hasil_pemeriksaan);
        $this->assertSame(0, $b->dokumen()->count());
        $this->actingAs($this->akun('staf'))->post(route('dokumen.simpan', $b), ['dokumen' => UploadedFile::fake()->create('internal.pdf', 10, 'application/pdf')]);
        $private = $b->dokumen()->firstOrFail();
        $this->actingAs($owner)->post(route('klien.berkas.unggah', $b), ['menggantikan_id' => $private->id, 'dokumen' => UploadedFile::fake()->create('salah-akses.pdf', 10, 'application/pdf')])->assertNotFound();
        $this->assertSame('belum', $private->fresh()->hasil_pemeriksaan);
    }

    public function test_linked_preparation_answers_invalidate_the_version_that_was_approved(): void
    {
        $owner = $this->akun();
        $b = $this->berkas($owner);
        $guide = PanduanLayanan::where('slug', 'pendirian-pt')->firstOrFail();
        $this->actingAs($owner)->post(route('persiapan.store', $guide), ['judul' => 'Persiapan terkait', 'berkas_id' => $b->id])->assertSessionHasNoErrors();
        $prep = $b->persiapan()->firstOrFail();
        $check = $prep->checklist;
        foreach ($check as &$row) {
            $row['review'] = 'terverifikasi';
        } unset($row);
        $prep->update(['checklist' => $check]);
        $this->ajukan($b);
        $this->setujui($b);
        $this->actingAs($owner)->put(route('persiapan.update', $prep), ['judul' => $prep->judul, 'lock_version' => $prep->lock_version, 'answers' => ['q1' => 'Jawaban klien diperbarui.']])->assertSessionHasNoErrors();
        $this->assertFalse($b->fresh()->pemeriksaanBerlaku());
    }

    public function test_active_service_detail_uses_published_guides_and_hides_inactive_services(): void
    {
        $s = Layanan::where('aktif', true)->firstOrFail();
        $this->get(route('publik.layanan.show', $s))->assertOk()->assertSee($s->nama)->assertSee('Ajukan konsultasi');
        $s->update(['aktif' => false]);
        $this->get(route('publik.layanan.show', $s))->assertNotFound();
    }

    public function test_resubmission_without_file_changes_still_rejects_an_old_decision_form(): void
    {
        $b = $this->berkas();
        $this->ajukan($b);
        $old = $b->fresh()->versi_bahan;
        $notaris = $this->akun('notaris');
        $this->actingAs($notaris)->put(route('berkas.pemeriksaan.putuskan', $b), ['versi_bahan' => $old, 'keputusan' => 'perbaiki', 'catatan' => 'Perjelas ringkasan pengurusan.'])->assertSessionHasNoErrors();
        $this->ajukan($b);
        $this->actingAs($notaris)->put(route('berkas.pemeriksaan.putuskan', $b), ['versi_bahan' => $old, 'keputusan' => 'disetujui', 'catatan' => 'Formulir lama.'])->assertSessionHasErrors('pemeriksaan');
        $this->assertSame('menunggu', $b->fresh()->status_pemeriksaan);
    }

    public function test_client_cannot_accept_a_different_proposal_than_the_one_they_reviewed(): void
    {
        $owner = $this->akun();
        $b = $this->janji($owner);
        $this->actingAs($this->akun('staf'))->put(route('booking.usulan', $b), ['tanggal' => '2026-10-21', 'jam' => '11:00', 'durasi_menit' => 30, 'catatan' => 'Usulan yang telah diperbarui kantor.'])->assertSessionHasNoErrors();
        $this->actingAs($owner)->put(route('klien.booking.setujui', $b), ['usulan_tanggal' => '2026-10-21', 'usulan_jam' => '10:00'])->assertSessionHasErrors('jadwal');
        $this->assertSame('usulan_ulang', $b->fresh()->status);
    }
}
