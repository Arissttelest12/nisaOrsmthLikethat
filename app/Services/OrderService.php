<?php

namespace App\Services;

use App\Exceptions\InsufficientStockException;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\ProductVariant;
use App\Models\ProductionBatch;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class OrderService
{
    /**
     * Valid forward progression ranks for orders.
     *
     * @var array<string, int>
     */
    protected const STATUS_RANKS = [
        'baru' => 1,
        'diverifikasi' => 2,
        'diproses' => 3,
        'dikirim' => 4,
        'selesai' => 5,
    ];

    /**
     * Create an order without deducting inventory. Reserves against active orders and locks variants.
     */
    public function createOrder(array $data, User $user): Order
    {
        if (empty($data['items']) || ! is_array($data['items'])) {
            throw new InsufficientStockException('Pesanan harus memiliki minimal satu item produk.');
        }

        // Aggregate duplicate variant lines before locking and checking stock
        $aggregatedItems = [];
        foreach ($data['items'] as $item) {
            $variantId = (int) $item['product_variant_id'];
            $jumlah = (int) $item['jumlah'];

            if ($jumlah <= 0) {
                continue;
            }

            $aggregatedItems[$variantId] = ($aggregatedItems[$variantId] ?? 0) + $jumlah;
        }

        if (empty($aggregatedItems)) {
            throw new InsufficientStockException('Tidak ada item produk valid yang dimasukkan.');
        }

        ksort($aggregatedItems);

        $maxAttempts = 5;
        for ($attempt = 1; $attempt <= $maxAttempts; $attempt++) {
            try {
                return DB::transaction(function () use ($data, $user, $aggregatedItems) {
                    $tanggal = Carbon::parse($data['tanggal_order'] ?? now())->format('Y-m-d');
                    $itemsToProcess = [];
                    $totalHarga = 0.0;

                    foreach ($aggregatedItems as $variantId => $jumlah) {
                        /** @var ProductVariant $variant */
                        $variant = ProductVariant::where('id', $variantId)
                            ->lockForUpdate()
                            ->firstOrFail();

                        $reservedQty = (int) OrderItem::where('product_variant_id', $variant->id)
                            ->whereHas('order', function ($q) {
                                $q->whereNotIn('status_order', ['selesai', 'dibatalkan']);
                            })
                            ->sum('jumlah');

                        // Check whether this variant tracks QC-passed batches (enforce non-expired batch stock)
                        $totalBatches = ProductionBatch::where('product_variant_id', $variant->id)
                            ->where('status_qc', 'lolos')
                            ->count();

                        $effectivePhysicalStock = (float) $variant->stok_saat_ini;

                        if ($totalBatches > 0) {
                            $nonExpiredBatchStock = (float) ProductionBatch::where('product_variant_id', $variant->id)
                                ->where('status_qc', 'lolos')
                                ->where('sisa_stok', '>', 0)
                                ->whereDate('tanggal_kedaluwarsa', '>=', $tanggal)
                                ->sum('sisa_stok');

                            if ($nonExpiredBatchStock <= 0) {
                                throw new InsufficientStockException(
                                    "Batch produksi untuk produk [{$variant->sku}] telah melampaui tanggal kedaluwarsa atau habis."
                                );
                            }

                            $effectivePhysicalStock = min($effectivePhysicalStock, $nonExpiredBatchStock);
                        }

                        $availableStock = $effectivePhysicalStock - $reservedQty;

                        if ($availableStock < $jumlah) {
                            $availableDisplay = max(0, $availableStock);
                            throw new InsufficientStockException(
                                "Stok tersedia produk [{$variant->sku} - {$variant->ukuran_kemasan}] tidak mencukupi. Dibutuhkan: {$jumlah}, tersedia: {$availableDisplay}."
                            );
                        }

                        $hargaSatuan = (float) $variant->harga_jual;
                        $subtotal = $jumlah * $hargaSatuan;
                        $totalHarga += $subtotal;

                        $itemsToProcess[] = [
                            'product_variant_id' => $variant->id,
                            'jumlah' => $jumlah,
                            'harga_satuan' => $hargaSatuan,
                            'subtotal' => $subtotal,
                        ];
                    }

                    // Generate kode_order format: ORD-YYYYMMDD-###
                    $dateClean = Carbon::parse($tanggal)->format('Ymd');
                    $dailyCount = Order::whereDate('tanggal_order', $tanggal)->count() + 1;
                    $kodeOrder = sprintf('ORD-%s-%03d', $dateClean, $dailyCount);

                    while (Order::where('kode_order', $kodeOrder)->exists()) {
                        $dailyCount++;
                        $kodeOrder = sprintf('ORD-%s-%03d', $dateClean, $dailyCount);
                    }

                    $order = Order::create([
                        'customer_id' => $data['customer_id'],
                        'user_id' => $user->id,
                        'kode_order' => $kodeOrder,
                        'tanggal_order' => $tanggal,
                        'status_order' => 'baru',
                        'total_harga' => $totalHarga,
                        'catatan' => $data['catatan'] ?? null,
                    ]);

                    foreach ($itemsToProcess as $itemData) {
                        OrderItem::create([
                            'order_id' => $order->id,
                            'product_variant_id' => $itemData['product_variant_id'],
                            'jumlah' => $itemData['jumlah'],
                            'harga_satuan' => $itemData['harga_satuan'],
                            'subtotal' => $itemData['subtotal'],
                        ]);
                    }

                    // PENTING: Stok produk TIDAK dipotong pada tahap ini.
                    return $order;
                });
            } catch (QueryException $e) {
                if (! $this->isUniqueConstraintViolation($e) || $attempt === $maxAttempts) {
                    throw $e;
                }
            }
        }

        throw new \RuntimeException('Gagal membuat nomor order unik.');
    }

    /**
     * Cancel an order without touching stock. Only allowed before shipment ('baru', 'diverifikasi', 'diproses').
     */
    public function cancelOrder(Order $order, ?string $reason = null): Order
    {
        return DB::transaction(function () use ($order, $reason) {
            /** @var Order $lockedOrder */
            $lockedOrder = Order::where('id', $order->id)
                ->lockForUpdate()
                ->firstOrFail();

            if (! in_array($lockedOrder->status_order, ['baru', 'diverifikasi', 'diproses'], true) || $lockedOrder->shipment()->exists()) {
                throw new \DomainException('Pesanan yang sudah dikirim, selesai, atau dibatalkan tidak dapat dibatalkan.');
            }

            $lockedOrder->status_order = 'dibatalkan';
            if ($reason) {
                $lockedOrder->catatan = ($lockedOrder->catatan ? $lockedOrder->catatan . ' | ' : '') . 'Dibatalkan: ' . $reason;
            }
            $lockedOrder->save();

            return $lockedOrder;
        });
    }

    /**
     * Advance order status strictly forward before shipment ('baru' -> 'diverifikasi' -> 'diproses').
     */
    public function updateStatus(Order $order, string $status): Order
    {
        return DB::transaction(function () use ($order, $status) {
            /** @var Order $lockedOrder */
            $lockedOrder = Order::where('id', $order->id)
                ->lockForUpdate()
                ->firstOrFail();

            $current = $lockedOrder->status_order;

            if (! in_array($current, ['baru', 'diverifikasi'], true)) {
                throw new \DomainException(
                    "Status pesanan [{$lockedOrder->kode_order}] saat ini ({$current}) tidak dapat diubah melalui pembaruan status."
                );
            }

            if (! in_array($status, ['diverifikasi', 'diproses'], true)) {
                throw new \DomainException(
                    "Transisi status pesanan ke [{$status}] tidak diizinkan."
                );
            }

            if ((self::STATUS_RANKS[$status] ?? 0) <= (self::STATUS_RANKS[$current] ?? 0)) {
                throw new \DomainException(
                    "Transisi mundur status pesanan dari [{$current}] ke [{$status}] tidak diizinkan."
                );
            }

            $lockedOrder->status_order = $status;
            $lockedOrder->save();

            return $lockedOrder;
        });
    }

    protected function isUniqueConstraintViolation(QueryException $e): bool
    {
        $sqlState = $e->errorInfo[0] ?? null;
        $driverCode = (int) ($e->errorInfo[1] ?? 0);

        return $sqlState === '23000' && in_array($driverCode, [1062, 19, 1555, 2067], true);
    }
}
