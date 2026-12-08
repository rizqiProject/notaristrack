{{--
  Chip status berkas. Parameter: $status (StatusBerkas), $labelStatus (opsional).
  Nada warna: kuning = menunggu pihak lain, hijau = selesai, hijau arsip = sedang berjalan.
--}}
@php
  $nadaStatus = match ($status->value) {
      'selesai', 'diserahkan' => 'selesai',
      'menunggu_klien' => 'tunggu',
      default => null,
  };
@endphp
<span class="status-chip" @if($nadaStatus) data-tone="{{ $nadaStatus }}" @endif>{{ $labelStatus ?? $status->label() }}</span>
