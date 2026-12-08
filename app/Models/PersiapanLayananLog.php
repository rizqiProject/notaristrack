<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PersiapanLayananLog extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['detail' => 'encrypted:array'];
    }

    public function actor()
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
