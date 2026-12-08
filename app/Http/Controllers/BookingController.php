<?php

namespace App\Http\Controllers;

use App\Models\BookingKonsultasi;
use App\Support\AgendaKonsultasi;
use App\Support\JanjiKonsultasi;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class BookingController extends Controller
{
    public function index(Request $request)
    {
        JanjiKonsultasi::kedaluwarsakan();
        $q = trim((string) $request->query('q', ''));
        $status = (string) $request->query('status', '');

        $query = BookingKonsultasi::with(['user', 'layanan'])->latest('id');

        if ($q !== '') {
            $query->where(function ($w) use ($q) {
                $w->where('kode', 'like', '%'.$q.'%')
                    ->orWhereHas('user', function ($u) use ($q) {
                        $u->where('name', 'like', '%'.$q.'%');
                    });
            });
        }

        if (array_key_exists($status, BookingKonsultasi::STATUS)) {
            $query->where('status', $status);
        }

        $items = $query->paginate(15)->withQueryString();

        return view('booking.index', ['items' => $items, 'q' => $q, 'status' => $status]);
    }

    public function updateStatus(Request $request, BookingKonsultasi $booking)
    {
        JanjiKonsultasi::kedaluwarsakan($booking->user_id);
        $booking->refresh();
        $boleh = BookingKonsultasi::TRANSISI[$booking->status] ?? [];

        if (count($boleh) === 0) {
            return back()->with('gagal', 'Janji ini sudah final, statusnya tidak bisa diubah lagi.');
        }

        $data = $request->validate([
            'status' => ['required', Rule::in($boleh)],
            'catatan_admin' => ['nullable', 'string', 'max:300'],
            'durasi_menit' => ['nullable', 'integer', 'min:15', 'max:240'],
        ], [
            'status.required' => 'Pilih status baru.',
            'status.in' => 'Perubahan status itu tidak diizinkan untuk janji ini.',
            'catatan_admin.max' => 'Catatan maksimal 300 karakter.',
        ]);

        $catatan = trim((string) ($data['catatan_admin'] ?? ''));

        if ($data['status'] === 'ditolak' && $catatan === '') {
            return back()->with('gagal', 'Isi alasan penolakan pada kolom catatan.');
        }

        if ($data['status'] === 'dikonfirmasi') {
            AgendaKonsultasi::konfirmasi($booking, auth()->id(), $catatan ?: null, (int) ($data['durasi_menit'] ?? $booking->durasi_menit));

            return back()->with('sukses', 'Jadwal konsultasi dikonfirmasi.');
        }

        $tersimpan = BookingKonsultasi::whereKey($booking->id)->where('status', $booking->status)->update([
            'status' => $data['status'],
            'catatan_admin' => $catatan === '' ? $booking->catatan_admin : $catatan,
            'ditangani_oleh' => auth()->id(),
        ]);

        if (! $tersimpan) {
            return back()->with('gagal', 'Permintaan sudah berubah. Muat ulang halaman sebelum melanjutkan.');
        }

        return back()->with('sukses', 'Status janji '.$booking->kode.' diubah menjadi '.BookingKonsultasi::STATUS[$data['status']].'.');
    }

    public function usulkan(Request $request, BookingKonsultasi $booking)
    {
        $v = $request->validate(['tanggal' => 'required|date_format:Y-m-d', 'jam' => 'required|date_format:H:i', 'durasi_menit' => 'required|integer|min:15|max:240', 'catatan' => 'required|string|max:300']);
        AgendaKonsultasi::usulkan($booking, $request->user()->id, $v['tanggal'], $v['jam'], (int) $v['durasi_menit'], $v['catatan']);

        return back()->with('sukses', 'Usulan waktu tersimpan. Klien perlu menyetujuinya sebelum jadwal dikonfirmasi.');
    }
}
