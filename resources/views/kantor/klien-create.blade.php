@extends('layouts.app')
@section('title','Catat kontak klien')
@section('content')

<a class="back-link" href="{{ route('berkas.create') }}">@include('partials.ui-icon',['name'=>'back'])Catat berkas baru</a>

<header class="app-head">
  <div>
    <p class="kicker">Pencatatan awal</p>
    <h1>Catat kontak klien</h1>
    <p class="app-head-lead">Untuk klien yang datang ke kantor atau menghubungi melalui telepon dan WhatsApp.</p>
  </div>
</header>

@include('partials.studio-errors')

<div class="form-layout">
  <form class="kb-panel" method="POST" action="{{ route('kantor.klien.store') }}" data-nx-save>
    @csrf
    <div class="field">
      <label for="name">Nama lengkap</label>
      <input id="name" name="name" value="{{ old('name') }}" required maxlength="100" autocomplete="off" @error('name') aria-invalid="true" @enderror>
      @error('name')<p class="field-error">{{ $message }}</p>@enderror
    </div>

    <div class="form-row">
      <div class="field">
        <label for="no_telp">Telepon / WhatsApp</label>
        <input id="no_telp" name="no_telp" type="tel" value="{{ old('no_telp') }}" maxlength="20" autocomplete="off" aria-describedby="kontak-hint" @error('no_telp') aria-invalid="true" @enderror>
        @error('no_telp')<p class="field-error">{{ $message }}</p>@enderror
      </div>
      <div class="field">
        <label for="email">Email <span class="field-hint" style="display:inline">(bila ada)</span></label>
        <input id="email" name="email" type="email" value="{{ old('email') }}" maxlength="150" autocomplete="off" aria-describedby="kontak-hint" @error('email') aria-invalid="true" @enderror>
        @error('email')<p class="field-error">{{ $message }}</p>@enderror
      </div>
    </div>
    <p class="field-hint" id="kontak-hint" style="margin:calc(var(--sp-2) * -1) 0 var(--sp-4)">
      Isi setidaknya nomor telepon atau email. Pastikan klien belum tercatat sebelum menambah kontak baru.
    </p>

    <div class="field">
      <label for="alamat">Alamat <span class="field-hint" style="display:inline">(opsional)</span></label>
      <textarea id="alamat" name="alamat" maxlength="255" rows="2">{{ old('alamat') }}</textarea>
      @error('alamat')<p class="field-error">{{ $message }}</p>@enderror
    </div>

    <div class="form-actions">
      <button class="btn">Simpan dan catat berkas</button>
      <a class="text-link" href="{{ route('berkas.create') }}">Kembali</a>
    </div>
  </form>

  <aside class="side-help" aria-label="Akses portal">
    <p class="kicker">Akses portal</p>
    <h2>Diatur setelah pencatatan</h2>
    <p>Kontak ini dapat langsung dipakai untuk mencatat berkas. Notaris/PPAT dapat mengaktifkan akses portal setelah identitas dan kewenangan klien dipastikan.</p>
  </aside>
</div>
@endsection
