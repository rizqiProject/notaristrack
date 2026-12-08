@extends('layouts.publik')
@section('title','Mengapa kantor meminta data Anda')
@section('description','Penjelasan mengenai kewajiban notaris dan PPAT mengenali pengguna jasa, dan data yang diminta dari klien.')
@section('content')

{{-- Halaman keterangan umum (bukan promosi, Pasal 4 ayat 3 Kode Etik Notaris).
     Isi diperiksa notaris; perbarui teks "Terakhir diperiksa" setiap kali isi ditinjau. --}}
@include('partials.page-head', [
  'judul' => 'Mengapa kantor meminta data Anda',
  'ket' => 'Notaris dan PPAT diwajibkan mengenali pengguna jasanya. Halaman ini menjelaskan data yang diminta dan alasannya.',
  'kicker' => 'Keterangan umum',
  'induk' => 'Keterangan umum',
  'indukUrl' => route('publik.informasi'),
])

<section class="section">
  <div class="wrap doc-layout">

    <article data-reveal>
      {{-- Ringkasan: jawaban singkat lebih dahulu, rincian menyusul di bawah --}}
      <section class="ringkas" aria-label="Ringkasan">
        <h2>Singkatnya</h2>
        <ul>
          <li>Notaris dan PPAT wajib mengenali setiap kliennya. Ini berlaku untuk semua orang.</li>
          <li>Karena itu kantor meminta identitas, dan untuk transaksi tertentu, sumber dana.</li>
          <li>Data Anda dirahasiakan dan dipakai untuk pengurusan.</li>
        </ul>
      </section>

      <nav class="toc" aria-label="Isi halaman">
          <a href="#kewajiban"><span class="reg">01</span>Kewajiban mengenali pengguna jasa</a>
          <a href="#diminta"><span class="reg">02</span>Data yang lazim diminta</a>
          <a href="#kerahasiaan"><span class="reg">03</span>Kerahasiaan dan pelaporan</a>
          <a href="#dasar-hukum"><span class="reg">04</span>Dasar hukum</a>
      </nav>

      <section class="doc-section" id="kewajiban">
        <header><span class="reg">01</span><h2>Kewajiban mengenali pengguna jasa</h2></header>
        <p>Peraturan mengenai pencegahan pencucian uang dan pendanaan terorisme mewajibkan notaris dan PPAT mengenali setiap pengguna jasanya. Kewajiban ini berlaku untuk semua klien, bukan karena ada dugaan terhadap seseorang.</p>
        <p>Pengenalan itu paling sedikit mencakup identifikasi, yaitu mencatat data klien, dan verifikasi, yaitu mencocokkan data dengan dokumen aslinya.</p>
      </section>

      <section class="doc-section" id="diminta">
        <header><span class="reg">02</span><h2>Data yang lazim diminta</h2></header>
        <ul>
          <li>Identitas: KTP atau paspor, dan NPWP bila ada.</li>
          <li>Alamat, pekerjaan atau bidang usaha, dan nomor yang dapat dihubungi.</li>
          <li>Untuk badan usaha: akta pendirian dan perubahannya, pengesahan, serta susunan pengurus.</li>
          <li>Pemilik manfaat, yaitu orang yang pada akhirnya memiliki atau mengendalikan badan usaha.</li>
          <li>Tujuan transaksi dan sumber dana, untuk transaksi tertentu seperti jual beli properti atau pendirian badan usaha.</li>
        </ul>
      </section>

      <section class="doc-section" id="kerahasiaan">
        <header><span class="reg">03</span><h2>Kerahasiaan dan pelaporan</h2></header>
        <p>Notaris wajib merahasiakan isi akta dan keterangan yang diperoleh untuk pembuatan akta. Data yang Anda serahkan dipakai untuk pengurusan dan disimpan sebagai bagian dari berkas kantor.</p>
        <p>Peraturan yang sama mewajibkan notaris dan PPAT menyampaikan laporan kepada Pusat Pelaporan dan Analisis Transaksi Keuangan (PPATK) bila menemukan transaksi keuangan yang mencurigakan. Kewajiban ini ditetapkan undang-undang dan tidak bergantung pada persetujuan para pihak.</p>
        <p>Cara aplikasi kantor memperlakukan data akun dijelaskan pada <a href="{{ route('publik.privasi') }}">informasi privasi</a>.</p>
      </section>

      <section class="doc-section" id="dasar-hukum">
        <header><span class="reg">04</span><h2>Dasar hukum</h2></header>
        <ul>
          <li>Undang-Undang Nomor 8 Tahun 2010 tentang Pencegahan dan Pemberantasan Tindak Pidana Pencucian Uang.</li>
          <li>Peraturan Pemerintah Nomor 43 Tahun 2015 tentang Pihak Pelapor dalam Pencegahan dan Pemberantasan Tindak Pidana Pencucian Uang.</li>
          <li>Peraturan menteri mengenai penerapan prinsip mengenali pengguna jasa bagi notaris, serta ketentuan serupa bagi PPAT.</li>
          <li>Undang-Undang Jabatan Notaris mengenai kewajiban merahasiakan isi akta.</li>
        </ul>
        <p class="note" style="margin-top:var(--sp-4)">
          Peraturan dapat berubah. Untuk pengurusan Anda, kantor memakai ketentuan yang berlaku pada saat berkas diproses.
        </p>
      </section>
    </article>

    @include('partials.informasi-samping', ['diperiksa' => 'November 2026'])

  </div>
</section>

@endsection
