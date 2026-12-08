<?php

namespace App\Services;

use App\Exceptions\InsufficientStockException;
use App\Models\RawMaterial;
use App\Models\RawMaterialMovement;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class RawMaterialService
{
    /**
     * Create a raw material and record initial stock as an incoming ledger movement.
     */
    public function createRawMaterial(array $data, User $user): RawMaterial
    {
        return DB::transaction(function () use ($data, $user) {
            $stokAwal = (float) ($data['stok_saat_ini'] ?? 0);

            $material = RawMaterial::create([
                'nama_bahan' => $data['nama_bahan'],
                'satuan' => $data['satuan'],
                'stok_saat_ini' => $stokAwal,
                'stok_minimum' => $data['stok_minimum'],
                'stok_maksimum' => $data['stok_maksimum'],
            ]);

            if ($stokAwal > 0) {
                RawMaterialMovement::create([
                    'raw_material_id' => $material->id,
                    'supplier_id' => null,
                    'user_id' => $user->id,
                    'jenis_transaksi' => 'masuk',
                    'jumlah' => $stokAwal,
                    'stok_sebelum' => 0,
                    'stok_sesudah' => $stokAwal,
                    'tanggal' => Carbon::today()->format('Y-m-d'),
                    'catatan_qc' => 'Stok awal saat penambahan bahan baku',
                ]);
            }

            return $material;
        });
    }

    /**
     * Update raw material master attributes without modifying current stock.
     */
    public function updateRawMaterial(RawMaterial $rawMaterial, array $data): RawMaterial
    {
        $rawMaterial->update([
            'nama_bahan' => $data['nama_bahan'],
            'satuan' => $data['satuan'],
            'stok_minimum' => $data['stok_minimum'],
            'stok_maksimum' => $data['stok_maksimum'],
        ]);

        return $rawMaterial;
    }

    /**
     * Record a raw material stock movement inside a locked transaction.
     */
    public function recordMovement(array $data, User $user): RawMaterialMovement
    {
        return DB::transaction(function () use ($data, $user) {
            /** @var RawMaterial $material */
            $material = RawMaterial::where('id', $data['raw_material_id'])
                ->lockForUpdate()
                ->firstOrFail();

            $stokSebelum = (float) $material->stok_saat_ini;
            $jumlah = (float) $data['jumlah'];

            if ($data['jenis_transaksi'] === 'keluar') {
                if ($stokSebelum < $jumlah) {
                    throw new InsufficientStockException(
                        "Stok bahan baku [{$material->nama_bahan}] tidak mencukupi ({$stokSebelum} {$material->satuan}) untuk pengeluaran {$jumlah} {$material->satuan}."
                    );
                }
                $stokSesudah = $stokSebelum - $jumlah;
            } else {
                $stokSesudah = $stokSebelum + $jumlah;
            }

            $material->stok_saat_ini = $stokSesudah;
            $material->save(); // Triggers RawMaterialObserver -> StockLevelChanged

            return RawMaterialMovement::create([
                'raw_material_id' => $material->id,
                'supplier_id' => $data['supplier_id'] ?? null,
                'user_id' => $user->id,
                'jenis_transaksi' => $data['jenis_transaksi'],
                'jumlah' => $jumlah,
                'stok_sebelum' => $stokSebelum,
                'stok_sesudah' => $stokSesudah,
                'tanggal' => Carbon::parse($data['tanggal'])->format('Y-m-d'),
                'catatan_qc' => $data['catatan_qc'] ?? null,
            ]);
        });
    }
}
