<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreRawMaterialMovementRequest;
use App\Http\Requests\StoreRawMaterialRequest;
use App\Models\RawMaterial;
use App\Models\RawMaterialMovement;
use App\Models\Supplier;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class RawMaterialController extends Controller
{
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

        $data = $request->validated();
        $data['stok_saat_ini'] = $data['stok_saat_ini'] ?? 0;

        RawMaterial::create($data);

        return redirect()->route('raw-materials.index')
            ->with('success', 'Bahan baku baru berhasil ditambahkan.');
    }

    public function update(StoreRawMaterialRequest $request, RawMaterial $rawMaterial): RedirectResponse
    {
        Gate::authorize('update', $rawMaterial);

        $rawMaterial->update($request->validated());

        return redirect()->route('raw-materials.index')
            ->with('success', "Data bahan baku [{$rawMaterial->nama_bahan}] berhasil diperbarui.");
    }

    public function destroy(RawMaterial $rawMaterial): RedirectResponse
    {
        Gate::authorize('delete', $rawMaterial);

        $rawMaterial->delete();

        return redirect()->route('raw-materials.index')
            ->with('success', "Bahan baku [{$rawMaterial->nama_bahan}] berhasil dihapus.");
    }

    public function recordMovement(StoreRawMaterialMovementRequest $request): RedirectResponse
    {
        Gate::authorize('create', RawMaterial::class);

        $validated = $request->validated();

        DB::transaction(function () use ($validated, $request) {
            /** @var RawMaterial $material */
            $material = RawMaterial::where('id', $validated['raw_material_id'])
                ->lockForUpdate()
                ->firstOrFail();

            $stokSebelum = (float) $material->stok_saat_ini;
            $jumlah = (float) $validated['jumlah'];

            if ($validated['jenis_transaksi'] === 'keluar') {
                if ($stokSebelum < $jumlah) {
                    throw new \RuntimeException("Stok saat ini ({$stokSebelum} {$material->satuan}) tidak mencukupi untuk pengeluaran {$jumlah} {$material->satuan}.");
                }
                $stokSesudah = $stokSebelum - $jumlah;
            } else {
                $stokSesudah = $stokSebelum + $jumlah;
            }

            $material->stok_saat_ini = $stokSesudah;
            $material->save(); // Triggers Observer

            RawMaterialMovement::create([
                'raw_material_id' => $material->id,
                'supplier_id' => $validated['supplier_id'] ?? null,
                'user_id' => $request->user()->id,
                'jenis_transaksi' => $validated['jenis_transaksi'],
                'jumlah' => $jumlah,
                'stok_sebelum' => $stokSebelum,
                'stok_sesudah' => $stokSesudah,
                'tanggal' => $validated['tanggal'],
                'catatan_qc' => $validated['catatan_qc'] ?? null,
            ]);
        });

        return redirect()->route('raw-materials.index')
            ->with('success', 'Mutasi stok bahan baku berhasil dicatat ke dalam buku besar logistik.');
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
