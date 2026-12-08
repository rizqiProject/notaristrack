@php
  $u = auth()->user();
  $office = $u->isKantor();

  // Menu utama. Struktur dan hak akses sama dengan versi sebelumnya.
  // Urutan menu mengikuti urutan kerja: jadwal, kelengkapan, berkas.
  $menu = [['dashboard', $u->isNotaris() ? 'Pemeriksaan' : ($office ? 'Pekerjaan hari ini' : 'Ringkasan'), 'grid', 'dashboard,pemeriksaan.*',
    $u->isNotaris() ? 'Berkas yang menunggu keputusan Anda' : ($office ? 'Yang perlu ditangani hari ini' : 'Kabar pengurusan Anda')]];
  if ($office) {
    $menu = array_merge($menu, [
      ['booking.index', 'Jadwal konsultasi', 'calendar', 'booking.*', 'Permintaan janji temu dari klien'],
      ['persiapan.index', 'Kelengkapan dokumen', 'check-circle', 'persiapan.*', 'Daftar periksa dokumen sebelum dan selama pengurusan'],
      ['berkas.index', 'Berkas pengurusan', 'folder', 'berkas.*', 'Semua berkas kantor dan tahapnya'],
    ]);
  } else {
    $menu = array_merge($menu, [
      ['klien.booking.index', 'Jadwal konsultasi', 'calendar', 'klien.booking.*', 'Janji temu dengan kantor'],
      ['persiapan.index', 'Kelengkapan dokumen', 'check-circle', 'persiapan.*', 'Dokumen yang perlu Anda siapkan'],
      ['klien.berkas.index', 'Pengurusan saya', 'folder', 'klien.berkas.*', 'Berkas Anda dan tahapnya'],
    ]);
  }
  $pengelolaan = [
    ['laporan.index', 'Laporan kantor', 'chart', 'laporan.*'],
    ['artikel.kelola.index', 'Artikel kantor', 'document', 'artikel.kelola.*'],
    ['asisten.staf.index', 'Bantuan penulisan', 'chat', 'asisten.staf.*'],
  ];
  if ($u->isNotaris()) {
    $pengelolaan = array_merge($pengelolaan, [
      ['kantor.pengguna.index', 'Pengguna & akses', 'users', 'kantor.pengguna.*'],
      ['kantor.layanan.index', 'Layanan kantor', 'folder', 'kantor.layanan.*'],
      ['kantor.kategori.index', 'Kategori layanan', 'grid', 'kantor.kategori.*'],
    ]);
  }
  $bukaPengelolaan = request()->routeIs('kantor.pengguna.*', 'kantor.layanan.*', 'kantor.kategori.*', 'laporan.*', 'asisten.staf.*', 'artikel.kelola.*');
  $bukaAkun = request()->routeIs('profil', 'password.ubah');
  $bukaRujukan = request()->routeIs('panduan.kelola.*', 'kantor.rujukan');
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
  <title>@yield('title','Ringkasan') — {{ config('kantor.nama_pendek') }}</title>
  @include('partials.studio-head')
  <link rel="stylesheet" href="{{ asset('css/portal.css') }}?v=20261116-9">
</head>
<body class="app nx-workspace">
<script>try{if(localStorage.getItem('rk-ciut')==='1'&&window.innerWidth>1023)document.body.classList.add('rk-ciut')}catch(e){}</script>
<a class="nx-skip" href="#konten-utama">Lewati ke konten utama</a>
<div class="rk-muat" data-rk-muat aria-hidden="true"></div>
<div class="nx-scrim" data-nx-scrim hidden></div>

<aside class="app-sidebar" id="sidebar" aria-label="Navigasi portal">
  <a class="app-brand" href="{{ route('dashboard') }}">
    <svg class="brand-mark" viewBox="0 0 48 48" aria-hidden="true" focusable="false">
      <circle class="brand-mark-dasar" cx="24" cy="24" r="24"/>
      <circle class="brand-mark-cincin" cx="24" cy="24" r="20.500"/>
      <circle class="brand-mark-titik" cx="24" cy="24" r="17.500"/>
      <text x="24" y="24" dy=".34em" text-anchor="middle">AB</text>
    </svg>
    <span class="app-brand-text">
      <strong>Aries Buwana</strong>
      <small>{{ config('kantor.gelar') }}</small>
      <small>{{ $office ? 'Ruang kerja kantor' : 'Ruang klien' }}</small>
    </span>
  </a>

  <nav class="app-nav" aria-label="Menu portal">
    @foreach($menu as [$rute, $label, $ikon, $aktif, $ket])
      <a class="app-link" href="{{ route($rute) }}" title="{{ $ket }}" @if(request()->routeIs(...explode(',', $aktif))) aria-current="page" @endif>
        @include('partials.ui-icon',['name'=>$ikon])<span>{{ $label }}</span>
      </a>
    @endforeach

    @if($office)
      <details class="app-nav-more" @if($bukaRujukan) open @endif>
        <summary>Panduan dan rujukan</summary>
        @if($u->isNotaris())
          <a class="app-link" href="{{ route('panduan.kelola.index') }}" title="Isi halaman persyaratan di situs" @if(request()->routeIs('panduan.kelola.*')) aria-current="page" @endif>
            @include('partials.ui-icon',['name'=>'document'])<span>Kelola panduan</span>
          </a>
        @endif
        <a class="app-link" href="{{ route('kantor.rujukan') }}" title="Tanya jawab AHU untuk bahan penjelasan" @if(request()->routeIs('kantor.rujukan')) aria-current="page" @endif>
          @include('partials.ui-icon',['name'=>'search'])<span>Rujukan AHU</span>
        </a>
        <a class="app-link app-link-luar" href="{{ route('panduan.index') }}" title="Membuka halaman persyaratan di situs kantor">
          @include('partials.ui-icon',['name'=>'globe'])<span>Persyaratan di situs</span>
        </a>
      </details>

      <details class="app-nav-more" @if($bukaPengelolaan) open @endif>
        <summary>Pengelolaan kantor</summary>
        @foreach($pengelolaan as [$rute, $label, $ikon, $aktif])
          <a class="app-link" href="{{ route($rute) }}" @if(request()->routeIs($aktif)) aria-current="page" @endif>
            @include('partials.ui-icon',['name'=>$ikon])<span>{{ $label }}</span>
          </a>
        @endforeach
      </details>
    @else
      <a class="app-link app-link-luar" href="{{ route('panduan.index') }}" title="Membuka halaman persyaratan di situs kantor">
        @include('partials.ui-icon',['name'=>'globe'])<span>Layanan &amp; persyaratan</span>
      </a>
    @endif

    <details class="app-nav-more" @if($bukaAkun) open @endif>
      <summary>Akun saya</summary>
      <a class="app-link" href="{{ route('profil') }}" @if(request()->routeIs('profil')) aria-current="page" @endif>
        @include('partials.ui-icon',['name'=>'user'])<span>Profil saya</span>
      </a>
      <a class="app-link" href="{{ route('password.ubah') }}" @if(request()->routeIs('password.ubah')) aria-current="page" @endif>
        @include('partials.ui-icon',['name'=>'lock'])<span>Kata sandi</span>
      </a>
    </details>
  </nav>

  <div class="app-user">
    <a href="{{ route('profil') }}">
      <span class="app-avatar" aria-hidden="true">{{ mb_strtoupper(mb_substr($u->name, 0, 1)) }}</span>
      <span><strong>{{ $u->name }}</strong><small>{{ $u->label_peran }}</small></span>
    </a>
    <form method="POST" action="{{ route('logout') }}">
      @csrf
      <button class="app-logout" aria-label="Keluar dari akun" title="Keluar">@include('partials.ui-icon',['name'=>'logout'])</button>
    </form>
  </div>
</aside>

<div class="app-shell nx-shell">
  <header class="app-topbar">
    <button class="app-toggle" type="button" data-nx-sidebar aria-expanded="false" aria-controls="sidebar" aria-label="Buka menu portal">
      @include('partials.ui-icon',['name'=>'menu'])
    </button>
    <button class="app-ciut" type="button" data-rk-ciut aria-pressed="false" aria-label="Ciutkan menu samping" title="Ciutkan atau lebarkan menu">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="4" width="18" height="16" rx="3"/><path d="M9 4v16"/><path class="app-ciut-panah" d="m15.500 9.500-2.500 2.500 2.500 2.500"/></svg>
    </button>
    <nav class="app-crumb" aria-label="Lokasi halaman">
      <span>{{ $office ? 'Ruang kerja' : 'Ruang klien' }}</span>
      <span aria-hidden="true">/</span>
      <strong>@yield('title','Ringkasan')</strong>
    </nav>
    <span class="app-date">{{ now('Asia/Jakarta')->locale('id')->translatedFormat('l, j F Y') }}</span>
    <a class="app-site-link" href="{{ route('home') }}">@include('partials.ui-icon',['name'=>'globe'])<span>Lihat situs kantor</span></a>
  </header>

  <main class="app-main" id="konten-utama" tabindex="-1">
    @if(session('sukses'))
      <div class="nx-notice" role="status">@include('partials.ui-icon',['name'=>'check-circle'])<span>{{ session('sukses') }}</span></div>
    @endif
    @if(session('gagal'))
      <div class="nx-notice nx-notice-warning" role="alert">{{ session('gagal') }}</div>
    @endif

    @yield('content')
  </main>

  <footer class="app-footer">
    <span>{{ config('kantor.nama_pendek') }}</span>
    <a href="{{ route('publik.privasi') }}">Privasi dan penggunaan data</a>
  </footer>
</div>
@stack('scripts')
</body>
</html>
