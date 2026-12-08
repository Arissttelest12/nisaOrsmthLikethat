<?php

namespace Database\Seeders;

use App\Models\Customer;
use App\Models\DailyStockSnapshot;
use App\Models\ProductVariant;
use App\Models\RawMaterial;
use App\Models\Supplier;
use App\Models\User;
use App\Services\OrderService;
use App\Services\ProductionService;
use App\Services\ShipmentService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;

class DemoTransactionSeeder extends Seeder
{
    public function run(): void
    {
        $admin = User::where('role', 'administrator')->first();
        $gudang = User::where('role', 'admin_gudang')->first();
        $distribusi = User::where('role', 'staf_distribusi')->first();

        $daging = RawMaterial::where('nama_bahan', 'like', '%Daging Ayam%')->first();
        $bumbu = RawMaterial::where('nama_bahan', 'like', '%Bumbu%')->first();
        $minyak = RawMaterial::where('nama_bahan', 'like', '%Minyak%')->first();

        $variant100 = ProductVariant::where('sku', 'ABN-AYM-100G')->first();
        $variant250 = ProductVariant::where('sku', 'ABN-AYM-250G')->first();
        $customer = Customer::first();

        $prodService = app(ProductionService::class);
        $orderService = app(OrderService::class);
        $shipmentService = app(ShipmentService::class);

        // 1. Create Production Batch (Lolos QC)
        if ($daging && $bumbu && $variant100 && $gudang) {
            $batch = $prodService->createBatch([
                'product_variant_id' => $variant100->id,
                'tanggal_produksi' => Carbon::today()->subDays(2)->format('Y-m-d'),
                'jumlah_dihasilkan' => 150,
                'tanggal_kedaluwarsa' => Carbon::today()->addMonths(6)->format('Y-m-d'),
                'status_qc' => 'lolos',
                'catatan_qc' => 'Abon renyah keemasan, kadar air < 3%, aroma khas rempah Sunda.',
                'materials' => [
                    ['raw_material_id' => $daging->id, 'jumlah_dipakai' => 40.00],
                    ['raw_material_id' => $bumbu->id, 'jumlah_dipakai' => 10.00],
                ],
            ], $gudang);
        }

        // 2. Create Order & Confirm Delivered Shipment
        if ($customer && $variant100 && $variant250 && $distribusi) {
            $order = $orderService->createOrder([
                'customer_id' => $customer->id,
                'tanggal_order' => Carbon::today()->subDays(1)->format('Y-m-d'),
                'catatan' => 'Pesanan rutin mingguan toko oleh-oleh.',
                'items' => [
                    ['product_variant_id' => $variant100->id, 'jumlah' => 30],
                    ['product_variant_id' => $variant250->id, 'jumlah' => 15],
                ],
            ], $distribusi);

            $shipment = $shipmentService->createShipment($order, [
                'kurir' => 'Armada Pickup Toko Karwati (Pak Ujang)',
                'tanggal_kirim' => Carbon::today()->subDays(1)->format('Y-m-d'),
            ], $distribusi);

            $shipmentService->confirmDelivered($shipment, $distribusi);
        }

        // 3. Populate 7 days of historical snapshots for Chart.js
        $rawMaterials = RawMaterial::all();
        $variants = ProductVariant::all();

        for ($i = 7; $i >= 1; $i--) {
            $date = Carbon::today()->subDays($i)->format('Y-m-d');
            foreach ($rawMaterials as $rm) {
                // Slight simulated variation
                $simulatedStock = max(5, (float) $rm->stok_saat_ini + ($i * 4) - 10);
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
                $simulatedStock = max(10, (float) $pv->stok_saat_ini + ($i * 5) - 15);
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
