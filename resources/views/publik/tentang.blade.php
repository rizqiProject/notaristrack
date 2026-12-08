@extends('layouts.publik')
@section('title','Kantor')
@section('description','Alamat, jam layanan, dan informasi kedudukan Kantor Notaris dan PPAT Aries Buwana, Dipl.-Ing., S.H., M.Kn., di Grogol Petamburan, Jakarta Barat.')
@section('content')

@include('partials.page-head', [
  'judul' => 'Kantor',
  'ket' => 'Alamat, jam layanan, dan keterangan kedudukan kantor. Kunjungan tatap muka dilakukan sesuai jadwal yang disepakati.',
  'induk' => 'Kantor',
])

<section class="section">
  <div class="wrap office-detail">

    <div data-reveal>
      <h2>Alamat dan kontak</h2>
      <dl class="data-list data-list-besar">
        <div>
          <dt>Alamat</dt>
          <dd>{{ config('kantor.alamat') }}</dd>
        </div>
        <div>
          <dt>Telepon</dt>
          <dd>{{ config('kantor.telepon') }}</dd>
        </div>
        <div>
          <dt>Surel</dt>
          <dd>{{ config('kantor.email') }}</dd>
        </div>
      </dl>

      <h2>Jam layanan</h2>
      @include('partials.jam-kantor')

      <h2>Kedudukan</h2>
      <dl class="data-list">
        <div>
          <dt>Notaris</dt>
          <dd>Berkedudukan di Jakarta Barat</dd>
        </div>
        <div>
          <dt>Wilayah kerja PPAT</dt>
          <dd>{{ config('kantor.ppat_wilayah') }}</dd>
        </div>
      </dl>

      <div class="btn-row">
        <a class="btn" href="{{ config('kantor.peta') }}" target="_blank" rel="noopener noreferrer">
          Buka lokasi di peta
        </a>
        <a class="btn btn-soft" href="https://wa.me/{{ config('kantor.wa') }}" target="_blank" rel="noopener noreferrer">
          Hubungi melalui WhatsApp
        </a>
      </div>
    </div>

    <aside>
      <figure class="office-photo" data-reveal>
        <img src="{{ asset('images/kantor-papan-nama.jpg') }}" width="833" height="1041" loading="lazy"
             alt="Papan nama Notaris dan PPAT Aries Buwana, Dipl.-Ing., S.H., M.Kn., pada gedung kantor">
        <figcaption>Papan nama di sisi depan gedung. Gunakan sebagai penanda saat berkunjung.</figcaption>
      </figure>

      <div class="panel" data-reveal>
        <h2>Ruang lingkup pelayanan</h2>
        <p>
          Akta kenotariatan, akta peralihan dan pembebanan hak atas tanah,
          serta layanan pendukung sesuai kewenangan kantor.
        </p>
        <p class="note">
          Keputusan mengenai keabsahan dokumen dan isi akta berada pada
          notaris atau PPAT sesuai kewenangannya.
        </p>
        <a class="btn btn-soft btn-full" href="{{ route('publik.layanan') }}">
          Lihat jenis layanan
        </a>
      </div>

      <div class="panel" data-reveal>
        <h2>Sebelum berkunjung</h2>
        <p>
          Siapkan dokumen sesuai jenis pengurusan. Daftar persyaratan dapat
          dilihat pada panduan layanan.
        </p>
        <a class="btn btn-soft btn-full" href="{{ route('panduan.index') }}">
          Lihat persyaratan dokumen
        </a>
      </div>
    </aside>

  </div>

  {{-- Peta dimuat dari Google Maps hanya setelah tombol ditekan, supaya halaman tidak
       memanggil layanan pihak lain tanpa diminta. Titik persisnya ada pada tautan peta kantor. --}}
  <div class="wrap">
    <div class="peta-kantor" data-reveal data-peta="https://www.google.com/maps?q={{ urlencode(config('kantor.alamat')) }}&output=embed">
      <div class="peta-kantor-isi">
        <h2>Peta lokasi</h2>
        <p>{{ config('kantor.alamat') }}</p>
        <div class="btn-row">
          <button class="btn" type="button" data-peta-muat>Tampilkan peta di halaman ini</button>
          <a class="btn btn-soft" href="{{ config('kantor.peta') }}" target="_blank" rel="noopener noreferrer">Buka di aplikasi peta</a>
        </div>
        <p class="field-hint">Peta dimuat dari Google Maps setelah tombol ditekan.</p>
      </div>

      {{-- Ilustrasi bergerak: denah bergaya (bukan peta sebenarnya). Jalan tergambar, rute menuju
           kantor muncul, lalu penanda lokasi dijatuhkan. Diputar sekali saat terlihat dan
           diputar ulang saat disorot; tanpa JavaScript yang tampil gambar akhirnya. --}}
      <div class="peta-gerak" data-mg-solo aria-hidden="true">
        <div class="mg-stage mg-peta" data-mg-stage>
          <svg viewBox="0 0 360 240" focusable="false" preserveAspectRatio="xMidYMid slice">
            @foreach([[18,18,96,58],[130,18,74,58],[220,18,122,58],[18,92,60,44],[94,92,110,44],[220,92,60,44],[296,92,46,44],[18,168,96,56],[130,168,150,56],[296,168,46,56]] as $i => [$x,$y,$w,$h])
              <rect class="pg-blok a-rise" style="--t:{{ $i * .05 }}s" x="{{ $x }}" y="{{ $y }}" width="{{ $w }}" height="{{ $h }}" rx="6"/>
            @endforeach
            <path class="pg-jalan a-draw" style="--t:.45s" pathLength="1" d="M0 84h360"/>
            <path class="pg-jalan pg-jalan-utama a-draw a-slow" style="--t:.6s" pathLength="1" d="M0 152h360"/>
            <path class="pg-jalan a-draw" style="--t:.75s" pathLength="1" d="M122 0v240"/>
            <path class="pg-jalan a-draw" style="--t:.9s" pathLength="1" d="M288 0v240"/>
            <path class="pg-jalan pg-jalan-kecil a-draw" style="--t:1.05s" pathLength="1" d="M212 84v68"/>
            <text class="pg-nama a-pop" style="--t:1.5s" x="134" y="170">Jl. Dr. Susilo Raya</text>

            <path class="pg-rute a-draw a-slow" style="--t:1.7s" pathLength="1" d="M44 152h78v-68h90v30"/>
            <circle class="pg-awal a-pop" style="--t:1.7s" cx="44" cy="152" r="4.500"/>

            <circle class="pg-riak a-ring" style="--t:3.2s" cx="212" cy="118" r="20"/>
            <circle class="pg-riak a-ring" style="--t:3.6s" cx="212" cy="118" r="20"/>
            <g class="a-stamp" style="--t:2.9s">
              <ellipse class="pg-bayang" cx="212" cy="120" rx="9" ry="3"/>
              <path class="pg-pin" d="M212 119c-9-12-15-19-15-27a15 15 0 0 1 30 0c0 8-6 15-15 27Z"/>
              <circle class="pg-pin-titik" cx="212" cy="92" r="5.500"/>
            </g>
            <g class="a-pop" style="--t:3.4s">
              <rect class="pg-label" x="154" y="125" width="116" height="24" rx="12"/>
              <text class="pg-label-teks" x="212" y="140.500" text-anchor="middle">Kantor Notaris &amp; PPAT</text>
            </g>

            <g class="a-pop" style="--t:1.2s">
              <circle class="pg-kompas" cx="326" cy="212" r="15"/>
              <path class="pg-kompas-jarum" d="m326 201 4.500 11h-9Z"/>
              <path class="pg-kompas-jarum pg-kompas-selatan" d="m326 223-4.500-11h9Z"/>
            </g>
          </svg>
        </div>
      </div>
      {{-- Kode QR dibuat di peramban dari tautan peta kantor (pustaka lokal, tanpa layanan luar) --}}
      <figure class="peta-qr" data-qr="{{ config('kantor.peta') }}" hidden>
        <div class="peta-qr-gambar" role="img" aria-label="Kode QR lokasi kantor di Google Maps"></div>
        <figcaption>Pindai dengan kamera ponsel untuk membuka lokasi kantor di Google Maps.</figcaption>
      </figure>
    </div>
  </div>
</section>

@push('scripts')
  <script src="{{ asset('js/vendor/qrcode.js') }}?v=2.0.4" defer></script>
@endpush

@endsection
