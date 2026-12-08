<?php

namespace App\Http\Controllers;

use App\Models\Berkas;
use App\Models\RiwayatBerkas;
use App\Support\PenomoranBerkas;
use App\Support\StatusPelacakan;
use Illuminate\Http\Request;

class CekStatusController extends Controller
{
    public function form()
    {
        return view('publik.cek-status');
    }

    public function periksa(Request $request)
    {
        $data = $request->validate([
            'nomor' => ['required', 'string', 'max:24', 'regex:/^(?:[0-9]{1,12}|[A-Za-z0-9][A-Za-z0-9\-]{1,23})$/'],
            'tahun' => ['required', 'digits:4', 'integer', 'between:1900,'.now('Asia/Jakarta')->year],
        ], [
            'nomor.required' => 'Isi nomor berkas yang diberikan kantor.',
            'nomor.regex' => 'Isi nomor berkas, misalnya 00012, atau kode lama tanpa spasi.',
            'nomor.max' => 'Nomor berkas maksimal 24 karakter.',
            'tahun.required' => 'Isi tahun saat berkas dicatat oleh kantor.',
            'tahun.digits' => 'Tahun terdiri dari 4 angka, misalnya '.now()->year.'.',
            'tahun.integer' => 'Tahun harus berupa angka.',
            'tahun.between' => 'Periksa kembali tahun berkas yang Anda isi.',
        ]);

        $nomor = PenomoranBerkas::normalisasi($data['nomor']);
        $query = Berkas::with('layanan:id,nama')->where('tahun_berkas', (int) $data['tahun']);
        $query->where(ctype_digit($nomor) ? 'nomor_berkas' : 'kode', $nomor);
        // Hanya kolom aman yang diambil: identitas klien, catatan, dan dokumen tidak ikut ke hasil publik.
        $berkas = $query->first(['id', 'nomor_berkas', 'tahun_berkas', 'layanan_id', 'status', 'posisi_berkas', 'target_selesai']);
        if (! $berkas) {
            return back()->withErrors(['nomor' => 'Berkas belum ditemukan. Periksa nomor dan tahunnya, atau hubungi kantor.'])->onlyInput('nomor', 'tahun');
        }

        $events = [];
        foreach (RiwayatBerkas::where('berkas_id', $berkas->id)->where('tampil_ke_klien', true)
            ->orderBy('id')->get(['status', 'created_at']) as $event) {
            $last = array_key_last($events);
            if ($last !== null && $events[$last]['kode'] === $event->status->value) {
                continue;
            }
            $events[] = ['kode' => $event->status->value, 'label' => StatusPelacakan::label($event->status),
                'tanggal' => $event->created_at->copy()->timezone('Asia/Jakarta')->format('d/m/Y H:i').' WIB'];
        }
        $pelacakan = [
            'nomor' => $berkas->nomor_berkas, 'tahun' => $berkas->tahun_berkas,
            'layanan' => $berkas->layanan?->nama ?? 'Pengurusan dokumen',
            'status' => StatusPelacakan::label($berkas->status), 'status_kode' => $berkas->status->value,
            'posisi' => StatusPelacakan::posisi($berkas->status, $berkas->posisi_berkas),
            'penjelasan' => StatusPelacakan::penjelasan($berkas->status),
            'langkah' => StatusPelacakan::langkah($berkas->status),
            'target' => $berkas->target_selesai?->format('d/m/Y'),
            'pembaruan' => $events ? $events[array_key_last($events)]['tanggal'] : null,
            'riwayat' => array_reverse($events),
        ];

        return response()->view('publik.hasil', compact('pelacakan'))
            ->header('Cache-Control', 'no-store, private')->header('X-Robots-Tag', 'noindex, nofollow');
    }
}
