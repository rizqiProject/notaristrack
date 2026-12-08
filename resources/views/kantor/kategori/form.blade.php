@extends('layouts.app')
@section('title', isset($kategori) ? 'Ubah kategori' : 'Tambah kategori')
@section('content')

<a class="back-link" href="{{ route('kantor.kategori.index') }}">@include('partials.ui-icon',['name'=>'back'])Kategori layanan</a>

<header class="app-head">
  <div>
    <p class="kicker">Kategori layanan</p>
    <h1>{{ isset($kategori) ? 'Ubah kategori' : 'Tambah kategori' }}</h1>
  </div>
</header>

@include('partials.studio-errors')

<div class="form-layout">
  <form class="kb-panel" method="POST" action="{{ isset($kategori) ? route('kantor.kategori.update', $kategori) : route('kantor.kategori.store') }}">
    @csrf
    @isset($kategori) @method('PUT') @endisset

    <div class="field">
      <label for="nama">Nama kategori</label>
      <input id="nama" type="text" name="nama" value="{{ old('nama', $kategori?->nama) }}" required @error('nama') aria-invalid="true" @enderror>
      @error('nama')<p class="field-error">{{ $message }}</p>@enderror
    </div>

    <div class="form-actions">
      <button class="btn">Simpan</button>
      <a class="text-link" href="{{ route('kantor.kategori.index') }}">Batal</a>
    </div>
  </form>
</div>
@endsection
