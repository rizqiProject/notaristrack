@extends('layouts.app')
@section('title','Rujukan AHU')
@section('content')

<header class="app-head">
  <div>
    <p class="kicker">Perpustakaan kantor</p>
    <h1>Rujukan AHU</h1>
    <p class="app-head-lead">Bahan kerja dari tanya jawab AHU. Periksa ketentuan terkini sebelum disampaikan kepada klien.</p>
  </div>
  @if(auth()->user()->isNotaris())
    <div class="app-head-actions">
      <a class="btn btn-soft" href="{{ route('panduan.kelola.index') }}">Panduan kantor</a>
    </div>
  @endif
</header>

<form method="GET" class="filter-bar" role="search" aria-label="Cari rujukan">
  <label class="sr-only" for="reference-q">Cari pertanyaan atau isi jawaban</label>
  <input id="reference-q" type="search" name="q" value="{{ $q }}" maxlength="120" placeholder="Contoh: nama PT atau perubahan pengurus">
  <label class="sr-only" for="reference-category">Kategori</label>
  <select id="reference-category" name="kategori">
    <option value="">Semua kategori</option>
    @foreach($categories as $category)
      <option @selected($kategori === $category)>{{ $category }}</option>
    @endforeach
  </select>
  <button class="btn btn-soft">Cari</button>
  @if($q || $kategori)
    <a class="text-link" href="{{ route('kantor.rujukan') }}">Hapus filter</a>
  @endif
</form>

<p class="list-meta"><span>{{ $items->total() }} pertanyaan</span></p>

@if($items->isEmpty())
  <div class="empty-state">
    <h2>{{ $categories->isEmpty() ? 'Belum ada bahan AHU yang diimpor' : 'Pertanyaan tidak ditemukan' }}</h2>
    <p>{{ $categories->isEmpty() ? 'Paket impor AHU yang sudah tersedia dapat dipakai untuk menambah rujukan.' : 'Coba kata kunci lain atau pilih kategori berbeda.' }}</p>
  </div>
@else
  <div class="accordion ref-list">
    @foreach($items as $item)
      <details>
        <summary><span><small>{{ $item['category'] }}</small>{{ $item['question'] }}</span></summary>
        <div class="ref-answer">
          <p>{{ $item['answer'] }}</p>
          <div class="sx-actions">
            @foreach($item['sources'] as $source)
              <a class="text-link" href="{{ $source['url'] }}" target="_blank" rel="noopener noreferrer">Buka sumber AHU @include('partials.ui-icon',['name'=>'arrow'])</a>
            @endforeach
            @if(auth()->user()->isNotaris())
              <a class="text-link" href="{{ route('panduan.kelola.create', ['rujukan' => $item['guide']->slug, 'faq' => $item['index']]) }}">Gunakan sebagai bahan panduan</a>
            @endif
          </div>
          <p class="note">Bahan rujukan yang diimpor. Biaya, waktu, dan syarat perlu ditinjau kembali.</p>
        </div>
      </details>
    @endforeach
  </div>
@endif

@include('partials.pager', ['items' => $items])
@endsection
