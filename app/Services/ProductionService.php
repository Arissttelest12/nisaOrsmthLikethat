<?php

namespace App\Services;

use App\Exceptions\InsufficientStockException;
use App\Models\ProductionBatch;
use App\Models\ProductionBatchMaterial;
use App\Models\ProductStockMovement;
use App\Models\ProductVariant;
use App\Models\RawMaterial;
use App\Models\RawMaterialMovement;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class ProductionService
{
    /**
     * Create a production batch with strict transaction, row locks, stock deduction, and ledger logging.
     */
    public function createBatch(array $data, User $user): ProductionBatch
    {
        return DB::transaction(function () use ($data, $user) {
            $tanggal = Carbon::parse($data['tanggal_produksi'])->format('Y-m-d');

            // 1. Lock and validate materials
            $materialsToProcess = [];
            foreach ($data['materials'] as $item) {
                $rawMaterialId = $item['raw_material_id'];
                $jumlahDipakai = (float) $item['jumlah_dipakai'];

                if ($jumlahDipakai <= 0) {
                    continue;
                }

                /** @var RawMaterial $rawMaterial */
                $rawMaterial = RawMaterial::where('id', $rawMaterialId)
                    ->lockForUpdate()
                    ->firstOrFail();

                if ((float) $rawMaterial->stok_saat_ini < $jumlahDipakai) {
                    throw new InsufficientStockException(
                        "Stok bahan baku [{$rawMaterial->nama_bahan}] tidak mencukupi. Dibutuhkan: {$jumlahDipakai} {$rawMaterial->satuan}, tersedia: {$rawMaterial->stok_saat_ini} {$rawMaterial->satuan}."
                    );
                }

                $materialsToProcess[] = [
                    'model' => $rawMaterial,
                    'jumlah_dipakai' => $jumlahDipakai,
                ];
            }

            if (empty($materialsToProcess)) {
                throw new InsufficientStockException("Paling sedikit harus memilih satu bahan baku dengan jumlah lebih dari 0.");
            }

            // 2. Generate unique batch code: BTC-YYYYMMDD-###
            $dateClean = Carbon::parse($data['tanggal_produksi'])->format('Ymd');
            $dailyCount = ProductionBatch::whereDate('tanggal_produksi', $tanggal)->count() + 1;
            $kodeBatch = sprintf('BTC-%s-%03d', $dateClean, $dailyCount);

            // Ensure unique kode_batch in case of concurrent sequence
            while (ProductionBatch::where('kode_batch', $kodeBatch)->exists()) {
                $dailyCount++;
                $kodeBatch = sprintf('BTC-%s-%03d', $dateClean, $dailyCount);
            }

            // 3. Create Production Batch record
            $statusQc = $data['status_qc'] ?? 'menunggu';
            $batch = ProductionBatch::create([
                'product_variant_id' => $data['product_variant_id'],
                'user_id' => $user->id,
                'kode_batch' => $kodeBatch,
                'tanggal_produksi' => $tanggal,
                'jumlah_dihasilkan' => $data['jumlah_dihasilkan'],
                'tanggal_kedaluwarsa' => Carbon::parse($data['tanggal_kedaluwarsa'])->format('Y-m-d'),
                'status_qc' => $statusQc,
                'catatan_qc' => $data['catatan_qc'] ?? null,
            ]);

            // 4. Deduct raw materials and log movements
            foreach ($materialsToProcess as $mat) {
                /** @var RawMaterial $rawMaterial */
                $rawMaterial = $mat['model'];
                $jumlahDipakai = $mat['jumlah_dipakai'];

                ProductionBatchMaterial::create([
                    'production_batch_id' => $batch->id,
                    'raw_material_id' => $rawMaterial->id,
                    'jumlah_dipakai' => $jumlahDipakai,
                ]);

                $stokSebelum = (float) $rawMaterial->stok_saat_ini;
                $stokSesudah = $stokSebelum - $jumlahDipakai;

                $rawMaterial->stok_saat_ini = $stokSesudah;
                $rawMaterial->save(); // Triggers RawMaterialObserver -> StockLevelChanged

                RawMaterialMovement::create([
                    'raw_material_id' => $rawMaterial->id,
                    'supplier_id' => null,
                    'user_id' => $user->id,
                    'jenis_transaksi' => 'keluar',
                    'jumlah' => $jumlahDipakai,
                    'stok_sebelum' => $stokSebelum,
                    'stok_sesudah' => $stokSesudah,
                    'tanggal' => $tanggal,
                    'catatan_qc' => "Pemakaian Produksi Batch {$batch->kode_batch}",
                ]);
            }

            // 5. If status_qc is 'lolos', add product stock and log movement
            if ($statusQc === 'lolos') {
                $this->applyQcPassedStock($batch, $user);
            }

            return $batch;
        });
    }

    /**
     * Approve QC status from 'menunggu' to 'lolos' or 'ditolak'.
     */
    public function updateQcStatus(ProductionBatch $batch, string $status, ?string $catatan, User $user): ProductionBatch
    {
        return DB::transaction(function () use ($batch, $status, $catatan, $user) {
            $previousStatus = $batch->status_qc;

            $batch->status_qc = $status;
            $batch->catatan_qc = $catatan ?: $batch->catatan_qc;
            $batch->save();

            if ($previousStatus !== 'lolos' && $status === 'lolos') {
                $this->applyQcPassedStock($batch, $user);
            }

            return $batch;
        });
    }

    protected function applyQcPassedStock(ProductionBatch $batch, User $user): void
    {
        /** @var ProductVariant $variant */
        $variant = ProductVariant::where('id', $batch->product_variant_id)
            ->lockForUpdate()
            ->firstOrFail();

        $stokSebelum = (float) $variant->stok_saat_ini;
        $jumlahMasuk = (float) $batch->jumlah_dihasilkan;
        $stokSesudah = $stokSebelum + $jumlahMasuk;

        $variant->stok_saat_ini = $stokSesudah;
        $variant->save(); // Triggers ProductVariantObserver -> StockLevelChanged

        ProductStockMovement::create([
            'product_variant_id' => $variant->id,
            'production_batch_id' => $batch->id,
            'order_id' => null,
            'user_id' => $user->id,
            'jenis_transaksi' => 'masuk',
            'jumlah' => $jumlahMasuk,
            'stok_sebelum' => $stokSebelum,
            'stok_sesudah' => $stokSesudah,
            'tanggal' => $batch->tanggal_produksi,
        ]);
    }
}
