<?php

namespace App\Support;

use App\Enums\StatusBerkas;
use App\Models\Berkas;
use App\Models\User;

class LangkahPortal
{
    public static function berkas(Berkas $berkas, User $user): string
    {
        if (! $user->isKantor()) {
            if ($berkas->status === StatusBerkas::Diserahkan) {
                return 'Dokumen telah diserahkan. Hubungi kantor bila memerlukan penjelasan.';
            }
            if ($berkas->status === StatusBerkas::Selesai) {
                return 'Hubungi kantor untuk mengatur pengambilan hasil pengurusan.';
            }
            if ($berkas->status === StatusBerkas::MenungguKlien || $berkas->dokumen->contains('hasil_pemeriksaan', 'perbaiki')) {
                return 'Periksa catatan di bagian Dokumen dan lengkapi bahan yang diminta.';
            }
            if ($berkas->status === StatusBerkas::Penandatanganan) {
                return 'Ikuti jadwal dan persyaratan penandatanganan yang dikonfirmasi kantor.';
            }
            if ($berkas->status === StatusBerkas::Instansi) {
                return 'Kantor memantau proses di instansi. Pembaruan akan dicatat pada berkas ini.';
            }

            return 'Pantau pembaruan dari kantor di bagian Riwayat. Anda akan dihubungi jika ada bahan yang perlu dilengkapi.';
        }
        if ($berkas->status === StatusBerkas::Diserahkan) {
            return 'Pengurusan ditutup. Informasi penyerahan tersedia pada Riwayat.';
        }
        if ($berkas->status === StatusBerkas::Selesai) {
            return 'Atur penyerahan hasil kepada pihak yang berhak dan catat penerimanya.';
        }
        if ($berkas->status_pemeriksaan === 'menunggu') {
            return $user->isNotaris()
                ? 'Buka bagian Pemeriksaan, tinjau bahan, lalu catat hasil atau arahan.'
                : 'Bahan menunggu keputusan Notaris/PPAT. Hasilnya tersedia di bagian Pemeriksaan.';
        }
        if ($berkas->status_pemeriksaan === 'perlu_perbaikan') {
            return 'Tindak lanjuti arahan pada bagian Pemeriksaan, kemudian ajukan kembali bahan yang telah diperbaiki.';
        }
        if ($berkas->status === StatusBerkas::MenungguKlien) {
            return 'Tindak lanjuti permintaan kelengkapan dan catat pembaruan yang dapat dibaca klien.';
        }
        if ($berkas->perlu_pemeriksaan_notaris && ! $berkas->pemeriksaanBerlaku()) {
            return 'Selesaikan pemeriksaan administratif, lalu ajukan bahan melalui bagian Pemeriksaan.';
        }
        if ($berkas->status === StatusBerkas::Penandatanganan) {
            return 'Konfirmasikan jadwal dengan para pihak dan perbarui tahap sesuai pelaksanaan.';
        }
        if ($berkas->status === StatusBerkas::Instansi) {
            return 'Pantau proses di instansi dan catat pembaruan untuk klien.';
        }

        return 'Lanjutkan pengurusan sesuai arahan yang tercatat dan perbarui tahap saat ada perubahan.';
    }
}
