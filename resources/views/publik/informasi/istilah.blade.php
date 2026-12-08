@extends('layouts.publik')
@section('title','Daftar istilah')
@section('description','Penjelasan singkat istilah yang sering muncul dalam pengurusan notaris dan PPAT, seperti AJB, APHT, BPHTB, roya, dan waarmerking.')
@section('content')
@php
  // Sumber yang sama dengan "Penjelasan istilah" pada tiap panduan
  $istilah = \App\Support\IstilahPanduan::semua();
  $huruf = collect($istilah)->keys()->map(fn ($nama) => mb_strtoupper(mb_substr($nama, 0, 1)))->unique()->values();
@endphp

@include('partials.page-head', [
  'judul' => 'Daftar istilah',
  'ket' => 'Arti singkat istilah yang sering muncul pada panduan dan dalam pengurusan di kantor.',
  'kicker' => 'Keterangan umum',
  'induk' => 'Keterangan umum',
  'indukUrl' => route('publik.informasi'),
])

<section class="section">
  <div class="wrap wrap-narrow">
    <div class="toolbar" data-reveal>
      <label class="toolbar-search">
        <span class="sr-only">Cari istilah</span>
        <input type="search" placeholder="Cari istilah, misalnya roya" data-istilah-cari autocomplete="off">
      </label>
      <span class="count"><span data-istilah-jumlah>{{ count($istilah) }}</span> istilah</span>
    </div>

    <dl class="istilah" data-reveal>
      @foreach($istilah as $nama => $arti)
        <div id="{{ \Illuminate\Support\Str::slug($nama) }}" data-istilah="{{ mb_strtolower($nama.' '.$arti) }}">
          <dt>{{ $nama }}</dt>
          <dd>{{ $arti }}</dd>
        </div>
      @endforeach
    </dl>
    <p class="empty-state" data-istilah-kosong hidden>Istilah itu belum ada dalam daftar. Tanyakan kepada kantor saat konsultasi.</p>

    <p class="section-foot">
      Istilah yang terkait dengan satu layanan juga dijelaskan pada halaman panduannya.
      <a class="text-link" href="{{ route('panduan.index') }}">Buka panduan persyaratan</a>
    </p>
  </div>
</section>

@endsection
