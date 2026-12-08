@extends('errors.layout')
@section('kode', '419')
@section('judul', 'Sesi formulir telah berakhir')
@section('ket', 'Halaman dibiarkan terbuka terlalu lama sehingga formulir tidak dapat dikirim demi keamanan. Kembali ke halaman sebelumnya, muat ulang, lalu kirim kembali.')
@section('aksi')
  <a class="btn" href="javascript:history.back()">Kembali ke halaman sebelumnya</a>
  <a class="btn btn-soft" href="{{ url('/') }}">Beranda</a>
@endsection
