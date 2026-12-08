@extends('layouts.app')
@section('title','Detail pengurusan')
@section('content')
@php
  $office = false;
  $posisi = \App\Support\StatusPelacakan::posisi($berkas->status, $berkas->posisi_berkas);
  $perluTindakan = $berkas->status === \App\Enums\StatusBerkas::MenungguKlien || $berkas->dokumen->contains('hasil_pemeriksaan', 'perbaiki');
@endphp

<div class="case">
  <a class="back-link" href="{{ route('klien.berkas.index') }}">@include('partials.ui-icon',['name'=>'back']) Pengurusan saya</a>

  <header class="case-head">
    <div>
      <p class="kicker">No. {{ $berkas->nomorTampil() }}</p>
      <h1>{{ $berkas->layanan?->nama ?? 'Pengurusan dokumen' }}</h1>
      <p>Dicatat kantor pada {{ $berkas->created_at->timezone('Asia/Jakarta')->format('d/m/Y') }}</p>
    </div>
    <div class="case-chips">
      @include('partials.badge-status',['status'=>$berkas->status, 'labelStatus'=>\App\Support\StatusPelacakan::label($berkas->status)])
    </div>
  </header>

  @include('partials.studio-errors')

  <div class="case-now" @if($perluTindakan) data-tone="tunggu" @endif>
    <div>
      <small>{{ $perluTindakan ? 'Perlu tindakan Anda' : 'Posisi saat ini' }}</small>
      <strong>{{ $posisi }}</strong>
      <p>{{ $perluTindakan && $catatanKurang ? $catatanKurang : \App\Support\LangkahPortal::berkas($berkas, auth()->user()) }}</p>
    </div>
    @if($perluTindakan)
      <a class="btn btn-sm" href="#dokumen">Periksa dokumen</a>
    @endif
  </div>

  <div data-ux-tabs data-ux-default="{{ old('_ux_panel','ringkasan') }}">
    <nav class="tabs" data-ux-tablist aria-label="Bagian pengurusan">
      <a href="#ringkasan">Ringkasan</a>
      <a href="#dokumen">Dokumen <span class="reg">{{ $berkas->dokumen->count() }}</span></a>
      <a href="#riwayat">Riwayat</a>
    </nav>

    <div class="case-layout">
      <div>
        <section id="ringkasan" class="panel-box" data-ux-panel>
          <header class="box-head"><h2>{{ $posisi }}</h2></header>
          <p>{{ \App\Support\StatusPelacakan::penjelasan($berkas->status) }}</p>
          <dl class="data-list" style="margin:var(--sp-4) 0 0">
            <div><dt>Penanggung jawab</dt><dd>{{ $berkas->staf?->name ?? 'Belum ditetapkan' }}</dd></div>
            <div>
              <dt>Perkiraan selesai</dt>
              <dd>
                {{ $berkas->target_selesai?->format('d/m/Y') ?? 'Belum ditetapkan' }}
                @if($berkas->target_selesai)<small style="display:block;color:var(--ink-mute)">Perkiraan dapat berubah sesuai keadaan pengurusan.</small>@endif
              </dd>
            </div>
            <div><dt>Tanggal pencatatan</dt><dd>{{ $berkas->created_at->timezone('Asia/Jakarta')->format('d/m/Y') }}</dd></div>
            @if($berkas->nomor_berkas_bpn)
              <div>
                <dt>Nomor berkas BPN</dt>
                <dd>
                  <span class="reg" style="color:var(--ink)">{{ $berkas->nomor_berkas_bpn }}</span>
                  <small style="display:block;color:var(--ink-mute)">Nomor BPN berbeda dari nomor berkas kantor. Tanyakan kepada staf cara memantau pengurusan melalui layanan resmi ATR/BPN.</small>
                </dd>
              </div>
            @endif
          </dl>
        </section>

        <div id="dokumen" class="kb-stack" data-ux-panel>
          @include('partials.dokumen-pengurusan',['sectionId'=>'unggahan-berkas'])
          @include('partials.hub-berkas')
        </div>

        <section id="riwayat" class="panel-box" data-ux-panel>
          <header class="box-head"><h2>Riwayat pengurusan</h2></header>
          <ol class="history">
            @forelse($riwayat as $r)
              <li>
                <strong>{{ $r->status->label() }}</strong>
                <small>{{ $r->created_at->timezone('Asia/Jakarta')->format('d/m/Y H:i') }} WIB · {{ $r->user_id === auth()->id() ? 'Anda' : 'Kantor' }}</small>
                @if($r->catatan)<p>{{ $r->catatan }}</p>@endif
              </li>
            @empty
              <li><p>Belum ada riwayat yang dibagikan. Status saat ini tersedia pada ringkasan di atas.</p></li>
            @endforelse
          </ol>
        </section>
      </div>

      <aside class="case-aside" aria-label="Bantuan">
        <div class="aside-card">
          <h2>Perlu penjelasan?</h2>
          <p>Sertakan nomor dan tahun berkas agar staf dapat menemukan pengurusan Anda.</p>
          <p class="reg" style="color:var(--ink);margin:0 0 var(--sp-3)">{{ $berkas->nomorTampil() }}</p>
          <a class="btn btn-soft" href="https://wa.me/{{ config('kantor.wa') }}" target="_blank" rel="noopener noreferrer">Hubungi kantor melalui WhatsApp</a>
        </div>
      </aside>
    </div>
  </div>
</div>
@endsection
