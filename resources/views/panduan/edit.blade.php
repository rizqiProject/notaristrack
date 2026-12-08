@extends('layouts.app')
@section('title', $panduan->exists ? 'Ubah panduan' : 'Tambah panduan')
@section('content')
@php
  $body = $panduan->body ?? [];
  $values = [
    'documents' => implode("\n", array_column(array_filter($body['documents'] ?? [], fn ($d) => ! $d['conditional']), 'label')),
    'conditional' => implode("\n", array_column(array_filter($body['documents'] ?? [], fn ($d) => $d['conditional']), 'label')),
    'stages' => implode("\n", array_map(fn ($s) => $s['label'].' | '.$s['actor'].' | '.$s['evidence'], $body['stages'] ?? [])),
    'questions' => implode("\n", array_column($body['questions'] ?? [], 'label')),
    'outputs' => implode("\n", $body['outputs'] ?? []),
    'notes' => implode("\n", $body['notes'] ?? []),
    'internal_notes' => implode("\n", $body['internal_notes'] ?? []),
    'sources' => implode("\n", array_map(fn ($s) => $s['name'].' | '.$s['url'], $body['sources'] ?? [])),
    'faq' => implode("\n", array_map(fn ($s) => preg_replace('/\R/u', ' ', $s['question']).' | '.preg_replace('/\R/u', ' ', $s['answer']), $body['faq'] ?? [])),
  ];

  // [nama field, label, petunjuk format, baris, wajib]
  $bagian = [
    'guide-docs' => ['Persyaratan', [
      ['documents', 'Dokumen awal', 'Satu dokumen per baris.', 7, true],
      ['conditional', 'Dokumen tambahan sesuai keadaan', 'Satu dokumen per baris.', 4, false],
      ['questions', 'Pertanyaan formulir persiapan', 'Satu pertanyaan per baris.', 4, true],
    ]],
    'guide-process' => ['Alur & tanya jawab', [
      ['stages', 'Tahapan', 'Satu tahap per baris: Tahap | Pihak utama | Hasil atau bukti', 7, true],
      ['outputs', 'Hasil pengurusan', 'Satu hasil per baris.', 3, true],
      ['notes', 'Catatan untuk pembaca', 'Satu catatan per baris.', 3, false],
      ['faq', 'Pertanyaan umum', 'Satu per baris: Pertanyaan | Jawaban', 5, false],
    ]],
  ];
@endphp

<a class="back-link" href="{{ route('panduan.kelola.index') }}">@include('partials.ui-icon',['name'=>'back'])Kelola panduan</a>

<header class="app-head">
  <div>
    <p class="kicker">Panduan untuk klien{{ $panduan->exists ? ' · versi '.$panduan->revision : '' }}</p>
    <h1>{{ $panduan->exists ? 'Ubah panduan' : 'Tambah panduan' }}</h1>
    <p class="app-head-lead">Tulis persyaratan yang perlu diketahui klien. Catatan kerja kantor punya kolom tersendiri dan tidak tampil ke publik.</p>
  </div>
  @if($panduan->exists && $panduan->published)
    <div class="app-head-actions">
      <a class="btn btn-soft" href="{{ route('panduan.show', $panduan) }}" target="_blank" rel="noopener">Lihat di situs</a>
    </div>
  @endif
</header>

@include('partials.hub-errors')

@if(request('rujukan'))
  <div class="callout-warn" style="margin-bottom:var(--sp-5)">
    <strong>Bahan dari tanya jawab AHU</strong>
    <p>Satu jawaban telah disalin sebagai bahan. Lengkapi persyaratan dan periksa isinya sebelum menerbitkan panduan baru.</p>
  </div>
@endif

<form class="kb-panel editor" method="POST" data-ux-tabs data-nx-save
      action="{{ $panduan->exists ? route('panduan.kelola.update', $panduan) : route('panduan.kelola.store') }}">
  @csrf
  @if($panduan->exists) @method('PUT') @endif
  <input type="hidden" name="revision" value="{{ $panduan->revision }}">

  <nav class="tabs" data-ux-tablist aria-label="Bagian penyuntingan panduan">
    <a href="#guide-basic">Ringkasan</a>
    <a href="#guide-docs">Persyaratan</a>
    <a href="#guide-process">Alur &amp; tanya jawab</a>
    <a href="#guide-publish">Pemeriksaan &amp; publikasi</a>
  </nav>

  <section id="guide-basic" data-ux-panel>
    <div class="form-row">
      <div class="field">
        <label for="guide-title">Judul</label>
        <input id="guide-title" name="judul" value="{{ old('judul', $panduan->judul) }}" required maxlength="180" @error('judul') aria-invalid="true" @enderror>
      </div>
      <div class="field">
        <label for="guide-group">Kelompok pengurusan</label>
        <select id="guide-group" name="kelompok">
          @foreach(\App\Models\PanduanLayanan::GROUPS as $key => $label)
            <option value="{{ $key }}" @selected(old('kelompok', $panduan->kelompok) === $key)>{{ $label }}</option>
          @endforeach
        </select>
      </div>
    </div>
    <div class="field">
      <label for="guide-summary">Ringkasan kegunaan</label>
      <textarea id="guide-summary" name="ringkasan" rows="2" required maxlength="1000" @error('ringkasan') aria-invalid="true" @enderror>{{ old('ringkasan', $panduan->ringkasan) }}</textarea>
    </div>
    <div class="field">
      <label for="guide-scope">Cakupan dan hal yang perlu diperhatikan</label>
      <textarea id="guide-scope" name="cakupan" rows="4" required maxlength="3000" @error('cakupan') aria-invalid="true" @enderror>{{ old('cakupan', $panduan->cakupan) }}</textarea>
    </div>
  </section>

  @foreach($bagian as $id => [$judulBagian, $fields])
    <section id="{{ $id }}" data-ux-panel>
      @foreach($fields as [$key, $label, $petunjuk, $baris, $wajib])
        <div class="field">
          <label for="guide-{{ $key }}">{{ $label }}</label>
          <textarea id="guide-{{ $key }}" name="{{ $key }}" rows="{{ $baris }}" class="mono-area"
                    aria-describedby="guide-{{ $key }}-hint" @if($wajib) required @endif @error($key) aria-invalid="true" @enderror>{{ old($key, $values[$key]) }}</textarea>
          <p class="field-hint" id="guide-{{ $key }}-hint">{{ $petunjuk }}</p>
        </div>
      @endforeach
    </section>
  @endforeach

  <section id="guide-publish" data-ux-panel>
    <div class="field">
      <label for="guide-internal_notes">Catatan internal kantor</label>
      <textarea id="guide-internal_notes" name="internal_notes" rows="4" class="mono-area" aria-describedby="guide-internal-hint" @error('internal_notes') aria-invalid="true" @enderror>{{ old('internal_notes', $values['internal_notes']) }}</textarea>
      <p class="field-hint" id="guide-internal-hint">Satu catatan per baris. Hanya terlihat oleh staf dan Notaris/PPAT.</p>
    </div>
    <div class="field">
      <label for="guide-sources">Sumber</label>
      <textarea id="guide-sources" name="sources" rows="4" class="mono-area" required aria-describedby="guide-sources-hint" @error('sources') aria-invalid="true" @enderror>{{ old('sources', $values['sources']) }}</textarea>
      <p class="field-hint" id="guide-sources-hint">Satu per baris: Nama sumber | https://alamat-sumber</p>
    </div>
    <div class="form-row">
      <div class="field">
        <label for="research-date">Rujukan terakhir ditinjau</label>
        <input id="research-date" type="date" name="research_date" value="{{ old('research_date', $body['research_date'] ?? today()->toDateString()) }}" required @error('research_date') aria-invalid="true" @enderror>
      </div>
      <div class="field">
        <label for="guide-service">Layanan kantor terkait <span class="field-hint" style="display:inline">(opsional)</span></label>
        <select id="guide-service" name="layanan_id">
          <option value="">Belum ditautkan</option>
          @foreach($layanans as $service)
            <option value="{{ $service->id }}" @selected((string) old('layanan_id', $panduan->layanan_id) === (string) $service->id)>{{ $service->nama }}</option>
          @endforeach
        </select>
      </div>
    </div>

    <input type="hidden" name="published" value="0">
    <label class="check-block">
      <input type="checkbox" name="published" value="1" @checked(old('published', $panduan->published))>
      <span>Tampilkan panduan untuk umum</span>
    </label>
    <input type="hidden" name="reviewed" value="0">
    <label class="check-block">
      <input type="checkbox" name="reviewed" value="1" @checked(old('reviewed', (bool) $panduan->reviewed_at))>
      <span>Isi sudah diperiksa kantor untuk penerapan saat ini</span>
    </label>
  </section>

  <div class="form-foot">
    <p>Menyimpan membuat versi baru. Persiapan yang sudah tersimpan tetap memakai versi sebelumnya.</p>
    <button class="btn">Simpan panduan</button>
  </div>
</form>
@endsection
