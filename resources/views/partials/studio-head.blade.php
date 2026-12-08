<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<meta name="theme-color" content="#FFFFFF">
<meta name="description" content="@yield('description','Kantor Notaris & PPAT Aries Buwana, Dipl.-Ing., S.H., M.Kn., di Grogol Petamburan, Jakarta Barat. Informasi persyaratan dokumen, layanan akta dan pertanahan, serta penelusuran berkas.')">
<link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}">
<link rel="alternate icon" href="{{ asset(config('kantor.logo','images/logo-notaris.jpeg')) }}">
<link rel="apple-touch-icon" href="{{ asset(config('kantor.logo','images/logo-notaris.jpeg')) }}">

{{-- Pratinjau saat alamat situs dibagikan (WhatsApp, media sosial) --}}
<meta property="og:type" content="website">
<meta property="og:locale" content="id_ID">
<meta property="og:site_name" content="{{ config('kantor.nama_pendek') }}">
<meta property="og:title" content="@yield('title','Informasi layanan') — {{ config('kantor.nama_pendek') }}">
<meta property="og:description" content="@yield('description','Informasi persyaratan dokumen, layanan akta dan pertanahan, serta penelusuran berkas.')">
<meta property="og:image" content="{{ asset(config('kantor.logo','images/logo-notaris.jpeg')) }}">
<meta property="og:url" content="{{ url()->current() }}">

{{--
  Huruf dimuat lokal (tanpa CDN).
  Newsreader untuk judul, Plus Jakarta Sans untuk antarmuka, label, dan angka.
  Keluarga IBM Plex tetap didefinisikan sebagai cadangan; peramban hanya mengunduhnya
  bila huruf utama gagal dimuat.
--}}
<link rel="preload" href="{{ asset('fonts/plus-jakarta-sans-latin-wght-normal.woff2') }}" as="font" type="font/woff2" crossorigin>
<link rel="preload" href="{{ asset('fonts/newsreader-latin-opsz-normal.woff2') }}" as="font" type="font/woff2" crossorigin>
<style>
@font-face{font-family:"Plus Jakarta Sans";src:url("{{ asset('fonts/plus-jakarta-sans-latin-wght-normal.woff2') }}") format("woff2");font-weight:200 800;font-style:normal;font-display:swap;unicode-range:U+0000-00FF,U+0131,U+0152-0153,U+02BB-02BC,U+02C6,U+02DA,U+02DC,U+2000-206F,U+20AC,U+2122,U+2191,U+2193,U+2212,U+2215,U+FEFF,U+FFFD}
@font-face{font-family:"Plus Jakarta Sans";src:url("{{ asset('fonts/plus-jakarta-sans-latin-ext-wght-normal.woff2') }}") format("woff2");font-weight:200 800;font-style:normal;font-display:swap;unicode-range:U+0100-02AF,U+0304,U+0308,U+0329,U+1E00-1E9F,U+1EF2-1EFF,U+2020,U+20A0-20AB,U+20AD-20C0,U+2113,U+2C60-2C7F,U+A720-A7FF}
@font-face{font-family:"Newsreader";src:url("{{ asset('fonts/newsreader-latin-opsz-normal.woff2') }}") format("woff2");font-weight:200 800;font-style:normal;font-display:swap;unicode-range:U+0000-00FF,U+0131,U+0152-0153,U+02BB-02BC,U+02C6,U+02DA,U+02DC,U+2000-206F,U+20AC,U+2122,U+2191,U+2193,U+2212,U+2215,U+FEFF,U+FFFD}
@font-face{font-family:"Newsreader";src:url("{{ asset('fonts/newsreader-latin-ext-opsz-normal.woff2') }}") format("woff2");font-weight:200 800;font-style:normal;font-display:swap;unicode-range:U+0100-02AF,U+0304,U+0308,U+0329,U+1E00-1E9F,U+1EF2-1EFF,U+2020,U+20A0-20AB,U+20AD-20C0,U+2113,U+2C60-2C7F,U+A720-A7FF}
@foreach([
  ['IBM Plex Sans','ibm-plex-sans',400,'normal'],
  ['IBM Plex Sans','ibm-plex-sans',500,'normal'],
  ['IBM Plex Sans','ibm-plex-sans',600,'normal'],
  ['IBM Plex Sans','ibm-plex-sans',400,'italic'],
  ['IBM Plex Serif','ibm-plex-serif',400,'normal'],
  ['IBM Plex Serif','ibm-plex-serif',500,'normal'],
  ['IBM Plex Serif','ibm-plex-serif',400,'italic'],
  ['IBM Plex Mono','ibm-plex-mono',400,'normal'],
  ['IBM Plex Mono','ibm-plex-mono',500,'normal'],
] as [$keluarga,$berkas,$tebal,$gaya])
@font-face{font-family:"{{ $keluarga }}";src:url("{{ asset('fonts/'.$berkas.'-latin-'.$tebal.'-'.$gaya.'.woff2') }}") format("woff2");font-weight:{{ $tebal }};font-style:{{ $gaya }};font-display:swap;unicode-range:U+0000-00FF,U+0131,U+0152-0153,U+02BB-02BC,U+02C6,U+02DA,U+02DC,U+2000-206F,U+20AC,U+2122,U+2191,U+2193,U+2212,U+2215,U+FEFF,U+FFFD}
@font-face{font-family:"{{ $keluarga }}";src:url("{{ asset('fonts/'.$berkas.'-latin-ext-'.$tebal.'-'.$gaya.'.woff2') }}") format("woff2");font-weight:{{ $tebal }};font-style:{{ $gaya }};font-display:swap;unicode-range:U+0100-02AF,U+0304,U+0308,U+0329,U+1E00-1E9F,U+1EF2-1EFF,U+2020,U+20A0-20AB,U+20AD-20C0,U+2113,U+2C60-2C7F,U+A720-A7FF}
@endforeach
</style>

<link rel="stylesheet" href="{{ asset('css/ui.css') }}?v=20261206-1">
@stack('head')

<script src="{{ asset('js/kantor.js') }}?v=20261116-6" defer></script>
