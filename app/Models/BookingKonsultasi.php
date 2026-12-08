<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

class BookingKonsultasi extends Model
{
    protected $table = 'booking_konsultasis';

    public const STATUS = [
        'menunggu' => 'Menunggu konfirmasi',
        'usulan_ulang' => 'Menunggu persetujuan waktu',
        'kedaluwarsa' => 'Kedaluwarsa',
        'dikonfirmasi' => 'Dikonfirmasi',
        'selesai' => 'Selesai',
        'ditolak' => 'Ditolak',
        'dibatalkan' => 'Dibatalkan',
    ];

    // Perubahan status yang boleh dilakukan notaris/staf
    public const TRANSISI = [
        'menunggu' => ['dikonfirmasi', 'ditolak'],
        'usulan_ulang' => ['ditolak'],
        'dikonfirmasi' => ['selesai', 'ditolak'],
    ];

    protected $fillable = [
        'kode', 'user_id', 'layanan_id', 'tanggal', 'jam',
        'status', 'catatan', 'catatan_admin', 'ditangani_oleh',
        'usulan_tanggal', 'usulan_jam', 'durasi_menit', 'riwayat_jadwal',
    ];

    protected function casts(): array
    {
        return ['tanggal' => 'date', 'usulan_tanggal' => 'date', 'riwayat_jadwal' => 'array', 'durasi_menit' => 'integer'];
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function layanan()
    {
        return $this->belongsTo(Layanan::class);
    }

    public function penangani()
    {
        return $this->belongsTo(User::class, 'ditangani_oleh');
    }

    // Permintaan tetap dapat ditangani sampai waktu yang diajukan tiba.
    public function batasKonfirmasi()
    {
        $tanggal = $this->status === 'usulan_ulang' && $this->usulan_tanggal ? $this->usulan_tanggal : $this->tanggal;
        $jam = $this->status === 'usulan_ulang' && $this->usulan_jam ? $this->usulan_jam : $this->jam;

        return Carbon::parse($tanggal->toDateString().' '.$jam, 'Asia/Jakarta');
    }
}
