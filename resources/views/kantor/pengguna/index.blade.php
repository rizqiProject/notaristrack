@extends('layouts.app')
@section('title', 'Pengguna & akses')
@section('content')

<header class="app-head">
  <div>
    <p class="kicker">Pengelolaan kantor</p>
    <h1>Pengguna &amp; akses</h1>
    <p class="app-head-lead">Akun Notaris/PPAT, staf, dan klien. Akses portal hanya aktif bila diizinkan.</p>
  </div>
  <div class="app-head-actions">
    <a class="btn" href="{{ route('kantor.pengguna.create') }}">@include('partials.ui-icon',['name'=>'plus'])Tambah pengguna</a>
  </div>
</header>

<form method="GET" class="filter-bar" role="search" aria-label="Saring pengguna">
  <label class="sr-only" for="cari-pengguna">Cari nama, username, atau email</label>
  <input id="cari-pengguna" type="search" name="q" value="{{ $q }}" placeholder="Nama, username, atau email">
  <label class="sr-only" for="filter-peran">Peran pengguna</label>
  <select id="filter-peran" name="role">
    <option value="">Semua peran</option>
    @foreach (['notaris' => 'Notaris/PPAT', 'staf' => 'Staf', 'klien' => 'Klien'] as $nilai => $label)
      <option value="{{ $nilai }}" @selected($role === $nilai)>{{ $label }}</option>
    @endforeach
  </select>
  <button class="btn btn-soft">Cari</button>
  @if($q || $role)
    <a class="text-link" href="{{ route('kantor.pengguna.index') }}">Hapus filter</a>
  @endif
</form>

<p class="list-meta"><span>{{ $items->total() }} pengguna</span></p>

<div class="kb-panel">
  <div class="table-scroll">
    <table class="data-table">
      <thead>
        <tr>
          <th scope="col">Nama</th>
          <th scope="col">Username</th>
          <th scope="col">Email</th>
          <th scope="col">Peran</th>
          <th scope="col"><span class="sr-only">Tindakan</span></th>
        </tr>
      </thead>
      <tbody>
        @forelse ($items as $item)
          <tr>
            <td>
              <strong>{{ $item->name }}</strong>
              @if($item->id === auth()->id())<small>Akun Anda</small>@endif
            </td>
            <td>
              @if($item->login_aktif)
                <span class="reg">{{ $item->username }}</span>
              @else
                <span class="muted">Akses portal belum aktif</span>
              @endif
            </td>
            <td>{{ $item->email ?: '-' }}</td>
            <td>
              <span class="status-chip" @if($item->role === 'klien') data-tone="netral" @endif>{{ $item->label_peran }}</span>
            </td>
            <td>
              <span class="row-actions">
                <a class="text-link" href="{{ route('kantor.pengguna.edit', $item) }}">Ubah</a>
                @unless ($item->id === auth()->id())
                  <form method="POST" action="{{ route('kantor.pengguna.destroy', $item) }}" data-confirm="Hapus pengguna {{ $item->name }}?">
                    @csrf @method('DELETE')
                    <button class="link-btn link-danger">Hapus</button>
                  </form>
                @endunless
              </span>
            </td>
          </tr>
        @empty
          <tr><td colspan="5" class="empty-cell">Tidak ada pengguna yang cocok.</td></tr>
        @endforelse
      </tbody>
    </table>
  </div>
</div>

@include('partials.pager', ['items' => $items])
@endsection
