@extends('layouts.app')
@section('title', $package->exists ? 'Edit paket' : 'Tambah paket')

@section('content')
<h1 class="mb-4 text-2xl font-semibold text-slate-900">{{ $package->exists ? 'Edit paket' : 'Tambah paket' }}</h1>

<form method="POST" action="{{ $package->exists ? route('packages.update', $package) : route('packages.store') }}"
      class="max-w-xl space-y-4 rounded-xl border border-slate-200 bg-white p-6">
    @csrf
    @if ($package->exists) @method('PUT') @endif

    <x-input name="name" label="Nama paket" :value="$package->name" required />
    <x-textarea name="description" label="Deskripsi (opsional)" :value="$package->description" />
    <x-input name="price_per_kg" label="Harga per kg (Rp)" type="number" min="1" step="100" :value="$package->price_per_kg ? (int) $package->price_per_kg : null" required />
    <x-input name="estimated_days" label="Estimasi pengerjaan (hari)" type="number" min="1" max="30" :value="$package->estimated_days" required />

    <label class="flex items-center gap-2 text-sm">
        <input type="hidden" name="is_active" value="0">
        <input type="checkbox" name="is_active" value="1" @checked(old('is_active', $package->is_active ?? true))>
        Paket aktif (bisa dipilih pada transaksi baru)
    </label>

    <div class="flex gap-2">
        <button class="rounded-md bg-sky-600 px-4 py-2 text-sm font-medium text-white hover:bg-sky-700">Simpan</button>
        <a href="{{ route('packages.index') }}" class="rounded-md border border-slate-300 px-4 py-2 text-sm hover:bg-slate-50">Batal</a>
    </div>
</form>
@endsection
