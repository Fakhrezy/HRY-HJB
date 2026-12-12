@extends('admin.layout')

@section('title', 'Pengaturan')

@section('content')
<form method="POST" action="{{ route('admin.settings') }}" class="max-w-xl border border-line bg-surface p-6">
    @csrf @method('PUT')
    <x-admin.field label="Teks announcement bar" name="announcement" :value="setting('announcement')" maxlength="150" placeholder="Koleksi terbaru Hureeya Hijab telah tersedia" hint="Kosongkan untuk teks bawaan." />
    <x-admin.field label="Nomor WA admin" name="admin_whatsapp" type="tel" :value="setting('admin_whatsapp') ? '0'.substr(setting('admin_whatsapp'), 2) : null" placeholder="08xx xxxx xxxx"
                   hint="Penerima notifikasi order mitra, pesanan dibayar, dan reseller baru. Kosong = memakai WHATSAPP_ADMIN_PHONE di .env." />
    <x-admin.field label="Ambang stok menipis" name="low_stock_threshold" type="number" min="1" :value="setting('low_stock_threshold', 5)" required />
    <button class="btn btn-primary btn-sm">Simpan</button>
</form>
@endsection
