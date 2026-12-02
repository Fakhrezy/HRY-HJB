@extends('layouts.shop')

@section('title', 'Buat kata sandi baru')

@section('content')
<div class="grid min-h-[calc(100vh-104px)] lg:grid-cols-2">
    <div class="hidden bg-photo lg:block" role="img" aria-label="Foto editorial"></div>
    <div class="flex items-start justify-center px-6 py-12 lg:px-16 lg:py-16">
        <div class="w-full max-w-[480px]">
            <p class="eyebrow">Akun Hureeya</p>
            <h1 class="mt-3 font-serif text-[40px] font-normal leading-[48px] tracking-[-0.01em]">Buat kata sandi baru</h1>

            <form method="POST" action="{{ route('password.store') }}" class="mt-8 space-y-1" novalidate>
                @csrf
                <input type="hidden" name="token" value="{{ $request->route('token') }}">
                @foreach ([['email', 'Email', 'email', 'email'], ['password', 'Kata sandi baru', 'password', 'new-password'], ['password_confirmation', 'Konfirmasi kata sandi', 'password', 'new-password']] as [$name, $label, $type, $autocomplete])
                    <div>
                        <label class="label-mono mb-2 block" for="{{ $name }}">{{ $label }}</label>
                        <input id="{{ $name }}" name="{{ $name }}" class="input" type="{{ $type }}" autocomplete="{{ $autocomplete }}" required
                            @if ($name === 'email') value="{{ old('email', $request->email) }}" @endif
                            @if ($name === 'password') placeholder="Minimal 8 karakter" autofocus @endif
                            @error($name) aria-invalid="true" aria-describedby="{{ $name }}-err" @enderror>
                        <p class="field-error" id="{{ $name }}-err" role="alert">{{ $errors->first($name) }}</p>
                    </div>
                @endforeach
                <div class="pt-4"><button type="submit" class="btn btn-primary w-full">Simpan kata sandi</button></div>
            </form>
        </div>
    </div>
</div>
@endsection
