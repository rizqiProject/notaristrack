<?php

namespace App\Models;

use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    use Notifiable;

    protected $attributes = ['login_aktif' => true];

    protected $fillable = [
        'name', 'username', 'email', 'password', 'role', 'no_telp', 'alamat', 'login_aktif',
    ];

    protected $hidden = ['password', 'remember_token'];

    protected function casts(): array
    {
        return ['password' => 'hashed', 'login_aktif' => 'boolean'];
    }

    public function isNotaris(): bool
    {
        return $this->role === 'notaris';
    }

    public function isKantor(): bool
    {
        return $this->isNotaris() || $this->isStaf();
    }

    public function getLabelPeranAttribute(): string
    {
        return ['notaris' => 'Notaris/PPAT', 'staf' => 'Staf', 'klien' => 'Klien'][$this->role] ?? 'Peran belum ditetapkan';
    }

    public function isStaf(): bool
    {
        return $this->role === 'staf';
    }

    public function isKlien(): bool
    {
        return $this->role === 'klien';
    }
}
