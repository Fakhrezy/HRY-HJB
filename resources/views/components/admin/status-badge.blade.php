{{-- Badge status order / reseller. --}}
@props(['status'])
@php
    $label = \App\Models\Order::STATUS_LABELS[$status] ?? ['pending' => 'Pending', 'approved' => 'Disetujui', 'active' => 'Aktif', 'inactive' => 'Nonaktif'][$status] ?? $status;
    $tone = match ($status) {
        'paid', 'processing', 'shipped', 'completed', 'approved', 'active' => 'bg-success-subtle text-success',
        'cancelled', 'rejected', 'expired' => 'bg-error/10 text-error',
        'awaiting_confirmation', 'pending' => 'bg-banner text-on-banner',
        default => 'bg-warm text-ink',
    };
@endphp
<span {{ $attributes->class(['inline-block whitespace-nowrap rounded-full px-3 py-1 font-mono text-[11px] uppercase tracking-[0.06em]', $tone]) }}>{{ $label }}</span>
