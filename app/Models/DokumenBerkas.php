<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DokumenBerkas extends Model
{
    protected $table = 'dokumen_berkas';

    protected $fillable = ['berkas_id', 'diunggah_oleh', 'nama_asli', 'path', 'mime', 'ukuran', 'keterangan', 'hasil_pemeriksaan', 'catatan_pemeriksaan', 'diperiksa_oleh', 'diperiksa_at', 'untuk_klien', 'menggantikan_id'];

    protected function casts(): array
    {
        return ['diperiksa_at' => 'datetime', 'untuk_klien' => 'boolean'];
    }

    public function labelPemeriksaan(): string
    {
        return ['belum' => 'Menunggu pemeriksaan', 'diterima' => 'Sudah diperiksa', 'perbaiki' => 'Perlu diperbaiki', 'diganti' => 'Sudah diganti'][$this->hasil_pemeriksaan] ?? 'Menunggu pemeriksaan';
    }

    public function berkas()
    {
        return $this->belongsTo(Berkas::class);
    }

    public function pengunggah()
    {
        return $this->belongsTo(User::class, 'diunggah_oleh');
    }
}
