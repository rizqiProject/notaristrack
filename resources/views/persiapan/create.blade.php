@extends('layouts.app')
@section('title', 'Persiapan baru')
@section('content')

<a class="back-link" href="{{ route('panduan.show', $panduan) }}">@include('partials.ui-icon',['name'=>'back']){{ $panduan->judul }}</a>

<header class="app-head">
  <div>
    <p class="kicker">{{ $panduan->groupLabel() }}</p>
    <h1>Persiapan {{ $panduan->judul }}</h1>
    <p class="app-head-lead">Isi data yang sudah diketahui, lalu tandai dokumen yang siap diperiksa kantor.</p>
  </div>
</header>

@include('partials.hub-errors')

<div class="form-layout">
  <form class="kb-panel" method="POST" action="{{ route('persiapan.store', $panduan) }}"
        data-ux-tabs data-nx-save data-ux-default="{{ old('_ux_panel', 'prep-info') }}">
    @csrf

    <nav class="tabs" data-ux-tablist aria-label="Bagian persiapan">
      <a href="#prep-info">Pengurusan</a>
      <a href="#prep-data">Data awal <span class="reg">{{ count($panduan->body['questions']) }}</span></a>
      <a href="#prep-docs">Dokumen <span class="reg">{{ count($panduan->body['documents']) }}</span></a>
    </nav>

    <section id="prep-info" data-ux-panel>
      <div class="field">
        <label for="prep-title">Judul persiapan</label>
        <input id="prep-title" name="judul" value="{{ old('judul', $panduan->judul) }}" maxlength="180" required @error('judul') aria-invalid="true" @enderror>
      </div>

      @if($staff)
        <div class="field">
          <label for="prep-owner">Pemilik persiapan</label>
          <select id="prep-owner" name="user_id" aria-describedby="prep-owner-hint">
            <option value="">Akun saya — untuk belajar atau simulasi</option>
            @foreach($clients as $client)
              <option value="{{ $client->id }}" @selected((string) old('user_id', $initialRecord?->klien_id) === (string) $client->id)>{{ $client->name }} ({{ $client->username }})</option>
            @endforeach
          </select>
          <p class="field-hint" id="prep-owner-hint">Pilih klien untuk persiapan kasus. Formulir pada akun sendiri dapat dipakai mempelajari alur.</p>
        </div>
      @endif

      <div class="field">
        <label for="prep-berkas">Tautkan berkas yang sudah ada <span class="field-hint" style="display:inline">(opsional)</span></label>
        <select id="prep-berkas" name="berkas_id" aria-describedby="prep-berkas-hint">
          <option value="">Belum ditautkan</option>
          @foreach($berkas as $record)
            <option value="{{ $record->id }}" @selected((string) old('berkas_id', $initialRecord?->id) === (string) $record->id)>{{ $record->nomorTampil() }} — {{ $record->kode }}</option>
          @endforeach
        </select>
        <p class="field-hint" id="prep-berkas-hint">Berkas harus milik pemilik persiapan. Pengurusan baru dapat disiapkan tanpa nomor berkas.</p>
      </div>
    </section>

    <section id="prep-data" data-ux-panel>
      @foreach($panduan->body['questions'] as $question)
        <div class="field">
          <label for="answer-{{ $question['id'] }}">{{ $question['label'] }}</label>
          <textarea id="answer-{{ $question['id'] }}" name="answers[{{ $question['id'] }}]" rows="2" maxlength="2000">{{ old('answers.'.$question['id']) }}</textarea>
        </div>
      @endforeach
    </section>

    <section id="prep-docs" data-ux-panel>
      <p class="field-hint" style="margin:0 0 var(--sp-4)">Pilih “Siap diperiksa” untuk dokumen yang sudah tersedia. Staf akan memeriksa kesesuaiannya dan memberi tahu bila ada tambahan.</p>
      @foreach($panduan->body['documents'] as $doc)
        <div class="ready-row">
          <label for="ready-{{ $doc['id'] }}">
            {{ $doc['label'] }}
            @if($doc['conditional'])<span class="tag-cond">Sesuai keadaan</span>@endif
          </label>
          <select id="ready-{{ $doc['id'] }}" name="ready[{{ $doc['id'] }}]">
            <option value="belum">Belum siap</option>
            <option value="siap" @selected(old('ready.'.$doc['id']) === 'siap')>Siap diperiksa</option>
          </select>
        </div>
      @endforeach
    </section>

    <div class="form-actions">
      <button class="btn">Simpan persiapan</button>
      <a class="text-link" href="{{ route('panduan.show', $panduan) }}">Baca panduan</a>
    </div>
  </form>

  <aside class="side-help" aria-label="Tentang persiapan">
    <p class="kicker">Tentang persiapan</p>
    <h2>Membantu konsultasi pertama</h2>
    <p>Menyimpan formulir membantu persiapan konsultasi. Kantor mengonfirmasi pengurusan yang diperlukan setelah pemeriksaan awal.</p>
    <p>Semua bagian tersimpan sekaligus; Anda tidak perlu mengisi semuanya sekarang.</p>
  </aside>
</div>
@endsection
