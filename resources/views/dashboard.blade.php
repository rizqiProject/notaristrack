@extends('layouts.app')
@section('title',$office ? 'Antrean pekerjaan staf' : 'Portal klien')
@section('content')
@if($office) @include('partials.sx-staff-dashboard') @else @include('partials.sx-client-dashboard') @endif
@endsection
