<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use App\Models\Package;
use App\Models\Transaction;
use App\Models\User;

class DashboardController extends Controller
{
    public function __invoke()
    {
        $user = auth()->user();

        $byStatus = Transaction::selectRaw('status, count(*) as total')
            ->groupBy('status')->pluck('total', 'status');

        $stats = [
            'customers' => Customer::count(),
            'packages' => Package::where('is_active', true)->count(),
            'transactions' => Transaction::count(),
            'unpaid' => Transaction::where('payment_status', 'belum_bayar')->count(),
            'today' => Transaction::whereDate('created_at', today())->count(),
        ];

        if ($user->isAdmin()) {
            $stats['revenue'] = Transaction::where('payment_status', 'lunas')->sum('total_price');
            $stats['users'] = User::count();
        } else {
            $stats['mine_today'] = Transaction::where('user_id', $user->id)
                ->whereDate('created_at', today())->count();
        }

        $latest = Transaction::with(['customer', 'package'])->latest()->take(5)->get();

        return view('dashboard', compact('stats', 'byStatus', 'latest'));
    }
}
