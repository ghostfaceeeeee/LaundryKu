@extends('layouts.app')
@section('title', 'Pengguna')

@section('content')
<div class="mb-4 flex flex-wrap items-center justify-between gap-3">
    <h1 class="text-2xl font-semibold text-slate-900">Pengguna</h1>
    <a href="{{ route('users.create') }}" class="rounded-md bg-sky-600 px-4 py-2 text-sm font-medium text-white hover:bg-sky-700">Tambah pengguna</a>
</div>

<form method="GET" class="mb-4 flex flex-wrap gap-2">
    <input name="q" value="{{ request('q') }}" placeholder="Cari nama atau email" class="w-full max-w-xs rounded-md border border-slate-300 bg-white px-3 py-2 text-sm">
    <select name="role" class="rounded-md border border-slate-300 bg-white px-3 py-2 text-sm">
        <option value="">Semua role</option>
        <option value="admin" @selected(request('role') === 'admin')>Admin</option>
        <option value="kasir" @selected(request('role') === 'kasir')>Kasir</option>
    </select>
    <button class="rounded-md border border-slate-300 bg-white px-4 py-2 text-sm hover:bg-slate-50">Terapkan</button>
</form>

<div class="overflow-x-auto rounded-xl border border-slate-200 bg-white">
    <table class="w-full text-left text-sm">
        <thead class="border-b border-slate-200 bg-slate-50 text-slate-500">
            <tr><th class="px-5 py-2 font-medium">Nama</th><th class="px-5 py-2 font-medium">Email</th><th class="px-5 py-2 font-medium">Role</th><th class="px-5 py-2"></th></tr>
        </thead>
        <tbody class="divide-y divide-slate-100">
            @forelse ($users as $u)
                <tr>
                    <td class="px-5 py-2.5 font-medium">{{ $u->name }}</td>
                    <td class="px-5 py-2.5">{{ $u->email }}</td>
                    <td class="px-5 py-2.5"><x-badge :value="$u->role" /></td>
                    <td class="flex justify-end gap-3 px-5 py-2.5">
                        <a href="{{ route('users.edit', $u) }}" class="text-sky-700 hover:underline">Edit</a>
                        @if ($u->id !== auth()->id())
                            <form method="POST" action="{{ route('users.destroy', $u) }}" onsubmit="return confirm('Hapus pengguna ini?')">
                                @csrf @method('DELETE')
                                <button class="text-red-600 hover:underline">Hapus</button>
                            </form>
                        @endif
                    </td>
                </tr>
            @empty
                <tr><td colspan="4" class="px-5 py-6 text-center text-slate-500">Tidak ada pengguna yang cocok.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>
<div class="mt-4">{{ $users->links() }}</div>
@endsection
