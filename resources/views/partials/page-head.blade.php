{{--
  Kepala halaman seragam untuk halaman publik.
  Dipakai dengan @include, bukan komponen, jadi tidak memakai @props.

  Parameter:
    judul     (wajib)  judul halaman
    ket                satu paragraf penjelas
    kicker             label register kecil di atas judul
    induk, indukUrl    remah roti: Beranda / induk / judul
    remah              teks remah terakhir bila berbeda dari judul
--}}
@php
    $judul = $judul ?? '';
    $ket = $ket ?? null;
    $kicker = $kicker ?? null;
    $induk = $induk ?? null;
    $indukUrl = $indukUrl ?? null;
    $remah = $remah ?? $judul;
@endphp

<header class="page-head">
  {{-- Hiasan guilloche digambar oleh kantor.js; kosong bila JavaScript tidak berjalan --}}
  <div data-guilloche="roset" aria-hidden="true"></div>
  <div data-guilloche="pita" aria-hidden="true"></div>
  <div class="wrap">
    @if($induk)
      <nav class="crumb" aria-label="Lokasi halaman">
        <a href="{{ route('home') }}">Beranda</a>
        <span aria-hidden="true">/</span>
        @if($indukUrl)
          <a href="{{ $indukUrl }}">{{ $induk }}</a>
          <span aria-hidden="true">/</span>
        @endif
        <span aria-current="page">{{ $remah }}</span>
      </nav>
    @endif

    @if($kicker)
      <p class="kicker reveal">{{ $kicker }}</p>
    @endif

    <h1 class="reveal" style="--d:60ms">{{ $judul }}</h1>

    @if($ket)
      <p class="page-lead reveal" style="--d:120ms">{{ $ket }}</p>
    @endif
  </div>
</header>
