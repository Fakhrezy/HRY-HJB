@extends('admin.layout')

@section('title', 'Dasbor')

@section('content')
    <p class="text-ink-2">Selamat datang, {{ auth()->user()->name }}.</p>
@endsection
