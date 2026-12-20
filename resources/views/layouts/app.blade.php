<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'LaundryKu') — LaundryKu</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-slate-100 text-slate-800 antialiased">
<div class="flex min-h-screen flex-col md:flex-row">

    <aside class="bg-slate-900 text-slate-300 md:sticky md:top-0 md:flex md:h-screen md:w-60 md:shrink-0 md:flex-col">
        <div class="px-5 py-5 text-xl font-bold tracking-tight text-white">Laundry<span class="text-sky-400">Ku</span></div>

        @php
            $menu = [
                ['dashboard', 'Dashboard', 'dashboard'],
                ['transactions.index', 'Transaksi', 'transactions.*'],
                ['customers.index', 'Pelanggan', 'customers.*'],
                ['packages.index', 'Paket laundry', 'packages.*'],
            ];
            if (auth()->user()->isAdmin()) {
                $menu[] = ['users.index', 'Pengguna', 'users.*'];
            }
        @endphp

        <nav class="flex gap-1 overflow-x-auto px-3 pb-3 md:flex-col md:pb-0">
            @foreach ($menu as [$route, $label, $pattern])
                <a href="{{ route($route) }}"
                   class="whitespace-nowrap rounded-md px-3 py-2 text-sm font-medium {{ request()->routeIs($pattern) ? 'bg-sky-500/15 text-sky-300' : 'hover:bg-slate-800 hover:text-white' }}">
                    {{ $label }}
                </a>
            @endforeach
        </nav>

        <div class="flex items-center justify-between gap-3 border-t border-slate-800 px-5 py-3 text-sm md:mt-auto md:block">
            <div class="md:mb-2">
                <div class="font-medium text-white">{{ auth()->user()->name }}</div>
                <div class="text-xs text-slate-400">{{ auth()->user()->role }}</div>
            </div>
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button class="rounded-md border border-slate-700 px-3 py-1.5 text-xs hover:bg-slate-800 hover:text-white">Keluar</button>
            </form>
        </div>
    </aside>

    <main class="min-w-0 flex-1 p-4 md:p-8">
        @if (session('success'))
            <div class="mb-4 rounded-md border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">{{ session('success') }}</div>
        @endif
        @if (session('error'))
            <div class="mb-4 rounded-md border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">{{ session('error') }}</div>
        @endif

        @yield('content')
    </main>
</div>
</body>
</html>
