<?php

namespace App\Services;

use App\Exceptions\InsufficientStockException;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\ProductVariant;
use App\Models\ProductionBatch;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class OrderService
{
    /**
     * Create an order without deducting inventory. Takes price snapshots.
     */
    public function createOrder(array $data, User $user): Order
    {
        return DB::transaction(function () use ($data, $user) {
            $tanggal = Carbon::parse($data['tanggal_order'] ?? now())->format('Y-m-d');

            if (empty($data['items']) || !is_array($data['items'])) {
                throw new InsufficientStockException("Pesanan harus memiliki minimal satu item produk.");
            }

            $itemsToProcess = [];
            $totalHarga = 0.0;

            foreach ($data['items'] as $item) {
                $variantId = $item['product_variant_id'];
                $jumlah = (int) $item['jumlah'];

                if ($jumlah <= 0) {
                    continue;
                }

                /** @var ProductVariant $variant */
                $variant = ProductVariant::findOrFail($variantId);

                // Check sufficient variant stock available
                if ((float) $variant->stok_saat_ini < $jumlah) {
                    throw new InsufficientStockException(
                        "Stok produk [{$variant->sku} - {$variant->ukuran_kemasan}] tidak mencukupi. Dibutuhkan: {$jumlah}, tersedia: {$variant->stok_saat_ini}."
                    );
                }

                // Check whether there are valid (non-expired) batches for this variant
                $hasValidBatch = ProductionBatch::where('product_variant_id', $variant->id)
                    ->where('status_qc', 'lolos')
                    ->whereDate('tanggal_kedaluwarsa', '>=', $tanggal)
                    ->exists();

                // If batches exist but all are expired
                $totalBatches = ProductionBatch::where('product_variant_id', $variant->id)
                    ->where('status_qc', 'lolos')
                    ->count();

                if ($totalBatches > 0 && !$hasValidBatch) {
                    throw new InsufficientStockException(
                        "Batch produksi untuk produk [{$variant->sku}] telah melampaui tanggal kedaluwarsa."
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

            if (empty($itemsToProcess)) {
                throw new InsufficientStockException("Tidak ada item produk valid yang dimasukkan.");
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
    }

    /**
     * Cancel an order without touching stock.
     */
    public function cancelOrder(Order $order, ?string $reason = null): Order
    {
        return DB::transaction(function () use ($order, $reason) {
            if ($order->status_order === 'selesai' || $order->status_order === 'dikirim') {
                throw new \RuntimeException("Pesanan yang sudah dikirim atau selesai tidak dapat dibatalkan secara langsung.");
            }

            $order->status_order = 'dibatalkan';
            if ($reason) {
                $order->catatan = ($order->catatan ? $order->catatan . ' | ' : '') . "Dibatalkan: " . $reason;
            }
            $order->save();

            return $order;
        });
    }

    /**
     * Verify or update status order.
     */
    public function updateStatus(Order $order, string $status): Order
    {
        $order->status_order = $status;
        $order->save();
        return $order;
    }
}
