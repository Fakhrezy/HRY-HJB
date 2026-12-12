@extends('layouts.shop')

@section('title', 'Favorit')

@section('content')
<div class="mx-auto max-w-[1440px] px-6 pb-16 lg:px-16">
    <div class="border-b border-line pb-8 pt-12">
        <h1 class="font-serif text-[40px] font-normal leading-[48px] tracking-[-0.01em]">Favorit</h1>
    </div>
    @if (session('favorite'))
        <p class="mt-6 bg-success-subtle px-4 py-3 text-[14px] leading-5 text-success" role="status">{{ session('favorite') }}</p>
    @endif
    @if ($products->isEmpty())
        <p class="py-10 text-ink-2">Belum ada produk favorit. <a href="{{ route('catalog') }}" class="link-underline text-ink">Jelajahi katalog</a></p>
    @else
        <div class="mt-10 grid grid-cols-2 gap-x-6 gap-y-10 lg:grid-cols-4">
            @foreach ($products as $product)
                <div>
                    <x-product-card :product="$product" />
                    <form method="POST" action="{{ route('favorites.destroy', $product) }}" class="mt-2">
                        @csrf @method('DELETE')
                        <button class="text-[13px] text-ink-2 underline underline-offset-4 hover:text-error">Hapus dari favorit</button>
                    </form>
                </div>
            @endforeach
        </div>
        <div class="mt-10">{{ $products->links('partials.pagination') }}</div>
    @endif
</div>
@endsection
