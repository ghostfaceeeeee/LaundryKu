<?php

namespace App\Http\Controllers;

use App\Models\Package;
use Illuminate\Http\Request;

class PackageController extends Controller
{
    private function rules(): array
    {
        return [
            'name' => 'required|string|max:100',
            'description' => 'nullable|string|max:500',
            'price_per_kg' => 'required|numeric|min:1|max:9999999999',
            'estimated_days' => 'required|integer|between:1,30',
        ];
    }

    public function index(Request $request)
    {
        $packages = Package::query()
            ->when($request->filled('q'), fn ($q) => $q->where('name', 'like', "%{$request->q}%"))
            ->orderByDesc('is_active')->orderBy('name')
            ->paginate(10)->withQueryString();

        return view('packages.index', compact('packages'));
    }

    public function create()
    {
        return view('packages.form', ['package' => new Package]);
    }

    public function store(Request $request)
    {
        $data = $request->validate($this->rules());
        $data['is_active'] = $request->boolean('is_active');
        Package::create($data);

        return redirect()->route('packages.index')->with('success', 'Paket ditambahkan.');
    }

    public function edit(Package $package)
    {
        return view('packages.form', compact('package'));
    }

    public function update(Request $request, Package $package)
    {
        $data = $request->validate($this->rules());
        $data['is_active'] = $request->boolean('is_active');
        $package->update($data);

        return redirect()->route('packages.index')->with('success', 'Paket diperbarui.');
    }

    public function destroy(Package $package)
    {
        if ($package->transactions()->exists()) {
            return back()->with('error', 'Paket sudah dipakai transaksi. Nonaktifkan saja paket ini.');
        }

        $package->delete();

        return back()->with('success', 'Paket dihapus.');
    }
}
