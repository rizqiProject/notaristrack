<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PanduanLayanan extends Model
{
    public const GROUPS = [
        'notaris' => 'Notaris', 'ppat' => 'PPAT', 'pertanahan' => 'Administrasi Pertanahan',
        'internasional' => 'Dokumen untuk Luar Negeri', 'usaha' => 'Administrasi Usaha',
    ];

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['body' => 'array', 'published' => 'boolean', 'reviewed_at' => 'datetime'];
    }

    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    public function layanan()
    {
        return $this->belongsTo(Layanan::class);
    }

    public function reviewer()
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    public function groupLabel(): string
    {
        return self::GROUPS[$this->kelompok] ?? $this->kelompok;
    }

    public function isRujukanAhu(): bool
    {
        return str_starts_with((string) $this->slug, 'rujukan-ahu-');
    }

    public function scopePublished($query)
    {
        return $query->where('published', true)->where('slug', 'not like', 'rujukan-ahu-%');
    }
}
