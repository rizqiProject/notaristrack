@extends('layouts.publik')
@section('title','Panduan persyaratan dokumen')
@section('description','Daftar persyaratan dokumen untuk setiap jenis layanan notaris dan PPAT pada Kantor Notaris dan PPAT Aries Buwana, Dipl.-Ing., S.H., M.Kn.')
@section('content')

@php
  $awal = !$q && !$group && !$availability;
  $slugs = array_column(config('pengalaman-kantor.pilihan_awal', []), 'slug');
  $pilihan = $items->whereIn('slug', $slugs)->sortBy(fn ($p) => array_search($p->slug, $slugs));
@endphp

@include('partials.page-head', [
  'judul' => 'Panduan persyaratan dokumen',
  'ket' => 'Setiap jenis pengurusan memiliki persyaratan berbeda. Pilih layanan untuk melihat dokumen, tahapan, dan pertanyaan umum.',
  'induk' => 'Panduan',
])

<section class="section">
  <div class="wrap">

    <div class="stats">
      <div>
        <strong data-count>{{ $counts->sum() }}</strong>
        <small>Panduan tersedia</small>
      </div>
      <div>
        <strong data-count>{{ count(\App\Models\PanduanLayanan::GROUPS) }}</strong>
        <small>Kelompok layanan</small>
      </div>
      <div>
        <strong data-count>{{ $items->where('layanan.aktif', true)->count() }}</strong>
        <small>Layanan kantor</small>
      </div>
    </div>

    <form class="search-wide" method="GET" action="{{ route('panduan.index') }}" role="search">
      <label class="sr-only" for="guide-search">Cari layanan atau dokumen</label>
      <input id="guide-search" type="search" name="q" maxlength="120"
             value="{{ $q }}" placeholder="Cari persyaratan, misalnya: AJB, pendirian PT, waris, apostille">
      @if($group)<input type="hidden" name="kelompok" value="{{ $group }}">@endif
      @if($availability)<input type="hidden" name="ketersediaan" value="{{ $availability }}">@endif
      <button class="btn">Cari</button>
    </form>

    <nav class="chips" aria-label="Kelompok panduan">
      <a href="{{ route('panduan.index', ['q' => $q]) }}" @if(!$group) aria-current="page" @endif>Semua</a>
      @foreach(\App\Models\PanduanLayanan::GROUPS as $key => $label)
        <a href="{{ route('panduan.index', ['q' => $q, 'kelompok' => $key]) }}"
           @if($group === $key) aria-current="page" @endif>{{ $label }}</a>
      @endforeach
    </nav>

    <div class="result-head">
      <h2>{{ $awal ? 'Panduan yang sering dibutuhkan' : ($group ? \App\Models\PanduanLayanan::GROUPS[$group] : 'Hasil pencarian') }}</h2>
      <span>
        @if($awal)
          Pilih jenis pengurusan
        @else
          {{ $items->count() }} panduan @if($q) untuk "{{ $q }}" @endif
        @endif
      </span>
    </div>

    <ul class="record-list" data-reveal>
      @forelse($awal ? $pilihan : $items as $panduan)
        <li class="record">
          <div class="record-main">
            <h2><a href="{{ route('panduan.show', $panduan) }}">{{ $panduan->judul }}</a></h2>
            @if($panduan->ringkasan)
              <p>{{ \Illuminate\Support\Str::limit($panduan->ringkasan, 150) }}</p>
            @endif
          </div>
          <div class="record-side">
            <span class="record-tag">{{ \App\Models\PanduanLayanan::GROUPS[$panduan->kelompok] ?? $panduan->kelompok }}</span>
            <a class="text-link" href="{{ route('panduan.show', $panduan) }}">Buka</a>
          </div>
        </li>
      @empty
        <li class="empty-state">
          <h2>Panduan tidak ditemukan</h2>
          <p>Coba kata kunci lain atau lihat seluruh kelompok panduan.</p>
        </li>
      @endforelse
    </ul>

    @if($awal)
      <div class="section-block">
        <h2>Telusuri berdasarkan kelompok</h2>
        <div class="groups" data-reveal>
          @foreach(\App\Models\PanduanLayanan::GROUPS as $key => $label)
            <a class="group" href="{{ route('panduan.index', ['kelompok' => $key]) }}">
              <strong>{{ $label }}</strong>
              <span>{{ $counts[$key] ?? 0 }} panduan</span>
            </a>
          @endforeach
        </div>
      </div>
    @endif

    <p class="section-foot">
      Perlu bantuan memilih jenis pengurusan?
      <a class="text-link" href="https://wa.me/{{ config('kantor.wa') }}" target="_blank" rel="noopener noreferrer">Hubungi kantor</a>
    </p>

  </div>
</section>

@endsection
