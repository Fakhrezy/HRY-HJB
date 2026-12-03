@extends('layouts.shop')

@section('title', 'Masuk')

@section('content')
<div class="grid min-h-[calc(100vh-104px)] lg:grid-cols-2">
    <div class="hidden bg-photo lg:block" role="img" aria-label="Foto editorial"></div>
    <div class="flex items-start justify-center px-6 py-12 lg:px-16 lg:py-16">
        <div class="w-full max-w-[480px]">
            <p class="eyebrow">Akun Hureeya</p>
            <h1 class="mt-3 font-serif text-[40px] font-normal leading-[48px] tracking-[-0.01em]">Masuk</h1>
            <p class="mt-3 text-[16px] leading-6 text-ink-2">Masuk untuk melanjutkan belanja. Reseller yang sudah disetujui akan melihat harga grosir.</p>

            @if (session('status'))
                <p class="mt-6 bg-success-subtle px-4 py-3 text-[14px] leading-5 text-success" role="status">{{ session('status') }}</p>
            @endif

            <form method="POST" action="{{ route('login') }}" class="mt-8 space-y-1" novalidate>
                @csrf
                <div>
                    <label class="label-mono mb-2 block" for="email">Email</label>
                    <input id="email" name="email" class="input" type="email" value="{{ old('email') }}" placeholder="nama@email.com" required autofocus autocomplete="email" @error('email') aria-invalid="true" aria-describedby="email-err" @enderror>
                    <p class="field-error" id="email-err" role="alert">{{ $errors->first('email') }}</p>
                </div>
                <div>
                    <label class="label-mono mb-2 block" for="password">Kata sandi</label>
                    <input id="password" name="password" class="input" type="password" placeholder="Kata sandi" required autocomplete="current-password" @error('password') aria-invalid="true" aria-describedby="password-err" @enderror>
                    <p class="field-error" id="password-err" role="alert">{{ $errors->first('password') }}</p>
                </div>
                <div class="flex items-center justify-between gap-3 pb-8">
                    <label class="flex cursor-pointer items-center gap-3 text-[14px] leading-5">
                        <input name="remember" type="checkbox" class="checkbox" @checked(old('remember'))>
                        <span>Ingat saya</span>
                    </label>
                    <a href="{{ route('password.request') }}" class="text-[14px] leading-5 text-accent underline underline-offset-4 hover:text-accent-strong">Lupa kata sandi?</a>
                </div>
                <button type="submit" class="btn btn-primary w-full">Masuk</button>
            </form>
            <p class="mt-6 text-center text-[14px] leading-5 text-ink-2">Belum punya akun? <a href="{{ route('register') }}" class="text-ink underline underline-offset-4 hover:text-accent">Daftar</a> atau <a href="{{ url('/daftar-reseller') }}" class="text-ink underline underline-offset-4 hover:text-accent">Daftar sebagai Reseller</a></p>
        </div>
    </div>
</div>
@endsection
