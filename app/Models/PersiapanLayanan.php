<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PersiapanLayanan extends Model
{
    public const STATUSES = ['persiapan' => 'Persiapan dokumen', 'diproses' => 'Sedang dikerjakan', 'menunggu' => 'Menunggu tindak lanjut', 'selesai' => 'Hasil lengkap'];

    public const WAITING = ['klien' => 'Klien', 'kantor' => 'Kantor', 'instansi' => 'Instansi', 'pihak_lain' => 'Pihak lain'];

    public const REVIEWS = ['belum' => 'Belum diperiksa', 'diterima' => 'Sudah diterima', 'perbaiki' => 'Perlu diperbaiki', 'terverifikasi' => 'Sesuai hasil pemeriksaan', 'tidak_relevan' => 'Tidak diperlukan pada kasus ini'];

    public const STAGES = ['belum' => 'Belum dimulai', 'berjalan' => 'Sedang dikerjakan', 'menunggu' => 'Menunggu', 'selesai' => 'Selesai', 'tidak_relevan' => 'Di luar penugasan'];

    protected $guarded = ['id'];

    protected $hidden = ['internal_note'];

    protected function casts(): array
    {
        return ['snapshot' => 'array', 'answers' => 'encrypted:array', 'checklist' => 'array', 'stages' => 'array', 'follow_up_at' => 'date', 'waiting_since' => 'datetime'];
    }

    public function getRouteKeyName(): string
    {
        return 'uuid';
    }

    public function owner()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function assignee()
    {
        return $this->belongsTo(User::class, 'assigned_to');
    }

    public function panduan()
    {
        return $this->belongsTo(PanduanLayanan::class, 'panduan_layanan_id');
    }

    public function berkas()
    {
        return $this->belongsTo(Berkas::class);
    }

    public function logs()
    {
        return $this->hasMany(PersiapanLayananLog::class)->latest('id');
    }

    public function scopeVisibleTo($query, User $user)
    {
        return $user->isKlien() ? $query->where('user_id', $user->id) : $query;
    }

    public function verifiedCount(): int
    {
        return count(array_filter($this->checklist ?? [], fn ($row) => in_array($row['review'], ['terverifikasi', 'tidak_relevan'], true)));
    }

    public function completedStageCount(): int
    {
        return count(array_filter($this->stages ?? [], fn ($row) => in_array($row['state'], ['selesai', 'tidak_relevan'], true)));
    }

    public function activeLabel(): string
    {
        foreach ($this->snapshot['body']['stages'] as $stage) {
            if ($stage['id'] === $this->active_stage) {
                return $stage['label'];
            }
        }

        return 'Tahap belum ditentukan';
    }
}
