@extends('layouts.app')
@section('title', $user->exists ? 'Edit pengguna' : 'Tambah pengguna')

@section('content')
<h1 class="mb-4 text-2xl font-semibold text-slate-900">{{ $user->exists ? 'Edit pengguna' : 'Tambah pengguna' }}</h1>

<form method="POST" action="{{ $user->exists ? route('users.update', $user) : route('users.store') }}"
      class="max-w-xl space-y-4 rounded-xl border border-slate-200 bg-white p-6">
    @csrf
    @if ($user->exists) @method('PUT') @endif

    <x-input name="name" label="Nama" :value="$user->name" required />
    <x-input name="email" label="Email" type="email" :value="$user->email" required />
    <x-select name="role" label="Role">
        @foreach (['kasir' => 'Kasir', 'admin' => 'Admin'] as $val => $label)
            <option value="{{ $val }}" @selected(old('role', $user->role ?? 'kasir') === $val)>{{ $label }}</option>
        @endforeach
    </x-select>
    <x-input name="password" :label="$user->exists ? 'Password baru (kosongkan jika tidak diganti)' : 'Password'" type="password" :required="! $user->exists" />
    <x-input name="password_confirmation" label="Ulangi password" type="password" />

    <div class="flex gap-2">
        <button class="rounded-md bg-sky-600 px-4 py-2 text-sm font-medium text-white hover:bg-sky-700">Simpan</button>
        <a href="{{ route('users.index') }}" class="rounded-md border border-slate-300 px-4 py-2 text-sm hover:bg-slate-50">Batal</a>
    </div>
</form>
@endsection
