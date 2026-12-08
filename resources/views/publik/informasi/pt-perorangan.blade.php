@extends('layouts.publik')
@section('title','PT perorangan dan PT persekutuan modal')
@section('description','Perbedaan PT perorangan dan PT persekutuan modal, serta jenis yang pendiriannya memerlukan akta notaris.')
@section('content')

{{-- Halaman keterangan umum (bukan promosi, Pasal 4 ayat 3 Kode Etik Notaris).
     Isi diperiksa notaris; perbarui teks "Terakhir diperiksa" setiap kali isi ditinjau. --}}
@include('partials.page-head', [
  'judul' => 'PT perorangan dan PT persekutuan modal',
  'ket' => 'Dua jenis perseroan terbatas, dan mana yang pendiriannya dibuat dengan akta notaris.',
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
          <li>PT dengan dua pendiri atau lebih dibuat dengan akta notaris.</li>
          <li>PT perorangan untuk usaha kecil didirikan sendiri secara daring, tanpa notaris.</li>
          <li>Kantor membuat akta untuk PT dengan dua pendiri atau lebih, dan dapat membantu menyiapkan pendaftaran PT perorangan.</li>
        </ul>
      </section>

      <nav class="toc" aria-label="Isi halaman">
          <a href="#beda"><span class="reg">01</span>Perbedaan pokok</a>
          <a href="#kantor"><span class="reg">02</span>Yang ditangani kantor ini</a>
          <a href="#siapkan"><span class="reg">03</span>Yang perlu disiapkan untuk PT persekutuan modal</a>
          <a href="#dasar-hukum"><span class="reg">04</span>Dasar hukum</a>
      </nav>

      <section class="doc-section" id="beda">
        <header><span class="reg">01</span><h2>Perbedaan pokok</h2></header>
        <dl class="data-list">
          <div><dt>PT persekutuan modal</dt><dd>Didirikan oleh dua pihak atau lebih dengan akta notaris, lalu disahkan sebagai badan hukum melalui sistem administrasi badan hukum Kementerian Hukum.</dd></div>
          <div><dt>PT perorangan</dt><dd>Didirikan oleh satu orang untuk usaha mikro dan kecil, dengan mengisi pernyataan pendirian secara daring. Pendiriannya tidak memakai akta notaris.</dd></div>
        </dl>
      </section>

      <section class="doc-section" id="kantor">
        <header><span class="reg">02</span><h2>Yang ditangani kantor ini</h2></header>
        <p>Kantor menangani pendirian, perubahan, dan pembubaran PT persekutuan modal. Pendirian PT perorangan dilakukan melalui layanan daring Kementerian Hukum tanpa akta notaris; kantor dapat membantu menyiapkan datanya. Rinciannya ada pada <a href="{{ route('panduan.index', ['q' => 'PT perorangan']) }}">panduan PT perorangan</a>.</p>
        <p>PT perorangan yang usahanya tidak lagi memenuhi kriteria usaha mikro dan kecil, atau yang pemegang sahamnya menjadi lebih dari satu, perlu diubah menjadi PT persekutuan modal. Perubahan itu dibuat dengan akta notaris.</p>
      </section>

      <section class="doc-section" id="siapkan">
        <header><span class="reg">03</span><h2>Yang perlu disiapkan untuk PT persekutuan modal</h2></header>
        <ul>
          <li>Beberapa pilihan nama perseroan.</li>
          <li>Identitas dan data perpajakan para pendiri dan pengurus.</li>
          <li>Kegiatan usaha beserta kode KBLI.</li>
          <li>Besar modal dasar, modal ditempatkan, dan pembagian saham.</li>
          <li>Alamat kedudukan perseroan.</li>
          <li>Dokumen pemilik manfaat: kuasa dari direksi kepada notaris, pernyataan direksi mengenai nama pemilik manfaat, dan persetujuan dari pemilik manfaat.</li>
        </ul>
        <p>Rincian lengkapnya ada pada <a href="{{ route('panduan.index', ['q' => 'pendirian PT']) }}">panduan pendirian PT</a>.</p>
      </section>

      <section class="doc-section" id="dasar-hukum">
        <header><span class="reg">04</span><h2>Dasar hukum</h2></header>
        <ul>
          <li>Undang-Undang Nomor 40 Tahun 2007 tentang Perseroan Terbatas, sebagaimana diubah dengan Undang-Undang Nomor 6 Tahun 2023.</li>
          <li>Peraturan Pemerintah Nomor 8 Tahun 2021 mengenai modal dasar perseroan dan perseroan untuk usaha mikro dan kecil.</li>
          <li>Peraturan Menteri Hukum Nomor 49 Tahun 2025 mengenai pendirian, perubahan, dan pembubaran perseroan.</li>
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
