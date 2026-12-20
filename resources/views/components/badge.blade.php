@props(['value'])
@php
    $map = [
        'menunggu' => 'bg-amber-100 text-amber-800',
        'diproses' => 'bg-sky-100 text-sky-800',
        'selesai' => 'bg-emerald-100 text-emerald-800',
        'diambil' => 'bg-slate-200 text-slate-700',
        'belum_bayar' => 'bg-red-100 text-red-700',
        'lunas' => 'bg-emerald-100 text-emerald-800',
        'dijemput' => 'bg-emerald-100 text-emerald-800',
        'diantar' => 'bg-emerald-100 text-emerald-800',
        'admin' => 'bg-violet-100 text-violet-800',
        'kasir' => 'bg-sky-100 text-sky-800',
        'aktif' => 'bg-emerald-100 text-emerald-800',
        'nonaktif' => 'bg-slate-200 text-slate-600',
    ];
@endphp
<span class="inline-block whitespace-nowrap rounded-full px-2.5 py-0.5 text-xs font-medium {{ $map[$value] ?? 'bg-slate-100 text-slate-700' }}">{{ ucfirst(str_replace('_', ' ', $value)) }}</span>
