@php
  $navUtama = [
    ['home', 'Beranda', 'home'],
    ['publik.layanan', 'Layanan', 'publik.layanan*'],
    ['panduan.index', 'Persyaratan', 'panduan.*'],
    ['cek-status', 'Cek berkas', 'cek-status*'],
    ['publik.faq', 'Tanya jawab', 'publik.faq'],
    ['publik.tentang', 'Kantor', 'publik.tentang'],
  ];
  $akun = auth()->user();
  $labelPortal = $akun?->isKantor() ? 'Ruang kerja' : ($akun ? 'Portal klien' : 'Masuk');
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
  <title>@yield('title','Informasi layanan') — {{ config('kantor.nama_pendek') }}</title>
  {{-- Penanda "js" untuk animasi muncul saat digulir. Bila kantor.js gagal dimuat,
       penanda dicabut lagi agar isi halaman tidak tertinggal tersembunyi. --}}
  <script>document.documentElement.classList.add('js');setTimeout(function(){if(!window.nxGerak)document.documentElement.classList.remove('js')},2500);</script>
  @include('partials.studio-head')
  {{-- Tata rupa halaman publik. Naikkan ?v= setiap kali publik.css berubah. --}}
  <link rel="stylesheet" href="{{ asset('css/publik.css') }}?v=20261124-7">
  {{-- Tata rupa "Lembar Akta" (rombakan bertahap). Naikkan ?v= setiap kali berubah. --}}
  <link rel="stylesheet" href="{{ asset('css/lembar.css') }}?v=20261202-4">
  {{-- Tema putih: dimuat paling akhir dan menimpa rupa di atas. Naikkan ?v= setiap kali berubah. --}}
  <link rel="stylesheet" href="{{ asset('css/tema-putih.css') }}?v=20261206-7">
</head>
<body class="site sx-public">
<a class="nx-skip" href="#konten-utama">Lewati ke konten utama</a>

<header class="site-header">
  <div class="wrap site-header-inner">
    <a class="site-brand" href="{{ route('home') }}" aria-label="Beranda Kantor Notaris dan PPAT Aries Buwana, Dipl.-Ing., S.H., M.Kn.">
      {{-- Tanda bulat "AB": gema bentuk segel pada logo kantor --}}
      <svg class="brand-mark" viewBox="0 0 48 48" aria-hidden="true" focusable="false">
        <circle class="brand-mark-dasar" cx="24" cy="24" r="24"/>
        <circle class="brand-mark-cincin" cx="24" cy="24" r="20.500"/>
        <circle class="brand-mark-titik" cx="24" cy="24" r="17.500"/>
        <text x="24" y="24" dy=".34em" text-anchor="middle">AB</text>
      </svg>
      @include('partials.sx-brand')
    </a>

    <nav class="site-nav" aria-label="Navigasi utama">
      @foreach($navUtama as [$rute, $label, $aktif])
        @if($rute === 'publik.layanan' && $menuKategori->isNotEmpty())
          <span class="mega-trigger" data-mega>
            <a href="{{ route($rute) }}" @if(request()->routeIs($aktif)) aria-current="page" @endif>{{ $label }}</a>
            <button class="mega-toggle" type="button" aria-expanded="false" aria-controls="mega-layanan"
                    aria-label="Tampilkan jenis layanan">@include('partials.ui-icon',['name'=>'chevron'])</button>
          </span>
        @else
          <a href="{{ route($rute) }}" @if(request()->routeIs($aktif)) aria-current="page" @endif>{{ $label }}</a>
        @endif
      @endforeach
    </nav>

    <div class="site-actions">
      <a class="btn btn-soft btn-sm" href="{{ route($akun ? 'dashboard' : 'login') }}">{{ $labelPortal }}</a>
      <details class="site-menu sx-mobile-menu">
        <summary aria-label="Buka menu">@include('partials.ui-icon',['name'=>'menu'])<span>Menu</span></summary>
        <nav aria-label="Navigasi ponsel">
          @foreach($navUtama as [$rute, $label, $aktif])
            <a href="{{ route($rute) }}" @if(request()->routeIs($aktif)) aria-current="page" @endif>{{ $label }}</a>
            @if($rute === 'publik.layanan' && $menuKategori->isNotEmpty())
              <div class="site-menu-sub">
                @foreach($menuKategori as $k)
                  <a href="{{ route('publik.layanan',['kategori'=>$k->id]) }}">{{ $k->nama }}</a>
                @endforeach
              </div>
            @endif
          @endforeach
          <a class="btn" href="{{ route($akun ? 'dashboard' : 'login') }}">{{ $labelPortal }}</a>
        </nav>
      </details>
    </div>
  </div>

  @if($menuKategori->isNotEmpty())
    {{-- Panel jenis layanan: dibuka dengan tombol panah atau saat kursor berada di "Layanan" --}}
    <div class="mega-panel" id="mega-layanan" data-mega-panel inert>
      <div class="wrap mega-grid">
        <div class="mega-intro">
          <p class="kicker">Jenis layanan</p>
          <p class="mega-title">Pilih layanan untuk melihat persyaratan dokumennya.</p>
          <ul class="mega-bidang">
            <li><a href="{{ route('publik.layanan.notaris') }}"><span>Layanan notaris</span><span class="reg">{{ $menuBidang['notaris'] }}</span></a></li>
            <li><a href="{{ route('publik.layanan.ppat') }}"><span>Layanan PPAT</span><span class="reg">{{ $menuBidang['ppat'] }}</span></a></li>
            <li><a href="{{ route('panduan.index') }}"><span>Panduan persyaratan</span>@include('partials.ui-icon',['name'=>'arrow'])</a></li>
          </ul>
          <a class="btn btn-sm" href="{{ route('booking.mulai') }}">Ajukan konsultasi</a>
        </div>
        @php
          // Pisahkan kategori menjadi kelompok PPAT dan Notaris agar tidak tercampur.
          [$ppatKategori, $notarisKategori] = $menuKategori->partition(
              fn ($k) => $k->layanans->contains(fn ($l) => $l->bidang?->value === 'ppat')
          );
        @endphp
        <div class="mega-cols">
          @foreach([['Notaris', 'publik.layanan.notaris', $menuBidang['notaris'], $notarisKategori], ['PPAT', 'publik.layanan.ppat', $menuBidang['ppat'], $ppatKategori]] as [$judulGrup, $ruteGrup, $jumlahGrup, $daftarKategori])
            @if($daftarKategori->isNotEmpty())
              <div class="mega-group">
                <a class="mega-group-judul" href="{{ route($ruteGrup) }}">{{ $judulGrup }} <span class="reg">{{ $jumlahGrup }}</span></a>
                <div class="mega-group-cols">
                  @foreach($daftarKategori as $k)
                    <a class="mega-col mega-cat" href="{{ route('publik.layanan',['kategori'=>$k->id]) }}" style="--i:{{ $loop->index }}; --ic:{{ \App\Support\MenuLayanan::warna($k->nama) }}">
                      <span class="mega-icon">@include('partials.ui-icon',['name'=>\App\Support\MenuLayanan::ikon($k->nama)])</span>
                      <span class="mega-cat-text">
                        <strong>{{ $k->nama }}</strong>
                        <small>{{ $k->layanans->count() }} layanan</small>
                      </span>
                      @include('partials.ui-icon',['name'=>'arrow'])
                    </a>
                  @endforeach
                </div>
              </div>
            @endif
          @endforeach
        </div>
      </div>
    </div>
  @endif
</header>
<div class="mega-scrim" data-mega-scrim aria-hidden="true"></div>

<main id="konten-utama" tabindex="-1">
  @if(session('sukses') || session('gagal'))
    <div class="wrap flash">
      @if(session('sukses'))<div class="nx-notice" role="status">{{ session('sukses') }}</div>@endif
      @if(session('gagal'))<div class="nx-notice nx-notice-warning" role="alert">{{ session('gagal') }}</div>@endif
    </div>
  @endif
  @yield('content')
</main>

{{-- Kontak cepat di ponsel: muncul setelah halaman digulir --}}
<nav class="quickbar" aria-label="Kontak cepat" data-quickbar>
  <a href="tel:+{{ config('kantor.wa') }}">@include('partials.ui-icon',['name'=>'phone'])<span>Telepon</span></a>
  <a href="https://wa.me/{{ config('kantor.wa') }}" target="_blank" rel="noopener noreferrer">@include('partials.ui-icon',['name'=>'chat'])<span>WhatsApp</span></a>
  <a class="quickbar-main" href="{{ route('booking.mulai') }}">@include('partials.ui-icon',['name'=>'calendar'])<span>Ajukan konsultasi</span></a>
</nav>

<footer class="site-footer">
  {{-- Hiasan guilloche digambar oleh kantor.js; kosong bila JavaScript tidak berjalan --}}
  <div data-guilloche="pita" aria-hidden="true"></div>
  <div data-guilloche="roset" aria-hidden="true"></div>
  <div class="wrap">
    <div class="site-footer-grid">
      <div>
        <p class="site-footer-name">Kantor Notaris dan PPAT<br>Aries Buwana, <span class="gelar-utuh">{{ config('kantor.gelar') }}</span></p>
        <p>{{ config('kantor.alamat') }}</p>
      </div>
      <nav aria-label="Informasi layanan">
        <h2>Informasi</h2>
        <a href="{{ route('publik.layanan.notaris') }}">Layanan notaris</a>
        <a href="{{ route('publik.layanan.ppat') }}">Layanan PPAT</a>
        <a href="{{ route('panduan.index') }}">Persyaratan dokumen</a>
        <a href="{{ route('publik.faq') }}">Tanya jawab</a>
        <a href="{{ route('publik.artikel') }}">Artikel</a>
        <a href="{{ route('publik.informasi') }}">Keterangan umum</a>
      </nav>
      <nav aria-label="Berkas dan akun">
        <h2>Berkas</h2>
        <a href="{{ route('cek-status') }}">Penelusuran berkas</a>
        <a href="{{ route('login') }}">Portal klien</a>
        <a href="{{ route('asisten') }}">Asisten informasi</a>
        <a href="{{ route('publik.privasi') }}">Kerahasiaan &amp; privasi</a>
      </nav>
      <div>
        <h2>Kontak</h2>
        <p>Senin–Jumat, 08.00–17.00 WIB</p>
        <p><a href="tel:+{{ config('kantor.wa') }}">{{ config('kantor.telepon') }}</a></p>
        <p><a href="mailto:{{ config('kantor.email') }}">{{ config('kantor.email') }}</a></p>
      </div>
    </div>
    <div class="site-footer-bottom">
      <span>© {{ now('Asia/Jakarta')->year }} Notaris &amp; PPAT Aries Buwana, <span class="gelar-utuh">{{ config('kantor.gelar') }}</span></span>
      <div>
        <a href="{{ route('publik.privasi') }}">Privasi</a>
        <a href="{{ route('login',['akses'=>'kantor']) }}">Akses staf &amp; notaris</a>
      </div>
    </div>
  </div>
</footer>
<script src="{{ asset('js/lembar.js') }}?v=20261202-2" defer></script>
@stack('scripts')
</body>
</html>
