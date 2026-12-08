@extends('layouts.app')
@section('title','Ajukan konsultasi')
@section('content')

<a class="back-link" href="{{ route('klien.booking.index') }}">@include('partials.ui-icon',['name'=>'back'])Jadwal konsultasi</a>

<header class="app-head">
  <div>
    <p class="kicker">Jadwal konsultasi</p>
    <h1>Ajukan konsultasi</h1>
    <p class="app-head-lead">
      Pilih layanan, tanggal, dan waktu konsultasi tatap muka di kantor Notaris &amp; PPAT Aries Buwana, <span class="gelar-utuh">Dipl.-Ing., S.H., M.Kn.</span>
      Bukti janji dapat disimpan atau dicetak setelah permintaan dikirim.
    </p>
  </div>
</header>

@include('partials.studio-errors')

<div class="form-layout">
  <form class="kb-panel" method="POST" action="{{ route('klien.booking.store') }}" data-nx-save>
    @csrf
    <div class="field">
      <label for="layanan_id">Layanan yang ingin dikonsultasikan</label>
      <select id="layanan_id" name="layanan_id" required @error('layanan_id') aria-invalid="true" @enderror>
        <option value="">Pilih layanan Notaris atau PPAT</option>
        @include('partials.pilihan-layanan', ['dipilih' => old('layanan_id', $dipilih), 'tampilkanEstimasi' => false])
      </select>
      @error('layanan_id')<p class="field-error">{{ $message }}</p>@enderror
    </div>

    <div class="form-row">
      <div class="field">
        <label for="tanggal">Tanggal yang diusulkan</label>
        <input id="tanggal" name="tanggal" type="date" value="{{ old('tanggal') }}" min="{{ now('Asia/Jakarta')->toDateString() }}" required @error('tanggal') aria-invalid="true" @enderror>
        @error('tanggal')<p class="field-error">{{ $message }}</p>@enderror
      </div>
      <div class="field">
        <label for="jam">Waktu (WIB)</label>
        <input id="jam" name="jam" type="time" value="{{ old('jam') }}" required @error('jam') aria-invalid="true" @enderror>
        @error('jam')<p class="field-error">{{ $message }}</p>@enderror
      </div>
    </div>

    <div class="field">
      <label for="catatan">Keperluan konsultasi <span class="field-hint" style="display:inline">(opsional)</span></label>
      <textarea id="catatan" name="catatan" rows="4" maxlength="300" aria-describedby="catatan-help" placeholder="Contoh: pendirian PT dengan dua pemegang saham, atau pengecekan persyaratan AJB.">{{ old('catatan') }}</textarea>
      <p class="field-hint" id="catatan-help">Paling banyak 300 karakter. Tidak perlu menulis NIK, NPWP, atau nomor sertipikat.</p>
      @error('catatan')<p class="field-error">{{ $message }}</p>@enderror
    </div>

    <div class="form-actions">
      <button class="btn">Kirim permintaan</button>
      <a class="text-link" href="{{ route('klien.booking.index') }}">Lihat jadwal saya</a>
    </div>
  </form>

  <aside class="side-help" aria-label="Ketentuan jadwal">
    <p class="kicker">Sebelum mengajukan</p>
    <h2>Jadwal berlaku setelah dikonfirmasi</h2>
    <ul>
      <li>Tanggal dan waktu yang Anda pilih adalah usulan. Jadwal berlaku setelah dikonfirmasi staf kantor.</li>
      <li>Kantor dapat menawarkan waktu lain. Permintaan yang waktunya lewat sebelum dikonfirmasi akan ditutup; riwayatnya tetap tersimpan.</li>
      <li>Setiap akun dapat memiliki paling banyak tiga permintaan yang menunggu konfirmasi pada saat bersamaan.</li>
    </ul>
    <p>Untuk jadwal mendesak, <a class="text-link" href="https://wa.me/{{ config('kantor.wa') }}" target="_blank" rel="noopener">hubungi staf melalui WhatsApp</a>.</p>
  </aside>
</div>
@endsection
