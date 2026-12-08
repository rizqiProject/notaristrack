@extends('layouts.app')
@section('title', 'Artikel kantor')
@section('content')

<header class="app-head">
  <div>
    <p class="kicker">Pengelolaan kantor</p>
    <h1>Artikel kantor</h1>
    <p class="app-head-lead">Staf dapat membuat draf. Hanya Notaris yang dapat menerbitkan dan menghapus.</p>
  </div>
  <div class="app-head-actions">
    <a class="btn btn-soft" href="{{ route('asisten.staf.index') }}">Bantuan penulisan</a>
    <a class="btn" href="{{ route('artikel.kelola.create') }}">@include('partials.ui-icon',['name'=>'plus'])Artikel baru</a>
  </div>
</header>

<div class="kb-panel">
  <div class="table-scroll">
    <table class="data-table">
      <thead>
        <tr>
          <th scope="col">Judul</th>
          <th scope="col">Status</th>
          <th scope="col">Penulis</th>
          <th scope="col">Diubah</th>
          <th scope="col"><span class="sr-only">Tindakan</span></th>
        </tr>
      </thead>
      <tbody>
        @forelse ($items as $a)
          <tr>
            <td>
              <strong>{{ $a->judul }}</strong>
              @if ($a->dibuat_dengan_ai)<small>Draf awal dibuat dengan bantuan AI</small>@endif
            </td>
            <td>
              <span class="status-chip" data-tone="{{ $a->status === 'terbit' ? 'selesai' : 'netral' }}">{{ $a->status === 'terbit' ? 'Terbit' : 'Draf' }}</span>
            </td>
            <td>{{ $a->penulis->name ?? '-' }}</td>
            <td><span class="reg">{{ $a->updated_at->format('d/m/Y H:i') }}</span></td>
            <td>
              <span class="row-actions">
                @if ($a->status === 'terbit')
                  <a class="text-link" href="{{ route('publik.artikel.show', $a->slug) }}" target="_blank" rel="noopener">Lihat</a>
                @endif
                @if ($a->status === 'draf' || auth()->user()->isNotaris())
                  <a class="text-link" href="{{ route('artikel.kelola.edit', $a) }}">Ubah</a>
                @endif
                @if (auth()->user()->isNotaris())
                  <form method="POST" action="{{ route('artikel.kelola.destroy', $a) }}" data-confirm="Hapus artikel “{{ $a->judul }}”?">
                    @csrf @method('DELETE')
                    <button class="link-btn link-danger">Hapus</button>
                  </form>
                @endif
              </span>
            </td>
          </tr>
        @empty
          <tr><td colspan="5" class="empty-cell">Belum ada artikel.</td></tr>
        @endforelse
      </tbody>
    </table>
  </div>
</div>

@include('partials.pager', ['items' => $items])
@endsection
