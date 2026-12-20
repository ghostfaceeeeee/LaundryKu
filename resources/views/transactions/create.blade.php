@extends('layouts.app')
@section('title', 'Transaksi baru')

@section('content')
<h1 class="mb-4 text-2xl font-semibold text-slate-900">Transaksi baru</h1>

<form id="trx-form" method="POST" action="{{ route('transactions.store') }}" enctype="multipart/form-data"
      class="max-w-2xl space-y-4 rounded-xl border border-slate-200 bg-white p-6">
    @csrf

    <x-select name="customer_id" label="Pelanggan" required>
        <option value="">Pilih pelanggan</option>
        @foreach ($customers as $c)
            <option value="{{ $c->id }}" data-address="{{ $c->address }}" @selected(old('customer_id') == $c->id)>{{ $c->name }} — {{ $c->phone }}</option>
        @endforeach
    </x-select>

    <div class="grid gap-4 sm:grid-cols-2">
        <x-select name="package_id" label="Paket" required>
            <option value="">Pilih paket</option>
            @foreach ($packages as $p)
                <option value="{{ $p->id }}" data-price="{{ (int) $p->price_per_kg }}" @selected(old('package_id') == $p->id)>
                    {{ $p->name }} — Rp{{ number_format($p->price_per_kg, 0, ',', '.') }}/kg ({{ $p->estimated_days }} hari)
                </option>
            @endforeach
        </x-select>
        <x-input name="weight" label="Berat (kg, minimal 1)" type="number" min="1" max="999.99" step="any" required />
    </div>

    <div class="rounded-md bg-slate-50 px-4 py-3 text-sm">
        Perkiraan total: <span id="estimate" class="font-semibold text-slate-900">Rp0</span>
        <span class="text-slate-500">(dihitung ulang oleh server saat disimpan)</span>
    </div>

    <x-select name="service_type" label="Layanan" required>
        <option value="ambil_sendiri" @selected(old('service_type') === 'ambil_sendiri')>Ambil sendiri</option>
        <option value="antar_jemput" @selected(old('service_type') === 'antar_jemput')>Antar-jemput</option>
    </x-select>

    <div id="delivery-box" class="space-y-4 rounded-md border border-slate-200 p-4">
        <x-textarea name="pickup_address" label="Alamat penjemputan" />
        <x-textarea name="delivery_address" label="Alamat pengantaran" />
    </div>

    <div class="grid gap-4 sm:grid-cols-2">
        <x-select name="payment_method" label="Metode pembayaran" required>
            <option value="tunai" @selected(old('payment_method') === 'tunai')>Tunai</option>
            <option value="transfer" @selected(old('payment_method') === 'transfer')>Transfer</option>
        </x-select>
        <div>
            <label for="payment_proof" class="mb-1 block text-sm font-medium text-slate-700">Bukti transfer (opsional)</label>
            <input type="file" id="payment_proof" name="payment_proof" accept=".jpg,.jpeg,.png,.pdf" class="w-full text-sm">
            <p class="mt-1 text-xs text-slate-500">JPG, PNG, atau PDF. Maksimal 2 MB.</p>
            @error('payment_proof')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
        </div>
    </div>

    <x-textarea name="notes" label="Catatan (opsional)" />

    <div class="flex gap-2">
        <button class="rounded-md bg-sky-600 px-4 py-2 text-sm font-medium text-white hover:bg-sky-700">Simpan transaksi</button>
        <a href="{{ route('transactions.index') }}" class="rounded-md border border-slate-300 px-4 py-2 text-sm hover:bg-slate-50">Batal</a>
    </div>
</form>

<script>
    const f = document.getElementById('trx-form');

    function refresh() {
        const opt = f.package_id.selectedOptions[0];
        const price = opt ? Number(opt.dataset.price) || 0 : 0;
        const weight = parseFloat(f.weight.value) || 0;
        document.getElementById('estimate').textContent = 'Rp' + Math.round(price * weight).toLocaleString('id-ID');
        document.getElementById('delivery-box').classList.toggle('hidden', f.service_type.value !== 'antar_jemput');
    }

    f.customer_id.addEventListener('change', () => {
        const address = f.customer_id.selectedOptions[0]?.dataset.address || '';
        if (!f.pickup_address.value) f.pickup_address.value = address;
        if (!f.delivery_address.value) f.delivery_address.value = address;
    });

    f.addEventListener('input', refresh);
    refresh();
</script>
@endsection
