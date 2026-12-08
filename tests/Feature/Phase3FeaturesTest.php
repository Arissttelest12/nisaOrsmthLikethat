<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\DailyStockSnapshot;
use App\Models\Order;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\ProductionBatch;
use App\Models\RawMaterial;
use App\Models\StockAlert;
use App\Models\User;
use App\Services\OrderService;
use App\Services\ProductionService;
use App\Services\ShipmentService;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class Phase3FeaturesTest extends TestCase
{
    use RefreshDatabase;

    public function test_dashboard_provides_chart_data_directly_for_all_roles_without_api_fetch(): void
    {
        $gudang = User::factory()->create(['role' => 'admin_gudang', 'aktif' => true]);
        $distribusi = User::factory()->create(['role' => 'staf_distribusi', 'aktif' => true]);
        $customer = Customer::create(['nama_pelanggan' => 'Toko Dash', 'tipe_pelanggan' => 'minimarket']);

        Order::create([
            'customer_id' => $customer->id,
            'user_id' => $distribusi->id,
            'kode_order' => 'ORD-DASH-001',
            'tanggal_order' => Carbon::today()->format('Y-m-d'),
            'status_order' => 'baru',
            'total_harga' => 250000,
        ]);

        foreach ([$gudang, $distribusi] as $user) {
            $response = $this->actingAs($user)->get('/dashboard');
            $response->assertOk();
            $response->assertDontSee('/api/reports/sales-summary');
            $response->assertSee('250000');
            $response->assertViewHas('salesChartData', function (array $chartData) {
                return count($chartData['labels']) === 1
                    && ! str_contains($chartData['labels'][0], '00:00:00')
                    && $chartData['totals'][0] === 250000.0;
            });
        }
    }

    public function test_shipment_deducts_batches_using_fefo_and_blocks_expired_batches(): void
    {
        $produksi = User::factory()->create(['role' => 'kepala_produksi', 'aktif' => true]);
        $distribusi = User::factory()->create(['role' => 'staf_distribusi', 'aktif' => true]);
        $customer = Customer::create(['nama_pelanggan' => 'Toko FEFO', 'tipe_pelanggan' => 'distributor']);

        $daging = RawMaterial::create([
            'nama_bahan' => 'Daging FEFO',
            'satuan' => 'kg',
            'stok_saat_ini' => 200,
            'stok_minimum' => 10,
            'stok_maksimum' => 500,
        ]);

        $product = Product::create(['nama_produk' => 'Abon Sapi FEFO', 'kategori' => 'abon']);
        $variant = ProductVariant::create([
            'product_id' => $product->id,
            'ukuran_kemasan' => '100g',
            'sku' => 'FEFO-100G',
            'harga_jual' => 38000,
            'stok_saat_ini' => 0,
            'stok_minimum' => 5,
            'stok_maksimum' => 200,
        ]);

        $prodService = app(ProductionService::class);
        $orderService = app(OrderService::class);
        $shipmentService = app(ShipmentService::class);

        // Batch 1: expired yesterday (10 pcs) -> must NEVER be shipped
        $expiredBatch = ProductionBatch::create([
            'product_variant_id' => $variant->id,
            'user_id' => $produksi->id,
            'kode_batch' => 'BTC-EXP-001',
            'tanggal_produksi' => Carbon::today()->subDays(190)->format('Y-m-d'),
            'jumlah_dihasilkan' => 10,
            'sisa_stok' => 10,
            'tanggal_kedaluwarsa' => Carbon::today()->subDay()->format('Y-m-d'),
            'status_qc' => 'lolos',
        ]);
        $variant->update(['stok_saat_ini' => 10]);

        // Ordering when only expired batch exists must fail
        $respExpired = $this->actingAs($distribusi)->from('/orders/create')->post('/orders', [
            'customer_id' => $customer->id,
            'tanggal_order' => Carbon::today()->format('Y-m-d'),
            'items' => [['product_variant_id' => $variant->id, 'jumlah' => 5]],
        ]);
        $respExpired->assertSessionHas('error');

        // Batch 2 (earlier expiry: +20 days, 15 pcs) & Batch 3 (later expiry: +90 days, 20 pcs)
        $batchSoon = $prodService->createBatch([
            'product_variant_id' => $variant->id,
            'tanggal_produksi' => Carbon::today()->subDays(5)->format('Y-m-d'),
            'jumlah_dihasilkan' => 15,
            'tanggal_kedaluwarsa' => Carbon::today()->addDays(20)->format('Y-m-d'),
            'materials' => [['raw_material_id' => $daging->id, 'jumlah_dipakai' => 5]],
        ], $produksi);
        $prodService->updateQcStatus($batchSoon, 'lolos', 'OK', $produksi);

        $batchLater = $prodService->createBatch([
            'product_variant_id' => $variant->id,
            'tanggal_produksi' => Carbon::today()->subDays(2)->format('Y-m-d'),
            'jumlah_dihasilkan' => 20,
            'tanggal_kedaluwarsa' => Carbon::today()->addDays(90)->format('Y-m-d'),
            'materials' => [['raw_material_id' => $daging->id, 'jumlah_dipakai' => 5]],
        ], $produksi);
        $prodService->updateQcStatus($batchLater, 'lolos', 'OK', $produksi);

        // Variant physical stock = 10 (expired) + 15 + 20 = 45, but non-expired eligible = 35.
        // Ordering 40 (> 35 eligible) must fail even though stok_saat_ini is 45!
        $respOverEligible = $this->actingAs($distribusi)->from('/orders/create')->post('/orders', [
            'customer_id' => $customer->id,
            'tanggal_order' => Carbon::today()->format('Y-m-d'),
            'items' => [['product_variant_id' => $variant->id, 'jumlah' => 40]],
        ]);
        $respOverEligible->assertSessionHas('error');

        // Order 20 pcs -> FEFO must consume 15 from batchSoon and 5 from batchLater, leaving expiredBatch untouched at 10
        $order = $orderService->createOrder([
            'customer_id' => $customer->id,
            'tanggal_order' => Carbon::today()->format('Y-m-d'),
            'items' => [['product_variant_id' => $variant->id, 'jumlah' => 20]],
        ], $distribusi);

        $shipment = $shipmentService->createShipment($order, [
            'kurir' => 'Kurir FEFO',
            'tanggal_kirim' => Carbon::today()->format('Y-m-d'),
        ], $distribusi);

        $shipmentService->confirmDelivered($shipment, $distribusi);

        $this->assertEquals(10.0, (float) $expiredBatch->fresh()->sisa_stok);
        $this->assertEquals(0.0, (float) $batchSoon->fresh()->sisa_stok);
        $this->assertEquals(15.0, (float) $batchLater->fresh()->sisa_stok);
        $this->assertEquals(25.0, (float) $variant->fresh()->stok_saat_ini);

        $this->assertDatabaseHas('product_stock_movements', [
            'order_id' => $order->id,
            'production_batch_id' => $batchSoon->id,
            'jenis_transaksi' => 'keluar',
            'jumlah' => 15.0,
        ]);
        $this->assertDatabaseHas('product_stock_movements', [
            'order_id' => $order->id,
            'production_batch_id' => $batchLater->id,
            'jenis_transaksi' => 'keluar',
            'jumlah' => 5.0,
        ]);
    }

    public function test_daily_expiry_command_creates_h30_and_expired_alerts_without_duplicates(): void
    {
        $produksi = User::factory()->create(['role' => 'kepala_produksi', 'aktif' => true]);
        $product = Product::create(['nama_produk' => 'Gepuk Sapi Alert', 'kategori' => 'gepuk']);
        $variant = ProductVariant::create([
            'product_id' => $product->id,
            'ukuran_kemasan' => '250g',
            'sku' => 'GPK-EXP-250G',
            'harga_jual' => 85000,
            'stok_saat_ini' => 50,
            'stok_minimum' => 5,
            'stok_maksimum' => 200,
        ]);

        $nearBatch = ProductionBatch::create([
            'product_variant_id' => $variant->id,
            'user_id' => $produksi->id,
            'kode_batch' => 'BTC-H15',
            'tanggal_produksi' => Carbon::today()->subDays(165)->format('Y-m-d'),
            'jumlah_dihasilkan' => 20,
            'sisa_stok' => 20,
            'tanggal_kedaluwarsa' => Carbon::today()->addDays(15)->format('Y-m-d'),
            'status_qc' => 'lolos',
        ]);

        $expiredBatch = ProductionBatch::create([
            'product_variant_id' => $variant->id,
            'user_id' => $produksi->id,
            'kode_batch' => 'BTC-LEWAT',
            'tanggal_produksi' => Carbon::today()->subDays(185)->format('Y-m-d'),
            'jumlah_dihasilkan' => 10,
            'sisa_stok' => 10,
            'tanggal_kedaluwarsa' => Carbon::today()->subDays(2)->format('Y-m-d'),
            'status_qc' => 'lolos',
        ]);

        $safeBatch = ProductionBatch::create([
            'product_variant_id' => $variant->id,
            'user_id' => $produksi->id,
            'kode_batch' => 'BTC-AMAN',
            'tanggal_produksi' => Carbon::today()->format('Y-m-d'),
            'jumlah_dihasilkan' => 20,
            'sisa_stok' => 20,
            'tanggal_kedaluwarsa' => Carbon::today()->addDays(120)->format('Y-m-d'),
            'status_qc' => 'lolos',
        ]);

        $this->artisan('stock:check-expiry')->assertSuccessful();
        // Run twice to ensure idempotency (no duplicate active alerts)
        $this->artisan('stock:check-expiry')->assertSuccessful();

        $this->assertSame(1, StockAlert::where('production_batch_id', $nearBatch->id)
            ->where('tipe_alert', 'akan_kedaluwarsa')
            ->where('sudah_ditangani', false)
            ->count());

        $this->assertSame(1, StockAlert::where('production_batch_id', $expiredBatch->id)
            ->where('tipe_alert', 'kedaluwarsa')
            ->where('sudah_ditangani', false)
            ->count());

        $this->assertSame(0, StockAlert::where('production_batch_id', $safeBatch->id)->count());
    }

    public function test_seeder_populates_abon_gepuk_ayam_sapi_variants_snapshots_and_critical_alerts(): void
    {
        config(['app.seed_password' => 'SiAbon2026!']);
        $this->seed(DatabaseSeeder::class);

        $this->assertDatabaseHas('products', ['kategori' => 'abon', 'nama_produk' => 'Abon Sapi Asli Cianjur']);
        $this->assertDatabaseHas('products', ['kategori' => 'gepuk', 'nama_produk' => 'Gepuk Ayam Gurih Cianjur']);
        $this->assertDatabaseHas('products', ['kategori' => 'gepuk', 'nama_produk' => 'Gepuk Sapi Khas Cianjur']);

        foreach (['100g', '250g', '500g'] as $size) {
            $this->assertDatabaseHas('product_variants', ['ukuran_kemasan' => $size]);
        }

        $this->assertGreaterThanOrEqual(14, DailyStockSnapshot::distinct()->count('snapshot_date'));
        $this->assertGreaterThanOrEqual(5, Order::count());
        $this->assertGreaterThanOrEqual(1, StockAlert::where('sudah_ditangani', false)->count());
    }
}
