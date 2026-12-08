<?php

namespace App\Models;

use App\Enums\BidangLayanan;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class Layanan extends Model
{
    protected $fillable = ['kategori_id', 'nama', 'slug', 'deskripsi', 'estimasi_hari', 'aktif', 'bidang', 'perlu_pemeriksaan_notaris'];

    protected function casts(): array
    {
        return ['aktif' => 'boolean', 'bidang' => BidangLayanan::class, 'perlu_pemeriksaan_notaris' => 'boolean'];
    }

    public function labelBidang(): string
    {
        return $this->bidang?->label() ?? 'Belum ditentukan';
    }

    // Satu layanan bersama tetap satu baris; filter bidang memasukkannya ke keduanya.
    public function scopeUntukBidang(Builder $query, string $bidang): Builder
    {
        return match ($bidang) {
            'notaris', 'ppat' => $query->whereIn('bidang', [$bidang, BidangLayanan::Bersama->value]),
            'notaris_ppat' => $query->where('bidang', BidangLayanan::Bersama->value),
            'belum' => $query->whereNull('bidang'),
            '' => $query,
            default => throw new \InvalidArgumentException('Bidang layanan tidak valid.'),
        };
    }

    public function kategori()
    {
        return $this->belongsTo(Kategori::class);
    }

    public function berkas()
    {
        return $this->hasMany(Berkas::class);
    }
}
