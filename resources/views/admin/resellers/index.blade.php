@extends('admin.layout')

@section('title', 'Reseller')

@section('content')
<nav class="mb-4 flex gap-1 border-b border-line" aria-label="Status reseller">
    @foreach (['pending' => 'Pending', 'approved' => 'Disetujui', 'rejected' => 'Ditolak'] as $key => $label)
        <a href="{{ route('admin.resellers.index', ['status' => $key]) }}" @if ($status === $key) aria-current="page" @endif
           @class(['-mb-px border-b-2 px-4 py-2 text-[14px]', 'border-ink font-medium' => $status === $key, 'border-transparent text-ink-2 hover:text-ink' => $status !== $key])>
            {{ $label }} <span class="font-mono text-[12px]">{{ $counts[$key] ?? 0 }}</span>
        </a>
    @endforeach
</nav>
<x-admin.filter>
    <input type="hidden" name="status" value="{{ $status }}">
    <input type="search" name="q" value="{{ request('q') }}" placeholder="Nama / email / HP" class="input !h-10 max-w-xs" aria-label="Cari reseller">
</x-admin.filter>
<x-admin.table :paginator="$resellers" empty="Tidak ada reseller.">
    <x-slot:head><tr><th>Nama</th><th>Kontak</th><th>Alamat</th><th>Daftar</th><th>Aksi</th></tr></x-slot:head>
    @foreach ($resellers as $r)
        <tr class="align-top">
            <td class="font-medium">{{ $r->name }}@if ($r->resellerLevel)<span class="block text-[12px] font-normal text-ink-2">Level {{ $r->resellerLevel->name }}</span>@endif</td>
            <td>{{ $r->email }}<span class="block text-ink-2">@if ($r->phone)<a href="https://wa.me/{{ $r->phone }}" target="_blank" rel="noopener" class="underline">0{{ substr($r->phone, 2) }}</a>@endif</span></td>
            <td class="max-w-xs text-ink-2">{{ $r->address }}</td>
            <td class="whitespace-nowrap text-ink-2">{{ $r->created_at->timezone('Asia/Jakarta')->format('d/m/Y') }}</td>
            <td class="min-w-64">
                <form method="POST" action="{{ route('admin.resellers.approve', $r) }}" class="flex gap-2">
                    @csrf
                    <select name="reseller_level_id" class="input !h-9 !px-2 text-[14px]" aria-label="Level untuk {{ $r->name }}" required>
                        <option value="">Pilih level</option>
                        @foreach ($levels as $l)<option value="{{ $l->id }}" @selected($r->reseller_level_id === $l->id)>{{ $l->name }} ({{ (float) $l->discount_percent }}%)</option>@endforeach
                    </select>
                    <button class="btn btn-primary btn-sm !h-9 !px-3">{{ $status === 'approved' ? 'Ubah' : 'Setujui' }}</button>
                </form>
                @if ($status === 'pending')
                    <form method="POST" action="{{ route('admin.resellers.reject', $r) }}" class="mt-2 flex gap-2">
                        @csrf
                        <input name="reason" placeholder="Alasan tolak (opsional)" class="input !h-9 !px-2 text-[14px]" maxlength="255" aria-label="Alasan menolak {{ $r->name }}">
                        <button class="btn btn-secondary btn-sm !h-9 !px-3 !border-error !text-error">Tolak</button>
                    </form>
                @endif
            </td>
        </tr>
    @endforeach
</x-admin.table>
@endsection
