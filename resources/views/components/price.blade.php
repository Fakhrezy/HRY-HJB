{{-- Harga satuan sesuai pengguna yang login (eceran / grosir reseller). --}}
@props(['product', 'as' => 'span'])
<{{ $as }} {{ $attributes->class('price') }}>{{ rupiah(\App\Support\Pricing::unitPrice($product, auth()->user())) }}</{{ $as }}>
