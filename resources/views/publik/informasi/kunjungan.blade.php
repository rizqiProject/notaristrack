@extends('layouts.publik')
@section('title','Yang perlu dibawa saat datang')
@section('description','Keterangan umum mengenai hal yang perlu disiapkan dan dibawa pada kunjungan pertama ke Kantor Notaris dan PPAT Aries Buwana, Dipl.-Ing., S.H., M.Kn.')
@section('content')

{{-- Halaman keterangan umum (bukan promosi, Pasal 4 ayat 3 Kode Etik Notaris).
     Isi diperiksa notaris; perbarui teks "Terakhir diperiksa" setiap kali isi ditinjau. --}}
@include('partials.page-head', [
  'judul' => 'Yang perlu dibawa saat datang',
  'ket' => 'Persiapan untuk kunjungan pertama, supaya pemeriksaan dokumen dapat dilakukan dalam satu kali pertemuan.',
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
          <li>Datang sesuai jadwal yang sudah dikonfirmasi kantor.</li>
          <li>Bawa KTP asli dan dokumen asli yang terkait pengurusan.</li>
          <li>Simpan tanda terima. Nomornya dipakai untuk menelusuri berkas.</li>
        </ul>
      </section>

      <nav class="toc" aria-label="Isi halaman">
        <a href="#jadwal"><span class="reg">01</span>Jadwal</a>
        <a href="#dibawa"><span class="reg">02</span>Yang dibawa</a>
        <a href="#hadir"><span class="reg">03</span>Siapa yang hadir</a>
        <a href="#sesudah"><span class="reg">04</span>Sesudah kunjungan</a>
      </nav>

      <section class="doc-section" id="jadwal">
        <header><span class="reg">01</span><h2>Jadwal</h2></header>
        <p>Kunjungan dilakukan sesuai jadwal konsultasi yang sudah dikonfirmasi kantor. Jadwal dapat diajukan melalui <a href="{{ route('booking.mulai') }}">halaman pengajuan konsultasi</a>, dan berlaku setelah kantor mengonfirmasinya.</p>
        <p>Jam layanan dan alamat ada pada <a href="{{ route('publik.tentang') }}">halaman Kantor</a>.</p>
      </section>

      <section class="doc-section" id="dibawa">
        <header><span class="reg">02</span><h2>Yang dibawa</h2></header>
        <ul class="checklist">
          <li>KTP asli setiap pihak yang hadir.</li>
          <li>Dokumen asli yang terkait dengan pengurusan, misalnya sertipikat tanah atau akta perusahaan, beserta fotokopinya.</li>
          <li>Kartu Keluarga, dan buku nikah atau akta perkawinan bila pengurusan menyangkut harta bersama.</li>
          <li>NPWP, bila ada.</li>
          <li>Daftar dokumen dari panduan layanan yang sesuai, dengan tanda mana yang sudah ada dan mana yang belum.</li>
        </ul>
        <p style="margin-top:var(--sp-4)">Daftar dokumen untuk setiap layanan ada pada <a href="{{ route('panduan.index') }}">panduan persyaratan</a>. Bila ada dokumen yang belum tersedia, sampaikan saat konsultasi supaya kantor dapat menjelaskan cara melengkapinya.</p>
      </section>

      <section class="doc-section" id="hadir">
        <header><span class="reg">03</span><h2>Siapa yang hadir</h2></header>
        <p>Pada konsultasi awal, cukup pihak yang mengetahui keadaan pengurusan. Pada penandatanganan akta, para pihak hadir sendiri di hadapan notaris atau PPAT.</p>
        <ul>
          <li>Pasangan ikut hadir atau memberi persetujuan tertulis bila pengurusan menyangkut harta bersama.</li>
          <li>Pihak yang tidak dapat hadir diwakili dengan surat kuasa. Bentuk kuasa yang diperlukan dijelaskan kantor.</li>
          <li>Badan usaha diwakili pengurus yang berwenang menurut anggaran dasarnya.</li>
        </ul>
      </section>

      <section class="doc-section" id="sesudah">
        <header><span class="reg">04</span><h2>Sesudah kunjungan</h2></header>
        <p>Setelah dokumen diperiksa, kantor mencatat berkas dengan nomor dan tahun, lalu memberikan tanda terima. Nomor itu dipakai untuk <a href="{{ route('cek-status') }}">menelusuri tahap berkas</a> tanpa perlu masuk akun.</p>
        <div class="callout-warn">
          <strong>Simpan tanda terima</strong>
          <p>Dokumen asli yang dititipkan dicatat pada tanda terima. Simpan tanda terima sampai dokumen dikembalikan.</p>
        </div>
      </section>
    </article>

    @include('partials.informasi-samping', ['diperiksa' => 'November 2026'])

  </div>
</section>

@endsection
