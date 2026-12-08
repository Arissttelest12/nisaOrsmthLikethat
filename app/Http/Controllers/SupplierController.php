<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreSupplierRequest;
use App\Models\Supplier;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class SupplierController extends Controller
{
    public function index(Request $request): View
    {
        Gate::authorize('viewAny', Supplier::class);

        $query = Supplier::query();

        if ($request->filled('q')) {
            $query->where('nama_pemasok', 'like', '%' . $request->q . '%')
                  ->orWhere('kontak', 'like', '%' . $request->q . '%');
        }

        $suppliers = $query->orderBy('nama_pemasok')->paginate(10)->withQueryString();

        return view('suppliers.index', compact('suppliers'));
    }

    public function store(StoreSupplierRequest $request): RedirectResponse
    {
        Gate::authorize('create', Supplier::class);

        Supplier::create($request->validated());

        return redirect()->route('suppliers.index')
            ->with('success', 'Data pemasok baru berhasil disimpan.');
    }

    public function update(StoreSupplierRequest $request, Supplier $supplier): RedirectResponse
    {
        Gate::authorize('update', $supplier);

        $supplier->update($request->validated());

        return redirect()->route('suppliers.index')
            ->with('success', "Data pemasok [{$supplier->nama_pemasok}] berhasil diperbarui.");
    }

    public function destroy(Supplier $supplier): RedirectResponse
    {
        Gate::authorize('delete', $supplier);

        if ($supplier->rawMaterialMovements()->exists()) {
            return redirect()->route('suppliers.index')
                ->with('error', "Pemasok [{$supplier->nama_pemasok}] tidak dapat dihapus karena sudah tercatat pada mutasi bahan baku.");
        }

        $supplier->delete();

        return redirect()->route('suppliers.index')
            ->with('success', "Data pemasok [{$supplier->nama_pemasok}] berhasil dihapus.");
    }
}
