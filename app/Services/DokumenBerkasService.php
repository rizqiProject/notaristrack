<?php

namespace App\Services;

use App\Models\Berkas;
use App\Models\DokumenBerkas;
use App\Models\RiwayatBerkas;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

class DokumenBerkasService
{
    public function simpan(Berkas $berkas, UploadedFile $file, int $pelaku, ?string $keterangan, ?int $menggantikan = null, bool $untukKlien = true): void
    {
        $path = $file->store('dokumen/'.$berkas->id, 'local');
        try {
            DB::transaction(function () use ($berkas, $file, $pelaku, $keterangan, $path, $menggantikan, $untukKlien) {
                $current = Berkas::lockForUpdate()->findOrFail($berkas->id);
                $this->pastikanAktif($current);
                if ($menggantikan) {
                    $lama = $current->dokumen()->whereKey($menggantikan)->where('hasil_pemeriksaan', '!=', 'diganti')->lockForUpdate()->firstOrFail();
                    if (! User::findOrFail($pelaku)->isKantor()) {
                        abort_unless($lama->untuk_klien, 404);
                    }
                    $lama->update(['hasil_pemeriksaan' => 'diganti']);
                }
                $current->dokumen()->create(['diunggah_oleh' => $pelaku, 'nama_asli' => $file->getClientOriginalName(), 'path' => $path, 'mime' => $file->getMimeType(), 'ukuran' => $file->getSize(), 'keterangan' => $keterangan, 'hasil_pemeriksaan' => 'belum', 'menggantikan_id' => $menggantikan, 'untuk_klien' => $untukKlien]);
                $current->bahanBerubah($pelaku, 'Unggahan dokumen ditambahkan. Periksa kembali versi bahan terbaru.');
                RiwayatBerkas::create(['berkas_id' => $current->id, 'user_id' => $pelaku, 'status' => $current->status, 'catatan' => 'Dokumen diunggah: '.$file->getClientOriginalName().'. Menunggu pemeriksaan kantor.', 'tampil_ke_klien' => $untukKlien]);
            });
        } catch (\Throwable $error) {
            Storage::disk('local')->delete($path);
            throw $error;
        }
    }

    public function periksa(DokumenBerkas $dokumen, int $pelaku, string $hasil, ?string $catatan, ?bool $untukKlien = null): void
    {
        DB::transaction(function () use ($dokumen, $pelaku, $hasil, $catatan, $untukKlien) {
            $current = Berkas::lockForUpdate()->findOrFail($dokumen->berkas_id);
            $this->pastikanAktif($current);
            $file = DokumenBerkas::lockForUpdate()->findOrFail($dokumen->id);
            if ($file->hasil_pemeriksaan === 'diganti') {
                throw ValidationException::withMessages(['dokumen' => 'Unggahan ini sudah diganti. Periksa unggahan penggantinya.']);
            }
            if ($file->hasil_pemeriksaan === $hasil && $file->catatan_pemeriksaan === $catatan && ($untukKlien === null || $untukKlien === $file->untuk_klien)) {
                return;
            }
            $file->update(['hasil_pemeriksaan' => $hasil, 'catatan_pemeriksaan' => $catatan, 'diperiksa_oleh' => $pelaku, 'diperiksa_at' => now(), 'untuk_klien' => $untukKlien ?? $file->untuk_klien]);
            $current->bahanBerubah($pelaku, 'Hasil pemeriksaan unggahan diperbarui.');
            RiwayatBerkas::create(['berkas_id' => $current->id, 'user_id' => $pelaku, 'status' => $current->status, 'catatan' => 'Pemeriksaan '.$file->nama_asli.': '.$file->labelPemeriksaan().($catatan ? '. '.$catatan : '.'), 'tampil_ke_klien' => $file->untuk_klien]);
        });
    }

    public function hapus(DokumenBerkas $dokumen, int $pelaku): void
    {
        DB::transaction(function () use ($dokumen, $pelaku) {
            $current = Berkas::lockForUpdate()->findOrFail($dokumen->berkas_id);
            $this->pastikanAktif($current);
            $dokumen->delete();
            $current->bahanBerubah($pelaku, 'Unggahan dokumen dihapus dari bahan pemeriksaan.');
        });
        Storage::disk('local')->delete($dokumen->path);
    }

    private function pastikanAktif(Berkas $berkas): void
    {
        if ($berkas->isSelesai()) {
            throw ValidationException::withMessages(['dokumen' => 'Pengurusan telah selesai. Minta Notaris/PPAT membuka kembali sebelum mengubah dokumen.']);
        }
    }
}
