@extends('layouts.publik')
@section('title','Pajak dan biaya negara pada jual beli tanah')
@section('description','Keterangan umum mengenai PPh, BPHTB, dan biaya negara pada jual beli tanah dan bangunan, serta siapa yang membayarnya.')
@section('content')

{{-- Halaman keterangan umum (bukan promosi, Pasal 4 ayat 3 Kode Etik Notaris).
     Isi diperiksa notaris; perbarui teks "Terakhir diperiksa" setiap kali isi ditinjau. --}}
@include('partials.page-head', [
  'judul' => 'Pajak dan biaya negara pada jual beli tanah',
  'ket' => 'Siapa membayar apa, dan kapan, pada jual beli tanah atau bangunan. Halaman ini tidak memuat biaya jasa kantor.',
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
          <li>Penjual membayar PPh. Pembeli membayar BPHTB.</li>
          <li>Keduanya dibayar sebelum akta jual beli ditandatangani.</li>
          <li>Besarnya dihitung kantor dari nilai transaksi dan data pajak tanah.</li>
        </ul>
      </section>

      <nav class="toc" aria-label="Isi halaman">
          <a href="#ringkas"><span class="reg">01</span>Dua pajak, dua pihak</a>
          <a href="#pph"><span class="reg">02</span>PPh penjual</a>
          <a href="#bphtb"><span class="reg">03</span>BPHTB pembeli</a>
          <a href="#biaya-negara"><span class="reg">04</span>Biaya negara lainnya</a>
          <a href="#urutan"><span class="reg">05</span>Urutan yang lazim</a>
          <a href="#dasar-hukum"><span class="reg">06</span>Dasar hukum</a>
      </nav>

      <section class="doc-section" id="ringkas">
        <header><span class="reg">01</span><h2>Dua pajak, dua pihak</h2></header>
        <p>Pada jual beli tanah atau bangunan ada dua pajak yang berbeda. Keduanya dibayar sebelum akta jual beli ditandatangani.</p>
        <dl class="data-list">
          <div><dt>Penjual</dt><dd>Pajak Penghasilan (PPh) atas pengalihan hak, dibayar ke kas negara.</dd></div>
          <div><dt>Pembeli</dt><dd>Bea Perolehan Hak atas Tanah dan Bangunan (BPHTB), dibayar ke pemerintah daerah tempat tanah berada.</dd></div>
        </dl>
      </section>

      <section class="doc-section" id="pph">
        <header><span class="reg">02</span><h2>PPh penjual</h2></header>
        <p>PPh atas pengalihan hak bersifat final dan dihitung dari nilai pengalihan. Tarif yang umum berlaku adalah 2,5%. Untuk keadaan tertentu, misalnya rumah sederhana yang dijual pengembang atau pengalihan kepada pemerintah, tarifnya berbeda.</p>
        <p>Setelah dibayar, bukti setor diteliti oleh kantor pajak. Hasil penelitian ini yang sering disebut validasi PPh.</p>
      </section>

      <section class="doc-section" id="bphtb">
        <header><span class="reg">03</span><h2>BPHTB pembeli</h2></header>
        <p>BPHTB dihitung dari nilai perolehan setelah dikurangi bagian yang tidak kena pajak. Tarif paling tinggi 5%, dan besar pengurang ditetapkan oleh tiap daerah, sehingga hasil hitungnya bisa berbeda antara satu kota dan kota lain.</p>
        <p>Bila jual beli tidak didahului perjanjian pengikatan jual beli, BPHTB terutang pada saat akta jual beli ditandatangani. Bukti setor kemudian diteliti oleh pemerintah daerah.</p>
      </section>

      <section class="doc-section" id="biaya-negara">
        <header><span class="reg">04</span><h2>Biaya negara lainnya</h2></header>
        <ul>
          <li>Pengecekan sertipikat di kantor pertanahan, dilakukan sebelum akta dibuat.</li>
          <li>Penerimaan negara bukan pajak (PNBP) untuk pendaftaran peralihan hak, yang dikenal sebagai balik nama.</li>
          <li>PNBP pendaftaran hak tanggungan, bila pembelian dibiayai kredit dengan jaminan tanah tersebut.</li>
        </ul>
        <p>Pajak Bumi dan Bangunan (PBB) tahun berjalan dan tunggakannya perlu lunas, karena datanya dipakai dalam penelitian pajak.</p>
      </section>

      <section class="doc-section" id="urutan">
        <header><span class="reg">05</span><h2>Urutan yang lazim</h2></header>
        <ol class="steps">
          <li><div><strong>Pengecekan sertipikat</strong><p>Kantor memeriksa kesesuaian sertipikat dengan data kantor pertanahan.</p></div></li>
          <li><div><strong>Penghitungan dan pembayaran pajak</strong><p>PPh oleh penjual, BPHTB oleh pembeli.</p></div></li>
          <li><div><strong>Penelitian bukti setor</strong><p>Oleh kantor pajak untuk PPh dan pemerintah daerah untuk BPHTB.</p></div></li>
          <li><div><strong>Penandatanganan akta jual beli</strong><p>Di hadapan PPAT, dihadiri para pihak dan saksi.</p></div></li>
          <li><div><strong>Pendaftaran peralihan hak</strong><p>PPAT menyampaikan akta dan dokumennya ke kantor pertanahan paling lambat tujuh hari kerja sejak akta ditandatangani.</p></div></li>
        </ol>
      </section>

      <section class="doc-section" id="dasar-hukum">
        <header><span class="reg">06</span><h2>Dasar hukum</h2></header>
        <ul>
          <li>Peraturan Pemerintah Nomor 34 Tahun 2016 tentang PPh atas penghasilan dari pengalihan hak atas tanah dan/atau bangunan.</li>
          <li>Undang-Undang Nomor 1 Tahun 2022 dan Peraturan Pemerintah Nomor 35 Tahun 2023 mengenai pajak daerah, termasuk BPHTB.</li>
          <li>Peraturan Pemerintah Nomor 24 Tahun 1997 tentang Pendaftaran Tanah.</li>
          <li>Peraturan daerah setempat mengenai BPHTB.</li>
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
