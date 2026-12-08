@extends('layouts.publik')
@section('title','Informasi privasi')
@section('description','Informasi yang digunakan aplikasi Kantor Notaris dan PPAT Aries Buwana, Dipl.-Ing., S.H., M.Kn., siapa yang dapat mengaksesnya, dan cara mengajukan permintaan terkait data.')
@section('content')

@php
  $bagian = [
    ['akun', 'Informasi pada akun'],
    ['cek-berkas', 'Cek berkas tanpa masuk akun'],
    ['dokumen', 'Dokumen dan catatan'],
    ['tautan', 'Tautan ke layanan lain'],
    ['permintaan', 'Permintaan terkait data'],
  ];
@endphp

@include('partials.page-head', [
  'judul' => 'Informasi privasi',
  'ket' => 'Penjelasan mengenai informasi yang digunakan dalam aplikasi, siapa yang dapat melihatnya, dan cara menghubungi kantor.',
  'kicker' => 'Akun dan informasi pengurusan',
  'induk' => 'Privasi',
])

<section class="section">
  <div class="wrap doc-layout">

    <article>
      <nav class="toc" aria-label="Isi halaman">
        @foreach($bagian as $i => [$id, $label])
          <a href="#{{ $id }}"><span class="reg">0{{ $i + 1 }}</span>{{ $label }}</a>
        @endforeach
      </nav>

      <section class="doc-section" id="akun">
        <header><span class="reg">01</span><h2>Informasi pada akun</h2></header>
        <p>
          Aplikasi menggunakan data akun, permintaan konsultasi, jawaban persiapan, dan dokumen
          yang Anda unggah untuk membantu pengurusan.
        </p>
        <dl class="data-list">
          <div><dt>Admin dan staf</dt><dd>Mengakses informasi sesuai kewenangannya.</dd></div>
          <div><dt>Klien</dt><dd>Hanya dapat membuka pengurusan miliknya sendiri.</dd></div>
        </dl>
      </section>

      <section class="doc-section" id="cek-berkas">
        <header><span class="reg">02</span><h2>Cek berkas tanpa masuk akun</h2></header>
        <p>Pencarian dengan nomor dan tahun hanya menampilkan informasi umum pengurusan.</p>

        <div class="duo">
          <div>
            <h3>Ditampilkan</h3>
            <ul class="privacy-list ya">
              @foreach(['Layanan dan status', 'Posisi pengurusan', 'Perkiraan selesai, bila ada', 'Riwayat yang dibagikan kantor'] as $item)
                <li>@include('partials.ui-icon',['name'=>'check'])<span>{{ $item }}</span></li>
              @endforeach
            </ul>
          </div>
          <div>
            <h3>Tidak ditampilkan</h3>
            <ul class="privacy-list tidak">
              @foreach(['Identitas dan kontak', 'Dokumen', 'Nomor berkas BPN', 'Catatan klien'] as $item)
                <li>@include('partials.ui-icon',['name'=>'x'])<span>{{ $item }}</span></li>
              @endforeach
            </ul>
          </div>
        </div>

        <div class="callout-warn" style="margin-top:var(--sp-5)">
          <strong>Simpan nomor berkas dengan baik</strong>
          <p>Nomor berkas dan tahun dapat digunakan orang lain yang mengetahuinya.</p>
        </div>
      </section>

      <section class="doc-section" id="dokumen">
        <header><span class="reg">03</span><h2>Dokumen dan catatan</h2></header>
        <p>
          Gunakan akun Anda untuk mengirim dokumen pengurusan. Hindari mengirim kata sandi atau
          data identitas lengkap melalui formulir pertanyaan umum. Catatan internal kantor tidak
          ditampilkan di portal klien.
        </p>
      </section>

      <section class="doc-section" id="tautan">
        <header><span class="reg">04</span><h2>Tautan ke layanan lain</h2></header>
        <p>
          Tautan WhatsApp, peta, dan sumber resmi membuka layanan pihak lain. Penggunaan layanan
          tersebut mengikuti ketentuan penyedianya.
        </p>
      </section>

      <section class="doc-section" id="permintaan">
        <header><span class="reg">05</span><h2>Permintaan terkait data</h2></header>
        <p>
          Hubungi kantor untuk meminta penjelasan atau koreksi atas data Anda. Permintaan
          penghapusan perlu diperiksa kantor karena sebagian dokumen pengurusan dapat terkait
          kewajiban penyimpanan.
        </p>
      </section>
    </article>

    <aside class="doc-aside" aria-label="Kontak">
      <div class="aside-card aside-card-gelap">
        <h2>Pertanyaan tentang data Anda</h2>
        <p>Sampaikan permintaan penjelasan, koreksi, atau penghapusan kepada kantor.</p>
        <a class="btn" href="mailto:{{ config('kantor.email') }}">Hubungi kantor melalui email</a>
        <dl class="data-list">
          <div><dt>Surel</dt><dd>{{ config('kantor.email') }}</dd></div>
          <div><dt>Telepon</dt><dd>{{ config('kantor.telepon') }}</dd></div>
        </dl>
      </div>
      <a class="aside-link" href="{{ route('cek-status') }}">
        <span><strong>Cek berkas</strong><small>Dengan nomor berkas dan tahun</small></span>
        @include('partials.ui-icon',['name'=>'arrow'])
      </a>
    </aside>

  </div>
</section>

@endsection
