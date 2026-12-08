<?php

namespace App\Models;

use App\Enums\StatusBerkas;
use Illuminate\Database\Eloquent\Model;

class RiwayatBerkas extends Model
{
    protected $table = 'riwayat_berkas';

    protected $fillable = ['berkas_id', 'user_id', 'status', 'catatan', 'tampil_ke_klien'];

    protected function casts(): array
    {
        return ['status' => StatusBerkas::class, 'tampil_ke_klien' => 'boolean'];
    }

    public function berkas()
    {
        return $this->belongsTo(Berkas::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
