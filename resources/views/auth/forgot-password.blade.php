@extends('layouts.shop')

@section('title', 'Lupa kata sandi')

@section('content')
<div class="grid min-h-[calc(100vh-104px)] lg:grid-cols-2">
    <div class="hidden bg-photo lg:block" role="img" aria-label="Foto editorial"></div>
    <div class="flex items-start justify-center px-6 py-12 lg:px-16 lg:py-16">
        <div class="w-full max-w-[480px]">
            <p class="eyebrow">Akun Hureeya</p>
            <h1 class="mt-3 font-serif text-[40px] font-normal leading-[48px] tracking-[-0.01em]">Lupa kata sandi</h1>
            <p class="mt-3 text-[16px] leading-6 text-ink-2">Masukkan email akun Anda. Kami akan mengirim tautan untuk membuat kata sandi baru.</p>

            @if (session('status'))
                <p class="mt-6 bg-success-subtle px-4 py-3 text-[14px] leading-5 text-success" role="status">{{ session('status') }}</p>
            @endif

            <form method="POST" action="{{ route('password.email') }}" class="mt-8 space-y-1" novalidate>
                @csrf
                <div>
                    <label class="label-mono mb-2 block" for="email">Email</label>
                    <input id="email" name="email" class="input" type="email" value="{{ old('email') }}" placeholder="nama@email.com" required autofocus autocomplete="email" @error('email') aria-invalid="true" aria-describedby="email-err" @enderror>
                    <p class="field-error" id="email-err" role="alert">{{ $errors->first('email') }}</p>
                </div>
                <div class="pt-4"><button type="submit" class="btn btn-primary w-full">Kirim tautan reset</button></div>
            </form>
            <p class="mt-6 text-center text-[14px] leading-5 text-ink-2">Ingat kata sandi? <a href="{{ route('login') }}" class="text-ink underline underline-offset-4 hover:text-accent">Masuk</a></p>
        </div>
    </div>
</div>
@endsection
