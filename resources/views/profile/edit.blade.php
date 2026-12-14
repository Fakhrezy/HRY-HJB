@extends('layouts.shop')

@section('title', 'Akun Saya')

@section('content')
@php
    $saved = ['profile-updated' => 'Profil disimpan.', 'password-updated' => 'Kata sandi diperbarui.'][session('status')] ?? null;
    $pass = $errors->updatePassword;
    $del = $errors->userDeletion;
@endphp
<div class="mx-auto max-w-[1440px] px-6 pb-16 lg:px-16">
    <div class="border-b border-line pb-8 pt-12">
        <p class="eyebrow">Akun Hureeya</p>
        <h1 class="mt-3 font-serif text-[40px] font-normal leading-[48px] tracking-[-0.01em]">Akun Saya</h1>
        <p class="mt-3 text-[16px] leading-6 text-ink-2">
            @if ($user->isAdmin())
                Admin toko.
            @elseif ($user->isApprovedReseller())
                Mitra reseller{{ $user->resellerLevel ? ' · '.$user->resellerLevel->name : '' }}. Harga grosir aktif.
            @elseif ($user->role === 'reseller')
                Pendaftaran mitra reseller sedang ditinjau.
            @else
                Pelanggan eceran.
            @endif
        </p>
        <nav class="mt-6 flex flex-wrap gap-x-6 gap-y-2 text-[14px] leading-5" aria-label="Menu akun">
            <a href="{{ route('orders.index') }}" class="link-underline">Riwayat pesanan</a>
            <a href="{{ route('favorites.index') }}" class="link-underline">Favorit</a>
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button class="link-underline text-ink-2">Keluar</button>
            </form>
        </nav>
    </div>

    @if ($saved)
        <p class="mt-6 bg-success-subtle px-4 py-3 text-[14px] leading-5 text-success" role="status">{{ $saved }}</p>
    @endif

    <div class="max-w-[720px] divide-y divide-line">
        <section aria-labelledby="h-profil" class="py-10">
            <h2 id="h-profil" class="font-serif text-[24px] font-medium leading-8">Data Diri</h2>
            <p class="mt-1 text-[14px] leading-5 text-ink-2">No. WhatsApp dan alamat dipakai untuk mengisi otomatis formulir checkout.</p>
            <form method="POST" action="{{ route('profile.update') }}" class="mt-6 grid gap-x-6 sm:grid-cols-2" novalidate>
                @csrf @method('PATCH')
                @foreach ([
                    ['name', 'Nama lengkap', 'text', 'name', $user->name, true],
                    ['email', 'Email', 'email', 'email', $user->email, true],
                    ['phone', 'No. WhatsApp', 'tel', 'tel', $user->phone ? '0'.substr($user->phone, 2) : null, false],
                ] as [$name, $label, $type, $autocomplete, $value, $required])
                    <div @class(['sm:col-span-2' => $name === 'name'])>
                        <label class="label-mono mb-2 block" for="{{ $name }}">{{ $label }}</label>
                        <input id="{{ $name }}" name="{{ $name }}" type="{{ $type }}" class="input" value="{{ old($name, $value) }}" autocomplete="{{ $autocomplete }}" @if ($name === 'phone') placeholder="08xx xxxx xxxx" @endif @required($required)
                               @error($name) aria-invalid="true" aria-describedby="{{ $name }}-err" @enderror>
                        <p class="field-error" id="{{ $name }}-err" role="alert">{{ $errors->first($name) }}</p>
                    </div>
                @endforeach
                <div class="sm:col-span-2">
                    <label class="label-mono mb-2 block" for="address">Alamat lengkap</label>
                    <textarea id="address" name="address" class="input !h-auto py-3" rows="4" placeholder="Jalan, nomor rumah, RT/RW, kelurahan, kode pos" autocomplete="street-address"
                              @error('address') aria-invalid="true" aria-describedby="address-err" @enderror>{{ old('address', $user->address) }}</textarea>
                    <p class="field-error" id="address-err" role="alert">{{ $errors->first('address') }}</p>
                    @if ($user->destination_label)
                        <p class="text-[14px] leading-5 text-ink-2">Kecamatan tujuan terakhir: {{ $user->destination_label }} (diperbarui saat checkout).</p>
                    @endif
                </div>
                <div class="mt-4 sm:col-span-2">
                    <button class="btn btn-primary">Simpan profil</button>
                </div>
            </form>
        </section>

        <section aria-labelledby="h-sandi" class="py-10">
            <h2 id="h-sandi" class="font-serif text-[24px] font-medium leading-8">Ganti Kata Sandi</h2>
            <form method="POST" action="{{ route('password.update') }}" class="mt-6 grid gap-x-6 sm:grid-cols-2" novalidate>
                @csrf @method('PUT')
                @foreach ([
                    ['current_password', 'Kata sandi sekarang', 'current-password'],
                    ['password', 'Kata sandi baru', 'new-password'],
                    ['password_confirmation', 'Ulangi kata sandi baru', 'new-password'],
                ] as [$name, $label, $autocomplete])
                    <div @class(['sm:col-span-2' => $name === 'current_password'])>
                        <label class="label-mono mb-2 block" for="pw-{{ $name }}">{{ $label }}</label>
                        <input id="pw-{{ $name }}" name="{{ $name }}" type="password" class="input" autocomplete="{{ $autocomplete }}" required
                               @if ($pass->has($name)) aria-invalid="true" aria-describedby="pw-{{ $name }}-err" @endif>
                        <p class="field-error" id="pw-{{ $name }}-err" role="alert">{{ $pass->first($name) }}</p>
                    </div>
                @endforeach
                <div class="mt-4 sm:col-span-2">
                    <button class="btn btn-secondary">Perbarui kata sandi</button>
                </div>
            </form>
        </section>

        <section aria-labelledby="h-hapus" class="py-10">
            <h2 id="h-hapus" class="font-serif text-[24px] font-medium leading-8">Hapus Akun</h2>
            <p class="mt-1 text-[14px] leading-5 text-ink-2">Akun dan data login dihapus permanen. Riwayat pesanan tetap disimpan toko untuk keperluan pembukuan.</p>
            <details class="mt-6" @if ($del->any()) open @endif>
                <summary class="cursor-pointer text-[14px] leading-5 text-error underline underline-offset-4">Saya ingin menghapus akun</summary>
                <form method="POST" action="{{ route('profile.destroy') }}" class="mt-6 max-w-[480px]" novalidate>
                    @csrf @method('DELETE')
                    <label class="label-mono mb-2 block" for="delete-password">Masukkan kata sandi untuk konfirmasi</label>
                    <input id="delete-password" name="password" type="password" class="input" autocomplete="current-password" required
                           @if ($del->has('password')) aria-invalid="true" aria-describedby="delete-password-err" @endif>
                    <p class="field-error" id="delete-password-err" role="alert">{{ $del->first('password') }}</p>
                    <button class="btn mt-2 border border-error text-error hover:bg-error hover:text-canvas">Hapus akun permanen</button>
                </form>
            </details>
        </section>
    </div>
</div>
@endsection
