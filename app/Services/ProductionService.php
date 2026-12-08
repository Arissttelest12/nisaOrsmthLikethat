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
use Illuminate\Database\QueryException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class ProductionService
{
    /**
     * Create a production batch with strict transaction, row locks, stock deduction, and ledger logging.
     * New batches always start with status_qc = 'menunggu'.
     */
    public function createBatch(array $data, User $user): ProductionBatch
    {
        $aggregatedMaterials = [];
        foreach ($data['materials'] ?? [] as $item) {
            $rawMaterialId = (int) $item['raw_material_id'];
            $jumlahDipakai = (float) $item['jumlah_dipakai'];

            if ($jumlahDipakai <= 0) {
                continue;
            }

            $aggregatedMaterials[$rawMaterialId] = ($aggregatedMaterials[$rawMaterialId] ?? 0.0) + $jumlahDipakai;
        }

        if (empty($aggregatedMaterials)) {
            throw new InsufficientStockException('Paling sedikit harus memilih satu bahan baku dengan jumlah lebih dari 0.');
        }

        ksort($aggregatedMaterials);

        $maxAttempts = 5;
        for ($attempt = 1; $attempt <= $maxAttempts; $attempt++) {
            try {
                return DB::transaction(function () use ($data, $user, $aggregatedMaterials) {
                    $tanggal = Carbon::parse($data['tanggal_produksi'])->format('Y-m-d');

                    // 1. Lock and validate materials
                    $materialsToProcess = [];
                    foreach ($aggregatedMaterials as $rawMaterialId => $jumlahDipakai) {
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

                    // 2. Generate unique batch code: BTC-YYYYMMDD-###
                    $dateClean = Carbon::parse($data['tanggal_produksi'])->format('Ymd');
                    $dailyCount = ProductionBatch::whereDate('tanggal_produksi', $tanggal)->count() + 1;
                    $kodeBatch = sprintf('BTC-%s-%03d', $dateClean, $dailyCount);

                    while (ProductionBatch::where('kode_batch', $kodeBatch)->exists()) {
                        $dailyCount++;
                        $kodeBatch = sprintf('BTC-%s-%03d', $dateClean, $dailyCount);
                    }

                    // 3. Create Production Batch record (always starts as 'menunggu', sisa_stok = 0)
                    $batch = ProductionBatch::create([
                        'product_variant_id' => $data['product_variant_id'],
                        'user_id' => $user->id,
                        'kode_batch' => $kodeBatch,
                        'tanggal_produksi' => $tanggal,
                        'jumlah_dihasilkan' => $data['jumlah_dihasilkan'],
                        'sisa_stok' => 0,
                        'tanggal_kedaluwarsa' => Carbon::parse($data['tanggal_kedaluwarsa'])->format('Y-m-d'),
                        'status_qc' => 'menunggu',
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

                    return $batch;
                });
            } catch (QueryException $e) {
                if (! $this->isUniqueConstraintViolation($e) || $attempt === $maxAttempts) {
                    throw $e;
                }
            }
        }

        throw new \RuntimeException('Gagal membuat nomor batch produksi unik.');
    }

    /**
     * Update QC status from 'menunggu' to 'lolos' or 'ditolak' exactly once under row lock.
     */
    public function updateQcStatus(ProductionBatch $batch, string $status, ?string $catatan, User $user): ProductionBatch
    {
        if (! in_array($status, ['lolos', 'ditolak'], true)) {
            throw new \DomainException('Keputusan QC harus bernilai lolos atau ditolak.');
        }

        return DB::transaction(function () use ($batch, $status, $catatan, $user) {
            /** @var ProductionBatch $lockedBatch */
            $lockedBatch = ProductionBatch::where('id', $batch->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($lockedBatch->status_qc !== 'menunggu') {
                throw new \DomainException(
                    "Status QC batch [{$lockedBatch->kode_batch}] sudah ditetapkan ({$lockedBatch->status_qc}) dan tidak dapat diubah lagi."
                );
            }

            $lockedBatch->status_qc = $status;
            $lockedBatch->catatan_qc = $catatan ?: $lockedBatch->catatan_qc;
            if ($status === 'lolos') {
                $lockedBatch->sisa_stok = $lockedBatch->jumlah_dihasilkan;
            }
            $lockedBatch->save();

            if ($status === 'lolos') {
                $this->applyQcPassedStock($lockedBatch, $user);
            }

            return $lockedBatch;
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

    protected function isUniqueConstraintViolation(QueryException $e): bool
    {
        $sqlState = $e->errorInfo[0] ?? null;
        $driverCode = (int) ($e->errorInfo[1] ?? 0);

        return $sqlState === '23000' && in_array($driverCode, [1062, 19, 1555, 2067], true);
    }
}
