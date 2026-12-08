<?php

namespace App\Http\Controllers;

use App\Enums\StatusBerkas;
use App\Models\Berkas;
use App\Models\BookingKonsultasi;
use App\Models\DokumenBerkas;
use App\Models\PersiapanLayanan;
use App\Support\JanjiKonsultasi;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();
        if ($user->isNotaris()) {
            return app(PemeriksaanBerkasController::class)->index($request);
        }
        $hariIni = now('Asia/Jakarta')->toDateString();
        $selesai = [StatusBerkas::Selesai->value, StatusBerkas::Diserahkan->value];
        JanjiKonsultasi::kedaluwarsakan($user->isKlien() ? $user->id : null);
        if ($user->isKlien()) {
            $berkas = Berkas::with('layanan')->where('klien_id', $user->id);
            $persiapan = PersiapanLayanan::visibleTo($user)->with(['panduan', 'assignee']);
            $actions = (clone $berkas)->where(fn ($w) => $w->where('status', StatusBerkas::MenungguKlien->value)->orWhereHas('dokumen', fn ($d) => $d->where('untuk_klien', true)->where('hasil_pemeriksaan', 'perbaiki')))->latest('updated_at')->limit(8)->get();
            $preparations = (clone $persiapan)->where('status', '!=', 'selesai')->latest('updated_at')->get();
            $actionPreparations = $preparations->filter(function ($item) {
                foreach ($item->snapshot['body']['documents'] as $document) {
                    $row = $item->checklist[$document['id']] ?? [];
                    if (($row['review'] ?? '') === 'perbaiki') {
                        return true;
                    }
                    if (! $document['conditional'] && ($row['ready'] ?? 'belum') === 'belum'
                        && ! in_array($row['review'] ?? '', ['terverifikasi', 'tidak_relevan'], true)) {
                        return true;
                    }
                }

                return $item->status === 'menunggu' && $item->waiting_on === 'klien';
            })->take(8);

            return view('dashboard', [
                'office' => false, 'saya' => false,
                'bookingActions' => BookingKonsultasi::where('user_id', $user->id)->where('status', 'usulan_ulang')->orderBy('usulan_tanggal')->orderBy('usulan_jam')->get(),
                'stats' => [
                    ['label' => 'Berkas berjalan', 'value' => (clone $berkas)->whereNotIn('status', $selesai)->count(), 'url' => route('klien.berkas.index', ['kondisi' => 'aktif'])],
                    ['label' => 'Pengurusan selesai', 'value' => (clone $berkas)->whereIn('status', $selesai)->count(), 'url' => route('klien.berkas.index', ['kondisi' => 'selesai'])],
                    ['label' => 'Persiapan tersimpan', 'value' => (clone $persiapan)->count(), 'url' => route('persiapan.index')],
                ],
                'actionCases' => $actions, 'actionPreparations' => $actionPreparations,
                'cases' => (clone $berkas)->latest('updated_at')->limit(6)->get(),
                'followups' => collect(),
                'bookings' => BookingKonsultasi::with('layanan')->where('user_id', $user->id)
                    ->whereIn('status', ['menunggu', 'usulan_ulang', 'dikonfirmasi'])->where(fn ($w) => $w->whereDate('tanggal', '>=', $hariIni)->orWhereDate('usulan_tanggal', '>=', $hariIni))
                    ->orderBy('tanggal')->orderBy('jam')->limit(4)->get(),
            ]);
        }
        $saya = $request->boolean('saya');
        $berkas = Berkas::with(['klien', 'layanan', 'staf'])->when($saya, fn ($q) => $q->where('staf_id', $user->id));
        $persiapan = PersiapanLayanan::with(['owner', 'assignee'])->when($saya, fn ($q) => $q->where('assigned_to', $user->id));
        $active = (clone $berkas)->whereNotIn('status', $selesai);

        return view('dashboard', [
            'office' => true, 'saya' => $saya,
            'unggahan' => DokumenBerkas::with('berkas.klien')->where('hasil_pemeriksaan', 'belum')->whereHas('berkas', fn ($q) => $q->whereNotIn('status', $selesai)->when($saya, fn ($w) => $w->where('staf_id', $user->id)))->oldest()->limit(8)->get(),
            'perbaikan' => (clone $active)->where('status_pemeriksaan', 'perlu_perbaikan')->latest('diperiksa_at')->limit(8)->get(),
            'stats' => [
                ['label' => 'Berkas berjalan', 'value' => (clone $active)->count(), 'url' => route('berkas.index')],
                ['label' => 'Menunggu kelengkapan', 'value' => (clone $active)->where('status', StatusBerkas::MenungguKlien->value)->count(), 'url' => route('berkas.index', ['status' => StatusBerkas::MenungguKlien->value])],
                ['label' => 'Melewati perkiraan', 'value' => (clone $active)->whereDate('target_selesai', '<', $hariIni)->count(), 'url' => route('berkas.index', ['terlambat' => 1])],
                ['label' => 'Tindak lanjut jatuh tempo', 'value' => (clone $persiapan)->where('status', '!=', 'selesai')->whereDate('follow_up_at', '<=', $hariIni)->count(), 'url' => route('persiapan.index', ['followup' => 'due'])],
            ],
            'cases' => (clone $active)->orderByRaw('CASE WHEN target_selesai IS NULL THEN 1 ELSE 0 END')->orderBy('target_selesai')->latest('updated_at')->limit(8)->get(),
            'followups' => (clone $persiapan)->where('status', '!=', 'selesai')->whereDate('follow_up_at', '<=', $hariIni)->orderBy('follow_up_at')->limit(8)->get(),
            'actionCases' => collect(), 'actionPreparations' => collect(),
            'bookings' => BookingKonsultasi::with(['user', 'layanan'])->whereIn('status', ['menunggu', 'usulan_ulang'])
                ->when($saya, fn ($q) => $q->where('ditangani_oleh', $user->id))->oldest('created_at')->limit(4)->get(),
        ]);
    }
}
