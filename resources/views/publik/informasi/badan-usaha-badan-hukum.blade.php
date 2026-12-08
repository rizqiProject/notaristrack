@extends('layouts.publik')
@section('title','Badan usaha dan badan hukum')
@section('description','Perbedaan badan usaha dan badan hukum, bentuk yang berbadan hukum dan yang bukan, serta bentuk yang pendiriannya dibuat dengan akta notaris.')
@section('content')

{{-- Halaman keterangan umum (bukan promosi, Pasal 4 ayat 3 Kode Etik Notaris).
     Isi diperiksa notaris; perbarui teks "Terakhir diperiksa" setiap kali isi ditinjau. --}}
@include('partials.page-head', [
  'judul' => 'Badan usaha dan badan hukum',
  'ket' => 'Beda badan usaha dengan badan hukum, bentuk mana yang berbadan hukum, dan bentuk mana yang pendiriannya dibuat dengan akta notaris.',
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
          <li>Badan usaha adalah bentuk yang menjalankan usaha. Badan hukum adalah statusnya sebagai subjek hukum yang berdiri sendiri.</li>
          <li>Pada badan hukum, harta usaha terpisah dari harta pribadi pemilik dan tanggung jawabnya terbatas. Pada yang bukan badan hukum, harta menyatu dan tanggung jawabnya sampai harta pribadi.</li>
          <li>Berbadan hukum: PT, PT perorangan, yayasan, perkumpulan, dan koperasi. Bukan badan hukum: CV, firma, dan persekutuan perdata.</li>
          <li>Hampir semua pendiriannya dibuat dengan akta notaris, kecuali PT perorangan yang didaftarkan sendiri secara daring.</li>
        </ul>
      </section>

      <nav class="toc" aria-label="Isi halaman">
          <a href="#beda"><span class="reg">01</span>Perbedaan pokok</a>
          <a href="#berbadan-hukum"><span class="reg">02</span>Bentuk yang berbadan hukum</a>
          <a href="#bukan"><span class="reg">03</span>Bentuk yang bukan badan hukum</a>
          <a href="#akta"><span class="reg">04</span>Mana yang dibuat dengan akta notaris</a>
          <a href="#dasar-hukum"><span class="reg">05</span>Dasar hukum</a>
      </nav>

      <section class="doc-section" id="beda">
        <header><span class="reg">01</span><h2>Perbedaan pokok</h2></header>
        <p>Badan usaha adalah kesatuan yang menjalankan kegiatan usaha. Sebagian badan usaha berstatus badan hukum, sebagian lagi tidak. Badan hukum adalah subjek hukum yang berdiri sendiri, terpisah dari orang yang mendirikannya.</p>
        <dl class="data-list">
          <div><dt>Harta kekayaan</dt><dd>Badan hukum: harta usaha terpisah dari harta pribadi pemilik. Bukan badan hukum: harta usaha menyatu dengan harta pribadi pemilik atau sekutu.</dd></div>
          <div><dt>Tanggung jawab</dt><dd>Badan hukum: terbatas, sebatas modal yang disetor. Bukan badan hukum: tidak terbatas, dapat sampai ke harta pribadi.</dd></div>
          <div><dt>Saat berdiri</dt><dd>Badan hukum: lahir setelah disahkan negara melalui Kementerian Hukum. Bukan badan hukum: cukup didaftarkan, tanpa pengesahan sebagai badan hukum.</dd></div>
          <div><dt>Bertindak atas nama</dt><dd>Badan hukum dapat memiliki hak, memikul kewajiban, dan berperkara atas namanya sendiri. Yang bukan badan hukum diwakili oleh para sekutu atau pemiliknya.</dd></div>
        </dl>
      </section>

      <section class="doc-section" id="berbadan-hukum">
        <header><span class="reg">02</span><h2>Bentuk yang berbadan hukum</h2></header>
        <dl class="data-list">
          <div><dt>Perseroan terbatas (PT)</dt><dd>Persekutuan modal yang didirikan dua pihak atau lebih dengan akta notaris, lalu disahkan sebagai badan hukum oleh Kementerian Hukum.</dd></div>
          <div><dt>PT perorangan</dt><dd>PT untuk usaha mikro dan kecil yang didirikan satu orang. Tetap berstatus badan hukum, tetapi didaftarkan secara daring tanpa akta notaris.</dd></div>
          <div><dt>Yayasan</dt><dd>Badan hukum yang kekayaannya dipisahkan untuk tujuan sosial, keagamaan, atau kemanusiaan. Bukan untuk mencari keuntungan. Didirikan dengan akta notaris dan disahkan Kementerian Hukum.</dd></div>
          <div><dt>Perkumpulan</dt><dd>Kumpulan orang untuk tujuan bersama yang bukan membagi keuntungan. Menjadi badan hukum setelah disahkan Kementerian Hukum.</dd></div>
          <div><dt>Koperasi</dt><dd>Badan usaha beranggotakan orang yang berasas kekeluargaan. Didirikan dengan akta pendirian dan disahkan sebagai badan hukum.</dd></div>
        </dl>
      </section>

      <section class="doc-section" id="bukan">
        <header><span class="reg">03</span><h2>Bentuk yang bukan badan hukum</h2></header>
        <dl class="data-list">
          <div><dt>Persekutuan komanditer (CV)</dt><dd>Didirikan dua orang atau lebih, terdiri atas sekutu aktif yang mengurus usaha dan sekutu pasif yang menyetor modal. Dibuat dengan akta notaris, lalu didaftarkan, tanpa pengesahan sebagai badan hukum.</dd></div>
          <div><dt>Firma</dt><dd>Persekutuan yang menjalankan usaha dengan satu nama bersama. Seluruh sekutu bertanggung jawab secara pribadi dan tidak terbatas. Dibuat dengan akta notaris lalu didaftarkan.</dd></div>
          <div><dt>Persekutuan perdata</dt><dd>Kerja sama dua orang atau lebih yang memasukkan sesuatu untuk dibagi hasilnya. Dapat dibuat dengan akta notaris lalu didaftarkan.</dd></div>
          <div><dt>Usaha perseorangan</dt><dd>Usaha milik satu orang, misalnya usaha dagang (UD). Tidak berbadan hukum; harta usaha dan harta pribadi tidak terpisah.</dd></div>
        </dl>
        <p class="note">CV, firma, dan persekutuan perdata tetap sah dan dapat berjalan. Statusnya bukan badan hukum berarti harta dan tanggung jawabnya tidak terpisah dari para sekutu, bukan berarti tidak resmi.</p>
      </section>

      <section class="doc-section" id="akta">
        <header><span class="reg">04</span><h2>Mana yang dibuat dengan akta notaris</h2></header>
        <p>Kantor membuat akta pendirian, perubahan, dan pembubaran untuk PT persekutuan modal, yayasan, perkumpulan, koperasi, CV, firma, dan persekutuan perdata. Untuk bentuk yang berbadan hukum, setelah akta dibuat kantor membantu proses pengesahannya pada Kementerian Hukum. Untuk CV, firma, dan persekutuan perdata, kantor membantu pendaftarannya.</p>
        <p>PT perorangan didirikan sendiri secara daring tanpa akta notaris; kantor dapat membantu menyiapkan datanya. Keterangan lebih lengkap ada pada <a href="{{ route('publik.informasi.pt') }}">halaman PT perorangan dan PT persekutuan modal</a>, dan daftar dokumen per layanan ada pada <a href="{{ route('panduan.index') }}">panduan persyaratan</a>.</p>
      </section>

      <section class="doc-section" id="dasar-hukum">
        <header><span class="reg">05</span><h2>Dasar hukum</h2></header>
        <ul>
          <li>Kitab Undang-Undang Hukum Dagang (KUHD) untuk firma dan persekutuan komanditer (CV).</li>
          <li>Kitab Undang-Undang Hukum Perdata untuk persekutuan perdata.</li>
          <li>Undang-Undang Nomor 40 Tahun 2007 tentang Perseroan Terbatas, sebagaimana diubah dengan Undang-Undang Nomor 6 Tahun 2023.</li>
          <li>Undang-Undang Nomor 16 Tahun 2001 tentang Yayasan, sebagaimana diubah dengan Undang-Undang Nomor 28 Tahun 2004.</li>
          <li>Undang-Undang Nomor 25 Tahun 1992 tentang Perkoperasian.</li>
          <li>Peraturan Menteri Hukum Nomor 17 Tahun 2018 tentang pendaftaran persekutuan komanditer, firma, dan persekutuan perdata.</li>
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
