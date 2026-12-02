@extends('layouts.shop')

@section('title', 'Daftar')

@php
    $fields = [
        ['name', 'Nama lengkap', 'text', 'Nama lengkap', 'name'],
        ['email', 'Email', 'email', 'nama@email.com', 'email'],
        ['phone', 'Nomor WhatsApp', 'tel', '081234567890', 'tel'],
        ['password', 'Kata sandi', 'password', 'Minimal 8 karakter', 'new-password'],
        ['password_confirmation', 'Ulangi kata sandi', 'password', 'Ulangi kata sandi', 'new-password'],
    ];
@endphp

@section('content')
<div class="grid min-h-[calc(100vh-104px)] lg:grid-cols-2">
    <div class="hidden bg-photo lg:block" role="img" aria-label="Foto editorial"></div>
    <div class="flex items-start justify-center px-6 py-12 lg:px-16 lg:py-16">
        <div class="w-full max-w-[480px]">
            <p class="eyebrow">Akun Hureeya</p>
            <h1 class="mt-3 font-serif text-[40px] font-normal leading-[48px] tracking-[-0.01em]">Daftar</h1>
            <p class="mt-3 text-[16px] leading-6 text-ink-2">Akun bersifat opsional. Dengan akun, data pengiriman terisi otomatis saat checkout.</p>

            <form method="POST" action="{{ route('register') }}" class="mt-8 space-y-1" novalidate>
                @csrf
                @foreach ($fields as [$name, $label, $type, $placeholder, $autocomplete])
                    <div>
                        <label class="label-mono mb-2 block" for="{{ $name }}">{{ $label }}</label>
                        <input id="{{ $name }}" name="{{ $name }}" class="input" type="{{ $type }}" placeholder="{{ $placeholder }}" autocomplete="{{ $autocomplete }}" required
                            @if ($type !== 'password') value="{{ old($name) }}" @endif
                            @error($name) aria-invalid="true" aria-describedby="{{ $name }}-err" @enderror>
                        <p class="field-error" id="{{ $name }}-err" role="alert">{{ $errors->first($name) }}</p>
                    </div>
                @endforeach
                <div class="pt-4">
                    <button type="submit" class="btn btn-primary w-full">Daftar</button>
                </div>
            </form>
            <p class="mt-6 text-center text-[14px] leading-5 text-ink-2">Sudah punya akun? <a href="{{ route('login') }}" class="text-ink underline underline-offset-4 hover:text-accent">Masuk</a></p>
            <p class="mt-2 text-center text-[14px] leading-5 text-ink-2">Ingin harga grosir? <a href="{{ url('/daftar-reseller') }}" class="text-ink underline underline-offset-4 hover:text-accent">Daftar sebagai Reseller</a></p>
        </div>
    </div>
</div>
@endsection
