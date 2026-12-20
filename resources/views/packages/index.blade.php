@extends('layouts.app')
@section('title', 'Paket laundry')

@section('content')
<div class="mb-4 flex flex-wrap items-center justify-between gap-3">
    <h1 class="text-2xl font-semibold text-slate-900">Paket laundry</h1>
    @can('admin')
        <a href="{{ route('packages.create') }}" class="rounded-md bg-sky-600 px-4 py-2 text-sm font-medium text-white hover:bg-sky-700">Tambah paket</a>
    @endcan
</div>

<form method="GET" class="mb-4 flex gap-2">
    <input name="q" value="{{ request('q') }}" placeholder="Cari nama paket" class="w-full max-w-xs rounded-md border border-slate-300 bg-white px-3 py-2 text-sm">
    <button class="rounded-md border border-slate-300 bg-white px-4 py-2 text-sm hover:bg-slate-50">Cari</button>
    @if (request('q'))<a href="{{ route('packages.index') }}" class="px-2 py-2 text-sm text-slate-500 hover:underline">Reset</a>@endif
</form>

<div class="overflow-x-auto rounded-xl border border-slate-200 bg-white">
    <table class="w-full text-left text-sm">
        <thead class="border-b border-slate-200 bg-slate-50 text-slate-500">
            <tr><th class="px-5 py-2 font-medium">Paket</th><th class="px-5 py-2 font-medium">Harga per kg</th><th class="px-5 py-2 font-medium">Estimasi</th><th class="px-5 py-2 font-medium">Status</th>@can('admin')<th class="px-5 py-2"></th>@endcan</tr>
        </thead>
        <tbody class="divide-y divide-slate-100">
            @forelse ($packages as $p)
                <tr>
                    <td class="px-5 py-2.5"><div class="font-medium">{{ $p->name }}</div><div class="text-xs text-slate-500">{{ $p->description }}</div></td>
                    <td class="px-5 py-2.5">@rupiah($p->price_per_kg)</td>
                    <td class="px-5 py-2.5">{{ $p->estimated_days }} hari</td>
                    <td class="px-5 py-2.5"><x-badge :value="$p->is_active ? 'aktif' : 'nonaktif'" /></td>
                    @can('admin')
                        <td class="flex justify-end gap-3 px-5 py-2.5">
                            <a href="{{ route('packages.edit', $p) }}" class="text-sky-700 hover:underline">Edit</a>
                            <form method="POST" action="{{ route('packages.destroy', $p) }}" onsubmit="return confirm('Hapus paket ini?')">
                                @csrf @method('DELETE')
                                <button class="text-red-600 hover:underline">Hapus</button>
                            </form>
                        </td>
                    @endcan
                </tr>
            @empty
                <tr><td colspan="5" class="px-5 py-6 text-center text-slate-500">Tidak ada paket yang cocok.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>
<div class="mt-4">{{ $packages->links() }}</div>
@endsection
