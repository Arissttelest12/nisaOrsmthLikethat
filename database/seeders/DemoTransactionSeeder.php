<?php

namespace Database\Seeders;

use App\Models\Customer;
use App\Models\DailyStockSnapshot;
use App\Models\Order;
use App\Models\ProductVariant;
use App\Models\ProductionBatch;
use App\Models\RawMaterial;
use App\Models\User;
use App\Services\OrderService;
use App\Services\ProductionService;
use App\Services\RawMaterialService;
use App\Services\ShipmentService;
use App\Services\StockAlertService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;

class DemoTransactionSeeder extends Seeder
{
    public function run(): void
    {
        $gudang = User::where('role', 'admin_gudang')->first();
        $produksi = User::where('role', 'kepala_produksi')->first() ?? User::where('role', 'administrator')->first();
        $distribusi = User::where('role', 'staf_distribusi')->first();

        $dagingAyam = RawMaterial::where('nama_bahan', 'like', '%Daging Ayam%')->first();
        $dagingSapi = RawMaterial::where('nama_bahan', 'like', '%Daging Sapi%')->first();
        $bumbu = RawMaterial::where('nama_bahan', 'like', '%Bumbu%')->first();
        $minyak = RawMaterial::where('nama_bahan', 'like', '%Minyak%')->first();
        $gula = RawMaterial::where('nama_bahan', 'like', '%Gula Merah%')->first();

        $abnAyam100 = ProductVariant::where('sku', 'ABN-AYM-100G')->first();
        $abnAyam250 = ProductVariant::where('sku', 'ABN-AYM-250G')->first();
        $abnSapi100 = ProductVariant::where('sku', 'ABN-SPI-100G')->first();
        $gpkAyam250 = ProductVariant::where('sku', 'GPK-AYM-250G')->first();
        $gpkSapi500 = ProductVariant::where('sku', 'GPK-SPI-500G')->first();

        $customers = Customer::all();

        $prodService = app(ProductionService::class);
        $orderService = app(OrderService::class);
        $shipmentService = app(ShipmentService::class);
        $rawMaterialService = app(RawMaterialService::class);
        $alertService = app(StockAlertService::class);

        // Seed batches and multi-day sales history idempotently
        if (ProductionBatch::count() < 3 && $produksi && $dagingAyam && $bumbu) {
            $batchConfigs = [
                [
                    'variant' => $abnAyam100,
                    'days_ago' => 20,
                    'qty' => 150,
                    'exp_days' => 180,
                    'materials' => [
                        ['raw_material_id' => $dagingAyam->id, 'jumlah_dipakai' => 35.00],
                        ['raw_material_id' => $bumbu->id, 'jumlah_dipakai' => 8.00],
                    ],
                    'qc' => 'lolos',
                    'note' => 'Abon ayam original renyah keemasan, kadar air < 3%.',
                ],
                [
                    'variant' => $abnAyam250,
                    'days_ago' => 16,
                    'qty' => 90,
                    'exp_days' => 15, // Near expiry H-15 for expiry alert demo
                    'materials' => [
                        ['raw_material_id' => $dagingAyam->id, 'jumlah_dipakai' => 30.00],
                        ['raw_material_id' => $bumbu->id, 'jumlah_dipakai' => 6.00],
                    ],
                    'qc' => 'lolos',
                    'note' => 'Batch kemasan 250g prioritas kirim FEFO.',
                ],
                [
                    'variant' => $abnSapi100,
                    'days_ago' => 12,
                    'qty' => 100,
                    'exp_days' => 160,
                    'materials' => array_filter([
                        $dagingSapi ? ['raw_material_id' => $dagingSapi->id, 'jumlah_dipakai' => 28.00] : null,
                        ['raw_material_id' => $bumbu->id, 'jumlah_dipakai' => 7.00],
                    ]),
                    'qc' => 'lolos',
                    'note' => 'Abon sapi serat halus, lolos uji mutu.',
                ],
                [
                    'variant' => $gpkAyam250,
                    'days_ago' => 8,
                    'qty' => 80,
                    'exp_days' => 120,
                    'materials' => array_filter([
                        ['raw_material_id' => $dagingAyam->id, 'jumlah_dipakai' => 25.00],
                        $gula ? ['raw_material_id' => $gula->id, 'jumlah_dipakai' => 8.00] : null,
                    ]),
                    'qc' => 'lolos',
                    'note' => 'Gepuk ayam serundeng gurih.',
                ],
                [
                    'variant' => $gpkSapi500,
                    'days_ago' => 3,
                    'qty' => 40,
                    'exp_days' => 140,
                    'materials' => array_filter([
                        $dagingSapi ? ['raw_material_id' => $dagingSapi->id, 'jumlah_dipakai' => 22.00] : null,
                        $gula ? ['raw_material_id' => $gula->id, 'jumlah_dipakai' => 6.00] : null,
                    ]),
                    'qc' => 'menunggu',
                    'note' => 'Menunggu hasil uji kadar air QC.',
                ],
            ];

            foreach ($batchConfigs as $cfg) {
                if (! $cfg['variant'] || empty($cfg['materials'])) {
                    continue;
                }

                $batch = $prodService->createBatch([
                    'product_variant_id' => $cfg['variant']->id,
                    'tanggal_produksi' => Carbon::today()->subDays($cfg['days_ago'])->format('Y-m-d'),
                    'jumlah_dihasilkan' => $cfg['qty'],
                    'tanggal_kedaluwarsa' => Carbon::today()->addDays($cfg['exp_days'])->format('Y-m-d'),
                    'catatan_qc' => $cfg['note'],
                    'materials' => $cfg['materials'],
                ], $produksi);

                if ($cfg['qc'] === 'lolos') {
                    $prodService->updateQcStatus($batch, 'lolos', $cfg['note'], $produksi);
                }
            }
        }

        // Seed 14-21 days of distributed sales orders
        if (Order::count() < 5 && $distribusi && $customers->isNotEmpty()) {
            $salesPlan = [
                ['days_ago' => 18, 'items' => [[$abnAyam100, 20], [$abnAyam250, 10]], 'deliver' => true],
                ['days_ago' => 15, 'items' => [[$abnSapi100, 15], [$gpkAyam250, 8]], 'deliver' => true],
                ['days_ago' => 12, 'items' => [[$abnAyam100, 25], [$abnSapi100, 10]], 'deliver' => true],
                ['days_ago' => 9,  'items' => [[$gpkAyam250, 12], [$abnAyam250, 10]], 'deliver' => true],
                ['days_ago' => 6,  'items' => [[$abnAyam100, 18], [$gpkSapi500, 8]], 'deliver' => true],
                ['days_ago' => 4,  'items' => [[$abnSapi100, 12], [$gpkAyam250, 10]], 'deliver' => true],
                ['days_ago' => 2,  'items' => [[$abnAyam250, 15], [$gpkSapi500, 12]], 'deliver' => true],
                ['days_ago' => 1,  'items' => [[$abnAyam100, 12], [$abnSapi100, 8]], 'deliver' => false],
            ];

            foreach ($salesPlan as $idx => $plan) {
                $customer = $customers[$idx % $customers->count()];
                $orderItems = [];

                foreach ($plan['items'] as [$variant, $qty]) {
                    if ($variant && $variant->fresh()->availableStock() >= $qty) {
                        $orderItems[] = ['product_variant_id' => $variant->id, 'jumlah' => $qty];
                    }
                }

                if (empty($orderItems)) {
                    continue;
                }

                $orderDate = Carbon::today()->subDays($plan['days_ago'])->format('Y-m-d');
                $order = $orderService->createOrder([
                    'customer_id' => $customer->id,
                    'tanggal_order' => $orderDate,
                    'catatan' => 'Pengiriman reguler pelanggan mitra SiAbon.',
                    'items' => $orderItems,
                ], $distribusi);

                if ($plan['deliver']) {
                    $shipment = $shipmentService->createShipment($order, [
                        'kurir' => 'Armada Pickup Toko Karwati (Pak Ujang)',
                        'tanggal_kirim' => $orderDate,
                    ], $distribusi);

                    $shipmentService->confirmDelivered($shipment, $distribusi);
                }
            }
        }

        // Ensure 1-2 items sit in critical stock so stock alerts are actively demonstrated
        if ($gudang && $minyak && (float) $minyak->fresh()->stok_saat_ini >= (float) $minyak->stok_minimum) {
            $targetDrop = (float) $minyak->fresh()->stok_saat_ini - max(5.0, (float) $minyak->stok_minimum - 8.0);
            if ($targetDrop > 0) {
                $rawMaterialService->recordMovement([
                    'raw_material_id' => $minyak->id,
                    'jenis_transaksi' => 'keluar',
                    'jumlah' => $targetDrop,
                    'tanggal' => Carbon::today()->format('Y-m-d'),
                    'catatan_qc' => 'Pemakaian penggorengan harian (demo stok kritis).',
                ], $gudang);
            }
        }

        // Evaluate expiry alerts (flags near-expiry H-30 batches)
        $alertService->evaluateBatchExpiries(Carbon::today());

        // Populate 21 days of historical snapshots for Chart.js
        $rawMaterials = RawMaterial::all();
        $variants = ProductVariant::all();

        for ($i = 21; $i >= 1; $i--) {
            $date = Carbon::today()->subDays($i)->format('Y-m-d');
            foreach ($rawMaterials as $rm) {
                $simulatedStock = max(5, (float) $rm->stok_saat_ini + (($i % 5) * 4) - 6);
                DailyStockSnapshot::updateOrCreate(
                    [
                        'snapshot_date' => $date,
                        'tipe_item' => 'bahan_baku',
                        'raw_material_id' => $rm->id,
                        'product_variant_id' => null,
                    ],
                    [
                        'stok_saat_ini' => $simulatedStock,
                    ]
                );
            }

            foreach ($variants as $pv) {
                $simulatedStock = max(5, (float) $pv->stok_saat_ini + (($i % 4) * 5) - 8);
                DailyStockSnapshot::updateOrCreate(
                    [
                        'snapshot_date' => $date,
                        'tipe_item' => 'produk_jadi',
                        'raw_material_id' => null,
                        'product_variant_id' => $pv->id,
                    ],
                    [
                        'stok_saat_ini' => $simulatedStock,
                    ]
                );
            }
        }
    }
}
