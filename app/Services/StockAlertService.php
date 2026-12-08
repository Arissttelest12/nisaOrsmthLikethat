<?php

namespace App\Services;

use App\Models\ProductVariant;
use App\Models\RawMaterial;
use App\Models\StockAlert;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

class StockAlertService
{
    /**
     * Evaluate an item's stock level and create/resolve alerts.
     */
    public function evaluate(Model $item): void
    {
        $tipeItem = $item instanceof RawMaterial ? 'bahan_baku' : ($item instanceof ProductVariant ? 'produk_jadi' : null);
        if (!$tipeItem) {
            return;
        }

        $rawMaterialId = $tipeItem === 'bahan_baku' ? $item->id : null;
        $productVariantId = $tipeItem === 'produk_jadi' ? $item->id : null;

        $stok = (float) $item->stok_saat_ini;
        $min = (float) $item->stok_minimum;
        $max = (float) $item->stok_maksimum;

        $status = 'aman';
        $tipeAlert = null;

        if ($stok < $min) {
            $status = 'kritis';
            $tipeAlert = 'stok_minimum';
        } elseif ($max > 0 && $stok > $max) {
            $status = 'overstock';
            $tipeAlert = 'stok_maksimum';
        }

        // Query active alerts for this item
        $query = StockAlert::where('tipe_item', $tipeItem)
            ->where('sudah_ditangani', false);

        if ($rawMaterialId) {
            $query->where('raw_material_id', $rawMaterialId);
        } else {
            $query->where('product_variant_id', $productVariantId);
        }

        $activeAlerts = $query->get();

        if ($status === 'aman') {
            // If currently safe, mark any active alerts as resolved
            foreach ($activeAlerts as $alert) {
                $alert->update([
                    'sudah_ditangani' => true,
                    'waktu_ditangani' => Carbon::now(),
                ]);
            }
        } else {
            // Check if alert with same tipe_alert is already active
            $hasMatchingAlert = $activeAlerts->contains('tipe_alert', $tipeAlert);

            if (!$hasMatchingAlert) {
                // If there were other active alerts of different type, resolve them
                foreach ($activeAlerts as $alert) {
                    $alert->update([
                        'sudah_ditangani' => true,
                        'waktu_ditangani' => Carbon::now(),
                    ]);
                }

                // Create new stock alert
                StockAlert::create([
                    'tipe_item' => $tipeItem,
                    'raw_material_id' => $rawMaterialId,
                    'product_variant_id' => $productVariantId,
                    'tipe_alert' => $tipeAlert,
                    'stok_saat_alert' => $stok,
                    'waktu_alert' => Carbon::now(),
                    'sudah_ditangani' => false,
                ]);
            }
        }
    }
}
