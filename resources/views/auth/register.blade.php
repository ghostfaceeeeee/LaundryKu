<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Daftar — LaundryKu</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="flex min-h-screen items-center justify-center bg-slate-900 p-4">
    <div class="w-full max-w-sm">
        <div class="mb-6 text-center text-3xl font-bold tracking-tight text-white">Laundry<span class="text-sky-400">Ku</span></div>

        <form method="POST" action="{{ route('register') }}" class="space-y-4 rounded-xl bg-white p-6 shadow-xl">
            @csrf
            <h1 class="text-lg font-semibold text-slate-900">Buat akun baru</h1>

            <x-input name="name" label="Nama" required autofocus />
            <x-input name="email" label="Email" type="email" required />
            <x-input name="password" label="Password" type="password" required />
            <x-input name="password_confirmation" label="Konfirmasi Password" type="password" required />

            <button class="w-full rounded-md bg-sky-600 px-4 py-2 text-sm font-medium text-white hover:bg-sky-700">Daftar</button>

            <p class="text-center text-sm text-slate-600">
                Sudah punya akun?
                <a href="{{ route('login') }}" class="font-medium text-sky-600 hover:underline">Masuk</a>
            </p>
        </form>
    </div>
</body>
</html>
