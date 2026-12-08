@extends('layouts.publik')
@section('title', $artikel->judul)
@section('description', \Illuminate\Support\Str::limit($artikel->ringkasan ?: strip_tags($artikel->isi), 160))
@section('content')

@php
  $menit = max(1, (int) ceil(str_word_count(strip_tags($artikel->isi)) / 200));
  $lain = \App\Models\Artikel::terbit()->where('id', '<>', $artikel->id)->orderByDesc('diterbitkan_at')->take(3)->get();
  $tanggal = $artikel->diterbitkan_at?->locale('id')->translatedFormat('j F Y');
@endphp

<div id="progres-baca" class="read-progress" aria-hidden="true"></div>

@include('partials.page-head', [
  'judul' => $artikel->judul,
  'ket' => $artikel->ringkasan,
  'kicker' => trim(($tanggal ? $tanggal.' · ' : '').$menit.' menit baca'),
  'induk' => 'Artikel',
  'indukUrl' => route('publik.artikel'),
  'remah' => \Illuminate\Support\Str::limit($artikel->judul, 48),
])

<section class="section">
  <div class="wrap doc-layout">

    <article id="isi-artikel">
      <div class="prose">{{ $artikel->isi }}</div>

      <p class="note" style="margin-top:var(--sp-6)">
        Informasi bersifat umum dan bukan nasihat hukum. Konfirmasikan kebutuhan Anda kepada notaris.
        @if($artikel->dibuat_dengan_ai)
          Naskah awal artikel ini dibuat dengan bantuan AI.
        @endif
      </p>

      <div class="btn-row" style="margin-top:var(--sp-4)">
        <button type="button" id="salin-tautan" class="btn btn-soft btn-sm"><span>Salin tautan</span></button>
        <a class="text-link" href="{{ route('publik.artikel') }}">Kembali ke daftar artikel</a>
      </div>
    </article>

    <aside class="doc-aside" aria-label="Tindak lanjut">
      <div class="aside-card">
        <h2>Berkas Anda didaftarkan di kantor ini?</h2>
        <p>Lihat perkembangan pengurusan menggunakan nomor berkas kantor dan tahunnya.</p>
        <a class="btn" href="{{ route('cek-status') }}">Cek status berkas</a>
      </div>
      <a class="aside-link" href="{{ route('booking.mulai') }}">
        <span><strong>Ajukan konsultasi</strong><small>Bicarakan kebutuhan Anda dengan kantor</small></span>
        @include('partials.ui-icon',['name'=>'arrow'])
      </a>
    </aside>

  </div>
</section>

@if($lain->isNotEmpty())
  <section class="section section-alt">
    <div class="wrap">
      <div class="section-head"><h2>Artikel lainnya</h2></div>
      <ul class="record-list">
        @foreach($lain as $a)
          <li class="record">
            <div class="record-main">
              <h2><a href="{{ route('publik.artikel.show', $a->slug) }}">{{ $a->judul }}</a></h2>
              @if($a->ringkasan)<p>{{ \Illuminate\Support\Str::limit($a->ringkasan, 140) }}</p>@endif
            </div>
            <div class="record-side">
              @if($a->diterbitkan_at)
                <time class="record-tag" datetime="{{ $a->diterbitkan_at->toDateString() }}">{{ $a->diterbitkan_at->locale('id')->translatedFormat('j M Y') }}</time>
              @endif
            </div>
          </li>
        @endforeach
      </ul>
    </div>
  </section>
@endif

@push('scripts')
<script>
(() => {
  const bar = document.getElementById('progres-baca');
  const isi = document.getElementById('isi-artikel');
  if (bar && isi) {
    const atur = () => {
      const r = isi.getBoundingClientRect();
      const total = r.height - window.innerHeight;
      const maju = total > 0 ? Math.min(1, Math.max(0, -r.top / total)) : 1;
      bar.style.transform = 'scaleX(' + maju + ')';
    };
    addEventListener('scroll', atur, { passive: true });
    addEventListener('resize', atur);
    atur();
  }

  const tombol = document.getElementById('salin-tautan');
  if (!tombol) return;
  tombol.addEventListener('click', () => {
    const label = tombol.querySelector('span');
    if (!navigator.clipboard?.writeText) {
      window.prompt('Salin tautan ini:', location.href);
      return;
    }
    navigator.clipboard.writeText(location.href).then(() => {
      label.textContent = 'Tautan disalin';
      setTimeout(() => { label.textContent = 'Salin tautan'; }, 2000);
    });
  });
})();
</script>
@endpush

@endsection
