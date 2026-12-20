@extends('layouts.app')
@section('title', 'Transaksi')

@section('content')
<div class="mb-4 flex flex-wrap items-center justify-between gap-3">
    <h1 class="text-2xl font-semibold text-slate-900">Transaksi</h1>
    <a href="{{ route('transactions.create') }}" class="rounded-md bg-sky-600 px-4 py-2 text-sm font-medium text-white hover:bg-sky-700">Transaksi baru</a>
</div>

<form method="GET" class="mb-4 flex flex-wrap gap-2">
    <input name="q" value="{{ request('q') }}" placeholder="Kode atau nama pelanggan" class="w-full max-w-xs rounded-md border border-slate-300 bg-white px-3 py-2 text-sm">
    <select name="status" class="rounded-md border border-slate-300 bg-white px-3 py-2 text-sm">
        <option value="">Semua status</option>
        @foreach (['menunggu', 'diproses', 'selesai', 'diambil'] as $s)
            <option value="{{ $s }}" @selected(request('status') === $s)>{{ ucfirst($s) }}</option>
        @endforeach
    </select>
    <select name="payment_status" class="rounded-md border border-slate-300 bg-white px-3 py-2 text-sm">
        <option value="">Semua pembayaran</option>
        <option value="belum_bayar" @selected(request('payment_status') === 'belum_bayar')>Belum bayar</option>
        <option value="lunas" @selected(request('payment_status') === 'lunas')>Lunas</option>
    </select>
    <input type="date" name="date" value="{{ request('date') }}" class="rounded-md border border-slate-300 bg-white px-3 py-2 text-sm">
    <button class="rounded-md border border-slate-300 bg-white px-4 py-2 text-sm hover:bg-slate-50">Terapkan</button>
    @if (request()->hasAny(['q', 'status', 'payment_status', 'date']))
        <a href="{{ route('transactions.index') }}" class="px-2 py-2 text-sm text-slate-500 hover:underline">Reset</a>
    @endif
</form>

<div class="overflow-x-auto rounded-xl border border-slate-200 bg-white">
    <table class="w-full text-left text-sm">
        <thead class="border-b border-slate-200 bg-slate-50 text-slate-500">
            <tr>
                <th class="px-5 py-2 font-medium">Kode</th><th class="px-5 py-2 font-medium">Pelanggan</th>
                <th class="px-5 py-2 font-medium">Paket</th><th class="px-5 py-2 font-medium">Berat</th>
                <th class="px-5 py-2 font-medium">Total</th><th class="px-5 py-2 font-medium">Status</th>
                <th class="px-5 py-2 font-medium">Bayar</th><th class="px-5 py-2 font-medium">Tanggal</th>
            </tr>
        </thead>
        <tbody class="divide-y divide-slate-100">
            @forelse ($transactions as $t)
                <tr>
                    <td class="px-5 py-2.5"><a class="font-medium text-sky-700 hover:underline" href="{{ route('transactions.show', $t) }}">{{ $t->transaction_code }}</a></td>
                    <td class="px-5 py-2.5">{{ $t->customer->name }}</td>
                    <td class="px-5 py-2.5">{{ $t->package->name }}</td>
                    <td class="px-5 py-2.5">{{ (float) $t->weight }} kg</td>
                    <td class="px-5 py-2.5">@rupiah($t->total_price)</td>
                    <td class="px-5 py-2.5"><x-badge :value="$t->status" /></td>
                    <td class="px-5 py-2.5"><x-badge :value="$t->payment_status" /></td>
                    <td class="px-5 py-2.5 text-slate-500">{{ $t->created_at->format('d/m/Y H:i') }}</td>
                </tr>
            @empty
                <tr><td colspan="8" class="px-5 py-6 text-center text-slate-500">Tidak ada transaksi yang cocok dengan pencarian atau filter ini.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>
<div class="mt-4">{{ $transactions->links() }}</div>
@endsection
