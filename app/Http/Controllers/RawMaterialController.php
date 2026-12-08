<?php

namespace App\Http\Controllers;

use App\Exceptions\InsufficientStockException;
use App\Http\Requests\StoreRawMaterialMovementRequest;
use App\Http\Requests\StoreRawMaterialRequest;
use App\Models\RawMaterial;
use App\Models\RawMaterialMovement;
use App\Models\Supplier;
use App\Services\RawMaterialService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class RawMaterialController extends Controller
{
    public function __construct(
        protected RawMaterialService $rawMaterialService
    ) {}

    public function index(Request $request): View
    {
        Gate::authorize('viewAny', RawMaterial::class);

        $query = RawMaterial::query();

        if ($request->filled('q')) {
            $query->where('nama_bahan', 'like', '%' . $request->q . '%');
        }

        $rawMaterials = $query->orderBy('nama_bahan')->paginate(10)->withQueryString();
        $suppliers = Supplier::where('status', 'aktif')->orderBy('nama_pemasok')->get();

        return view('raw-materials.index', compact('rawMaterials', 'suppliers'));
    }

    public function store(StoreRawMaterialRequest $request): RedirectResponse
    {
        Gate::authorize('create', RawMaterial::class);

        try {
            $this->rawMaterialService->createRawMaterial($request->validated(), $request->user());

            return redirect()->route('raw-materials.index')
                ->with('success', 'Bahan baku baru berhasil ditambahkan.');
        } catch (\Throwable $e) {
            report($e);

            return back()->withInput()->with('error', 'Terjadi kendala saat menyimpan bahan baku baru.');
        }
    }

    public function update(StoreRawMaterialRequest $request, RawMaterial $rawMaterial): RedirectResponse
    {
        Gate::authorize('update', $rawMaterial);

        $this->rawMaterialService->updateRawMaterial($rawMaterial, $request->validated());

        return redirect()->route('raw-materials.index')
            ->with('success', "Data bahan baku [{$rawMaterial->nama_bahan}] berhasil diperbarui.");
    }

    public function destroy(RawMaterial $rawMaterial): RedirectResponse
    {
        Gate::authorize('delete', $rawMaterial);

        if ($rawMaterial->movements()->exists() || $rawMaterial->batchMaterials()->exists()) {
            return redirect()->route('raw-materials.index')
                ->with('error', "Bahan baku [{$rawMaterial->nama_bahan}] tidak dapat dihapus karena sudah digunakan dalam mutasi stok atau batch produksi.");
        }

        $rawMaterial->delete();

        return redirect()->route('raw-materials.index')
            ->with('success', "Bahan baku [{$rawMaterial->nama_bahan}] berhasil dihapus.");
    }

    public function recordMovement(StoreRawMaterialMovementRequest $request): RedirectResponse
    {
        Gate::authorize('create', RawMaterial::class);

        try {
            $this->rawMaterialService->recordMovement($request->validated(), $request->user());

            return redirect()->route('raw-materials.index')
                ->with('success', 'Mutasi stok bahan baku berhasil dicatat ke dalam buku besar logistik.');
        } catch (InsufficientStockException | \DomainException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        } catch (\Throwable $e) {
            report($e);

            return back()->withInput()->with('error', 'Terjadi kendala saat mencatat mutasi stok bahan baku.');
        }
    }

    public function history(RawMaterial $rawMaterial): View
    {
        Gate::authorize('view', $rawMaterial);

        $movements = RawMaterialMovement::where('raw_material_id', $rawMaterial->id)
            ->with(['supplier', 'user'])
            ->orderBy('id', 'desc')
            ->paginate(15);

        return view('raw-materials.history', compact('rawMaterial', 'movements'));
    }
}
