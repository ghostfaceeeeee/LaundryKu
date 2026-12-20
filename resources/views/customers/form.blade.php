@extends('layouts.app')
@section('title', $customer->exists ? 'Edit pelanggan' : 'Tambah pelanggan')

@section('content')
<h1 class="mb-4 text-2xl font-semibold text-slate-900">{{ $customer->exists ? 'Edit pelanggan' : 'Tambah pelanggan' }}</h1>

<form method="POST" action="{{ $customer->exists ? route('customers.update', $customer) : route('customers.store') }}"
      class="max-w-xl space-y-4 rounded-xl border border-slate-200 bg-white p-6">
    @csrf
    @if ($customer->exists) @method('PUT') @endif

    <x-input name="name" label="Nama" :value="$customer->name" required />
    <x-input name="phone" label="Nomor telepon" :value="$customer->phone" required />
    <x-textarea name="address" label="Alamat" :value="$customer->address" required />

    <div class="flex gap-2">
        <button class="rounded-md bg-sky-600 px-4 py-2 text-sm font-medium text-white hover:bg-sky-700">Simpan</button>
        <a href="{{ route('customers.index') }}" class="rounded-md border border-slate-300 px-4 py-2 text-sm hover:bg-slate-50">Batal</a>
    </div>
</form>
@endsection
