@extends('admin.layout')

@section('title', 'Voucher')

@section('content')
<div class="mb-4 flex justify-end"><a href="{{ route('admin.voucher.create') }}" class="btn btn-primary btn-sm">+ Voucher</a></div>
<x-admin.table :paginator="$vouchers" empty="Belum ada voucher.">
    <x-slot:head><tr><th>Kode</th><th>Nilai</th><th>Min. belanja</th><th>Periode</th><th class="text-right">Terpakai</th><th>Untuk</th><th>Status</th><th></th></tr></x-slot:head>
    @foreach ($vouchers as $v)
        <tr>
            <td class="font-mono font-medium">{{ $v->code }}</td>
            <td>{{ $v->type === 'percent' ? $v->value.'%' : rupiah($v->value) }}</td>
            <td class="price">{{ $v->min_subtotal ? rupiah($v->min_subtotal) : '—' }}</td>
            <td class="whitespace-nowrap text-ink-2">{{ $v->starts_at?->format('d/m/y') ?? '…' }} – {{ $v->ends_at?->format('d/m/y') ?? '…' }}</td>
            <td class="text-right font-mono">{{ $v->used_count }}{{ $v->quota ? ' / '.$v->quota : '' }}</td>
            <td>{{ ['all' => 'Semua', 'retail' => 'Eceran', 'reseller' => 'Reseller'][$v->audience] }}</td>
            <td><x-admin.status-badge :status="$v->is_active ? 'active' : 'inactive'" /></td>
            <td class="whitespace-nowrap text-right">
                <a href="{{ route('admin.voucher.edit', $v) }}" class="underline underline-offset-4">Ubah</a>
                @unless ($v->used_count)
                    <form method="POST" action="{{ route('admin.voucher.destroy', $v) }}" class="ml-3 inline">@csrf @method('DELETE')<button class="text-error underline underline-offset-4">Hapus</button></form>
                @endunless
            </td>
        </tr>
    @endforeach
</x-admin.table>
@endsection
