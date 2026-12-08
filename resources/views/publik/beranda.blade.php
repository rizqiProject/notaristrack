@extends('layouts.publik')
@section('title','Informasi Layanan Notaris dan PPAT Jakarta Barat')
@section('description','Informasi jenis layanan, persyaratan dokumen, dan penelusuran berkas pada Kantor Notaris dan PPAT Aries Buwana, Dipl.-Ing., S.H., M.Kn., Grogol Petamburan, Jakarta Barat.')
@section('content')

{{--
  Beranda disusun sebagai halaman keterangan, bukan halaman promosi
  (Pasal 4 ayat 3 Kode Etik Notaris). Isinya: apa yang bisa dicari,
  cara menelusuri berkas, jenis layanan, dan alamat kantor.
--}}

{{-- KEPALA: pencarian persyaratan + keterangan kantor --}}
<section class="home-hero">
  {{-- Roset guilloche di belakang kartu kantor; digambar oleh kantor.js --}}
  <div class="hero-art" data-guilloche="roset" aria-hidden="true"></div>
  <div class="wrap home-hero-grid">
    <div>
      <p class="kicker reveal">Grogol Petamburan, Jakarta Barat</p>
      <h1 class="reveal" style="--d:80ms">Persyaratan dokumen, jenis layanan, dan penelusuran berkas</h1>
      <p class="lead reveal" style="--d:180ms">
        Keterangan mengenai layanan yang ditangani Kantor Notaris dan PPAT Aries Buwana, <span class="gelar-utuh">Dipl.-Ing., S.H., M.Kn.</span>,
        dokumen yang perlu disiapkan untuk setiap layanan, dan cara menelusuri
        tahap berkas yang sedang diproses.
      </p>

      <form class="home-search reveal" style="--d:280ms" method="GET" action="{{ route('panduan.index') }}" role="search">
        <label for="home-search">Cari panduan persyaratan dokumen</label>
        <div class="home-search-box">
          @include('partials.ui-icon',['name'=>'search'])
          <input id="home-search" name="q" type="search" maxlength="120"
                 placeholder="Misalnya: akta jual beli, pendirian PT, waris">
          <button class="btn">Cari</button>
        </div>
        @if($panduanPilihan->isNotEmpty())
          <p class="home-search-hint">
            <span>Sering dicari:</span>
            @foreach($panduanPilihan->take(4) as $p)
              <a href="{{ route('panduan.show', $p) }}">{{ $p->judul }}</a>
            @endforeach
          </p>
        @endif
      </form>
    </div>

    <aside class="home-card reveal" style="--d:360ms" aria-label="Keterangan kantor" data-miring>
      {{-- Dua lembar akta di belakang kartu: membentuk tumpukan berkas 3D yang ikut miring mengikuti kursor --}}
      <span class="akta-lembar akta-lembar-1" aria-hidden="true"></span>
      <span class="akta-lembar akta-lembar-2" aria-hidden="true"></span>
      {{-- Segel emas dibubuhkan di sudut kartu saat halaman dibuka (hiasan) --}}
      <svg class="home-segel" viewBox="0 0 96 110" aria-hidden="true" focusable="false">
        <path class="segel-pita" d="M33 70 22 108l14-8 9 13 9-36Zm30 0 11 38-14-8-9 13-9-36Z"/>
        <circle class="segel-tepi" cx="48" cy="46" r="38"/>
        <circle class="segel-dasar" cx="48" cy="46" r="34"/>
        <circle class="segel-cincin" cx="48" cy="46" r="27"/>
        <circle class="segel-titik" cx="48" cy="46" r="22.500"/>
        <path class="segel-bintang" d="m48 31 4.300 9.800 10.700 1-8.100 7 2.500 10.400L48 53.600 38.600 59.200l2.500-10.400-8.100-7 10.700-1Z"/>
      </svg>
      <div class="home-card-head">
        {{-- Potret resmi notaris, dipotong persegi. Berkas utuhnya ada di images/foto-notaris-asli.jpg --}}
        <img class="home-photo" src="{{ asset('images/foto-notaris.jpg') }}?v=3"
             alt="{{ config('kantor.notaris') }}, Notaris dan PPAT" width="720" height="720" fetchpriority="high">
        <div>
          <p class="kicker">Notaris &amp; PPAT</p>
          <strong>Aries Buwana, <span class="gelar-utuh">{{ config('kantor.gelar') }}</span></strong>
          <span>Notaris dan Pejabat Pembuat Akta Tanah</span>
        </div>
      </div>
      <dl class="data-list">
        <div><dt>Kedudukan notaris</dt><dd>Jakarta Barat</dd></div>
        <div><dt>Wilayah kerja PPAT</dt><dd>{{ config('kantor.ppat_wilayah') }}</dd></div>
        <div><dt>Hari layanan</dt><dd>Senin–Jumat, 08.00–17.00 WIB</dd></div>
      </dl>
    </aside>
  </div>

  {{-- Keterangan faktual: angka diambil dari data layanan, bukan klaim --}}
  <div class="wrap">
    <dl class="home-facts reveal" style="--d:480ms">
      <div><dt>Panduan persyaratan</dt><dd data-count>{{ collect($jumlahPanduan)->sum() }}</dd></div>
      <div><dt>Layanan kantor</dt><dd data-count>{{ $jumlah }}</dd></div>
      <div><dt>Hari layanan</dt><dd>Sen–Jum</dd></div>
    </dl>
  </div>
  <div class="hero-band" data-guilloche="pita" aria-hidden="true"></div>
</section>

{{-- MULAI DARI SINI: pilihan kebutuhan yang mengantar ke panduan yang sesuai --}}
<section class="section home-mulai" aria-labelledby="judul-mulai">
  <div class="wrap">
    <header class="section-head" data-reveal>
      <div>
        <p class="kicker">Mulai dari sini</p>
        <h2 id="judul-mulai">Apa yang ingin Anda urus?</h2>
        <p>Pilih yang paling mendekati. Anda akan dibawa ke panduan dokumen yang sesuai.</p>
      </div>
    </header>
    <div class="mulai-grid">
      @foreach([
        ['map', 'Jual beli tanah atau rumah', 'Akta jual beli dan balik nama', 'jual beli'],
        ['building', 'Mendirikan badan usaha', 'PT, CV, yayasan, atau koperasi', 'pendirian'],
        ['users', 'Mengurus waris', 'Keterangan waris dan balik nama', 'waris'],
        ['document', 'Hibah kepada keluarga', 'Pemberian tanah tanpa jual beli', 'hibah'],
        ['lock', 'Kredit dengan jaminan tanah', 'Hak tanggungan dan roya', 'hak tanggungan'],
        ['shield', 'Dokumen untuk luar negeri', 'Apostille dan legalisasi', 'apostille'],
      ] as $i => [$ikon, $judul, $ket, $kata])
        <a class="mulai-pilihan" href="{{ route('panduan.index', ['q' => $kata]) }}" data-reveal style="--i:{{ $i }}">
          <span class="mulai-ikon" aria-hidden="true">@include('partials.ui-icon', ['name' => $ikon])</span>
          <span class="mulai-teks"><strong>{{ $judul }}</strong><small>{{ $ket }}</small></span>
          <span class="mulai-panah" aria-hidden="true">@include('partials.ui-icon', ['name' => 'arrow'])</span>
        </a>
      @endforeach
    </div>
    <p class="section-foot" data-reveal>
      Tidak yakin dengan istilahnya?
      <a class="text-link" href="{{ route('publik.informasi.istilah') }}">Lihat daftar istilah</a>
    </p>
  </div>
</section>

{{-- 01 ALUR PENGURUSAN --}}
<section class="section home-flow" aria-labelledby="judul-alur">
  <div class="wrap">
    <header class="section-head" data-reveal>
      <div>
        <p class="kicker">Alur pengurusan</p>
        <h2 id="judul-alur">Empat langkah dari persyaratan sampai berkas selesai</h2>
      </div>
    </header>

    <ol class="flow" data-mg-flow>
      <li data-reveal>
        @include('partials.alur-gerak', ['adegan' => 1])
        <span class="reg">01</span>
        <h3>Baca persyaratan</h3>
        <p>Lihat dokumen yang perlu disiapkan untuk jenis pengurusan Anda.</p>
        <a class="text-link" href="{{ route('panduan.index') }}">Panduan persyaratan @include('partials.ui-icon',['name'=>'arrow'])</a>
      </li>
      <li data-reveal>
        @include('partials.alur-gerak', ['adegan' => 2])
        <span class="reg">02</span>
        <h3>Ajukan konsultasi</h3>
        <p>Pilih tanggal dan waktu. Jadwal berlaku setelah dikonfirmasi kantor.</p>
        <a class="text-link" href="{{ route('booking.mulai') }}">Ajukan jadwal @include('partials.ui-icon',['name'=>'arrow'])</a>
      </li>
      <li data-reveal>
        @include('partials.alur-gerak', ['adegan' => 3])
        <span class="reg">03</span>
        <h3>Serahkan dokumen</h3>
        <p>Kantor memeriksa kelengkapan dan mencatat berkas dengan nomor dan tahun.</p>
        <a class="text-link" href="{{ route('login') }}">Portal klien @include('partials.ui-icon',['name'=>'arrow'])</a>
      </li>
      <li data-reveal>
        @include('partials.alur-gerak', ['adegan' => 4])
        <span class="reg">04</span>
        <h3>Telusuri berkas</h3>
        <p>Pantau tahap pengurusan dengan nomor berkas, tanpa perlu masuk akun.</p>
        <a class="text-link" href="#telusuri">Telusuri sekarang @include('partials.ui-icon',['name'=>'arrow'])</a>
      </li>
    </ol>
  </div>
</section>

{{-- 02 PENELUSURAN BERKAS --}}
<section class="home-track" id="telusuri" aria-labelledby="judul-telusuri">
  <div data-guilloche="pita" aria-hidden="true"></div>
  <div data-guilloche="pita" aria-hidden="true"></div>
  <div class="wrap home-track-grid">
    <div data-reveal="kiri">
      <p class="kicker">Penelusuran berkas</p>
      <h2 id="judul-telusuri">Telusuri tahap berkas dengan nomor dan tahun.</h2>
      <p>
        Masukkan nomor berkas dan tahun yang tercantum pada tanda terima kantor.
        Hasil penelusuran menampilkan jenis layanan, tahap terakhir, dan riwayat
        tahapan yang dibagikan.
      </p>
      <p class="home-track-note">
        @include('partials.ui-icon',['name'=>'lock'])
        <span>
          Nama, nomor telepon, dokumen, dan catatan internal tidak ditampilkan pada
          hasil penelusuran. Rincian dokumen hanya dapat dilihat melalui akun pemilik berkas.
        </span>
      </p>
    </div>

    <form class="slip" data-reveal="kanan" method="POST" action="{{ route('cek-status.periksa') }}">
      @csrf
      <div class="slip-title">
        <strong>Tanda terima berkas</strong>
        <span class="reg">No. ····· / {{ now('Asia/Jakarta')->year }}</span>
      </div>
      <div class="slip-row">
        <div class="field">
          <label for="home-nomor">Nomor berkas</label>
          <input id="home-nomor" name="nomor" maxlength="24" inputmode="numeric" autocomplete="off"
                 placeholder="00012" value="{{ old('nomor') }}" required
                 @error('nomor') aria-invalid="true" aria-describedby="home-nomor-error" @enderror>
        </div>
        <span class="slip-sep" aria-hidden="true">/</span>
        <div class="field">
          <label for="home-tahun">Tahun</label>
          <input id="home-tahun" name="tahun" inputmode="numeric" pattern="[0-9]{4}" maxlength="4"
                 value="{{ old('tahun', now('Asia/Jakarta')->year) }}" required
                 @error('tahun') aria-invalid="true" aria-describedby="home-tahun-error" @enderror>
        </div>
      </div>
      @error('nomor')<p class="field-error" id="home-nomor-error">{{ $message }}</p>@enderror
      @error('tahun')<p class="field-error" id="home-tahun-error">{{ $message }}</p>@enderror
      <button class="btn btn-full">Telusuri berkas</button>
    </form>
  </div>
</section>

{{-- 03 JENIS LAYANAN --}}
<section class="section" aria-labelledby="judul-layanan">
  <div class="wrap">
    <header class="section-head" data-reveal>
      <div>
        <p class="kicker">Jenis layanan</p>
        <h2 id="judul-layanan">Layanan yang ditangani kantor</h2>
        <p>Persyaratan dokumen berbeda untuk setiap layanan. Pilih layanan untuk melihat rinciannya.</p>
      </div>
    </header>

    @if($kategoriLayanan->isEmpty())
      <p class="ledger-empty">Daftar layanan sedang diperbarui. Lihat persyaratan per jenis pengurusan pada panduan.</p>
    @else
      @php
        $ppatKat = $kategoriLayanan->filter(fn ($k) => $k->layanans->contains(fn ($l) => $l->bidang?->value === 'ppat'));
        $notarisKat = $kategoriLayanan->reject(fn ($k) => $ppatKat->contains($k));
      @endphp
      @foreach(['Notaris' => $notarisKat, 'PPAT' => $ppatKat] as $labelGrup => $daftarKat)
        @if($daftarKat->isNotEmpty())
          <h3 class="svc-grup-judul" data-bidang="{{ strtolower($labelGrup) }}" data-reveal>{{ $labelGrup }}</h3>
          <div class="svc-grid" data-spotlight>
            @foreach($daftarKat as $k)
              <a class="svc-tile" href="{{ route('publik.layanan',['kategori'=>$k->id]) }}" data-reveal="besar" style="--ic:{{ \App\Support\MenuLayanan::warna($k->nama) }}">
                <span class="svc-tile-top">
                  <span class="svc-icon">@include('partials.ui-icon',['name'=>\App\Support\MenuLayanan::ikon($k->nama)])</span>
                  <span class="svc-tag" data-bidang="{{ strtolower($labelGrup) }}">{{ $labelGrup }}</span>
                </span>
                <h3>{{ $k->nama }}</h3>
                <p>{{ $k->layanans->take(3)->pluck('nama')->join(' · ') }}@if($k->layanans->count() > 3) · …@endif</p>
                <span class="svc-tile-foot">
                  <span>{{ $k->layanans->count() }} layanan</span>
                  @include('partials.ui-icon',['name'=>'arrow'])
                </span>
              </a>
            @endforeach
          </div>
        @endif
      @endforeach
    @endif

    <div class="svc-bidang" data-reveal>
      <a class="text-link" href="{{ route('publik.layanan.notaris') }}">Semua layanan notaris ({{ $layananNotaris->count() }}) @include('partials.ui-icon',['name'=>'arrow'])</a>
      <a class="text-link" href="{{ route('publik.layanan.ppat') }}">Semua layanan PPAT ({{ $layananPpat->count() }}) @include('partials.ui-icon',['name'=>'arrow'])</a>
    </div>
  </div>
</section>

{{-- 04 PERSYARATAN DOKUMEN --}}
<section class="section section-alt" aria-labelledby="judul-panduan">
  <div class="wrap split">
    <div data-reveal>
      <p class="kicker">Persyaratan dokumen</p>
      <h2 class="section-title" id="judul-panduan">Panduan per jenis pengurusan</h2>
      <p>
        Setiap panduan memuat daftar dokumen, tahapan, pertanyaan umum, dan sumber
        peraturan yang menjadi dasar persyaratan.
      </p>
      <a class="text-link" href="{{ route('panduan.index') }}">
        Buka seluruh panduan @include('partials.ui-icon',['name'=>'arrow'])
      </a>
      @include('partials.akta-gerak')
    </div>

    @php($nomorKelompok = 0)
    <ol class="index-list">
      @foreach(\App\Models\PanduanLayanan::GROUPS as $kunci => $label)
        @php($jumlah = $jumlahPanduan[$kunci] ?? 0)
        @if($jumlah > 0)
          @php($nomorKelompok++)
          <li data-reveal>
            <a href="{{ route('panduan.index',['kelompok'=>$kunci]) }}">
              <span class="reg">{{ str_pad($nomorKelompok, 2, '0', STR_PAD_LEFT) }}</span>
              <strong>{{ $label }}</strong>
              <span class="count-n">{{ $jumlah }} panduan</span>
              @include('partials.ui-icon',['name'=>'arrow'])
            </a>
          </li>
        @endif
      @endforeach
    </ol>
  </div>
</section>

{{-- 05 RUANG KANTOR --}}
{{--
  Foto kantor sebenarnya dengan keterangan faktual (tampak gedung, papan nama,
  ruang layanan). Sifatnya menerangkan tempat layanan, bukan ajakan — sejalan
  dengan Pasal 4 ayat 3 Kode Etik Notaris.
--}}
<section class="section section-alt home-ruang" aria-labelledby="judul-ruang">
  <div class="wrap">
    <header class="section-head" data-reveal>
      <div>
        <p class="kicker">Ruang kantor</p>
        <h2 id="judul-ruang">Tempat layanan di Grogol Petamburan</h2>
        <p>Konsultasi dan penandatanganan akta dilakukan di kantor, sesuai jadwal yang disepakati dengan kantor.</p>
      </div>
    </header>

    <div class="ruang-grid">
      <figure class="ruang-plate" data-reveal>
        <div class="ruang-frame" style="--ar: 1000 / 1200">
          <img src="{{ asset('images/kantor-gedung.jpg') }}" alt="Tampak depan gedung kantor Notaris dan PPAT Aries Buwana, Dipl.-Ing., S.H., M.Kn."
               width="1000" height="1200" loading="lazy" decoding="async">
          <span class="ruang-tag reg">01 · Tampak depan</span>
        </div>
        <figcaption>Papan nama kantor terpasang di depan gedung sebagai penanda alamat resmi.</figcaption>
      </figure>

      <figure class="ruang-plate" data-reveal>
        <div class="ruang-frame" style="--ar: 833 / 1041">
          <img src="{{ asset('images/kantor-papan-nama.jpg') }}" alt="Papan nama Kantor Notaris dan PPAT Aries Buwana, Dipl.-Ing., S.H., M.Kn."
               width="833" height="1041" loading="lazy" decoding="async">
          <span class="ruang-tag reg">02 · Papan nama</span>
        </div>
        <figcaption>Nama notaris beserta wilayah kerja PPAT tercantum pada papan nama kantor.</figcaption>
      </figure>

      <figure class="ruang-plate" data-reveal>
        <div class="ruang-frame" style="--ar: 1333 / 1000">
          <img src="{{ asset('images/kantor-ruangan.jpg') }}" alt="Ruang layanan di dalam kantor"
               width="1333" height="1000" loading="lazy" decoding="async">
          <span class="ruang-tag reg">03 · Ruang layanan</span>
        </div>
        <figcaption>Ruang tatap muka untuk konsultasi dan penandatanganan akta.</figcaption>
      </figure>
    </div>
  </div>
</section>

{{-- 06 KANTOR --}}
<section class="section" aria-labelledby="judul-kantor">
  <div class="wrap split">
    <div data-reveal>
      <p class="kicker">Kantor</p>
      <h2 class="section-title" id="judul-kantor">Alamat dan kontak</h2>
      <p>Kunjungan tatap muka dilakukan sesuai jadwal yang disepakati dengan kantor.</p>
      <div class="home-office-actions">
        <a class="btn btn-soft" href="{{ config('kantor.peta') }}" target="_blank" rel="noopener noreferrer">
          Buka lokasi di peta @include('partials.ui-icon',['name'=>'arrow'])
        </a>
        <a class="btn btn-soft" href="https://wa.me/{{ config('kantor.wa') }}" target="_blank" rel="noopener noreferrer">
          Hubungi melalui WhatsApp @include('partials.ui-icon',['name'=>'arrow'])
        </a>
      </div>
    </div>

    <div data-reveal>
    <dl class="data-list data-list-besar">
      <div><dt>Alamat</dt><dd>{{ config('kantor.alamat') }}</dd></div>
      <div><dt>Telepon</dt><dd><a href="tel:+{{ config('kantor.wa') }}">{{ config('kantor.telepon') }}</a></dd></div>
      <div><dt>Surel</dt><dd><a href="mailto:{{ config('kantor.email') }}">{{ config('kantor.email') }}</a></dd></div>
    </dl>
    @include('partials.jam-kantor')
    </div>
  </div>
</section>

@endsection
