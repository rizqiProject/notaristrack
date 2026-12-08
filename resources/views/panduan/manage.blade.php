@extends('layouts.app')
@section('title','Kelola panduan')
@section('content')

<header class="app-head">
  <div>
    <p class="kicker">Informasi untuk klien</p>
    <h1>Kelola panduan</h1>
    <p class="app-head-lead">Persyaratan dokumen, alur, dan tanya jawab yang tampil di halaman Persyaratan.</p>
  </div>
  <div class="app-head-actions">
    <a class="btn" href="{{ route('panduan.kelola.create') }}">@include('partials.ui-icon',['name'=>'plus'])Tambah panduan</a>
  </div>
</header>

<a class="aside-link" style="margin-bottom:var(--sp-4)" href="{{ route('kantor.rujukan') }}">
  <span><strong>Bahan tanya jawab AHU</strong><small>{{ $rujukanCount }} kelompok draf impor tersedia di Rujukan AHU.</small></span>
  @include('partials.ui-icon',['name'=>'arrow'])
</a>

<form method="GET" class="filter-bar" role="search" aria-label="Cari panduan">
  <label class="sr-only" for="manage-q">Cari panduan kantor</label>
  <input id="manage-q" type="search" name="q" value="{{ $q }}" maxlength="120" placeholder="Cari judul panduan">
  <button class="btn btn-soft">Cari</button>
  @if($q)<a class="text-link" href="{{ route('panduan.kelola.index') }}">Hapus pencarian</a>@endif
</form>

<div class="kb-panel">
  <div class="table-scroll">
    <table class="data-table">
      <thead>
        <tr>
          <th scope="col">Panduan</th>
          <th scope="col">Kelompok</th>
          <th scope="col">Publikasi</th>
          <th scope="col">Pemeriksaan kantor</th>
          <th scope="col"><span class="sr-only">Tindakan</span></th>
        </tr>
      </thead>
      <tbody>
        @forelse($items as $guide)
          <tr>
            <td>
              <strong>{{ $guide->judul }}</strong>
              <small>{{ $guide->layanan->nama ?? 'Belum ditautkan ke layanan' }}</small>
            </td>
            <td>{{ $guide->groupLabel() }}</td>
            <td><span class="status-chip" data-tone="{{ $guide->published ? 'selesai' : 'netral' }}">{{ $guide->published ? 'Tayang' : 'Draf' }}</span></td>
            <td>
              @if($guide->reviewed_at)
                <span class="reg">{{ $guide->reviewed_at->format('d/m/Y') }}</span>
              @else
                <span class="status-chip" data-tone="tunggu">Perlu ditinjau</span>
              @endif
            </td>
            <td><span class="row-actions"><a class="text-link" href="{{ route('panduan.kelola.edit', $guide) }}">Ubah</a></span></td>
          </tr>
        @empty
          <tr><td colspan="5" class="empty-cell">Belum ada panduan dalam daftar ini.</td></tr>
        @endforelse
      </tbody>
    </table>
  </div>
</div>

@include('partials.pager', ['items' => $items])
@endsection
