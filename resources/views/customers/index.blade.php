@extends('layouts.app')
@section('title', 'Pelanggan')

@section('content')
<div class="mb-4 flex flex-wrap items-center justify-between gap-3">
    <h1 class="text-2xl font-semibold text-slate-900">Pelanggan</h1>
    <a href="{{ route('customers.create') }}" class="rounded-md bg-sky-600 px-4 py-2 text-sm font-medium text-white hover:bg-sky-700">Tambah pelanggan</a>
</div>

<form method="GET" class="mb-4 flex gap-2">
    <input name="q" value="{{ request('q') }}" placeholder="Cari nama atau telepon" class="w-full max-w-xs rounded-md border border-slate-300 bg-white px-3 py-2 text-sm">
    <button class="rounded-md border border-slate-300 bg-white px-4 py-2 text-sm hover:bg-slate-50">Cari</button>
    @if (request('q'))<a href="{{ route('customers.index') }}" class="px-2 py-2 text-sm text-slate-500 hover:underline">Reset</a>@endif
</form>

<div class="overflow-x-auto rounded-xl border border-slate-200 bg-white">
    <table class="w-full text-left text-sm">
        <thead class="border-b border-slate-200 bg-slate-50 text-slate-500">
            <tr><th class="px-5 py-2 font-medium">Nama</th><th class="px-5 py-2 font-medium">Telepon</th><th class="px-5 py-2 font-medium">Alamat</th><th class="px-5 py-2"></th></tr>
        </thead>
        <tbody class="divide-y divide-slate-100">
            @forelse ($customers as $c)
                <tr>
                    <td class="px-5 py-2.5 font-medium">{{ $c->name }}</td>
                    <td class="px-5 py-2.5">{{ $c->phone }}</td>
                    <td class="px-5 py-2.5 text-slate-600">{{ $c->address }}</td>
                    <td class="flex justify-end gap-3 px-5 py-2.5">
                        <a href="{{ route('customers.edit', $c) }}" class="text-sky-700 hover:underline">Edit</a>
                        <form method="POST" action="{{ route('customers.destroy', $c) }}" onsubmit="return confirm('Hapus pelanggan ini?')">
                            @csrf @method('DELETE')
                            <button class="text-red-600 hover:underline">Hapus</button>
                        </form>
                    </td>
                </tr>
            @empty
                <tr><td colspan="4" class="px-5 py-6 text-center text-slate-500">Tidak ada pelanggan yang cocok.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>
<div class="mt-4">{{ $customers->links() }}</div>
@endsection
