<?php

namespace Tests\Feature;

use App\Enums\StatusBerkas;
use App\Models\Berkas;
use App\Models\DokumenBerkas;
use App\Models\Layanan;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\TestCase;

/**
 * Pengujian alur penuh pengelolaan berkas.
 *
 * Membuktikan urutan berikut berjalan sesuai aturan bisnis:
 *   buat berkas -> unggah dokumen -> periksa dokumen -> perbaiki -> unggah ulang
 *   -> ajukan pemeriksaan -> setujui Notaris/PPAT -> tahap lanjut -> selesai -> diserahkan
 *
 * Hasil pengujian ini dipakai sebagai bukti Black Box Testing pada Bab IV.
 */
class AlurPenuhBerkasTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow(Carbon::parse('2026-10-19 09:00:00', 'Asia/Jakarta'));
        Storage::fake('local');
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function pengguna(string $role): User
    {
        $id = strtolower(Str::random(10));

        return User::create([
            'name' => 'Uji '.$id,
            'username' => $id,
            'email' => $id.'@example.test',
            'password' => 'sandi-pengujian-2026',
            'role' => $role,
        ]);
    }

    /** Alur penuh: dari berkas baru sampai dokumen diserahkan. */
    public function test_alur_penuh_berkas_dari_pembuatan_sampai_penyerahan(): void
    {
        $klien = $this->pengguna('klien');
        $staf = $this->pengguna('staf');
        $notaris = $this->pengguna('notaris');
        $layanan = Layanan::where('aktif', true)->firstOrFail();

        // 1. Staf membuat berkas baru
        $this->actingAs($staf)
            ->post(route('berkas.store'), [
                'klien_id' => $klien->id,
                'layanan_id' => $layanan->id,
                'staf_id' => $staf->id,
                'catatan' => 'Berkas baru diterima di kantor.',
            ])
            ->assertSessionHasNoErrors()
            ->assertRedirect();

        $berkas = Berkas::where('klien_id', $klien->id)->firstOrFail();

        // Nomor berkas otomatis per tahun dan status awal benar
        $this->assertNotEmpty($berkas->nomor_berkas);
        $this->assertSame((int) now('Asia/Jakarta')->year, (int) $berkas->tahun_berkas);
        $this->assertSame(StatusBerkas::Diterima, $berkas->status);

        // Berkas baru wajib melewati pemeriksaan Notaris/PPAT
        $this->assertTrue($berkas->perlu_pemeriksaan_notaris);
        $this->assertSame('belum_diajukan', $berkas->status_pemeriksaan);

        // 2. Staf mengunggah dokumen persyaratan
        $this->actingAs($staf)
            ->post(route('dokumen.simpan', $berkas), [
                'dokumen' => UploadedFile::fake()->create('ktp.pdf', 120, 'application/pdf'),
                'keterangan' => 'KTP pemohon',
                'untuk_klien' => 1,
            ])
            ->assertSessionHasNoErrors()
            ->assertRedirect();

        $dokumen = DokumenBerkas::where('berkas_id', $berkas->id)->firstOrFail();
        $this->assertSame('belum', $dokumen->hasil_pemeriksaan);
        Storage::disk('local')->assertExists($dokumen->path);

        // 3. Staf meminta perbaikan dokumen
        $this->actingAs($staf)
            ->put(route('dokumen.periksa', $dokumen), [
                'hasil' => 'perbaiki',
                'catatan' => 'Hasil pindai kurang jelas, mohon unggah ulang.',
                'untuk_klien' => 1,
            ])
            ->assertSessionHasNoErrors()
            ->assertRedirect();

        $this->assertSame('perbaiki', $dokumen->fresh()->hasil_pemeriksaan);

        // 4. Klien mengunggah dokumen pengganti
        $this->actingAs($klien)
            ->post(route('klien.berkas.unggah', $berkas), [
                'dokumen' => UploadedFile::fake()->create('ktp-baru.pdf', 150, 'application/pdf'),
                'keterangan' => 'Perbaikan hasil pindai',
                'menggantikan_id' => $dokumen->id,
            ])
            ->assertSessionHasNoErrors()
            ->assertRedirect();

        $pengganti = DokumenBerkas::where('berkas_id', $berkas->id)->where('id', '!=', $dokumen->id)->firstOrFail();
        $this->assertSame($dokumen->id, (int) $pengganti->menggantikan_id);

        // 5. Staf memeriksa dokumen pengganti
        $this->actingAs($staf)
            ->put(route('dokumen.periksa', $pengganti), ['hasil' => 'diterima', 'untuk_klien' => 1])
            ->assertSessionHasNoErrors()
            ->assertRedirect();

        $this->assertSame('diterima', $pengganti->fresh()->hasil_pemeriksaan);

        // 6. Staf mengajukan bahan kepada Notaris/PPAT
        $this->actingAs($staf)
            ->post(route('berkas.pemeriksaan.ajukan', $berkas), [
                'versi_bahan' => $berkas->fresh()->versi_bahan,
                'kelengkapan' => 1,
                'ringkasan' => 'Bahan administratif telah diperiksa dan siap dinilai.',
            ])
            ->assertSessionHasNoErrors()
            ->assertRedirect();

        $this->assertSame('menunggu', $berkas->fresh()->status_pemeriksaan);

        // 7. Tahap lanjut ditolak sebelum disetujui
        $this->actingAs($staf)
            ->put(route('berkas.status', $berkas), ['status' => 'penandatanganan', 'catatan' => 'Lanjut tanda tangan.'])
            ->assertSessionHasErrors('status');

        $this->assertSame(StatusBerkas::Diterima, $berkas->fresh()->status);

        // 8. Notaris/PPAT menyetujui bahan
        $this->actingAs($notaris)
            ->put(route('berkas.pemeriksaan.putuskan', $berkas), [
                'versi_bahan' => $berkas->fresh()->versi_bahan,
                'keputusan' => 'disetujui',
                'catatan' => 'Bahan lengkap dan disetujui untuk dilanjutkan.',
            ])
            ->assertSessionHasNoErrors()
            ->assertRedirect();

        $this->assertSame('disetujui', $berkas->fresh()->status_pemeriksaan);
        $this->assertTrue($berkas->fresh()->pemeriksaanBerlaku());

        // 9. Staf memperbarui status melalui tahapan resmi
        foreach (['verifikasi', 'diproses', 'penandatanganan', 'instansi'] as $status) {
            $this->actingAs($staf)
                ->put(route('berkas.status', $berkas), ['status' => $status, 'catatan' => 'Tahap '.$status.'.'])
                ->assertSessionHasNoErrors()
                ->assertRedirect();
            $this->assertSame($status, $berkas->fresh()->status->value);
        }

        // 10. Berkas diselesaikan lalu diserahkan
        $this->actingAs($staf)
            ->put(route('berkas.status', $berkas), ['status' => 'selesai', 'catatan' => 'Pengurusan selesai.'])
            ->assertSessionHasNoErrors();
        $this->assertSame(StatusBerkas::Selesai, $berkas->fresh()->status);

        $this->actingAs($staf)
            ->put(route('berkas.status', $berkas), ['status' => 'diserahkan', 'catatan' => 'Dokumen diserahkan kepada klien.'])
            ->assertSessionHasNoErrors();
        $this->assertSame(StatusBerkas::Diserahkan, $berkas->fresh()->status);
        $this->assertNotNull($berkas->fresh()->selesai_at);

        // 11. Riwayat tercatat dan dapat dilihat klien
        $riwayat = $berkas->fresh()->riwayat;
        $this->assertGreaterThanOrEqual(6, $riwayat->count());
        $this->assertContains(StatusBerkas::Diserahkan->value, $riwayat->pluck('status')->map(fn ($s) => $s->value ?? $s)->all());
    }

    /** Perubahan bahan setelah disetujui membatalkan persetujuan sebelumnya. */
    public function test_perubahan_bahan_setelah_disetujui_membatalkan_persetujuan(): void
    {
        $klien = $this->pengguna('klien');
        $staf = $this->pengguna('staf');
        $notaris = $this->pengguna('notaris');

        $berkas = Berkas::create([
            'kode' => 'UJI-'.strtoupper(Str::random(6)),
            'pin' => '123456',
            'klien_id' => $klien->id,
            'layanan_id' => Layanan::where('aktif', true)->firstOrFail()->id,
            'status' => StatusBerkas::Diterima,
            'perlu_pemeriksaan_notaris' => true,
        ])->fresh();

        $this->actingAs($staf)->post(route('berkas.pemeriksaan.ajukan', $berkas), [
            'versi_bahan' => $berkas->versi_bahan,
            'kelengkapan' => 1,
            'ringkasan' => 'Bahan siap diperiksa.',
        ])->assertSessionHasNoErrors();

        $this->actingAs($notaris)->put(route('berkas.pemeriksaan.putuskan', $berkas), [
            'versi_bahan' => $berkas->fresh()->versi_bahan,
            'keputusan' => 'disetujui',
            'catatan' => 'Disetujui.',
        ])->assertSessionHasNoErrors();

        $this->assertTrue($berkas->fresh()->pemeriksaanBerlaku());

        // Unggahan baru mengubah versi bahan
        $this->actingAs($staf)->post(route('dokumen.simpan', $berkas), [
            'dokumen' => UploadedFile::fake()->create('tambahan.pdf', 80, 'application/pdf'),
            'keterangan' => 'Dokumen tambahan',
        ])->assertSessionHasNoErrors();

        $this->assertFalse($berkas->fresh()->pemeriksaanBerlaku());
        $this->assertNull($berkas->fresh()->versi_disetujui);

        // Tahap lanjut kembali ditolak sampai diperiksa ulang
        $this->actingAs($staf)
            ->put(route('berkas.status', $berkas), ['status' => 'penandatanganan', 'catatan' => 'Coba lanjut.'])
            ->assertSessionHasErrors('status');
    }

    /** Klien tidak dapat mengakses atau mengunduh berkas milik klien lain. */
    public function test_klien_tidak_dapat_mengakses_berkas_klien_lain(): void
    {
        $pemilik = $this->pengguna('klien');
        $lain = $this->pengguna('klien');
        $staf = $this->pengguna('staf');

        $berkas = Berkas::create([
            'kode' => 'UJI-'.strtoupper(Str::random(6)),
            'pin' => '123456',
            'klien_id' => $pemilik->id,
            'layanan_id' => Layanan::where('aktif', true)->firstOrFail()->id,
            'status' => StatusBerkas::Diterima,
        ])->fresh();

        $this->actingAs($staf)->post(route('dokumen.simpan', $berkas), [
            'dokumen' => UploadedFile::fake()->create('rahasia.pdf', 60, 'application/pdf'),
            'keterangan' => 'Dokumen pemilik',
            'untuk_klien' => 1,
        ])->assertSessionHasNoErrors();

        $dokumen = DokumenBerkas::where('berkas_id', $berkas->id)->firstOrFail();

        // Pemilik boleh
        $this->actingAs($pemilik)->get(route('klien.berkas.show', $berkas))->assertOk();
        $this->actingAs($pemilik)->get(route('dokumen.unduh', $dokumen))->assertOk();

        // Klien lain ditolak
        $this->actingAs($lain)->get(route('klien.berkas.show', $berkas))->assertNotFound();
        $this->actingAs($lain)->get(route('dokumen.unduh', $dokumen))->assertForbidden();
    }

    /** Pengecekan status publik tidak membuka data pribadi. */
    public function test_cek_status_publik_tidak_membuka_data_pribadi(): void
    {
        $klien = $this->pengguna('klien');
        $klien->update(['name' => 'Nama Rahasia Klien', 'no_telp' => '081299998888']);

        $berkas = Berkas::create([
            'kode' => 'UJI-'.strtoupper(Str::random(6)),
            'pin' => '123456',
            'klien_id' => $klien->id,
            'layanan_id' => Layanan::where('aktif', true)->firstOrFail()->id,
            'status' => StatusBerkas::Diproses,
            'nomor_berkas' => '09999',
            'tahun_berkas' => 2026,
            'catatan_internal' => 'CATATAN-INTERNAL-RAHASIA',
        ])->fresh();

        $respon = $this->post(route('cek-status.periksa'), [
            'nomor' => $berkas->nomor_berkas,
            'tahun' => $berkas->tahun_berkas,
        ]);

        $respon->assertOk();
        $respon->assertDontSee('Nama Rahasia Klien');
        $respon->assertDontSee('081299998888');
        $respon->assertDontSee('CATATAN-INTERNAL-RAHASIA');
        $respon->assertSee($berkas->nomor_berkas);
    }
}
