<?php

namespace App\Services;

use App\Exceptions\InsufficientStockException;
use App\Models\Order;
use App\Models\ProductStockMovement;
use App\Models\ProductVariant;
use App\Models\Shipment;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class ShipmentService
{
    /**
     * Create a shipment schedule and issue surat jalan.
     */
    public function createShipment(Order $order, array $data, User $user): Shipment
    {
        return DB::transaction(function () use ($order, $data, $user) {
            if ($order->shipment) {
                throw new \RuntimeException("Pesanan ini sudah memiliki Surat Jalan pengiriman [{$order->shipment->no_surat_jalan}].");
            }

            if ($order->status_order === 'dibatalkan') {
                throw new \RuntimeException("Pesanan yang dibatalkan tidak dapat dibuatkan pengiriman.");
            }

            $tanggalKirim = !empty($data['tanggal_kirim']) ? Carbon::parse($data['tanggal_kirim'])->format('Y-m-d') : Carbon::now()->format('Y-m-d');
            $dateClean = Carbon::parse($tanggalKirim)->format('Ymd');

            // Generate no_surat_jalan format: SJ-YYYYMMDD-###
            $dailyCount = Shipment::whereDate('created_at', Carbon::today())->count() + 1;
            $noSuratJalan = sprintf('SJ-%s-%03d', $dateClean, $dailyCount);

            while (Shipment::where('no_surat_jalan', $noSuratJalan)->exists()) {
                $dailyCount++;
                $noSuratJalan = sprintf('SJ-%s-%03d', $dateClean, $dailyCount);
            }

            $shipment = Shipment::create([
                'order_id' => $order->id,
                'user_id' => $user->id,
                'no_surat_jalan' => $noSuratJalan,
                'kurir' => $data['kurir'],
                'tanggal_kirim' => $tanggalKirim,
                'status_pengiriman' => $data['status_pengiriman'] ?? 'dikirim',
            ]);

            $order->status_order = 'dikirim';
            $order->save();

            return $shipment;
        });
    }

    /**
     * Confirm shipment delivery: deduct variant stocks, record movement ledger, and mark order completed.
     */
    public function confirmDelivered(Shipment $shipment, User $user): Shipment
    {
        return DB::transaction(function () use ($shipment, $user) {
            if ($shipment->status_pengiriman === 'diterima') {
                return $shipment; // Already delivered
            }

            $today = Carbon::now()->format('Y-m-d');

            $shipment->status_pengiriman = 'diterima';
            $shipment->tanggal_diterima = $today;
            $shipment->save();

            $order = $shipment->order;
            $order->status_order = 'selesai';
            $order->save();

            // Deduct stock for each order item
            foreach ($order->items as $item) {
                /** @var ProductVariant $variant */
                $variant = ProductVariant::where('id', $item->product_variant_id)
                    ->lockForUpdate()
                    ->firstOrFail();

                $stokSebelum = (float) $variant->stok_saat_ini;
                $jumlah = (float) $item->jumlah;

                if ($stokSebelum < $jumlah) {
                    throw new InsufficientStockException(
                        "Stok produk [{$variant->sku}] tidak mencukupi saat konfirmasi pengiriman. Tersedia: {$stokSebelum}, Dibutuhkan: {$jumlah}."
                    );
                }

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

            return $shipment;
        });
    }
}
