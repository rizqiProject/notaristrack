@extends('layouts.app')
@section('title', 'Kategori layanan')
@section('content')

<header class="app-head">
  <div>
    <p class="kicker">Pengelolaan kantor</p>
    <h1>Kategori layanan</h1>
    <p class="app-head-lead">Pengelompokan jenis layanan kantor, misalnya badan usaha atau pertanahan.</p>
  </div>
  <div class="app-head-actions">
    <a class="btn" href="{{ route('kantor.kategori.create') }}">@include('partials.ui-icon',['name'=>'plus'])Tambah kategori</a>
  </div>
</header>

<div class="kb-panel">
  <div class="table-scroll">
    <table class="data-table">
      <thead>
        <tr>
          <th scope="col">Kategori</th>
          <th scope="col">Jumlah layanan</th>
          <th scope="col"><span class="sr-only">Tindakan</span></th>
        </tr>
      </thead>
      <tbody>
        @forelse ($items as $item)
          <tr>
            <td><strong>{{ $item->nama }}</strong></td>
            <td><span class="reg">{{ $item->layanans_count }}</span></td>
            <td>
              <span class="row-actions">
                <a class="text-link" href="{{ route('kantor.kategori.edit', $item) }}">Ubah</a>
                <form method="POST" action="{{ route('kantor.kategori.destroy', $item) }}" data-confirm="Hapus kategori {{ $item->nama }}?">
                  @csrf @method('DELETE')
                  <button class="link-btn link-danger">Hapus</button>
                </form>
              </span>
            </td>
          </tr>
        @empty
          <tr><td colspan="3" class="empty-cell">Belum ada kategori.</td></tr>
        @endforelse
      </tbody>
    </table>
  </div>
</div>

@include('partials.pager', ['items' => $items])
@endsection
