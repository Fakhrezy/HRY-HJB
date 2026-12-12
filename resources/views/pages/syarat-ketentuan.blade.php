@extends('pages.layout')

@section('title', 'Syarat & Ketentuan')

@section('page')
<h2>Pemesanan &amp; pembayaran</h2>
<ul>
    <li>Harga yang berlaku adalah harga saat checkout. Harga grosir hanya berlaku untuk akun reseller yang sudah disetujui.</li>
    <li>Pembayaran diproses oleh Midtrans. Batas pembayaran {{ config('shop.payment_expiry_hours') }} jam. Pesanan yang tidak dibayar dalam batas itu dibatalkan otomatis dan stoknya dilepas.</li>
    <li>Pesanan Order Cepat mitra dicek admin lebih dulu. Pesanan yang belum dikonfirmasi dalam 3 hari dibatalkan otomatis.</li>
    <li>Voucher hanya berlaku sesuai syaratnya (periode, minimal belanja, kuota) dan tidak bisa diuangkan.</li>
</ul>

<h2>Pengiriman</h2>
<ul>
    <li>Ongkir dihitung otomatis sesuai tujuan dan berat pesanan. Estimasi waktu kirim berasal dari kurir dan bisa berubah.</li>
    <li>Pastikan alamat dan nomor telepon benar. Kami tidak bertanggung jawab atas keterlambatan atau kegagalan kirim karena alamat yang salah.</li>
</ul>

<h2>Penukaran &amp; pengembalian</h2>
<ul>
    <li>Hubungi admin lewat <a href="{{ url('/halaman/hubungi-kami') }}">WhatsApp</a> dengan menyertakan nomor pesanan dan foto/video produk jika ada kendala dengan pesanan Anda.</li>
</ul>

<h2>Data pribadi</h2>
<ul>
    <li>Nama, alamat, email, dan nomor telepon hanya dipakai untuk memproses pesanan dan mengirim notifikasi pesanan.</li>
</ul>
@endsection
