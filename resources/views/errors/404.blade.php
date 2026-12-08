@extends('errors.layout')
@section('kode', '404')
@section('judul', 'Halaman tidak ditemukan')
@section('ket', 'Alamat yang dibuka tidak tersedia atau sudah dipindahkan. Periksa kembali tautan, atau mulai dari beranda.')
@section('aksi')
  <a class="btn" href="{{ url('/') }}">Kembali ke beranda</a>
  <a class="btn btn-soft" href="{{ url('/panduan-layanan') }}">Cari persyaratan dokumen</a>
@endsection
