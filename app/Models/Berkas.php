<?php

namespace App\Models;

use App\Enums\StatusBerkas;
use App\Support\PenomoranBerkas;
use Illuminate\Database\Eloquent\Model;

class Berkas extends Model
{
    protected $table = 'berkas';

    protected $fillable = [
        'kode', 'pin', 'klien_id', 'layanan_id', 'staf_id',
        'status', 'target_selesai', 'selesai_at', 'catatan_internal', 'nomor_berkas_bpn', 'posisi_berkas',
        'perlu_pemeriksaan_notaris', 'versi_bahan', 'status_pemeriksaan', 'versi_diajukan',
        'versi_disetujui', 'diajukan_at', 'diperiksa_at', 'diperiksa_oleh', 'catatan_pemeriksaan',
    ];

    protected $hidden = ['pin', 'catatan_internal', 'catatan_pemeriksaan'];

    protected function casts(): array
    {
        return [
            'status' => StatusBerkas::class,
            'target_selesai' => 'date',
            'selesai_at' => 'datetime',
            'pin' => 'hashed',
            'perlu_pemeriksaan_notaris' => 'boolean',
            'versi_bahan' => 'integer',
            'versi_diajukan' => 'integer',
            'versi_disetujui' => 'integer',
            'diajukan_at' => 'datetime',
            'diperiksa_at' => 'datetime',
        ];
    }

    public function klien()
    {
        return $this->belongsTo(User::class, 'klien_id');
    }

    public function staf()
    {
        return $this->belongsTo(User::class, 'staf_id');
    }

    public function layanan()
    {
        return $this->belongsTo(Layanan::class);
    }

    public function riwayat()
    {
        return $this->hasMany(RiwayatBerkas::class)->latest();
    }

    public function dokumen()
    {
        return $this->hasMany(DokumenBerkas::class);
    }

    public function persiapan()
    {
        return $this->hasMany(PersiapanLayanan::class);
    }

    public function pemeriksaan()
    {
        return $this->hasMany(PemeriksaanBerkas::class)->latest('id');
    }

    public function pemeriksa()
    {
        return $this->belongsTo(User::class, 'diperiksa_oleh');
    }

    public function pemeriksaanBerlaku(): bool
    {
        return $this->status_pemeriksaan === 'disetujui' && $this->versi_disetujui === $this->versi_bahan;
    }

    public function labelPemeriksaan(): string
    {
        return ['belum_diajukan' => 'Belum diajukan', 'menunggu' => 'Menunggu pemeriksaan', 'perlu_perbaikan' => 'Perlu perbaikan', 'disetujui' => 'Disetujui untuk tahap berikutnya'][$this->status_pemeriksaan] ?? 'Belum diajukan';
    }

    /** Dipanggil di dalam transaksi setelah baris berkas dikunci. */
    public function bahanBerubah(int $pelaku, string $alasan): void
    {
        $pernahDiajukan = $this->status_pemeriksaan !== 'belum_diajukan';
        $this->versi_bahan = ($this->versi_bahan ?? 1) + 1;
        $this->status_pemeriksaan = 'belum_diajukan';
        $this->versi_diajukan = null;
        $this->versi_disetujui = null;
        $this->diajukan_at = null;
        $this->diperiksa_at = null;
        $this->diperiksa_oleh = null;
        $this->catatan_pemeriksaan = null;
        $this->save();
        if ($pernahDiajukan) {
            $this->pemeriksaan()->create(['user_id' => $pelaku, 'versi_bahan' => $this->versi_bahan, 'tindakan' => 'bahan_berubah', 'catatan' => $alasan]);
        }
    }

    // UI-PELACAKAN: nomor otomatis
    protected static function booted(): void
    {
        static::creating(function (self $berkas) {
            if ($berkas->nomor_berkas !== null && $berkas->tahun_berkas !== null) {
                return;
            }
            $pair = PenomoranBerkas::berikut($berkas->created_at);
            $berkas->nomor_berkas = $pair['nomor'];
            $berkas->tahun_berkas = $pair['tahun'];
        });
    }

    public function nomorTampil(): string
    {
        return $this->nomor_berkas !== null ? $this->nomor_berkas.' / '.$this->tahun_berkas : $this->kode;
    }

    public function isSelesai(): bool
    {
        return in_array($this->status, [StatusBerkas::Selesai, StatusBerkas::Diserahkan], true);
    }

    public function isTerlambat(): bool
    {
        return $this->target_selesai !== null
            && $this->target_selesai->lt(today())
            && $this->isSelesai() === false;
    }
}
