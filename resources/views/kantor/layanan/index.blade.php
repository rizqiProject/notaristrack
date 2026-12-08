@extends('layouts.app')
@section('title', 'Layanan kantor')
@section('content')

<header class="app-head">
  <div>
    <p class="kicker">Pengelolaan kantor</p>
    <h1>Layanan kantor</h1>
    <p class="app-head-lead">Layanan aktif tampil di situs dan dapat dipilih saat mencatat berkas atau mengajukan konsultasi.</p>
  </div>
  <div class="app-head-actions">
    <a class="btn btn-soft" href="{{ route('kantor.kategori.index') }}">Kategori</a>
    <a class="btn" href="{{ route('kantor.layanan.create') }}">@include('partials.ui-icon',['name'=>'plus'])Tambah layanan</a>
  </div>
</header>

<form method="GET" class="filter-bar" role="search" aria-label="Saring layanan">
  <label class="sr-only" for="cari-layanan">Cari nama layanan</label>
  <input id="cari-layanan" type="search" name="q" value="{{ $q }}" placeholder="Cari nama layanan">
  @include('partials.filter-bidang')
  <label class="sr-only" for="filter-kategori">Kategori layanan</label>
  <select id="filter-kategori" name="kategori_id">
    <option value="">Semua kategori</option>
    @foreach ($kategoris as $k)
      <option value="{{ $k->id }}" @selected((string) $kategoriId === (string) $k->id)>{{ $k->nama }}</option>
    @endforeach
  </select>
  <button class="btn btn-soft">Cari</button>
  @if($q || $kategoriId || ($bidang ?? ''))
    <a class="text-link" href="{{ route('kantor.layanan.index') }}">Hapus filter</a>
  @endif
</form>

<p class="list-meta"><span>{{ $items->total() }} layanan</span></p>

<div class="kb-panel">
  <div class="table-scroll">
    <table class="data-table">
      <thead>
        <tr>
          <th scope="col">Layanan</th>
          <th scope="col">Kategori</th>
          <th scope="col">Estimasi</th>
          <th scope="col">Status</th>
          <th scope="col">Berkas</th>
          <th scope="col"><span class="sr-only">Tindakan</span></th>
        </tr>
      </thead>
      <tbody>
        @forelse ($items as $item)
          <tr>
            <td>
              <strong>{{ $item->nama }}</strong>
              <small>@include('partials.badge-bidang', ['layanan' => $item])</small>
            </td>
            <td>{{ $item->kategori->nama ?? '-' }}</td>
            <td><span class="reg">{{ $item->estimasi_hari }} hari</span></td>
            <td>
              <span class="status-chip" data-tone="{{ $item->aktif ? 'selesai' : 'netral' }}">{{ $item->aktif ? 'Aktif' : 'Nonaktif' }}</span>
            </td>
            <td><span class="reg">{{ $item->berkas_count }}</span></td>
            <td>
              <span class="row-actions">
                <a class="text-link" href="{{ route('kantor.layanan.edit', $item) }}">Ubah</a>
                <form method="POST" action="{{ route('kantor.layanan.destroy', $item) }}" data-confirm="Hapus layanan {{ $item->nama }}?">
                  @csrf @method('DELETE')
                  <button class="link-btn link-danger">Hapus</button>
                </form>
              </span>
            </td>
          </tr>
        @empty
          <tr><td colspan="6" class="empty-cell">Belum ada layanan yang sesuai.</td></tr>
        @endforelse
      </tbody>
    </table>
  </div>
</div>

@include('partials.pager', ['items' => $items])
@endsection
