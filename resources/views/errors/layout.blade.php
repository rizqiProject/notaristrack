{{--
  Kerangka halaman error. Sengaja mandiri: tidak memakai route(), auth(),
  atau basis data, supaya tetap tampil saat bagian lain aplikasi bermasalah.
  Parameter section: kode, judul, ket, aksi (opsional).
--}}
<!DOCTYPE html>
<html lang="id">
<head>
  <title>@yield('judul') — {{ config('kantor.nama_pendek', 'Kantor Notaris') }}</title>
  @include('partials.studio-head')
  {{-- Tema putih yang sama dengan halaman publik --}}
  <link rel="stylesheet" href="{{ asset('css/tema-putih.css') }}?v=20261206-7">
  <meta name="robots" content="noindex">
</head>
<body class="site sx-public">
  <header class="site-header">
    <div class="wrap site-header-inner">
      <a class="site-brand" href="{{ url('/') }}">@include('partials.sx-brand')</a>
    </div>
  </header>

  <main id="konten-utama" class="error-page">
    <div class="wrap">
      <div class="error-sheet">
        <p class="error-code" aria-hidden="true">@yield('kode')</p>
        <p class="kicker">Kode {{ trim($__env->yieldContent('kode')) }}</p>
        <h1>@yield('judul')</h1>
        <p class="error-lead">@yield('ket')</p>
        <div class="btn-row">
          @hasSection('aksi')
            @yield('aksi')
          @else
            <a class="btn" href="{{ url('/') }}">Kembali ke beranda</a>
            <a class="btn btn-soft" href="{{ url('/cek-status') }}">Cek berkas</a>
          @endif
        </div>
        <p class="error-help">
          Perlu bantuan? Hubungi kantor di
          <a href="https://wa.me/{{ config('kantor.wa') }}" target="_blank" rel="noopener noreferrer">{{ config('kantor.telepon') }}</a>
          pada hari kerja, Senin–Jumat, 08.00–17.00 WIB.
        </p>
      </div>
    </div>
  </main>
</body>
</html>
