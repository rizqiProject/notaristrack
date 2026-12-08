{{-- Tiga langkah pemulihan akun, mendatar di dalam kartu. $aktif: langkah yang sedang dijalani (1–3). --}}
@php
  $daftarLangkah = [1 => 'Isi email', 2 => 'Buka tautan', 3 => 'Sandi baru'];
  $isi = ['1' => '0', '2' => '.5', '3' => '1'][(string) $aktif] ?? '0';
@endphp
<ol class="lp-langkah" aria-label="Langkah memulihkan akun" style="--la-isi: {{ $isi }}">
  @foreach($daftarLangkah as $nomor => $judul)
    <li class="{{ $nomor < $aktif ? 'is-selesai' : ($nomor === $aktif ? 'is-aktif' : '') }}" @if($nomor === $aktif) aria-current="step" @endif>
      <span class="lp-titik" aria-hidden="true">
        @if($nomor < $aktif)
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.8" stroke-linecap="round" stroke-linejoin="round"><path d="m5 12.5 4.5 4.5L19 7.5"/></svg>
        @else
          {{ $nomor }}
        @endif
      </span>
      <span>{{ $judul }}<span class="sr-only">{{ $nomor < $aktif ? ' (selesai)' : ($nomor === $aktif ? ' (langkah saat ini)' : '') }}</span></span>
    </li>
  @endforeach
</ol>
