@extends('errors.layout')
@section('kode', '503')
@section('judul', 'Sedang dalam pemeliharaan')
@section('ket', 'Sistem sedang diperbarui dan akan tersedia kembali dalam waktu dekat. Untuk keperluan mendesak, hubungi kantor.')
@section('aksi')
  <a class="btn" href="{{ url('/') }}">Muat ulang</a>
@endsection
