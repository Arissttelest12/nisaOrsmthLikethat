<?php

namespace App\Http\Controllers;

use App\Exceptions\InsufficientStockException;
use App\Http\Requests\StoreProductionBatchRequest;
use App\Models\ProductionBatch;
use App\Models\ProductVariant;
use App\Models\RawMaterial;
use App\Services\ProductionService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class ProductionController extends Controller
{
    public function __construct(
        protected ProductionService $productionService
    ) {}

    public function index(Request $request): View
    {
        Gate::authorize('viewAny', ProductionBatch::class);

        $query = ProductionBatch::with(['productVariant.product', 'user', 'batchMaterials.rawMaterial']);

        if ($request->filled('status_qc')) {
            $query->where('status_qc', $request->status_qc);
        }

        if ($request->filled('q')) {
            $query->where('kode_batch', 'like', '%' . $request->q . '%');
        }

        $batches = $query->orderBy('tanggal_produksi', 'desc')
            ->orderBy('id', 'desc')
            ->paginate(10)
            ->withQueryString();

        return view('production.index', compact('batches'));
    }

    public function create(): View
    {
        Gate::authorize('create', ProductionBatch::class);

        $variants = ProductVariant::with('product')->orderBy('sku')->get();
        $rawMaterials = RawMaterial::orderBy('nama_bahan')->get();

        return view('production.create', compact('variants', 'rawMaterials'));
    }

    public function store(StoreProductionBatchRequest $request): RedirectResponse
    {
        Gate::authorize('create', ProductionBatch::class);

        try {
            $batch = $this->productionService->createBatch($request->validated(), $request->user());

            return redirect()->route('production.show', $batch)
                ->with('success', "Batch produksi [{$batch->kode_batch}] berhasil dibuat dan bahan baku telah dipotong dari persediaan.");
        } catch (InsufficientStockException | \DomainException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        } catch (\Throwable $e) {
            report($e);

            return back()->withInput()->with('error', 'Terjadi kendala saat memproses batch produksi. Silakan periksa kembali data Anda.');
        }
    }

    public function show(ProductionBatch $batch): View
    {
        Gate::authorize('view', $batch);

        $batch->load(['productVariant.product', 'user', 'batchMaterials.rawMaterial', 'productStockMovements']);

        return view('production.show', compact('batch'));
    }

    public function updateQc(Request $request, ProductionBatch $batch): RedirectResponse
    {
        Gate::authorize('update', $batch);

        $validated = $request->validate([
            'status_qc' => ['required', 'in:lolos,ditolak'],
            'catatan_qc' => ['nullable', 'string', 'max:255'],
        ]);

        try {
            $this->productionService->updateQcStatus(
                $batch,
                $validated['status_qc'],
                $validated['catatan_qc'],
                $request->user()
            );

            $msg = $validated['status_qc'] === 'lolos'
                ? "Batch [{$batch->kode_batch}] telah disetujui lolos QC. Stok produk jadi telah otomatis bertambah."
                : "Batch [{$batch->kode_batch}] ditolak pada verifikasi QC.";

            return redirect()->route('production.show', $batch)->with('success', $msg);
        } catch (\DomainException $e) {
            return back()->with('error', $e->getMessage());
        } catch (\Throwable $e) {
            report($e);

            return back()->with('error', 'Terjadi kendala saat memperbarui status QC.');
        }
    }
}
