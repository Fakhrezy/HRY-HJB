@extends('pages.layout')

@section('title', 'Panduan Ukuran')

@section('page')
<p>Ukuran tiap produk bisa berbeda antar brand. Cek detail ukuran di deskripsi masing-masing produk, lalu bandingkan dengan pakaian yang Anda miliki.</p>

<h2>Cara mengukur</h2>
<ul>
    <li><strong>Lingkar dada:</strong> ukur melingkar di bagian dada paling lebar, pita ukur sejajar lantai.</li>
    <li><strong>Panjang badan:</strong> ukur dari bahu tertinggi lurus ke bawah sampai panjang yang diinginkan.</li>
    <li><strong>Panjang lengan:</strong> ukur dari ujung bahu sampai pergelangan tangan.</li>
    <li><strong>Hijab:</strong> ukuran tertulis sebagai panjang × lebar kain dalam sentimeter.</li>
</ul>
<p>Tips: ukur pakaian Anda yang paling pas di badan, lalu pilih ukuran produk yang paling mendekati. Varian "All size" dibuat untuk berbagai ukuran badan.</p>
<p>Masih ragu? <a href="{{ url('/halaman/hubungi-kami') }}">Tanyakan ke admin</a>.</p>
@endsection
