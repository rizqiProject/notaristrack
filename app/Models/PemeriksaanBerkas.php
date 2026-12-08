<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PemeriksaanBerkas extends Model
{
    protected $table = 'pemeriksaan_berkas';

    protected $fillable = ['berkas_id', 'user_id', 'versi_bahan', 'tindakan', 'catatan'];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function berkas()
    {
        return $this->belongsTo(Berkas::class);
    }

    public function label(): string
    {
        return ['diajukan' => 'Diajukan untuk pemeriksaan', 'disetujui' => 'Disetujui untuk tahap berikutnya', 'perbaiki' => 'Perlu perbaikan', 'bahan_berubah' => 'Bahan pemeriksaan diperbarui'][$this->tindakan] ?? 'Catatan pemeriksaan';
    }
}
