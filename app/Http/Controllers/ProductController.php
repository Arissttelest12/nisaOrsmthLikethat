<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreProductRequest;
use App\Http\Requests\StoreProductVariantRequest;
use App\Models\Product;
use App\Models\ProductStockMovement;
use App\Models\ProductVariant;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class ProductController extends Controller
{
    public function index(Request $request): View
    {
        Gate::authorize('viewAny', Product::class);

        $query = Product::with('variants');

        if ($request->filled('q')) {
            $query->where('nama_produk', 'like', '%' . $request->q . '%')
                  ->orWhereHas('variants', function ($q) use ($request) {
                      $q->where('sku', 'like', '%' . $request->q . '%');
                  });
        }

        $products = $query->orderBy('nama_produk')->paginate(10)->withQueryString();

        return view('products.index', compact('products'));
    }

    public function store(StoreProductRequest $request): RedirectResponse
    {
        Gate::authorize('create', Product::class);

        Product::create($request->validated());

        return redirect()->route('products.index')
            ->with('success', 'Produk utama baru berhasil ditambahkan.');
    }

    public function update(StoreProductRequest $request, Product $product): RedirectResponse
    {
        Gate::authorize('update', $product);

        $product->update($request->validated());

        return redirect()->route('products.index')
            ->with('success', "Informasi produk [{$product->nama_produk}] berhasil diperbarui.");
    }

    public function destroy(Product $product): RedirectResponse
    {
        Gate::authorize('delete', $product);

        $product->delete();

        return redirect()->route('products.index')
            ->with('success', "Produk [{$product->nama_produk}] berhasil dihapus.");
    }

    public function storeVariant(StoreProductVariantRequest $request): RedirectResponse
    {
        Gate::authorize('create', ProductVariant::class);

        $variant = ProductVariant::create($request->validated());

        return redirect()->route('products.index')
            ->with('success', "Varian baru [{$variant->sku}] berhasil ditambahkan ke katalog.");
    }

    public function updateVariant(StoreProductVariantRequest $request, ProductVariant $variant): RedirectResponse
    {
        Gate::authorize('update', $variant);

        $variant->update($request->validated());

        return redirect()->route('products.index')
            ->with('success', "Varian [{$variant->sku}] berhasil diperbarui.");
    }

    public function variantHistory(ProductVariant $variant): View
    {
        Gate::authorize('view', $variant);

        $movements = ProductStockMovement::where('product_variant_id', $variant->id)
            ->with(['productionBatch', 'order', 'user'])
            ->orderBy('id', 'desc')
            ->paginate(15);

        return view('products.variant-history', compact('variant', 'movements'));
    }
}
