<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreCustomerRequest;
use App\Models\Customer;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class CustomerController extends Controller
{
    public function index(Request $request): View
    {
        Gate::authorize('viewAny', Customer::class);

        $query = Customer::query();

        if ($request->filled('q')) {
            $query->where('nama_pelanggan', 'like', '%' . $request->q . '%')
                  ->orWhere('kontak', 'like', '%' . $request->q . '%');
        }

        if ($request->filled('tipe')) {
            $query->where('tipe_pelanggan', $request->tipe);
        }

        $customers = $query->orderBy('nama_pelanggan')->paginate(10)->withQueryString();

        return view('customers.index', compact('customers'));
    }

    public function store(StoreCustomerRequest $request): RedirectResponse
    {
        Gate::authorize('create', Customer::class);

        Customer::create($request->validated());

        return redirect()->route('customers.index')
            ->with('success', 'Data pelanggan baru berhasil ditambahkan.');
    }

    public function update(StoreCustomerRequest $request, Customer $customer): RedirectResponse
    {
        Gate::authorize('update', $customer);

        $customer->update($request->validated());

        return redirect()->route('customers.index')
            ->with('success', "Data pelanggan [{$customer->nama_pelanggan}] berhasil diperbarui.");
    }

    public function destroy(Customer $customer): RedirectResponse
    {
        Gate::authorize('delete', $customer);

        $customer->delete();

        return redirect()->route('customers.index')
            ->with('success', "Data pelanggan [{$customer->nama_pelanggan}] berhasil dihapus.");
    }
}
