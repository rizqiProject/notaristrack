@extends('layouts.app')
@section('title', $staff ? 'Persiapan dokumen' : 'Persiapan awal')
@section('content')
@php
  $statusAktif = request('status');
  $adaFilter = request('q') || $statusAktif || request('waiting_on') || request('followup');
  $nadaStatus = fn ($s) => match ($s) { 'selesai' => 'selesai', 'menunggu' => 'tunggu', default => null };
@endphp

<header class="app-head">
  <div>
    <p class="kicker">{{ $staff ? 'Ruang kerja kantor' : 'Pengurusan Anda' }}</p>
    <h1>{{ $staff ? 'Persiapan dan tindak lanjut' : 'Persiapan dokumen saya' }}</h1>
    <p class="app-head-lead">
      {{ $staff
          ? 'Kelengkapan dokumen, tahap aktif, dan pekerjaan yang perlu ditindaklanjuti.'
          : 'Catat kebutuhan dan dokumen yang tersedia sebelum pengurusan dimulai.' }}
    </p>
  </div>
  <div class="app-head-actions">
    <a class="btn" href="{{ route('panduan.index') }}">@include('partials.ui-icon',['name'=>'plus'])Pilih pengurusan</a>
  </div>
</header>

<nav class="stat-strip" style="--n:{{ count(\App\Models\PersiapanLayanan::STATUSES) }}" aria-label="Jumlah per kondisi">
  @foreach(\App\Models\PersiapanLayanan::STATUSES as $key => $label)
    <a class="stat" href="{{ route('persiapan.index', ['status' => $key]) }}"
       @if($statusAktif === $key) aria-current="true" @endif
       @if(($counts[$key] ?? 0) > 0 && $key === 'menunggu') data-tone="tunggu" @endif>
      <span>{{ $label }}</span>
      <strong>{{ $counts[$key] ?? 0 }}</strong>
    </a>
  @endforeach
</nav>

@if($due)
  <div class="callout-warn" style="margin-bottom:var(--sp-4)">
    <strong>Tindak lanjut jatuh tempo</strong>
    <p>
      {{ $due }} formulir memiliki jadwal tindak lanjut hari ini atau sebelumnya.
      <a class="text-link" href="{{ route('persiapan.index', ['followup' => 'due']) }}">Tampilkan</a>
    </p>
  </div>
@endif

<form class="filter-bar" method="GET" action="{{ route('persiapan.index') }}" role="search" aria-label="Saring persiapan">
  <label class="sr-only" for="filter-q">Cari judul</label>
  <input id="filter-q" type="search" name="q" value="{{ request('q') }}" maxlength="120" placeholder="Cari judul persiapan">
  <label class="sr-only" for="filter-status">Kondisi pekerjaan</label>
  <select id="filter-status" name="status">
    <option value="">Semua kondisi</option>
    @foreach(\App\Models\PersiapanLayanan::STATUSES as $key => $label)
      <option value="{{ $key }}" @selected($statusAktif === $key)>{{ $label }}</option>
    @endforeach
  </select>
  <label class="sr-only" for="filter-wait">Pihak yang ditunggu</label>
  <select id="filter-wait" name="waiting_on">
    <option value="">Semua pihak</option>
    @foreach(\App\Models\PersiapanLayanan::WAITING as $key => $label)
      <option value="{{ $key }}" @selected(request('waiting_on') === $key)>Menunggu {{ \Illuminate\Support\Str::lower($label) }}</option>
    @endforeach
  </select>
  @if(request('followup'))<input type="hidden" name="followup" value="due">@endif
  <button class="btn btn-soft">Tampilkan</button>
  @if($adaFilter)<a class="text-link" href="{{ route('persiapan.index') }}">Hapus filter</a>@endif
</form>

<div class="kb-panel">
  <div class="table-scroll">
    <table class="data-table">
      <thead>
        <tr>
          <th scope="col">Persiapan</th>
          <th scope="col">Kondisi</th>
          <th scope="col">Dokumen</th>
          <th scope="col">Tindakan berikutnya</th>
          <th scope="col"><span class="sr-only">Buka</span></th>
        </tr>
      </thead>
      <tbody>
        @forelse($items as $item)
          @php($jatuhTempo = $item->follow_up_at && $item->follow_up_at->lte(today()) && $item->status !== 'selesai')
          <tr>
            <td>
              <a href="{{ route('persiapan.show', $item) }}"><strong>{{ $item->judul }}</strong></a>
              <small>
                {{ $item->snapshot['judul'] }}
                @if($staff) · {{ $item->owner?->name ?? 'Akun pemilik telah dihapus' }}@endif
              </small>
              <small>{{ \App\Models\PanduanLayanan::GROUPS[$item->snapshot['kelompok']] ?? 'Panduan' }} · {{ $item->activeLabel() }}</small>
            </td>
            <td>
              <span class="status-chip" @if($nadaStatus($item->status)) data-tone="{{ $nadaStatus($item->status) }}" @endif>{{ \App\Models\PersiapanLayanan::STATUSES[$item->status] }}</span>
              @if($item->waiting_on)<small>Menunggu {{ \Illuminate\Support\Str::lower(\App\Models\PersiapanLayanan::WAITING[$item->waiting_on]) }}</small>@endif
            </td>
            <td style="white-space:nowrap">
              <span class="reg">{{ $item->verifiedCount() }}/{{ count($item->checklist) }}</span>
              <small>diperiksa</small>
            </td>
            <td>
              {{ $item->next_action ?: 'Belum dicatat' }}
              @if($item->follow_up_at)
                <small @if($jatuhTempo) class="late" @endif>Tindak lanjut {{ $item->follow_up_at->format('d/m/Y') }}</small>
              @endif
            </td>
            <td><a class="text-link" href="{{ route('persiapan.show', $item) }}" aria-label="Buka {{ $item->judul }}">Buka</a></td>
          </tr>
        @empty
          <tr>
            <td colspan="5" class="empty-cell">
              {{ $adaFilter ? 'Belum ada formulir pada pilihan ini.' : 'Belum ada persiapan. Pilih pengurusan dari panduan untuk mulai menyiapkan dokumen.' }}
            </td>
          </tr>
        @endforelse
      </tbody>
    </table>
  </div>
</div>

@include('partials.pager', ['items' => $items])
@endsection
