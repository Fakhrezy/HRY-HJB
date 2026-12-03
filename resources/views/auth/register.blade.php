@extends('layouts.shop')

@section('title', $reseller ? 'Daftar Reseller' : 'Daftar')

@php
    $fields = array_filter([
        ['name', 'Nama lengkap', 'text', 'Nama lengkap', 'name'],
        ['email', 'Email', 'email', 'nama@email.com', 'email'],
        ['phone', $reseller ? 'Nomor telepon' : 'Nomor WhatsApp', 'tel', '08xx xxxx xxxx', 'tel'],
        $reseller ? ['address', 'Alamat lengkap', 'textarea', 'Jalan, nomor rumah, kelurahan, kota, kode pos', 'street-address'] : null,
        ['password', 'Kata sandi', 'password', 'Minimal 8 karakter', 'new-password'],
        ['password_confirmation', 'Konfirmasi kata sandi', 'password', 'Ulangi kata sandi', 'new-password'],
    ]);
@endphp

@section('content')
<div class="grid min-h-[calc(100vh-104px)] lg:grid-cols-2">
    <div class="hidden bg-photo lg:block" role="img" aria-label="Foto editorial"></div>
    <div class="flex items-start justify-center px-6 py-12 lg:px-16 lg:py-16">
        <div class="w-full max-w-[480px]">
            @if (session('registered'))
                <div role="status">
                    <div class="flex size-12 items-center justify-center bg-success-subtle text-success"><svg class="size-6 fill-none stroke-current" viewBox="0 0 24 24" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20 6 9 17l-5-5"/></svg></div>
                    <h1 class="mt-6 font-serif text-[32px] font-medium leading-10">Pendaftaran diterima.</h1>
                    <p class="mt-3 text-[16px] leading-6 text-ink-2">Akun Anda akan ditinjau admin Hureeya sebelum diaktifkan. Anda akan dapat masuk setelah akun disetujui.</p>
                    <a href="{{ route('home') }}" class="btn btn-secondary mt-8">Kembali ke Beranda</a>
                </div>
            @else
                <p class="eyebrow">{{ $reseller ? 'Untuk Mitra' : 'Akun Hureeya' }}</p>
                <h1 class="mt-3 font-serif text-[40px] font-normal leading-[48px] tracking-[-0.01em]">{{ $reseller ? 'Daftar sebagai Reseller' : 'Daftar' }}</h1>
                <p class="mt-3 text-[16px] leading-6 text-ink-2">{{ $reseller
                    ? 'Akun reseller akan ditinjau oleh admin Hureeya sebelum diaktifkan.'
                    : 'Akun bersifat opsional. Dengan akun, data pengiriman terisi otomatis saat checkout.' }}</p>

                <form method="POST" action="{{ $reseller ? route('reseller.register') : route('register') }}" class="mt-8 space-y-1" novalidate>
                    @csrf
                    @foreach ($fields as [$name, $label, $type, $placeholder, $autocomplete])
                        <div>
                            <label class="label-mono mb-2 block" for="{{ $name }}">{{ $label }}</label>
                            @if ($type === 'textarea')
                                <textarea id="{{ $name }}" name="{{ $name }}" class="input" rows="3" placeholder="{{ $placeholder }}" autocomplete="{{ $autocomplete }}" required @error($name) aria-invalid="true" aria-describedby="{{ $name }}-err" @enderror>{{ old($name) }}</textarea>
                            @else
                                <input id="{{ $name }}" name="{{ $name }}" class="input" type="{{ $type }}" placeholder="{{ $placeholder }}" autocomplete="{{ $autocomplete }}" required
                                    @if ($type !== 'password') value="{{ old($name) }}" @endif
                                    @error($name) aria-invalid="true" aria-describedby="{{ $name }}-err" @enderror>
                            @endif
                            <p class="field-error" id="{{ $name }}-err" role="alert">{{ $errors->first($name) }}</p>
                        </div>
                    @endforeach
                    @if ($reseller)
                        <div>
                            <label class="flex cursor-pointer items-start gap-3 text-[14px] leading-5">
                                <input name="terms" type="checkbox" value="1" class="checkbox mt-0.5" @checked(old('terms')) @error('terms') aria-describedby="terms-err" @enderror>
                                <span>Saya menyetujui <a href="{{ url('/syarat-ketentuan') }}" class="text-accent underline underline-offset-4">Syarat &amp; Ketentuan</a></span>
                            </label>
                            <p class="field-error" id="terms-err" role="alert">{{ $errors->first('terms') }}</p>
                        </div>
                    @endif
                    <button type="submit" class="btn btn-primary w-full">Daftar</button>
                </form>
                <p class="mt-6 text-center text-[14px] leading-5 text-ink-2">Sudah punya akun? <a href="{{ route('login') }}" class="text-ink underline underline-offset-4 hover:text-accent">Masuk</a></p>
                @unless ($reseller)
                    <p class="mt-2 text-center text-[14px] leading-5 text-ink-2">Ingin harga grosir? <a href="{{ route('reseller.register') }}" class="text-ink underline underline-offset-4 hover:text-accent">Daftar sebagai Reseller</a></p>
                @endunless
            @endif
        </div>
    </div>
</div>
@endsection
