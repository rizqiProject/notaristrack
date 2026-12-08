@extends('layouts.publik')
@section('title','Hasil penelusuran berkas')
@section('content')

@php
  $kode = $pelacakan['status_kode'] ?? null;
  $nada = match ($kode) {
      'selesai', 'diserahkan' => 'selesai',
      'menunggu_klien' => 'tunggu',
      default => null,
  };
  // Sengaja tidak menampilkan urutan tahap yang belum dicapai (tanpa kesan progres).
@endphp

@include('partials.page-head', [
  'judul' => $pelacakan['layanan'],
  'kicker' => 'No. '.$pelacakan['nomor'].' / '.$pelacakan['tahun'],
  'induk' => 'Cek berkas',
  'indukUrl' => route('cek-status'),
  'remah' => 'Hasil',
])

<section class="section">
  <div class="wrap doc-layout">

    <div>
      <article class="status-sheet">
        <div class="status-sheet-head">
          <span class="status-chip" @if($nada) data-tone="{{ $nada }}" @endif>{{ $pelacakan['status'] }}</span>
          <h2>{{ $pelacakan['penjelasan'] }}</h2>
        </div>
        <dl class="data-list">
          <div><dt>Posisi berkas</dt><dd>{{ $pelacakan['posisi'] }}</dd></div>
          <div>
            <dt>Perkiraan selesai</dt>
            <dd>
              {{ $pelacakan['target'] ?? 'Belum ditetapkan' }}
              @if($pelacakan['target'])
                <br><small style="color:var(--ink-mute)">Mengikuti kelengkapan dokumen dan proses di instansi.</small>
              @endif
            </dd>
          </div>
        </dl>
        <div class="status-next">
          @include('partials.ui-icon',['name'=>'info'])
          <div>
            <strong>Langkah berikutnya</strong>
            <p>{{ $pelacakan['langkah'] }}</p>
          </div>
        </div>
      </article>

      <section class="doc-section">
        <header><h2>Riwayat dari kantor</h2></header>
        @if(count($pelacakan['riwayat']))
          <ol class="timeline">
            @foreach($pelacakan['riwayat'] as $event)
              <li @if($loop->first) class="is-latest" aria-current="step" @endif>
                <time>{{ $event['tanggal'] }}</time>
                <span>{{ $event['label'] }}@if($loop->first)<small class="latest-tag">Terbaru</small>@endif</span>
              </li>
            @endforeach
          </ol>
        @else
          <p>Riwayat belum tersedia. Status saat ini tetap berlaku.</p>
        @endif
        <p class="field-hint">Pembaruan dicatat oleh kantor, tanpa koneksi langsung ke sistem BPN atau AHU.</p>
      </section>
    </div>

    <aside class="doc-aside" aria-label="Tindak lanjut">
      <a class="aside-link" href="{{ route('login') }}">
        <span><strong>Lihat dokumen berkas</strong><small>Masuk ke portal klien.</small></span>
        @include('partials.ui-icon',['name'=>'arrow'])
      </a>
      <a class="aside-link" href="https://wa.me/{{ config('kantor.wa') }}" target="_blank" rel="noopener noreferrer">
        <span><strong>Tanyakan kepada kantor</strong><small>WhatsApp {{ config('kantor.telepon') }}</small></span>
        @include('partials.ui-icon',['name'=>'arrow'])
      </a>
      <a class="text-link" href="{{ route('cek-status') }}">Telusuri berkas lain @include('partials.ui-icon',['name'=>'arrow'])</a>
    </aside>

  </div>
</section>
@endsection
