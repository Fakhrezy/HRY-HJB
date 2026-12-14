@php($navCategories = \App\Models\Category::nav())
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@hasSection('title')@yield('title') — @endif{{ config('app.name', 'Hureeya Hijab') }}</title>
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=inter:400,500,600|jetbrains-mono:400,500|playfair-display:400,500,600,700&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body>
    {{-- Announcement bar: teks dari Pengaturan admin --}}
    <div class="bg-banner text-on-banner">
        <div class="mx-auto flex h-8 max-w-[1440px] items-center justify-between px-6 font-mono text-[11px] font-medium uppercase tracking-[0.08em] lg:px-16">
            <span class="hidden w-40 sm:block" aria-hidden="true"></span>
            <p class="text-center">{{ setting('announcement', 'Koleksi terbaru Hureeya Hijab telah tersedia') }}</p>
            <a href="{{ url('/daftar-reseller') }}" class="hidden w-40 text-right underline underline-offset-4 hover:text-accent-strong sm:block">Daftar Reseller</a>
        </div>
    </div>

    <header x-data="{ open: false }" @keydown.escape.window="open = false" class="sticky top-0 z-20 border-b border-line bg-surface">
        <div class="mx-auto grid h-[72px] max-w-[1440px] grid-cols-[1fr_auto_1fr] items-center gap-6 px-6 lg:px-16">
            <nav aria-label="Menu utama" class="hidden items-center gap-8 lg:flex">
                <a href="{{ url('/') }}" @class(['text-[14px] leading-5', 'font-medium text-ink' => request()->is('/'), 'text-ink-2 link-underline' => ! request()->is('/')]) @if (request()->is('/')) aria-current="page" @endif>Beranda</a>
                @foreach ($navCategories as $cat)
                    @php($active = request()->is('katalog/'.$cat->slug))
                    <a href="{{ url('/katalog/'.$cat->slug) }}" @class(['text-[14px] leading-5', 'font-medium text-ink' => $active, 'text-ink-2 link-underline' => ! $active]) @if ($active) aria-current="page" @endif>{{ $cat->name }}</a>
                @endforeach
            </nav>
            <button type="button" class="lg:hidden" @click="open = ! open" :aria-expanded="open" aria-controls="mobile-nav" aria-label="Buka menu">
                <svg class="size-6 fill-none stroke-current" viewBox="0 0 24 24" stroke-width="1.5" stroke-linecap="round" aria-hidden="true"><path d="M4 7h16M4 12h16M4 17h16"/></svg>
            </button>
            <a href="{{ url('/') }}" class="text-center font-serif text-[24px] font-bold uppercase leading-8 tracking-[0.06em]" aria-label="Hureeya Hijab, beranda">Hureeya</a>
            <div class="flex items-center justify-end gap-5">
                <form action="{{ url('/katalog') }}" method="GET" role="search" class="hidden h-10 w-60 items-center gap-2 rounded-full border border-line-strong bg-surface px-4 text-ink-2 xl:flex">
                    <svg class="size-4 shrink-0 fill-none stroke-current" viewBox="0 0 24 24" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="11" cy="11" r="8"/><path d="m21 21-4.3-4.3"/></svg>
                    <input type="search" name="q" value="{{ request('q') }}" placeholder="Cari produk" class="w-full border-0 bg-transparent p-0 text-[14px] text-ink outline-none placeholder:text-ink-2 focus:ring-0" aria-label="Cari produk">
                </form>
                <span class="hidden h-6 w-px bg-line xl:block" aria-hidden="true"></span>
                <a href="{{ route('favorites.index') }}" aria-label="Favorit" class="hover:text-accent"><svg class="size-5 fill-none stroke-current" viewBox="0 0 24 24" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M19 14c1.49-1.46 3-3.21 3-5.5A5.5 5.5 0 0 0 16.5 3c-1.76 0-3 .5-4.5 2-1.5-1.5-2.74-2-4.5-2A5.5 5.5 0 0 0 2 8.5c0 2.3 1.5 4.05 3 5.5l7 7Z"/></svg></a>
                @php($cartCount = \App\Support\ShoppingCart::count())
                <a href="{{ route('cart.index') }}" aria-label="Keranjang{{ $cartCount ? ', '.$cartCount.' item' : '' }}" class="relative hover:text-accent"><svg class="size-5 fill-none stroke-current" viewBox="0 0 24 24" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M6 2 3 6v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6l-3-4Z"/><path d="M3 6h18"/><path d="M16 10a4 4 0 0 1-8 0"/></svg>@if ($cartCount)<span class="absolute -right-2 -top-2 flex size-4 items-center justify-center rounded-full bg-ink font-mono text-[10px] leading-none text-canvas" aria-hidden="true">{{ $cartCount > 9 ? '9+' : $cartCount }}</span>@endif</a>
                @can('reseller')
                    <a href="{{ route('quick-order.create') }}" class="hidden text-[14px] leading-5 hover:text-accent sm:block">Order Cepat</a>
                @endcan
                @auth
                    <a href="{{ route('orders.index') }}" class="hidden text-[14px] leading-5 hover:text-accent sm:block">Pesanan</a>
                    <div x-data="{ menu: false }" @keydown.escape="menu = false" @click.outside="menu = false" class="relative hidden sm:block">
                        <button type="button" @click="menu = !menu" :aria-expanded="menu.toString()" aria-controls="account-menu" class="flex items-center gap-2 text-[14px] leading-5 hover:text-accent"><svg class="size-5 fill-none stroke-current" viewBox="0 0 24 24" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M19 21v-2a4 4 0 0 0-4-4H9a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg> {{ Str::words(auth()->user()->name, 1, '') }}<svg class="size-4 fill-none stroke-current" viewBox="0 0 24 24" stroke-width="1.5" aria-hidden="true"><path d="m6 9 6 6 6-6"/></svg></button>
                        <div id="account-menu" x-show="menu" x-cloak x-transition.opacity class="absolute right-0 z-30 mt-3 w-48 border border-line-strong bg-surface py-2 shadow-sm">
                            <a href="{{ route('profile.edit') }}" class="block px-4 py-2 text-[14px] leading-5 hover:bg-warm">Detail profil</a>
                            <form method="POST" action="{{ route('logout') }}">
                                @csrf
                                <button class="block w-full px-4 py-2 text-left text-[14px] leading-5 hover:bg-warm">Keluar</button>
                            </form>
                        </div>
                    </div>
                @else
                    <a href="{{ route('login') }}" class="hidden items-center gap-2 text-[14px] leading-5 hover:text-accent sm:flex"><svg class="size-5 fill-none stroke-current" viewBox="0 0 24 24" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M19 21v-2a4 4 0 0 0-4-4H9a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg> Masuk</a>
                @endauth
            </div>
        </div>

        {{-- Menu mobile --}}
        <nav id="mobile-nav" x-show="open" x-cloak x-transition.opacity aria-label="Menu mobile" class="border-t border-line bg-surface px-6 pb-6 lg:hidden">
            <form action="{{ url('/katalog') }}" method="GET" role="search" class="mt-4">
                <input type="search" name="q" value="{{ request('q') }}" placeholder="Cari produk" class="input rounded-full" aria-label="Cari produk">
            </form>
            <ul class="mt-4 divide-y divide-line">
                <li><a href="{{ url('/') }}" class="block py-3 text-[16px]">Beranda</a></li>
                @foreach ($navCategories as $cat)
                    <li><a href="{{ url('/katalog/'.$cat->slug) }}" class="block py-3 text-[16px]">{{ $cat->name }}</a></li>
                @endforeach
                @can('reseller')
                    <li><a href="{{ route('quick-order.create') }}" class="block py-3 text-[16px]">Order Cepat</a></li>
                @endcan
                @auth
                    <li><a href="{{ route('orders.index') }}" class="block py-3 text-[16px]">Pesanan saya</a></li>
                    <li><a href="{{ route('profile.edit') }}" class="block py-3 text-[16px]">Detail profil</a></li>
                    <li>
                        <form method="POST" action="{{ route('logout') }}">
                            @csrf
                            <button class="block w-full py-3 text-left text-[16px]">Keluar</button>
                        </form>
                    </li>
                @else
                    <li><a href="{{ route('login') }}" class="block py-3 text-[16px]">Masuk</a></li>
                    <li><a href="{{ url('/daftar-reseller') }}" class="block py-3 text-[16px]">Daftar Reseller</a></li>
                @endauth
            </ul>
        </nav>
    </header>

    <main>
        @yield('content')
    </main>

    <footer class="border-t border-line bg-surface">
        <div class="mx-auto grid max-w-[1440px] grid-cols-2 gap-10 px-6 py-16 lg:grid-cols-5 lg:px-16">
            <div class="col-span-2 lg:col-span-1">
                <p class="font-serif text-[24px] font-bold uppercase leading-8 tracking-[0.06em]">Hureeya</p>
                <p class="mt-3 max-w-[220px] text-[14px] leading-5 text-ink-2">Hijab dan busana muslim pilihan untuk setiap kesempatan.</p>
            </div>
            @foreach ([
                'Belanja' => $navCategories->mapWithKeys(fn ($c) => [$c->name => url('/katalog/'.$c->slug)])->all(),
                'Reseller' => ['Daftar Reseller' => url('/daftar-reseller'), 'Masuk Reseller' => route('login')],
                'Bantuan' => ['Cara Pemesanan' => url('/halaman/cara-pemesanan'), 'Hubungi Kami' => url('/halaman/hubungi-kami')],
                'Perusahaan' => ['Tentang Kami' => url('/halaman/tentang-kami'), 'Syarat & Ketentuan' => url('/halaman/syarat-ketentuan')],
            ] as $heading => $links)
                <div>
                    <h4 class="label-mono text-ink">{{ $heading }}</h4>
                    <ul class="mt-4 space-y-2">
                        @foreach ($links as $label => $href)
                            <li><a href="{{ $href }}" class="text-[14px] leading-5 text-ink-2 link-underline">{{ $label }}</a></li>
                        @endforeach
                    </ul>
                </div>
            @endforeach
        </div>
        <div class="border-t border-line">
            <p class="mx-auto max-w-[1440px] px-6 py-6 text-[12px] leading-4 text-ink-2 lg:px-16">© {{ date('Y') }} Hureeya Hijab</p>
        </div>
    </footer>
</body>
</html>
