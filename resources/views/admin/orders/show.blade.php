@extends('admin.layout')

@section('title', 'Pesanan '.$order->number)

@php
    $editable = $order->status === 'awaiting_confirmation';
    $phone = '0'.substr($order->phone, 2);
    $wa = 'https://wa.me/'.$order->phone.'?text='.rawurlencode("Halo {$order->recipient_name}, terkait pesanan {$order->number} di Hureeya Hijab:");
@endphp

@section('content')
<div class="mb-6 flex flex-wrap items-center gap-3">
    <x-admin.status-badge :status="$order->status" />
    <span class="text-[14px] text-ink-2">{{ $order->type === 'reseller_quick' ? 'Order cepat mitra' : 'Eceran' }} · {{ $order->created_at->timezone('Asia/Jakarta')->format('d/m/Y H:i') }}</span>
    <a href="{{ $wa }}" target="_blank" rel="noopener" class="btn btn-secondary btn-sm ml-auto">Chat WA</a>
</div>

<div class="grid gap-6 xl:grid-cols-[1fr_360px]">
    <div class="space-y-6">
        <form method="POST" action="{{ route('admin.orders.confirm', $order) }}" class="border border-line bg-surface">
            @csrf
            <x-admin.table>
                <x-slot:head><tr><th>Barang</th><th class="text-right">Harga</th><th class="text-right">Qty</th>@if ($editable)<th class="text-right">Stok kini</th>@endif<th class="text-right">Subtotal</th></tr></x-slot:head>
                @foreach ($order->items as $item)
                    @php($over = $editable && $item->qty > ($item->variant?->stock ?? 0))
                    <tr @class(['bg-error/10' => $over])>
                        <td>{{ $item->product_name }}<span class="block text-[12px] text-ink-2">{{ $item->color }} / {{ $item->size }}</span></td>
                        <td class="price text-right">{{ rupiah($item->unit_price) }}</td>
                        <td class="text-right">
                            @if ($editable)
                                <input type="number" name="qty[{{ $item->id }}]" value="{{ $item->qty }}" min="0" class="input !h-9 w-20 text-right" aria-label="Qty {{ $item->product_name }} {{ $item->color }} {{ $item->size }}">
                            @else
                                <span class="font-mono">{{ $item->qty }}</span>
                            @endif
                        </td>
                        @if ($editable)<td @class(['text-right font-mono', 'font-medium text-error' => $over])>{{ $item->variant?->stock ?? 'dihapus' }}</td>@endif
                        <td class="price text-right">{{ rupiah($item->line_total) }}</td>
                    </tr>
                @endforeach
            </x-admin.table>
            <dl class="space-y-2 border-t border-line p-4 text-[14px]">
                <div class="flex justify-between"><dt>Subtotal ({{ $order->items->sum('qty') }} pcs, {{ number_format($order->total_weight_grams / 1000, 1, ',', '.') }} kg)</dt><dd class="price">{{ rupiah($order->subtotal) }}</dd></div>
                @if ($order->discount)<div class="flex justify-between"><dt>Diskon {{ $order->voucher_code }}</dt><dd class="price">−{{ rupiah($order->discount) }}</dd></div>@endif
                <div class="flex justify-between"><dt>Ongkir {{ $order->courier_name }} {{ $order->courier_service }}</dt><dd class="price">{{ rupiah($order->shipping_cost) }}</dd></div>
                <div class="flex justify-between border-t border-line pt-2 text-[16px] font-medium"><dt>Total</dt><dd class="price !text-[16px]">{{ rupiah($order->total) }}</dd></div>
            </dl>
            @if ($editable)
                <div class="flex flex-wrap gap-3 border-t border-line p-4">
                    <button type="submit" formaction="{{ route('admin.orders.items', $order) }}" name="_method" value="PATCH" class="btn btn-secondary btn-sm">Simpan &amp; hitung ulang</button>
                    <button type="submit" class="btn btn-primary btn-sm">Konfirmasi &amp; kirim link bayar</button>
                    <p class="w-full text-[12px] text-ink-2">Qty 0 = hapus baris. Baris merah melebihi stok saat ini. Konfirmasi menahan stok dan membuat link Midtrans 24 jam yang dikirim ke mitra lewat WA + email.</p>
                </div>
            @endif
        </form>

        @if ($order->notes)
            <div class="border border-line bg-surface p-4 text-[14px]"><p class="label-mono mb-1">Catatan pembeli</p>{{ $order->notes }}</div>
        @endif
    </div>

    <aside class="space-y-6">
        <div class="border border-line bg-surface p-4 text-[14px] leading-6">
            <p class="label-mono mb-2">Pengiriman</p>
            <p class="font-medium">{{ $order->recipient_name }} · {{ $phone }}</p>
            <p class="text-ink-2">{{ $order->address }}<br>{{ $order->destination_label }}</p>
            <p class="mt-2">{{ $order->courier_name }} {{ $order->courier_service }}@if ($order->tracking_number) · Resi <span class="font-mono">{{ $order->tracking_number }}</span>@endif</p>
            <p class="mt-2 text-ink-2">{{ $order->email }}@if ($order->user) · {{ $order->user->resellerLevel ? 'Mitra '.$order->user->resellerLevel->name : 'Akun terdaftar' }}@endif</p>
        </div>

        @if ($order->status === 'pending_payment' || $order->paid_at)
            <div class="border border-line bg-surface p-4 text-[14px] leading-6">
                <p class="label-mono mb-2">Pembayaran</p>
                @if ($order->paid_at)
                    <p>Dibayar {{ $order->paid_at->timezone('Asia/Jakarta')->format('d/m/Y H:i') }} · {{ $order->payment_type }}</p>
                @else
                    <p>Batas bayar {{ $order->payment_expires_at?->timezone('Asia/Jakarta')->format('d/m/Y H:i') }} WIB</p>
                    @if ($order->payment_url)<p class="break-all text-[12px] text-ink-2">{{ $order->payment_url }}</p>@endif
                @endif
            </div>
        @endif

        @if ($editable)
            <form method="POST" action="{{ route('admin.orders.reject', $order) }}" class="border border-line bg-surface p-4">
                @csrf
                <x-admin.field label="Tolak order — alasan" name="reason" placeholder="mis. stok habis untuk semua varian" required />
                <button class="btn btn-secondary btn-sm w-full !border-error !text-error hover:!bg-error hover:!text-canvas">Tolak order</button>
            </form>
        @endif

        @if ($order->status === 'pending_payment')
            <form method="POST" action="{{ route('admin.orders.cancel', $order) }}" class="border border-line bg-surface p-4">
                @csrf
                <p class="mb-3 text-[14px] text-ink-2">Batalkan order yang belum dibayar. Transaksi Midtrans dihentikan dan stok dikembalikan.</p>
                <button class="btn btn-secondary btn-sm w-full !border-error !text-error hover:!bg-error hover:!text-canvas">Batalkan order</button>
            </form>
        @endif

        @if ($next = \App\Http\Controllers\Admin\OrderController::NEXT[$order->status] ?? null)
            <form method="POST" action="{{ route('admin.orders.status', $order) }}" class="border border-line bg-surface p-4" x-data="{ status: '{{ old('status', $next[0]) }}' }">
                @csrf @method('PATCH')
                <x-admin.field label="Ubah status" name="status">
                    <select id="f-status" name="status" class="input" x-model="status">
                        @foreach ($next as $s)<option value="{{ $s }}">{{ \App\Models\Order::STATUS_LABELS[$s] }}</option>@endforeach
                    </select>
                </x-admin.field>
                <div x-show="status === 'shipped'"><x-admin.field label="Nomor resi" name="tracking_number" :value="$order->tracking_number" /></div>
                <p x-show="status === 'cancelled'" x-cloak class="mb-3 text-[12px] text-error">Order sudah dibayar: refund diproses manual, dan stok dicatat lewat Barang Masuk (Retur) jika barang kembali.</p>
                <button class="btn btn-primary btn-sm w-full">Simpan status</button>
            </form>
        @endif

        @if ($order->rejection_reason)
            <p class="border border-line bg-surface p-4 text-[14px]"><span class="label-mono mb-1 block">Alasan ditolak</span>{{ $order->rejection_reason }}</p>
        @endif
    </aside>
</div>
@endsection
