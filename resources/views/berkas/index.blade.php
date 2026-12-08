@extends('layouts.app')
@section('title', 'Berkas pengurusan')
@section('content')
@php
  $adaFilter = ($q ?? '') || ($status ?? '') || ($layananId ?? '') || ($terlambat ?? false) || ($bidang ?? '');
@endphp

<header class="app-head">
  <div>
    <p class="kicker">Daftar induk</p>
    <h1>Berkas pengurusan</h1>
    <p class="app-head-lead">Semua berkas kantor. Berkas yang melewati perkiraan selesai ditandai merah.</p>
  </div>
  <div class="app-head-actions">
    <a class="btn" href="{{ route('berkas.create') }}">@include('partials.ui-icon',['name'=>'plus'])Catat berkas baru</a>
  </div>
</header>

<form method="GET" class="filter-bar" role="search" aria-label="Saring berkas">
  <label class="sr-only" for="cari-berkas">Cari nomor berkas, kode lama, atau nama klien</label>
  <input id="cari-berkas" type="search" name="q" value="{{ $q ?? '' }}" placeholder="Nomor, kode NTR, atau nama klien">
  @include('partials.filter-bidang')
  <select name="status" aria-label="Status berkas">
    <option value="">Semua status</option>
    @foreach ($statuses as $s)
      <option value="{{ $s->value }}" @selected(($status ?? '') === $s->value)>{{ $s->label() }}</option>
    @endforeach
  </select>
  <select name="layanan_id" aria-label="Jenis layanan">
    <option value="">Semua layanan</option>
    @include('partials.pilihan-layanan', ['dipilih' => $layananId ?? '', 'tampilkanEstimasi' => false])
  </select>
  <label class="check"><input type="checkbox" name="terlambat" value="1" @checked($terlambat ?? false)> Melewati perkiraan</label>
  <button class="btn btn-soft">Terapkan</button>
  @if($adaFilter)
    <a class="text-link" href="{{ route('berkas.index') }}">Hapus filter</a>
  @endif
</form>

<p class="list-meta">
  <span>{{ $items->total() }} berkas{{ $adaFilter ? ' sesuai filter' : '' }}</span>
  @if($items->lastPage() > 1)<span>Halaman {{ $items->currentPage() }} dari {{ $items->lastPage() }}</span>@endif
</p>

<div class="kb-panel">
  <div class="table-scroll">
    <table class="data-table">
      <thead>
        <tr>
          <th scope="col">Nomor</th>
          <th scope="col">Klien</th>
          <th scope="col">Layanan</th>
          <th scope="col">Status &amp; posisi</th>
          <th scope="col">Perkiraan selesai</th>
          <th scope="col"><span class="sr-only">Tindakan</span></th>
        </tr>
      </thead>
      <tbody>
        @forelse ($items as $b)
          <tr>
            <td>
              <a class="reg" href="{{ route('berkas.show', $b) }}">{{ $b->nomorTampil() }}</a>
              @if($b->kode_berkas)<small>{{ $b->kode_berkas }}</small>@endif
            </td>
            <td>
              <strong>{{ $b->klien->name ?? '-' }}</strong>
              @if($b->klien?->no_telp || $b->klien?->email)<small>{{ $b->klien->no_telp ?? $b->klien->email }}</small>@endif
            </td>
            <td>
              {{ $b->layanan->nama ?? '-' }}
              <small>@include('partials.badge-bidang', ['layanan' => $b->layanan])</small>
            </td>
            <td>
              @include('partials.badge-status', ['status' => $b->status])
              @if($b->posisi_berkas)<small>{{ $b->posisi_berkas }}</small>@endif
            </td>
            <td style="white-space:nowrap">
              @if ($b->target_selesai)
                <span class="reg {{ $b->isTerlambat() ? 'late' : '' }}">{{ $b->target_selesai->format('d/m/Y') }}</span>
                @if ($b->isTerlambat())<small>Melewati perkiraan</small>@endif
              @else
                <span class="muted">Belum ditentukan</span>
              @endif
            </td>
            <td>
              <a class="text-link" href="{{ route('berkas.show', $b) }}" aria-label="Buka berkas {{ $b->nomorTampil() }}">Buka</a>
            </td>
          </tr>
        @empty
          <tr>
            <td colspan="6" class="empty-cell">
              {{ $adaFilter ? 'Tidak ada berkas yang sesuai dengan filter.' : 'Belum ada berkas yang dicatat.' }}
            </td>
          </tr>
        @endforelse
      </tbody>
    </table>
  </div>
</div>

@include('partials.pager', ['items' => $items])
@endsection
