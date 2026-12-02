{{-- Harga satuan produk. Fase 2: diganti App\Support\Pricing::unitPrice() untuk reseller. --}}
@props(['product', 'as' => 'span'])
<{{ $as }} {{ $attributes->class('price') }}>{{ rupiah($product->price) }}</{{ $as }}>
