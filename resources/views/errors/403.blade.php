@extends('errors.layout')
@section('kode', '403')
@section('judul', 'Akses tidak tersedia')
@section('ket', 'Akun Anda tidak memiliki izin untuk membuka halaman ini. Setiap akun hanya dapat membuka pengurusan dan menu sesuai perannya.')
@section('aksi')
  <a class="btn" href="{{ url('/dashboard') }}">Kembali ke ruang kerja</a>
  <a class="btn btn-soft" href="{{ url('/') }}">Beranda</a>
@endsection
