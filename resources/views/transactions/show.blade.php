@extends('layouts.app')
@section('title', $transaction->transaction_code)

@section('content')
@php
    $flow = \App\Models\Transaction::STATUS_FLOW;
    $idx = array_search($transaction->status, $flow, true);
    $next = $transaction->nextStatus();
    $delivery = $transaction->deliveryOrder;
@endphp

<a href="{{ route('transactions.index') }}" class="text-sm text-slate-500 hover:underline">&larr; Semua transaksi</a>
<div class="mb-5 mt-1 flex flex-wrap items-center gap-3">
    <h1 class="text-2xl font-semibold text-slate-900">{{ $transaction->transaction_code }}</h1>
    <x-badge :value="$transaction->status" />
    <x-badge :value="$transaction->payment_status" />
</div>

<div class="grid gap-5 lg:grid-cols-3">
    <div class="space-y-5 lg:col-span-2">

        <section class="rounded-xl border border-slate-200 bg-white p-5">
            <h2 class="mb-3 font-semibold text-slate-900">Rincian</h2>
            <dl class="grid grid-cols-1 gap-x-6 gap-y-3 text-sm sm:grid-cols-2">
                <div><dt class="text-slate-500">Pelanggan</dt><dd class="font-medium">{{ $transaction->customer->name }} · {{ $transaction->customer->phone }}</dd></div>
                <div><dt class="text-slate-500">Paket</dt><dd class="font-medium">{{ $transaction->package->name }}</dd></div>
                <div><dt class="text-slate-500">Berat</dt><dd class="font-medium">{{ (float) $transaction->weight }} kg</dd></div>
                <div><dt class="text-slate-500">Harga per kg (saat transaksi)</dt><dd class="font-medium">@rupiah($transaction->price_per_kg)</dd></div>
                <div><dt class="text-slate-500">Total</dt><dd class="text-lg font-semibold text-slate-900">@rupiah($transaction->total_price)</dd></div>
                <div><dt class="text-slate-500">Layanan</dt><dd class="font-medium">{{ $transaction->service_type === 'antar_jemput' ? 'Antar-jemput' : 'Ambil sendiri' }}</dd></div>
                <div><dt class="text-slate-500">Dicatat oleh</dt><dd class="font-medium">{{ $transaction->user->name }}</dd></div>
                <div><dt class="text-slate-500">Waktu</dt><dd class="font-medium">{{ $transaction->created_at->format('d/m/Y H:i') }}</dd></div>
                @if ($transaction->notes)
                    <div class="sm:col-span-2"><dt class="text-slate-500">Catatan</dt><dd>{{ $transaction->notes }}</dd></div>
                @endif
            </dl>
        </section>

        @if ($delivery)
            <section class="rounded-xl border border-slate-200 bg-white p-5">
                <h2 class="mb-3 font-semibold text-slate-900">Antar-jemput</h2>
                <div class="grid gap-4 text-sm sm:grid-cols-2">
                    <div>
                        <div class="text-slate-500">Penjemputan</div>
                        <div class="mb-2">{{ $delivery->pickup_address }}</div>
                        <x-badge :value="$delivery->pickup_status" />
                        @if ($delivery->pickup_status !== 'dijemput')
                            <form method="POST" action="{{ route('transactions.delivery', $transaction) }}" class="mt-2">
                                @csrf @method('PATCH')
                                <input type="hidden" name="field" value="pickup_status">
                                <button class="rounded-md border border-slate-300 px-3 py-1.5 text-xs hover:bg-slate-50">Tandai sudah dijemput</button>
                            </form>
                        @endif
                    </div>
                    <div>
                        <div class="text-slate-500">Pengantaran</div>
                        <div class="mb-2">{{ $delivery->delivery_address }}</div>
                        <x-badge :value="$delivery->delivery_status" />
                        @if ($delivery->delivery_status !== 'diantar')
                            <form method="POST" action="{{ route('transactions.delivery', $transaction) }}" class="mt-2">
                                @csrf @method('PATCH')
                                <input type="hidden" name="field" value="delivery_status">
                                <button class="rounded-md border border-slate-300 px-3 py-1.5 text-xs hover:bg-slate-50">Tandai sudah diantar</button>
                            </form>
                        @endif
                    </div>
                </div>
            </section>
        @endif
    </div>

    <div class="space-y-5">

        <section class="rounded-xl border border-slate-200 bg-white p-5">
            <h2 class="mb-3 font-semibold text-slate-900">Status pengerjaan</h2>
            <ol class="mb-4 grid grid-cols-4 gap-1.5">
                @foreach ($flow as $i => $s)
                    <li>
                        <div class="h-1.5 rounded-full {{ $i <= $idx ? 'bg-sky-500' : 'bg-slate-200' }}"></div>
                        <div class="mt-1 text-xs {{ $i <= $idx ? 'font-medium text-slate-900' : 'text-slate-400' }}">{{ ucfirst($s) }}</div>
                    </li>
                @endforeach
            </ol>

            @if ($next)
                @if ($next === 'diambil' && $transaction->payment_status !== 'lunas')
                    <p class="mb-2 text-xs text-amber-700">Laundry baru bisa diambil setelah pembayaran lunas.</p>
                    <button disabled class="w-full cursor-not-allowed rounded-md bg-slate-200 px-4 py-2 text-sm text-slate-500">Ubah ke {{ ucfirst($next) }}</button>
                @else
                    <form method="POST" action="{{ route('transactions.status', $transaction) }}">
                        @csrf @method('PATCH')
                        <button class="w-full rounded-md bg-sky-600 px-4 py-2 text-sm font-medium text-white hover:bg-sky-700">Ubah ke {{ ucfirst($next) }}</button>
                    </form>
                @endif
            @else
                <p class="text-sm text-slate-500">Transaksi selesai. Tidak ada tahap berikutnya.</p>
            @endif
        </section>

        <section class="rounded-xl border border-slate-200 bg-white p-5">
            <h2 class="mb-3 font-semibold text-slate-900">Pembayaran</h2>
            <div class="mb-3 text-sm">
                <span class="text-slate-500">Metode:</span> <span class="font-medium">{{ ucfirst($transaction->payment_method) }}</span>
                @if ($transaction->payment_proof)
                    · <a href="{{ route('transactions.proof', $transaction) }}" target="_blank" class="text-sky-700 hover:underline">Lihat bukti</a>
                @endif
            </div>

            @if ($transaction->payment_status === 'lunas')
                <x-badge value="lunas" />
            @else
                <form method="POST" action="{{ route('transactions.payment', $transaction) }}" enctype="multipart/form-data" class="space-y-3">
                    @csrf @method('PATCH')
                    @if ($transaction->payment_method === 'transfer')
                        <div>
                            <label class="mb-1 block text-sm text-slate-700">{{ $transaction->payment_proof ? 'Ganti bukti transfer' : 'Bukti transfer (wajib)' }}</label>
                            <input type="file" name="payment_proof" accept=".jpg,.jpeg,.png,.pdf" class="w-full text-sm">
                            <p class="mt-1 text-xs text-slate-500">JPG, PNG, atau PDF. Maksimal 2 MB.</p>
                            @error('payment_proof')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
                        </div>
                    @endif
                    <button class="w-full rounded-md bg-emerald-600 px-4 py-2 text-sm font-medium text-white hover:bg-emerald-700">Tandai lunas</button>
                </form>
            @endif
        </section>

        @can('admin')
            <form method="POST" action="{{ route('transactions.destroy', $transaction) }}"
                  onsubmit="return confirm('Hapus transaksi ini? Data antar-jemput dan bukti bayar ikut terhapus.')">
                @csrf @method('DELETE')
                <button class="text-sm text-red-600 hover:underline">Hapus transaksi</button>
            </form>
        @endcan
    </div>
</div>
@endsection
