@extends('layouts.app')
@section('title', 'Penjelasan status')
@section('content')

<a class="back-link" href="{{ route('klien.berkas.show', $berkas) }}">@include('partials.ui-icon',['name'=>'back'])Kembali ke berkas</a>

<header class="app-head">
  <div>
    <p class="kicker">Penjelasan status</p>
    <h1><span class="reg" style="font-size:inherit;color:inherit">{{ $berkas->nomorTampil() }}</span></h1>
  </div>
  <div class="app-head-actions">
    @include('partials.badge-status', ['status' => $berkas->status])
  </div>
</header>

<div class="kb-panel" style="max-width:760px">
  <p class="prose" style="font-size:16px">{{ $teks }}</p>
  <p class="note" style="margin-top:var(--sp-5)">
    {{ $dariAi ? 'Penjelasan dibuat otomatis oleh AI dari tahap dan jadwal berkas.' : 'Penjelasan otomatis tanpa AI.' }}
    Ini bukan nasihat hukum. Untuk rincian lebih lanjut, hubungi kantor.
  </p>
  <div class="form-actions">
    <a class="btn btn-soft" href="{{ route('klien.berkas.show', $berkas) }}">Kembali ke detail berkas</a>
  </div>
</div>
@endsection
