@extends('layouts.publik')
@section('title',$layanan->nama)
@section('content')

@php

  $deskripsi = ! \Illuminate\Support\Str::startsWith(\Illuminate\Support\Str::lower($layanan->deskripsi ?? ''), 'data contoh') && $layanan->deskripsi
      ? $layanan->deskripsi : null;
  $ringkasan = $panduan?->ringkasan ?: ($deskripsi ?: 'Ruang lingkup dan persyaratan pengurusan ditentukan setelah kebutuhan diperiksa kantor.');

  $dokumen = collect($panduan?->body['documents'] ?? []);
  $dokumenWajib = $dokumen->reject(fn ($d) => $d['conditional'] ?? false);
  $dokumenBersyarat = $dokumen->filter(fn ($d) => $d['conditional'] ?? false);
  $tahapan = $panduan?->body['stages'] ?? [];
  $hasil = $panduan?->body['outputs'] ?? [];
  $catatan = $panduan?->body['notes'] ?? [];

  $bagian = [
    ['ruang-lingkup', 'Ruang lingkup'],
    ['persyaratan', 'Dokumen yang disiapkan'],
    ['tahapan', 'Tahapan'],
    ['catatan', 'Catatan'],
  ];
@endphp

@include('partials.page-head', [
  'judul' => $layanan->nama,
  'ket' => \Illuminate\Support\Str::limit($ringkasan, 220),
  'kicker' => $layanan->bidang ? $layanan->labelBidang() : 'Layanan kantor',
  'induk' => 'Layanan',
  'indukUrl' => route('publik.layanan'),
])

<section class="section">
  <div class="wrap doc-layout">

    <article>
      <nav class="toc" aria-label="Isi halaman">
        @foreach($bagian as $i => [$id, $label])
          <a href="#{{ $id }}"><span class="reg">0{{ $i + 1 }}</span>{{ $label }}</a>
        @endforeach
      </nav>

      <section class="doc-section" id="ruang-lingkup">
        <header><span class="reg">01</span><h2>Ruang lingkup</h2></header>
        <p>{{ $panduan?->cakupan ?: 'Rincian penugasan ditentukan sesuai kebutuhan pengurusan dan kewenangan kantor.' }}</p>
        @if($hasil)
          <h3>Hasil pengurusan</h3>
          <ul>
            @foreach($hasil as $out)<li>{{ $out }}</li>@endforeach
          </ul>
        @endif
      </section>

      <section class="doc-section" id="persyaratan">
        <header><span class="reg">02</span><h2>Dokumen yang disiapkan</h2></header>
        @if($panduan)
          <p>Persyaratan awal. Kantor memeriksa kelengkapan sesuai keadaan pengurusan dan para pihak.</p>
          <ul class="checklist">
            @foreach($dokumenWajib as $doc)<li>{{ $doc['label'] }}</li>@endforeach
          </ul>
          @if($dokumenBersyarat->isNotEmpty())
            <h3>Bila berlaku</h3>
            <ul class="checklist checklist-muted">
              @foreach($dokumenBersyarat as $doc)<li>{{ $doc['label'] }}</li>@endforeach
            </ul>
          @endif
          <p style="margin-top:var(--sp-4)">
            <a class="text-link" href="{{ route('panduan.show', $panduan) }}">
              Panduan lengkap dan sumber peraturan @include('partials.ui-icon',['name'=>'arrow'])
            </a>
          </p>
        @else
          <p>Persyaratan dijelaskan kantor setelah kebutuhan pengurusan diketahui.</p>
        @endif
      </section>

      <section class="doc-section" id="tahapan">
        <header><span class="reg">03</span><h2>Tahapan</h2></header>
        <ol class="steps">
          @forelse($tahapan as $stage)
            <li>
              <div>
                <strong>{{ $stage['label'] }}</strong>
                @if(!empty($stage['evidence']))<p>{{ $stage['evidence'] }}</p>@endif
                @if(!empty($stage['actor']))<small>{{ $stage['actor'] }}</small>@endif
              </div>
            </li>
          @empty
            <li><div><strong>Sampaikan kebutuhan</strong><p>Jelaskan maksud pengurusan kepada kantor.</p></div></li>
            <li><div><strong>Lengkapi persyaratan</strong><p>Ikuti arahan dan pemeriksaan dokumen dari kantor.</p></div></li>
            <li><div><strong>Ikuti tindak lanjut</strong><p>Tahapan mengikuti jenis layanan dan keadaan berkas.</p></div></li>
          @endforelse
        </ol>
      </section>

      <section class="doc-section" id="catatan">
        <header><span class="reg">04</span><h2>Catatan</h2></header>
        <ul>
          @forelse($catatan as $note)
            <li>{{ $note }}</li>
          @empty
            <li>Kelengkapan akhir mengikuti keadaan pengurusan dan pemeriksaan kantor.</li>
          @endforelse
        </ul>
        <p class="note" style="margin-top:var(--sp-4)">
          Biaya dan perkiraan waktu disampaikan setelah ruang lingkup penugasan dan kelengkapan dokumen diperiksa.
        </p>
      </section>
    </article>

    <aside class="doc-aside" aria-label="Pengajuan">
      <div class="aside-card">
        <h2>Mengajukan pengurusan</h2>
        <p>Ajukan jadwal konsultasi untuk membicarakan kebutuhan dan dokumen yang dimiliki.</p>
        <a class="btn" href="{{ route('booking.mulai',['layanan_id'=>$layanan->id]) }}">Ajukan konsultasi</a>
        @if($panduan)
          <a class="btn btn-soft" href="{{ route('persiapan.create',$panduan) }}">Simpan persiapan dokumen</a>
        @endif
        <dl class="data-list">
          @if($layanan->bidang)<div><dt>Bidang</dt><dd>{{ $layanan->labelBidang() }}</dd></div>@endif
          @if($layanan->bidang?->value === 'ppat')
            <div><dt>Wilayah kerja</dt><dd>{{ config('kantor.ppat_wilayah') }}</dd></div>
          @endif
          <div><dt>Biaya &amp; waktu</dt><dd>Disampaikan setelah kebutuhan diperiksa</dd></div>
        </dl>
      </div>

      <a class="aside-link" href="https://wa.me/{{ config('kantor.wa') }}" target="_blank" rel="noopener noreferrer">
        <span><strong>Tanya kantor melalui WhatsApp</strong><small>{{ config('kantor.telepon') }}</small></span>
        @include('partials.ui-icon',['name'=>'arrow'])
      </a>
    </aside>

  </div>
</section>
@endsection
