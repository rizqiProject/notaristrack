@extends('layouts.app')
@section('title', 'Catat berkas baru')
@section('content')

<a class="back-link" href="{{ route('berkas.index') }}">@include('partials.ui-icon',['name'=>'back'])Berkas pengurusan</a>

<header class="app-head">
  <div>
    <p class="kicker">Berkas pengurusan</p>
    <h1>Catat berkas baru</h1>
    <p class="app-head-lead">Nomor berkas dibuat otomatis setelah disimpan. Klien dapat menelusuri berkas dengan nomor dan tahunnya.</p>
  </div>
</header>

@include('partials.studio-errors')

<div class="form-layout">
  <form class="kb-panel" method="POST" action="{{ route('berkas.store') }}" data-nx-save>
    @csrf

    <div class="form-section">
      <h2>Klien dan layanan</h2>
      <div class="field">
        <label for="klien_id">Klien</label>
        <select id="klien_id" name="klien_id" required @error('klien_id') aria-invalid="true" @enderror>
          <option value="">Pilih klien</option>
          @foreach ($kliens as $k)
            <option value="{{ $k->id }}" @selected((string) old('klien_id', request('klien_id')) === (string) $k->id)>{{ $k->name }} ({{ $k->username }})</option>
          @endforeach
        </select>
        <p class="field-hint">Klien belum tercatat? <a class="text-link" href="{{ route('kantor.klien.create') }}">Catat kontak klien</a> terlebih dahulu.</p>
        @error('klien_id')<p class="field-error">{{ $message }}</p>@enderror
      </div>

      <div class="field">
        <label for="layanan_id">Layanan</label>
        <select id="layanan_id" name="layanan_id" required @error('layanan_id') aria-invalid="true" @enderror>
          <option value="">Pilih layanan</option>
          @include('partials.pilihan-layanan', ['dipilih' => old('layanan_id'), 'tampilkanEstimasi' => false])
        </select>
        @error('layanan_id')<p class="field-error">{{ $message }}</p>@enderror
      </div>
    </div>

    <div class="form-section">
      <h2>Penanganan <span class="field-hint" style="display:inline;font-weight:400">· boleh diisi nanti</span></h2>
      <div class="form-row">
        <div class="field">
          <label for="staf_id">Penanggung jawab</label>
          <select id="staf_id" name="staf_id">
            <option value="">Belum ditentukan</option>
            @foreach ($stafs as $s)
              <option value="{{ $s->id }}" @selected((string) old('staf_id') === (string) $s->id)>{{ $s->name }} ({{ ucfirst($s->role) }})</option>
            @endforeach
          </select>
          @error('staf_id')<p class="field-error">{{ $message }}</p>@enderror
        </div>
        <div class="field">
          <label for="target_selesai">Perkiraan selesai</label>
          <input id="target_selesai" type="date" name="target_selesai" value="{{ old('target_selesai') }}">
          @error('target_selesai')<p class="field-error">{{ $message }}</p>@enderror
        </div>
      </div>

      <div class="field">
        <label for="catatan">Catatan awal untuk klien</label>
        <textarea id="catatan" name="catatan" rows="3" aria-describedby="catatan-hint">{{ old('catatan') }}</textarea>
        <p class="field-hint" id="catatan-hint">Tampil di portal klien. Jangan tulis catatan internal di sini.</p>
        @error('catatan')<p class="field-error">{{ $message }}</p>@enderror
      </div>
    </div>

    <div class="form-actions">
      <button class="btn">Simpan berkas</button>
      <a class="text-link" href="{{ route('berkas.index') }}">Batal</a>
    </div>
  </form>

  <aside class="side-help" aria-label="Petunjuk">
    <p class="kicker">Sebelum menyimpan</p>
    <h2>Yang terjadi setelah berkas dicatat</h2>
    <ul>
      <li>Nomor berkas dan tahun dibuat otomatis dan dapat disampaikan kepada klien.</li>
      <li>Bila layanan memerlukan pemeriksaan Notaris/PPAT, berkas masuk antrean pemeriksaan.</li>
      <li>Perkiraan selesai sebaiknya diisi setelah kondisi berkas diketahui.</li>
    </ul>
  </aside>
</div>
@endsection
