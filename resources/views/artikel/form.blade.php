@extends('layouts.app')
@section('title', $artikel->exists ? 'Ubah artikel' : 'Artikel baru')
@section('content')
@php $notaris = auth()->user()->isNotaris(); @endphp

<a class="back-link" href="{{ route('artikel.kelola.index') }}">@include('partials.ui-icon',['name'=>'back'])Artikel kantor</a>

<header class="app-head">
  <div>
    <p class="kicker">Artikel kantor</p>
    <h1>{{ $artikel->exists ? 'Ubah artikel' : 'Artikel baru' }}</h1>
  </div>
</header>

@include('partials.studio-errors')

@if ($artikel->dibuat_dengan_ai)
  <div class="callout-warn" style="margin-bottom:var(--sp-5);max-width:960px">
    <strong>Draf dibuat dengan bantuan AI</strong>
    <p>Periksa isi dan faktanya, dan pastikan sesuai Kode Etik (tidak bersifat promosi) sebelum diterbitkan.</p>
  </div>
@endif

<div class="form-layout">
  <form class="kb-panel" method="POST" action="{{ $artikel->exists ? route('artikel.kelola.update', $artikel) : route('artikel.kelola.store') }}" data-nx-save>
    @csrf
    @if ($artikel->exists) @method('PUT') @endif

    <div class="field">
      <label for="judul">Judul</label>
      <input id="judul" type="text" name="judul" maxlength="150" value="{{ old('judul', $artikel->judul) }}" required @error('judul') aria-invalid="true" @enderror>
      @error('judul')<p class="field-error">{{ $message }}</p>@enderror
    </div>

    <div class="field">
      <label for="ringkasan">Ringkasan <span class="field-hint" style="display:inline">(opsional)</span></label>
      <textarea id="ringkasan" name="ringkasan" rows="2" maxlength="300" aria-describedby="ringkasan-hint" @error('ringkasan') aria-invalid="true" @enderror>{{ old('ringkasan', $artikel->ringkasan) }}</textarea>
      <p class="field-hint" id="ringkasan-hint">Paling banyak 300 karakter. Tampil di bawah judul dan di daftar artikel.</p>
      @error('ringkasan')<p class="field-error">{{ $message }}</p>@enderror
    </div>

    <div class="field">
      <label for="isi">Isi artikel</label>
      <textarea id="isi" name="isi" rows="18" aria-describedby="isi-hint" @error('isi') aria-invalid="true" @enderror>{{ old('isi', $artikel->isi) }}</textarea>
      <p class="field-hint" id="isi-hint">Teks biasa. Pisahkan paragraf dengan satu baris kosong.</p>
      @error('isi')<p class="field-error">{{ $message }}</p>@enderror
    </div>

    <div class="field">
      <label for="status">Status</label>
      <select id="status" name="status" @unless($notaris) aria-describedby="status-hint" @endunless @error('status') aria-invalid="true" @enderror>
        <option value="draf" @selected(old('status', $artikel->status) === 'draf')>Draf — tidak tampil di situs</option>
        @if ($notaris)
          <option value="terbit" @selected(old('status', $artikel->status) === 'terbit')>Terbit — tampil di situs</option>
        @endif
      </select>
      @unless ($notaris)<p class="field-hint" id="status-hint">Hanya Notaris yang dapat menerbitkan artikel.</p>@endunless
      @error('status')<p class="field-error">{{ $message }}</p>@enderror
    </div>

    <div class="form-actions">
      <button class="btn">Simpan</button>
      <a class="text-link" href="{{ route('artikel.kelola.index') }}">Batal</a>
    </div>
  </form>

  <aside class="side-help" aria-label="Pedoman penulisan">
    <p class="kicker">Pedoman</p>
    <h2>Sebelum menerbitkan</h2>
    <ul>
      <li>Tulis sebagai informasi umum, bukan nasihat hukum untuk kasus tertentu.</li>
      <li>Hindari bahasa promosi, sesuai Kode Etik.</li>
      <li>Periksa angka, nama peraturan, dan persyaratan terhadap sumber resmi.</li>
    </ul>
  </aside>
</div>
@endsection
