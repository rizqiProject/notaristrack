@extends('layouts.app')
@section('title','Pengurusan saya')
@section('content')
@php $adaFilter = $q !== '' || $kondisi !== '' || $bidang !== ''; @endphp

<header class="app-head">
  <div>
    <p class="kicker">Pengurusan yang tercatat</p>
    <h1>Pengurusan saya</h1>
    <p class="app-head-lead">Buka berkas untuk melihat posisi pengurusan, dokumen, dan catatan kantor.</p>
  </div>
  <div class="app-head-actions">
    <a class="btn btn-soft" href="{{ route('persiapan.index') }}">Persiapan awal</a>
  </div>
</header>

<form method="GET" class="filter-bar" role="search" aria-label="Saring berkas">
  <label class="sr-only" for="q">Cari berkas atau layanan</label>
  <input id="q" type="search" name="q" value="{{ $q }}" placeholder="Nomor, kode lama, atau nama layanan">
  <label class="sr-only" for="kondisi">Kondisi pengurusan</label>
  <select id="kondisi" name="kondisi">
    <option value="">Semua berkas</option>
    @foreach(['aktif' => 'Masih berjalan', 'menunggu' => 'Menunggu kelengkapan Anda', 'selesai' => 'Selesai atau sudah diserahkan'] as $value => $labelKondisi)
      <option value="{{ $value }}" @selected($kondisi === $value)>{{ $labelKondisi }}</option>
    @endforeach
  </select>
  @include('partials.filter-bidang')
  <button class="btn btn-soft">Terapkan</button>
  @if($adaFilter)<a class="text-link" href="{{ route('klien.berkas.index') }}">Hapus filter</a>@endif
</form>

@if($items->isEmpty())
  <div class="empty-state">
    <h2>{{ $adaFilter ? 'Berkas tidak ditemukan pada pilihan ini' : 'Belum ada berkas pada akun Anda' }}</h2>
    <p>{{ $adaFilter ? 'Coba kata pencarian lain atau hapus filter.' : 'Berkas akan muncul setelah kantor mencatat pengurusan atas akun Anda.' }}</p>
    <a class="btn btn-soft" href="{{ route('panduan.index') }}">Pelajari persiapan pengurusan</a>
  </div>
@else
  <div class="card-grid">
    @foreach($items as $b)
      @php($menungguAnda = $b->status === \App\Enums\StatusBerkas::MenungguKlien)
      <article class="kb-panel booking-card">
        <div class="booking-card-top">
          <span class="reg" style="color:var(--ink);font-size:14px;white-space:nowrap">{{ $b->nomorTampil() }}</span>
          @include('partials.badge-status', ['status' => $b->status, 'labelStatus' => \App\Support\StatusPelacakan::label($b->status)])
        </div>
        <h3>
          <a href="{{ route('klien.berkas.show', $b) }}">{{ $b->layanan->nama ?? 'Layanan tidak tersedia' }}</a>
          <small>{{ \App\Support\StatusPelacakan::posisi($b->status, $b->posisi_berkas) }}</small>
        </h3>
        <dl class="booking-when">
          <div><dt>Perkiraan selesai</dt><dd>{{ $b->target_selesai?->format('d/m/Y') ?? 'Belum dicatat' }}</dd></div>
          <div><dt>Penanggung jawab</dt><dd>{{ $b->staf->name ?? 'Belum ditentukan' }}</dd></div>
        </dl>
        @if($menungguAnda)
          <div class="callout-warn">
            <strong>Perlu tindakan Anda</strong>
            <p>Kantor menunggu kelengkapan dari Anda. Buka berkas untuk membaca catatan dokumen yang diperlukan.</p>
          </div>
        @endif
        <div class="booking-actions">
          <a class="btn {{ $menungguAnda ? '' : 'btn-soft' }} btn-sm" href="{{ route('klien.berkas.show', $b) }}">Buka berkas</a>
          @if($b->kode)<span class="record-tag">Kode lama {{ $b->kode }}</span>@endif
        </div>
      </article>
    @endforeach
  </div>
@endif

@include('partials.pager', ['items' => $items])
@endsection
