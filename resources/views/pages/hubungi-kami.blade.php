@extends('pages.layout')

@section('title', 'Hubungi Kami')

@php($wa = setting('admin_whatsapp', config('services.whatsapp.admin_phone') ? \App\Support\Phone::normalize(config('services.whatsapp.admin_phone')) : null))

@section('page')
<p>Sebelum menghubungi kami, cek dulu <a href="{{ url('/halaman/cara-pemesanan') }}">Cara Pemesanan</a>: status pesanan, ongkir, dan stok bisa dilihat langsung di website.</p>
@if ($wa)
    <p>Untuk pertanyaan lain, hubungi admin lewat WhatsApp:</p>
    <p><a href="https://wa.me/{{ $wa }}?text={{ rawurlencode('Halo Hureeya Hijab, saya mau bertanya:') }}" target="_blank" rel="noopener" class="btn btn-primary !text-canvas !no-underline">Chat WhatsApp</a></p>
    <p class="text-[14px] text-ink-2">Sertakan nomor pesanan (HRY-…) jika pertanyaan Anda tentang pesanan.</p>
@else
    <p>Nomor WhatsApp admin belum diatur.</p>
@endif
@endsection
