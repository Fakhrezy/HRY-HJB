<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="robots" content="noindex">
    <title>@yield('title', 'Admin') · {{ config('app.name') }}</title>
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=inter:400,500,600|jetbrains-mono:400,500|playfair-display:400,500,600,700&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-canvas">
@php
    $menu = [
        ['Dasbor', 'admin', 'admin'],
        ['Pesanan', 'admin/pesanan', 'admin/pesanan*'],
        ['Stok', 'admin/stok', 'admin/stok'],
        ['Barang Masuk', 'admin/stok/masuk', 'admin/stok/masuk'],
        ['Barang Keluar', 'admin/stok/keluar', 'admin/stok/keluar'],
        ['Stock Opname', 'admin/stok/opname', 'admin/stok/opname'],
        ['Rekap Keluar', 'admin/stok/rekap', 'admin/stok/rekap'],
        ['Permintaan Restock', 'admin/permintaan-restock', 'admin/permintaan-restock*'],
        ['Produk', 'admin/produk', 'admin/produk*'],
        ['Brand', 'admin/brand', 'admin/brand*'],
        ['Kategori', 'admin/kategori', 'admin/kategori*'],
        ['Reseller', 'admin/reseller', 'admin/reseller*'],
        ['Level Reseller', 'admin/level-reseller', 'admin/level-reseller*'],
        ['Voucher', 'admin/voucher', 'admin/voucher*'],
        ['Pengaturan', 'admin/pengaturan', 'admin/pengaturan*'],
    ];
@endphp
<div x-data="{ open: false }" @keydown.escape.window="open = false" class="min-h-screen lg:grid lg:grid-cols-[240px_1fr]">
    {{-- Sidebar: off-canvas di HP, tetap di desktop --}}
    <aside id="admin-nav" :class="open ? 'translate-x-0' : '-translate-x-full'"
           class="fixed inset-y-0 left-0 z-40 w-64 -translate-x-full overflow-y-auto border-r border-line bg-surface transition-transform lg:static lg:w-auto lg:translate-x-0">
        <div class="flex h-14 items-center border-b border-line px-5">
            <a href="{{ url('/admin') }}" class="font-serif text-[20px] font-bold">Hureeya <span class="font-mono text-[11px] font-medium uppercase tracking-[0.08em] text-ink-2">Admin</span></a>
        </div>
        <nav aria-label="Menu admin" class="p-3">
            <ul class="space-y-1">
                @foreach ($menu as [$label, $path, $pattern])
                    @php($active = request()->is($pattern))
                    <li>
                        <a href="{{ url($path) }}" @if ($active) aria-current="page" @endif
                           @class(['block px-3 py-2 text-[14px] leading-5', 'pl-6' => str_starts_with($path, 'admin/stok/'), 'bg-warm font-medium text-ink' => $active, 'text-ink-2 hover:bg-canvas hover:text-ink' => ! $active])>{{ $label }}</a>
                    </li>
                @endforeach
            </ul>
        </nav>
    </aside>
    <div x-show="open" x-cloak @click="open = false" class="fixed inset-0 z-30 bg-ink/30 lg:hidden" aria-hidden="true"></div>

    <div class="min-w-0">
        <header class="sticky top-0 z-20 flex h-14 items-center gap-4 border-b border-line bg-surface px-4 lg:px-8">
            <button type="button" class="lg:hidden" @click="open = ! open" :aria-expanded="open" aria-controls="admin-nav" aria-label="Buka menu admin">
                <svg class="size-6 fill-none stroke-current" viewBox="0 0 24 24" stroke-width="1.5" stroke-linecap="round" aria-hidden="true"><path d="M4 6h16M4 12h16M4 18h16"/></svg>
            </button>
            <h1 class="flex-1 truncate font-serif text-[20px] font-medium">@yield('title', 'Admin')</h1>
            <a href="{{ url('/') }}" class="hidden text-[14px] text-ink-2 hover:text-ink sm:block">Lihat toko</a>
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit" class="text-[14px] text-ink-2 hover:text-ink">Keluar</button>
            </form>
        </header>

        <main class="p-4 lg:p-8">
            @if (session('status'))
                <p class="mb-6 bg-success-subtle px-4 py-3 text-[14px] leading-5 text-success" role="status">{{ session('status') }}</p>
            @endif
            @if ($errors->any() && ! View::hasSection('inline-errors'))
                <div class="mb-6 bg-error/10 px-4 py-3 text-[14px] leading-5 text-error" role="alert">
                    @foreach ($errors->all() as $e)<p>{{ $e }}</p>@endforeach
                </div>
            @endif
            @yield('content')
        </main>
    </div>
</div>
</body>
</html>
