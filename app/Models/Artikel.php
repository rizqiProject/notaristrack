<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Artikel extends Model
{
    protected $table = 'artikels';

    protected $fillable = ['judul', 'slug', 'ringkasan', 'isi', 'status', 'diterbitkan_at', 'penulis_id', 'dibuat_dengan_ai'];

    protected function casts(): array
    {
        return [
            'diterbitkan_at' => 'datetime',
            'dibuat_dengan_ai' => 'boolean',
        ];
    }

    public function penulis()
    {
        return $this->belongsTo(User::class, 'penulis_id');
    }

    public function scopeTerbit($query)
    {
        return $query->where('status', 'terbit');
    }
}
