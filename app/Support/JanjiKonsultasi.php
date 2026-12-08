<?php

namespace App\Support;

use App\Models\BookingKonsultasi;

class JanjiKonsultasi
{
    public static function kedaluwarsakan(?int $userId = null): int
    {
        $jumlah = 0;
        BookingKonsultasi::whereIn('status', ['menunggu', 'usulan_ulang'])
            ->when($userId !== null, fn ($query) => $query->where('user_id', $userId))
            ->chunkById(100, function ($items) use (&$jumlah) {
                foreach ($items as $booking) {
                    if ($booking->batasKonfirmasi()->lessThanOrEqualTo(now('Asia/Jakarta'))) {
                        $jumlah += BookingKonsultasi::whereKey($booking->id)->where('status', $booking->status)->whereDate('tanggal', $booking->tanggal->toDateString())->where('jam', $booking->jam)->where('usulan_tanggal', $booking->usulan_tanggal?->toDateString())->where('usulan_jam', $booking->usulan_jam)->where('updated_at', $booking->updated_at)->update(['status' => 'kedaluwarsa', 'updated_at' => now()]);
                    }
                }
            });

        return $jumlah;
    }
}
