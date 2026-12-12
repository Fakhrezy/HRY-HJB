@extends('pages.layout')

@section('title', 'Cara Pemesanan')

@section('page')
<p>Semua pesanan bisa diselesaikan langsung di website tanpa perlu menunggu balasan chat. Stok, harga, ongkir, dan status pesanan selalu terlihat.</p>

<h2>Belanja eceran</h2>
<ol>
    <li>Pilih produk di <a href="{{ route('catalog') }}">katalog</a>, lalu pilih warna, ukuran, dan jumlah. Varian yang habis bertanda "Habis"; tekan <strong>Kabari saya</strong> agar dikabari lewat WhatsApp saat tersedia lagi.</li>
    <li>Tekan <strong>Tambahkan ke Keranjang</strong>. Masukkan kode voucher di keranjang jika punya.</li>
    <li>Di halaman checkout, isi alamat, pilih kecamatan tujuan, lalu pilih layanan kurir (J&amp;T atau Lion Parcel). Ongkir dihitung otomatis.</li>
    <li>Bayar lewat Virtual Account bank, QRIS (termasuk DANA, OVO, LinkAja), atau ShopeePay. Batas pembayaran <strong>{{ config('shop.payment_expiry_hours') }} jam</strong>, dan stok kami simpan untuk Anda selama itu.</li>
    <li>Setelah pembayaran diterima, Anda mendapat konfirmasi lewat email dan WhatsApp. Nomor resi dikirim saat pesanan dikirim. Pesanan bisa dilacak dari tautan di pesan tersebut, tanpa perlu membuat akun.</li>
</ol>

<h2>Mitra / reseller</h2>
<ol>
    <li>Daftar di halaman <a href="{{ route('reseller.register') }}">Daftar Reseller</a>. Admin mengecek pendaftaran, lalu Anda dikabari lewat email dan WhatsApp beserta level reseller Anda.</li>
    <li>Setelah disetujui, masuk ke akun Anda. Harga grosir sesuai level langsung tampil di semua produk.</li>
    <li>Untuk pesanan banyak varian, buka menu <strong>Order Cepat</strong>: isi jumlah per warna dan ukuran dalam satu tabel, pilih kurir, lalu kirim.</li>
    <li>Admin mengecek pesanan Anda. Setelah dikonfirmasi, link pembayaran dikirim lewat WhatsApp dan email, dan berlaku {{ config('shop.payment_expiry_hours') }} jam. Stok baru ditahan sejak dikonfirmasi.</li>
    <li>Status semua pesanan bisa dilihat di menu <strong>Pesanan</strong>.</li>
</ol>
<p>Mitra juga tetap bisa berbelanja lewat keranjang biasa dengan harga grosir dan langsung membayar.</p>

<h2>Masih ada pertanyaan?</h2>
<p>Lihat <a href="{{ url('/halaman/hubungi-kami') }}">Hubungi Kami</a>.</p>
@endsection
