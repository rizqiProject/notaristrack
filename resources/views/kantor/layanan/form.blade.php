@extends('layouts.app')
@section('title', isset($layanan) ? 'Ubah layanan' : 'Tambah layanan')
@section('content')

<a class="back-link" href="{{ route('kantor.layanan.index') }}">@include('partials.ui-icon',['name'=>'back'])Layanan kantor</a>

<header class="app-head">
  <div>
    <p class="kicker">Layanan kantor</p>
    <h1>{{ isset($layanan) ? 'Ubah layanan' : 'Tambah layanan' }}</h1>
    @isset($layanan)<p class="app-head-lead">{{ $layanan->nama }}</p>@endisset
  </div>
</header>

@include('partials.studio-errors')

<div class="form-layout">
  <form class="kb-panel" method="POST" action="{{ isset($layanan) ? route('kantor.layanan.update', $layanan) : route('kantor.layanan.store') }}" data-nx-save>
    @csrf
    @isset($layanan) @method('PUT') @endisset

    <div class="form-section">
      <h2>Identitas layanan</h2>
      <div class="field">
        <label for="nama">Nama layanan</label>
        <input id="nama" type="text" name="nama" value="{{ old('nama', $layanan?->nama) }}" required @error('nama') aria-invalid="true" @enderror>
        @error('nama')<p class="field-error">{{ $message }}</p>@enderror
      </div>

      <div class="form-row">
        <div class="field">
          <label for="bidang-layanan">Bidang</label>
          <select id="bidang-layanan" name="bidang" required aria-describedby="bantuan-bidang" @error('bidang') aria-invalid="true" @enderror>
            <option value="">Pilih bidang</option>
            @foreach (\App\Enums\BidangLayanan::cases() as $b)
              <option value="{{ $b->value }}" @selected(old('bidang', $layanan?->bidang?->value) === $b->value)>{{ $b->label() }}</option>
            @endforeach
          </select>
          @error('bidang')<p class="field-error">{{ $message }}</p>@enderror
        </div>
        <div class="field">
          <label for="kategori_id">Kategori</label>
          <select id="kategori_id" name="kategori_id" @error('kategori_id') aria-invalid="true" @enderror>
            <option value="">Pilih kategori</option>
            @foreach ($kategoris as $k)
              <option value="{{ $k->id }}" @selected((string) old('kategori_id', $layanan?->kategori_id) === (string) $k->id)>{{ $k->nama }}</option>
            @endforeach
          </select>
          @error('kategori_id')<p class="field-error">{{ $message }}</p>@enderror
        </div>
      </div>
      <p class="field-hint" id="bantuan-bidang" style="margin-top:calc(var(--sp-2) * -1);margin-bottom:var(--sp-4)">
        Bidang menunjukkan kewenangan. Kategori mengelompokkan kebutuhan, misalnya badan usaha atau perjanjian. Pilih Notaris / PPAT untuk SKMHT.
      </p>

      <div class="field">
        <label for="deskripsi">Deskripsi</label>
        <textarea id="deskripsi" name="deskripsi" rows="4" @error('deskripsi') aria-invalid="true" @enderror>{{ old('deskripsi', $layanan?->deskripsi) }}</textarea>
        @error('deskripsi')<p class="field-error">{{ $message }}</p>@enderror
      </div>

      <div class="field">
        <label for="estimasi_hari">Estimasi pengerjaan (hari)</label>
        <input id="estimasi_hari" class="input-short" type="number" name="estimasi_hari" min="1" max="365" value="{{ old('estimasi_hari', $layanan?->estimasi_hari ?? 14) }}" @error('estimasi_hari') aria-invalid="true" @enderror>
        @error('estimasi_hari')<p class="field-error">{{ $message }}</p>@enderror
      </div>
    </div>

    <div class="form-section">
      <h2>Pengaturan</h2>
      <label class="check-block">
        <input type="checkbox" name="aktif" value="1" @checked(old('aktif', $layanan?->aktif ?? true))>
        <span>Layanan aktif<small>Tampil di situs dan dapat dipilih.</small></span>
      </label>
      <input type="hidden" name="perlu_pemeriksaan_notaris" value="0">
      <label class="check-block">
        <input type="checkbox" name="perlu_pemeriksaan_notaris" value="1" @checked(old('perlu_pemeriksaan_notaris', $layanan?->perlu_pemeriksaan_notaris ?? true))>
        <span>Berkas baru memerlukan pemeriksaan Notaris/PPAT<small>Tetapkan sesuai kewenangan dan jenis pekerjaan. Berlaku untuk berkas baru.</small></span>
      </label>
    </div>

    <div class="form-actions">
      <button class="btn">Simpan</button>
      <a class="text-link" href="{{ route('kantor.layanan.index') }}">Batal</a>
    </div>
  </form>

  <aside class="side-help" aria-label="Petunjuk">
    <p class="kicker">Catatan</p>
    <h2>Perubahan langsung tampil di situs</h2>
    <ul>
      <li>Nama dan deskripsi layanan aktif tampil di halaman Layanan.</li>
      <li>Persyaratan dokumen diatur terpisah melalui Kelola panduan.</li>
      <li>Layanan nonaktif tidak dapat dipilih untuk berkas baru.</li>
    </ul>
  </aside>
</div>
@endsection
