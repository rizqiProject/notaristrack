@extends('layouts.app')
@section('title','Jadwal konsultasi')
@section('content')
@php
  $semua = collect($items->items());
  $kelompok = [
    ['Perlu persetujuan Anda', $semua->where('status', 'usulan_ulang')],
    ['Menunggu tanggapan kantor', $semua->where('status', 'menunggu')],
    ['Jadwal terkonfirmasi', $semua->where('status', 'dikonfirmasi')],
    ['Riwayat konsultasi', $semua->whereNotIn('status', ['menunggu', 'usulan_ulang', 'dikonfirmasi'])],
  ];
@endphp

<header class="app-head">
  <div>
    <p class="kicker">Pertemuan dengan kantor</p>
    <h1>Jadwal konsultasi</h1>
    <p class="app-head-lead">Periksa tanggapan kantor dan usulan waktu pertemuan Anda.</p>
  </div>
  <div class="app-head-actions">
    <a class="btn" href="{{ route('klien.booking.create') }}">@include('partials.ui-icon',['name'=>'plus'])Ajukan konsultasi</a>
  </div>
</header>

@include('partials.studio-errors')

@if($semua->isEmpty())
  <div class="empty-state">
    <h2>Belum ada permintaan konsultasi</h2>
    <p>Ajukan waktu pertemuan untuk menjelaskan kebutuhan dan persiapan dokumen Anda.</p>
    <a class="btn" href="{{ route('klien.booking.create') }}">Ajukan konsultasi</a>
  </div>
@endif

@foreach($kelompok as [$judul, $daftar])
  @if($daftar->isNotEmpty())
    <section class="list-section">
      <h2>{{ $judul }} <span>· {{ $daftar->count() }}</span></h2>
      <div class="card-grid">
        @foreach($daftar as $b)
          @include('klien.booking._kartu', ['b' => $b])
        @endforeach
      </div>
    </section>
  @endif
@endforeach

@include('partials.pager', ['items' => $items])
@endsection
