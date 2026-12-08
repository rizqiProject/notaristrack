{{--
  Chip status konsultasi. Parameter: $status (string kunci BookingKonsultasi::STATUS).
  Nada sama dengan chip berkas: kuning = menunggu pihak lain, hijau = selesai,
  merah = ditolak, netral = ditutup tanpa pertemuan, hijau arsip = terjadwal.
--}}
@php
  $nadaBooking = match ($status) {
      'menunggu', 'usulan_ulang' => 'tunggu',
      'selesai' => 'selesai',
      'ditolak' => 'bahaya',
      'dibatalkan', 'kedaluwarsa' => 'netral',
      default => null,
  };
@endphp
<span class="status-chip" @if($nadaBooking) data-tone="{{ $nadaBooking }}" @endif>{{ \App\Models\BookingKonsultasi::STATUS[$status] ?? $status }}</span>
