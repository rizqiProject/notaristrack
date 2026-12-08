@extends('layouts.publik')
@section('title','Sertipikat elektronik')
@section('description','Keterangan umum mengenai sertipikat tanah elektronik dan pengaruhnya pada pengurusan di kantor PPAT.')
@section('content')

{{-- Halaman keterangan umum (bukan promosi, Pasal 4 ayat 3 Kode Etik Notaris).
     Isi diperiksa notaris; perbarui teks "Terakhir diperiksa" setiap kali isi ditinjau. --}}
@include('partials.page-head', [
  'judul' => 'Sertipikat elektronik',
  'ket' => 'Apa yang dimaksud sertipikat elektronik, dan apa artinya bagi pemilik tanah yang sedang atau akan mengurus berkas.',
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
          <li>Sertipikat elektronik adalah sertipikat tanah dalam bentuk dokumen digital resmi.</li>
          <li>Sertipikat kertas yang Anda pegang tetap berlaku.</li>
          <li>Jangan serahkan sertipikat asli kepada pihak yang tidak Anda kenal.</li>
        </ul>
      </section>

      <nav class="toc" aria-label="Isi halaman">
          <a href="#apa"><span class="reg">01</span>Apa itu sertipikat elektronik</a>
          <a href="#kertas"><span class="reg">02</span>Sertipikat kertas yang sudah ada</a>
          <a href="#pengurusan"><span class="reg">03</span>Pengaruhnya pada pengurusan</a>
          <a href="#dasar-hukum"><span class="reg">04</span>Dasar hukum</a>
      </nav>

      <section class="doc-section" id="apa">
        <header><span class="reg">01</span><h2>Apa itu sertipikat elektronik</h2></header>
        <p>Sertipikat elektronik adalah tanda bukti hak atas tanah yang diterbitkan kantor pertanahan dalam bentuk dokumen elektronik. Datanya tersimpan dalam sistem Kementerian ATR/BPN, dan pemilik menerima salinan resminya.</p>
        <p>Ketentuannya diatur dalam Peraturan Menteri ATR/Kepala BPN Nomor 3 Tahun 2023, yang menggantikan peraturan sertipikat elektronik tahun 2021.</p>
      </section>

      <section class="doc-section" id="kertas">
        <header><span class="reg">02</span><h2>Sertipikat kertas yang sudah ada</h2></header>
        <p>Sertipikat kertas tetap menjadi tanda bukti hak. Peralihan ke bentuk elektronik dilakukan kantor pertanahan melalui alih media, umumnya ketika ada layanan atas bidang tanah itu, misalnya peralihan hak, pemecahan, atau pencatatan hak tanggungan.</p>
        <div class="callout-warn">
          <strong>Hati-hati terhadap permintaan menyerahkan sertipikat</strong>
          <p>Alih media dilakukan melalui kantor pertanahan atau PPAT yang mengurus berkas Anda. Jangan menyerahkan sertipikat asli kepada pihak yang tidak Anda kenal.</p>
        </div>
      </section>

      <section class="doc-section" id="pengurusan">
        <header><span class="reg">03</span><h2>Pengaruhnya pada pengurusan</h2></header>
        <ul>
          <li>Pengecekan sertipikat, surat keterangan pendaftaran tanah, dan pendaftaran hak tanggungan sudah dilayani secara elektronik.</li>
          <li>PPAT menyiapkan dokumen pengurusan dalam bentuk elektronik sebelum menyampaikannya ke kantor pertanahan.</li>
          <li>Data pada sertipikat dicocokkan dengan data kantor pertanahan. Bila ada selisih, misalnya penulisan nama atau luas, perbaikan data dapat diminta lebih dahulu.</li>
        </ul>
        <p>Karena itu, kantor dapat meminta dokumen pendukung tambahan untuk menyamakan data sebelum akta dibuat.</p>
      </section>

      <section class="doc-section" id="dasar-hukum">
        <header><span class="reg">04</span><h2>Dasar hukum</h2></header>
        <ul>
          <li>Peraturan Menteri ATR/Kepala BPN Nomor 3 Tahun 2023 tentang Penerbitan Dokumen Elektronik dalam Kegiatan Pendaftaran Tanah.</li>
          <li>Peraturan Pemerintah Nomor 18 Tahun 2021 tentang Hak Pengelolaan, Hak Atas Tanah, Satuan Rumah Susun, dan Pendaftaran Tanah.</li>
          <li>Peraturan Pemerintah Nomor 24 Tahun 1997 tentang Pendaftaran Tanah.</li>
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
