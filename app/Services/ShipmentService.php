<?php

namespace App\Services;

use App\Exceptions\InsufficientStockException;
use App\Models\Order;
use App\Models\ProductStockMovement;
use App\Models\ProductVariant;
use App\Models\ProductionBatch;
use App\Models\Shipment;
use App\Models\StockAlert;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class ShipmentService
{
    /**
     * Create a shipment schedule and issue surat jalan.
     * Initial status is always 'dikirim' and only allowed for orders in baru/diverifikasi/diproses.
     */
    public function createShipment(Order $order, array $data, User $user): Shipment
    {
        $maxAttempts = 5;
        for ($attempt = 1; $attempt <= $maxAttempts; $attempt++) {
            try {
                return DB::transaction(function () use ($order, $data, $user) {
                    /** @var Order $lockedOrder */
                    $lockedOrder = Order::where('id', $order->id)
                        ->lockForUpdate()
                        ->firstOrFail();

                    if ($lockedOrder->shipment()->exists()) {
                        throw new \DomainException("Pesanan [{$lockedOrder->kode_order}] sudah memiliki Surat Jalan pengiriman.");
                    }

                    if (! in_array($lockedOrder->status_order, ['baru', 'diverifikasi', 'diproses'], true)) {
                        throw new \DomainException(
                            "Surat jalan hanya dapat dibuat untuk pesanan berstatus baru, diverifikasi, atau diproses (status saat ini: {$lockedOrder->status_order})."
                        );
                    }

                    $tanggalKirim = ! empty($data['tanggal_kirim'])
                        ? Carbon::parse($data['tanggal_kirim'])->format('Y-m-d')
                        : Carbon::now()->format('Y-m-d');
                    $dateClean = Carbon::parse($tanggalKirim)->format('Ymd');

                    // Generate no_surat_jalan format: SJ-YYYYMMDD-###
                    $dailyCount = Shipment::whereDate('created_at', Carbon::today())->count() + 1;
                    $noSuratJalan = sprintf('SJ-%s-%03d', $dateClean, $dailyCount);

                    while (Shipment::where('no_surat_jalan', $noSuratJalan)->exists()) {
                        $dailyCount++;
                        $noSuratJalan = sprintf('SJ-%s-%03d', $dateClean, $dailyCount);
                    }

                    $shipment = Shipment::create([
                        'order_id' => $lockedOrder->id,
                        'user_id' => $user->id,
                        'no_surat_jalan' => $noSuratJalan,
                        'kurir' => $data['kurir'],
                        'tanggal_kirim' => $tanggalKirim,
                        'status_pengiriman' => 'dikirim',
                    ]);

                    $lockedOrder->status_order = 'dikirim';
                    $lockedOrder->save();

                    return $shipment;
                });
            } catch (QueryException $e) {
                if (! $this->isUniqueConstraintViolation($e) || $attempt === $maxAttempts) {
                    throw $e;
                }
            }
        }

        throw new \RuntimeException('Gagal membuat nomor surat jalan unik.');
    }

    /**
     * Confirm shipment delivery: lock shipment, check status inside lock, deduct variant & FEFO batch stocks.
     */
    public function confirmDelivered(Shipment $shipment, User $user): Shipment
    {
        return DB::transaction(function () use ($shipment, $user) {
            /** @var Shipment $lockedShipment */
            $lockedShipment = Shipment::where('id', $shipment->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($lockedShipment->status_pengiriman === 'diterima') {
                return $lockedShipment; // Already delivered
            }

            if ($lockedShipment->status_pengiriman !== 'dikirim') {
                throw new \DomainException(
                    "Pengiriman [{$lockedShipment->no_surat_jalan}] tidak dapat dikonfirmasi diterima karena berstatus {$lockedShipment->status_pengiriman}."
                );
            }

            /** @var Order $order */
            $order = Order::where('id', $lockedShipment->order_id)
                ->with('items')
                ->lockForUpdate()
                ->firstOrFail();

            $today = Carbon::now()->format('Y-m-d');

            $lockedShipment->status_pengiriman = 'diterima';
            $lockedShipment->tanggal_diterima = $today;
            $lockedShipment->save();

            $order->status_order = 'selesai';
            $order->save();

            // Aggregate quantities per variant and lock in consistent order to avoid deadlocks
            $variantQuantities = [];
            foreach ($order->items as $item) {
                $variantId = (int) $item->product_variant_id;
                $variantQuantities[$variantId] = ($variantQuantities[$variantId] ?? 0.0) + (float) $item->jumlah;
            }
            ksort($variantQuantities);

            foreach ($variantQuantities as $variantId => $jumlah) {
                /** @var ProductVariant $variant */
                $variant = ProductVariant::where('id', $variantId)
                    ->lockForUpdate()
                    ->firstOrFail();

                $stokSebelum = (float) $variant->stok_saat_ini;

                if ($stokSebelum < $jumlah) {
                    throw new InsufficientStockException(
                        "Stok produk [{$variant->sku}] tidak mencukupi saat konfirmasi pengiriman. Tersedia: {$stokSebelum}, Dibutuhkan: {$jumlah}."
                    );
                }

                $hasPassedBatches = ProductionBatch::where('product_variant_id', $variant->id)
                    ->where('status_qc', 'lolos')
                    ->exists();

                if ($hasPassedBatches) {
                    // FEFO: lock non-expired QC-passed batches with remaining stock, earliest expiry first
                    $eligibleBatches = ProductionBatch::where('product_variant_id', $variant->id)
                        ->where('status_qc', 'lolos')
                        ->where('sisa_stok', '>', 0)
                        ->whereDate('tanggal_kedaluwarsa', '>=', $today)
                        ->orderBy('tanggal_kedaluwarsa', 'asc')
                        ->orderBy('id', 'asc')
                        ->lockForUpdate()
                        ->get();

                    $eligibleStock = (float) $eligibleBatches->sum('sisa_stok');
                    if ($eligibleStock < $jumlah) {
                        throw new InsufficientStockException(
                            "Stok batch layak kirim (belum kedaluwarsa) untuk produk [{$variant->sku}] tidak mencukupi. Layak kirim: {$eligibleStock}, Dibutuhkan: {$jumlah}."
                        );
                    }

                    $stokSesudah = $stokSebelum - $jumlah;
                    $variant->stok_saat_ini = $stokSesudah;
                    $variant->save(); // Triggers ProductVariantObserver -> StockLevelChanged

                    $remaining = $jumlah;
                    $runningStock = $stokSebelum;

                    foreach ($eligibleBatches as $batch) {
                        if ($remaining <= 0) {
                            break;
                        }

                        $batchAvailable = (float) $batch->sisa_stok;
                        $deduct = min($batchAvailable, $remaining);

                        $batch->sisa_stok = $batchAvailable - $deduct;
                        $batch->save();

                        if ((float) $batch->sisa_stok <= 0) {
                            StockAlert::where('production_batch_id', $batch->id)
                                ->where('sudah_ditangani', false)
                                ->update([
                                    'sudah_ditangani' => true,
                                    'waktu_ditangani' => Carbon::now(),
                                ]);
                        }

                        $afterBatch = $runningStock - $deduct;

                        ProductStockMovement::create([
                            'product_variant_id' => $variant->id,
                            'production_batch_id' => $batch->id,
                            'order_id' => $order->id,
                            'user_id' => $user->id,
                            'jenis_transaksi' => 'keluar',
                            'jumlah' => $deduct,
                            'stok_sebelum' => $runningStock,
                            'stok_sesudah' => $afterBatch,
                            'tanggal' => $today,
                        ]);

                        $runningStock = $afterBatch;
                        $remaining -= $deduct;
                    }
                } else {
                    // Legacy / initial stock without batch records
                    $stokSesudah = $stokSebelum - $jumlah;
                    $variant->stok_saat_ini = $stokSesudah;
                    $variant->save(); // Triggers ProductVariantObserver -> StockLevelChanged

                    ProductStockMovement::create([
                        'product_variant_id' => $variant->id,
                        'production_batch_id' => null,
                        'order_id' => $order->id,
                        'user_id' => $user->id,
                        'jenis_transaksi' => 'keluar',
                        'jumlah' => $jumlah,
                        'stok_sebelum' => $stokSebelum,
                        'stok_sesudah' => $stokSesudah,
                        'tanggal' => $today,
                    ]);
                }
            }

            return $lockedShipment;
        });
    }

    protected function isUniqueConstraintViolation(QueryException $e): bool
    {
        $sqlState = $e->errorInfo[0] ?? null;
        $driverCode = (int) ($e->errorInfo[1] ?? 0);

        return $sqlState === '23000' && in_array($driverCode, [1062, 19, 1555, 2067], true);
    }
}
