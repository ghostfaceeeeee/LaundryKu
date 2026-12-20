@extends('layouts.app')
@section('title', 'Dashboard')

@section('content')
<h1 class="text-2xl font-semibold text-slate-900">Dashboard</h1>
<p class="mb-6 text-sm text-slate-500">Halo, {{ auth()->user()->name }}. Berikut kondisi laundry saat ini.</p>

{{-- Alur pengerjaan: jumlah cucian di tiap tahap --}}
<div class="mb-6 grid grid-cols-2 overflow-hidden rounded-xl border border-slate-200 bg-white md:grid-cols-4">
    @foreach (['menunggu' => 'Menunggu', 'diproses' => 'Sedang diproses', 'selesai' => 'Siap diambil', 'diambil' => 'Sudah diambil'] as $key => $label)
        <a href="{{ route('transactions.index', ['status' => $key]) }}"
           class="border-slate-200 p-5 hover:bg-slate-50 {{ ! $loop->first ? 'md:border-l' : '' }} {{ $loop->index % 2 ? 'border-l' : '' }} {{ $loop->index > 1 ? 'border-t md:border-t-0' : '' }}">
            <div class="text-3xl font-semibold text-slate-900">{{ $byStatus[$key] ?? 0 }}</div>
            <div class="mt-1 text-sm text-slate-500">{{ $label }}</div>
        </a>
    @endforeach
</div>

<dl class="mb-6 grid grid-cols-2 gap-x-6 gap-y-4 rounded-xl border border-slate-200 bg-white p-5 text-sm md:grid-cols-3 lg:grid-cols-6">
    <div><dt class="text-slate-500">Transaksi hari ini</dt><dd class="text-lg font-semibold">{{ $stats['today'] }}</dd></div>
    <div><dt class="text-slate-500">Belum dibayar</dt><dd class="text-lg font-semibold text-red-600">{{ $stats['unpaid'] }}</dd></div>
    <div><dt class="text-slate-500">Total transaksi</dt><dd class="text-lg font-semibold">{{ $stats['transactions'] }}</dd></div>
    <div><dt class="text-slate-500">Pelanggan</dt><dd class="text-lg font-semibold">{{ $stats['customers'] }}</dd></div>
    <div><dt class="text-slate-500">Paket aktif</dt><dd class="text-lg font-semibold">{{ $stats['packages'] }}</dd></div>
    @if (auth()->user()->isAdmin())
        <div><dt class="text-slate-500">Pendapatan (lunas)</dt><dd class="text-lg font-semibold">@rupiah($stats['revenue'])</dd></div>
        <div><dt class="text-slate-500">Pengguna</dt><dd class="text-lg font-semibold">{{ $stats['users'] }}</dd></div>
    @else
        <div><dt class="text-slate-500">Transaksi saya hari ini</dt><dd class="text-lg font-semibold">{{ $stats['mine_today'] }}</dd></div>
    @endif
</dl>

<div class="overflow-x-auto rounded-xl border border-slate-200 bg-white">
    <div class="flex items-center justify-between px-5 py-3">
        <h2 class="font-semibold text-slate-900">Transaksi terbaru</h2>
        <a href="{{ route('transactions.create') }}" class="rounded-md bg-sky-600 px-3 py-1.5 text-sm font-medium text-white hover:bg-sky-700">Transaksi baru</a>
    </div>
    <table class="w-full text-left text-sm">
        <thead class="border-y border-slate-200 bg-slate-50 text-slate-500">
            <tr><th class="px-5 py-2 font-medium">Kode</th><th class="px-5 py-2 font-medium">Pelanggan</th><th class="px-5 py-2 font-medium">Total</th><th class="px-5 py-2 font-medium">Status</th><th class="px-5 py-2 font-medium">Bayar</th></tr>
        </thead>
        <tbody class="divide-y divide-slate-100">
            @forelse ($latest as $t)
                <tr>
                    <td class="px-5 py-2.5"><a class="font-medium text-sky-700 hover:underline" href="{{ route('transactions.show', $t) }}">{{ $t->transaction_code }}</a></td>
                    <td class="px-5 py-2.5">{{ $t->customer->name }}</td>
                    <td class="px-5 py-2.5">@rupiah($t->total_price)</td>
                    <td class="px-5 py-2.5"><x-badge :value="$t->status" /></td>
                    <td class="px-5 py-2.5"><x-badge :value="$t->payment_status" /></td>
                </tr>
            @empty
                <tr><td colspan="5" class="px-5 py-6 text-center text-slate-500">Belum ada transaksi. Mulai dengan membuat transaksi baru.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>
@endsection
