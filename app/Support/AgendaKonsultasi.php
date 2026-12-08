<?php

namespace App\Support;

use App\Models\BookingKonsultasi;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class AgendaKonsultasi
{
    public static function waktu(string $tanggal, string $jam, int $durasi = 30): Carbon
    {
        $mulai = Carbon::createFromFormat('!Y-m-d H:i', $tanggal.' '.substr($jam, 0, 5), 'Asia/Jakarta');
        if ($mulai->lessThanOrEqualTo(now('Asia/Jakarta'))) {
            self::tolak('Pilih waktu konsultasi yang belum lewat.');
        }
        $hari = config('kantor.agenda.hari', [1, 2, 3, 4, 5]);
        if (! in_array($mulai->dayOfWeekIso, $hari, true) || in_array($tanggal, config('kantor.agenda.libur', []), true)) {
            self::tolak('Tanggal tersebut berada di luar hari layanan konsultasi kantor.');
        }
        $buka = Carbon::parse($tanggal.' '.config('kantor.agenda.buka', '08:00'), 'Asia/Jakarta');
        $tutup = Carbon::parse($tanggal.' '.config('kantor.agenda.tutup', '17:00'), 'Asia/Jakarta');
        if ($mulai->lt($buka) || $mulai->copy()->addMinutes($durasi)->gt($tutup)) {
            self::tolak('Pilih waktu yang berada dalam jam layanan kantor.');
        }

        return $mulai;
    }

    public static function konfirmasi(BookingKonsultasi $booking, int $pelaku, ?string $catatan, int $durasi, bool $terimaUsulan = false, ?string $tanggalDilihat = null, ?string $jamDilihat = null): void
    {
        DB::transaction(function () use ($booking, $pelaku, $catatan, $durasi, $terimaUsulan, $tanggalDilihat, $jamDilihat) {
            DB::table('agenda_kantor')->where('id', 1)->lockForUpdate()->first();
            $current = BookingKonsultasi::lockForUpdate()->findOrFail($booking->id);
            $diharapkan = $terimaUsulan ? 'usulan_ulang' : 'menunggu';
            if ($current->status !== $diharapkan) {
                self::tolak('Permintaan sudah berubah. Muat ulang halaman sebelum memberikan konfirmasi.');
            }
            if ($terimaUsulan && (! $current->usulan_tanggal || ! $current->usulan_jam)) {
                self::tolak('Usulan jadwal belum tersedia.');
            }
            $tanggal = $terimaUsulan ? $current->usulan_tanggal->toDateString() : $current->tanggal->toDateString();
            $jam = $terimaUsulan ? $current->usulan_jam : $current->jam;
            if ($terimaUsulan && ($tanggalDilihat !== $tanggal || $jamDilihat !== substr($jam, 0, 5))) {
                self::tolak('Usulan waktu telah berubah. Tinjau waktu terbaru sebelum menyetujuinya.');
            }
            $durasi = $terimaUsulan ? $current->durasi_menit : $durasi;
            $mulai = self::waktu($tanggal, $jam, $durasi);
            self::pastikanTersedia($current->id, $mulai, $durasi);
            $riwayat = self::riwayat($current, $terimaUsulan ? 'Klien menyetujui usulan waktu' : 'Kantor mengonfirmasi jadwal');
            $current->update(['tanggal' => $tanggal, 'jam' => substr($jam, 0, 5), 'status' => 'dikonfirmasi', 'durasi_menit' => $durasi, 'usulan_tanggal' => null, 'usulan_jam' => null, 'catatan_admin' => $catatan ?? $current->catatan_admin, 'ditangani_oleh' => $terimaUsulan ? $current->ditangani_oleh : $pelaku, 'riwayat_jadwal' => $riwayat]);
        }, 3);
    }

    public static function usulkan(BookingKonsultasi $booking, int $pelaku, string $tanggal, string $jam, int $durasi, string $catatan): void
    {
        DB::transaction(function () use ($booking, $pelaku, $tanggal, $jam, $durasi, $catatan) {
            DB::table('agenda_kantor')->where('id', 1)->lockForUpdate()->first();
            $current = BookingKonsultasi::lockForUpdate()->findOrFail($booking->id);
            if (! in_array($current->status, ['menunggu', 'usulan_ulang'], true)) {
                self::tolak('Usulan waktu hanya dapat diberikan pada permintaan yang belum dikonfirmasi.');
            }
            $mulai = self::waktu($tanggal, $jam, $durasi);
            self::pastikanTersedia($current->id, $mulai, $durasi);
            $riwayat = self::riwayat($current, 'Kantor menawarkan waktu lain');
            $current->update(['status' => 'usulan_ulang', 'usulan_tanggal' => $tanggal, 'usulan_jam' => $jam, 'durasi_menit' => $durasi, 'catatan_admin' => $catatan, 'ditangani_oleh' => $pelaku, 'riwayat_jadwal' => $riwayat]);
        }, 3);
    }

    private static function pastikanTersedia(int $id, Carbon $mulai, int $durasi): void
    {
        $akhir = $mulai->copy()->addMinutes($durasi);
        foreach (BookingKonsultasi::where('status', 'dikonfirmasi')->whereDate('tanggal', $mulai->toDateString())->where('id', '!=', $id)->get() as $lain) {
            $awalLain = Carbon::parse($lain->tanggal->toDateString().' '.$lain->jam, 'Asia/Jakarta');
            if ($mulai->lt($awalLain->copy()->addMinutes($lain->durasi_menit)) && $akhir->gt($awalLain)) {
                self::tolak('Waktu bertabrakan dengan konsultasi yang sudah dikonfirmasi. Pilih atau tawarkan waktu lain.');
            }
        }
    }

    private static function riwayat(BookingKonsultasi $booking, string $tindakan): array
    {
        return [...($booking->riwayat_jadwal ?? []), ['tindakan' => $tindakan, 'dicatat_at' => now('Asia/Jakarta')->format('d/m/Y H:i').' WIB', 'tanggal_sebelumnya' => $booking->tanggal->format('d/m/Y'), 'jam_sebelumnya' => substr($booking->jam, 0, 5), 'status_sebelumnya' => $booking->status]];
    }

    private static function tolak(string $pesan): never
    {
        throw ValidationException::withMessages(['jadwal' => $pesan]);
    }
}
