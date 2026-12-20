<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use App\Models\Package;
use App\Models\Transaction;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class TransactionController extends Controller
{
    public function index(Request $request)
    {
        $transactions = Transaction::with(['customer', 'package'])
            ->when($request->filled('q'), fn ($q) => $q->where(function ($w) use ($request) {
                $w->where('transaction_code', 'like', "%{$request->q}%")
                  ->orWhereHas('customer', fn ($c) => $c->where('name', 'like', "%{$request->q}%"));
            }))
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->status))
            ->when($request->filled('payment_status'), fn ($q) => $q->where('payment_status', $request->payment_status))
            ->when($request->filled('date'), fn ($q) => $q->whereDate('created_at', $request->date))
            ->latest()->paginate(10)->withQueryString();

        return view('transactions.index', compact('transactions'));
    }

    public function create()
    {
        return view('transactions.create', [
            'customers' => Customer::orderBy('name')->get(),
            'packages' => Package::where('is_active', true)->orderBy('name')->get(),
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'customer_id' => ['required', 'exists:customers,id'],
            'package_id' => ['required', Rule::exists('packages', 'id')->where('is_active', true)],
            'weight' => ['required', 'numeric', 'min:1', 'max:999.99'],
            'service_type' => ['required', 'in:ambil_sendiri,antar_jemput'],
            'pickup_address' => ['required_if:service_type,antar_jemput', 'nullable', 'string', 'max:500'],
            'delivery_address' => ['required_if:service_type,antar_jemput', 'nullable', 'string', 'max:500'],
            'payment_method' => ['required', 'in:tunai,transfer'],
            'payment_proof' => ['nullable', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:2048'],
            'notes' => ['nullable', 'string', 'max:500'],
        ], [
            'package_id.exists' => 'Paket tidak tersedia atau sudah nonaktif.',
            'weight.min' => 'Berat minimal 1 kg.',
            'pickup_address.required_if' => 'Alamat penjemputan wajib diisi untuk layanan antar-jemput.',
            'delivery_address.required_if' => 'Alamat pengantaran wajib diisi untuk layanan antar-jemput.',
            'payment_proof.mimes' => 'Bukti pembayaran harus berformat JPG, PNG, atau PDF.',
            'payment_proof.max' => 'Ukuran bukti pembayaran maksimal 2 MB.',
        ]);

        // Harga dihitung di server, bukan dari input form.
        $package = Package::findOrFail($data['package_id']);
        $total = round($data['weight'] * $package->price_per_kg, 2);

        $path = $request->file('payment_proof')?->store('bukti-bayar', 'local');

        try {
            $transaction = DB::transaction(function () use ($data, $package, $total, $path) {
                $transaction = Transaction::create([
                    'transaction_code' => $this->newCode(),
                    'user_id' => auth()->id(),
                    'customer_id' => $data['customer_id'],
                    'package_id' => $package->id,
                    'weight' => $data['weight'],
                    'price_per_kg' => $package->price_per_kg,   // snapshot harga
                    'total_price' => $total,
                    'service_type' => $data['service_type'],
                    'payment_method' => $data['payment_method'],
                    'payment_proof' => $path,
                    'notes' => $data['notes'] ?? null,
                ]);

                if ($data['service_type'] === 'antar_jemput') {
                    $transaction->deliveryOrder()->create([
                        'pickup_address' => $data['pickup_address'],
                        'delivery_address' => $data['delivery_address'],
                    ]);
                }

                return $transaction;
            });
        } catch (\Throwable $e) {
            if ($path) {
                Storage::disk('local')->delete($path);
            }
            throw $e;
        }

        return redirect()->route('transactions.show', $transaction)->with('success', 'Transaksi tersimpan.');
    }

    public function show(Transaction $transaction)
    {
        $transaction->load(['user', 'customer', 'package', 'deliveryOrder']);

        return view('transactions.show', compact('transaction'));
    }

    public function advanceStatus(Transaction $transaction)
    {
        $next = $transaction->nextStatus();

        if (! $next) {
            return back()->with('error', 'Transaksi sudah pada tahap akhir.');
        }

        if ($next === 'diambil' && $transaction->payment_status !== 'lunas') {
            return back()->with('error', 'Laundry belum bisa diambil sebelum pembayaran lunas.');
        }

        $transaction->update(['status' => $next]);

        return back()->with('success', "Status diubah menjadi {$next}.");
    }

    public function pay(Request $request, Transaction $transaction)
    {
        if ($transaction->payment_status === 'lunas') {
            return back()->with('error', 'Transaksi ini sudah lunas.');
        }

        $request->validate([
            'payment_proof' => ['nullable', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:2048'],
        ], [
            'payment_proof.mimes' => 'Bukti pembayaran harus berformat JPG, PNG, atau PDF.',
            'payment_proof.max' => 'Ukuran bukti pembayaran maksimal 2 MB.',
        ]);

        $file = $request->file('payment_proof');

        if ($transaction->payment_method === 'transfer' && ! $file && ! $transaction->payment_proof) {
            return back()->with('error', 'Pembayaran transfer wajib disertai bukti.');
        }

        $path = $transaction->payment_proof;

        if ($file) {
            if ($path) {
                Storage::disk('local')->delete($path);
            }
            $path = $file->store('bukti-bayar', 'local');
        }

        $transaction->update(['payment_proof' => $path, 'payment_status' => 'lunas']);

        return back()->with('success', 'Pembayaran ditandai lunas.');
    }

    public function updateDelivery(Request $request, Transaction $transaction)
    {
        $delivery = $transaction->deliveryOrder;
        abort_unless($delivery, 404);

        $field = $request->validate(['field' => 'required|in:pickup_status,delivery_status'])['field'];

        if ($field === 'pickup_status') {
            $delivery->update(['pickup_status' => 'dijemput']);
        } else {
            if ($delivery->pickup_status !== 'dijemput') {
                return back()->with('error', 'Laundry harus dijemput terlebih dahulu.');
            }
            $delivery->update(['delivery_status' => 'diantar']);
        }

        return back()->with('success', 'Status antar-jemput diperbarui.');
    }

    // Bukti bayar disimpan privat; hanya user login yang bisa membuka lewat route ini.
    public function proof(Transaction $transaction)
    {
        abort_unless($transaction->payment_proof && Storage::disk('local')->exists($transaction->payment_proof), 404);

        return Storage::disk('local')->response($transaction->payment_proof);
    }

    public function destroy(Transaction $transaction)
    {
        if ($transaction->payment_proof) {
            Storage::disk('local')->delete($transaction->payment_proof);
        }

        $transaction->delete();   // delivery_orders ikut terhapus (cascade)

        return redirect()->route('transactions.index')->with('success', 'Transaksi dihapus.');
    }

    private function newCode(): string
    {
        do {
            $code = 'TRX-' . now()->format('Ymd') . '-' . Str::upper(Str::random(5));
        } while (Transaction::where('transaction_code', $code)->exists());

        return $code;
    }
}
