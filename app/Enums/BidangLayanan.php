<?php

namespace App\Enums;

use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

enum BidangLayanan: string
{
    case Notaris = 'notaris';
    case PPAT = 'ppat';
    case Bersama = 'notaris_ppat';

    public function label(): string
    {
        return match ($this) {
            self::Notaris => 'Notaris',
            self::PPAT => 'PPAT',
            self::Bersama => 'Notaris / PPAT',
        };
    }

    public static function pilihanFilter(): array
    {
        return [
            'notaris' => 'Notaris (termasuk layanan bersama)',
            'ppat' => 'PPAT (termasuk layanan bersama)',
            'notaris_ppat' => 'Layanan bersama saja',
            'belum' => 'Belum ditentukan',
        ];
    }

    public static function filter(Request $request): string
    {
        $data = $request->validate([
            'bidang' => ['nullable', 'string', Rule::in(array_keys(self::pilihanFilter()))],
        ], ['bidang.in' => 'Bidang layanan tidak valid.']);

        return $data['bidang'] ?? '';
    }
}
