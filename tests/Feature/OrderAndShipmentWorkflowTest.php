<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\ProductionBatch;
use App\Models\User;
use App\Services\OrderService;
use App\Services\ShipmentService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class OrderAndShipmentWorkflowTest extends TestCase
{
    use RefreshDatabase;

    protected User $distribusiUser;
    protected Customer $customer;
    protected ProductVariant $variant;
    protected OrderService $orderService;
    protected ShipmentService $shipmentService;

    protected function setUp(): void
    {
        parent::setUp();

        $this->orderService = app(OrderService::class);
        $this->shipmentService = app(ShipmentService::class);

        $this->distribusiUser = User::create([
            'nama' => 'Staf Distribusi Test',
            'email' => 'distribusi.test@siabon.id',
            'password' => bcrypt('password'),
            'role' => 'staf_distribusi',
            'aktif' => true,
        ]);

        $this->customer = Customer::create([
            'nama_pelanggan' => 'Toko Mitra Cianjur',
            'tipe_pelanggan' => 'toko_oleh_oleh',
            'alamat' => 'Jl. Cianjur No. 1',
            'kontak' => '0812345678',
        ]);

        $product = Product::create([
            'nama_produk' => 'Abon Ayam Gurih',
            'kategori' => 'abon',
        ]);

        $this->variant = ProductVariant::create([
            'product_id' => $product->id,
            'ukuran_kemasan' => '250g',
            'sku' => 'ABN-AYM-250G-TEST',
            'harga_jual' => 60000.00,
            'stok_saat_ini' => 100.00,
            'stok_minimum' => 15.00,
            'stok_maksimum' => 200.00,
        ]);

        // Create a valid QC passed batch
        ProductionBatch::create([
            'product_variant_id' => $this->variant->id,
            'user_id' => $this->distribusiUser->id,
            'kode_batch' => 'BTC-20260904-999',
            'tanggal_produksi' => '2026-09-04',
            'jumlah_dihasilkan' => 100,
            'tanggal_kedaluwarsa' => '2027-03-04',
            'status_qc' => 'lolos',
        ]);
    }

    public function test_order_creation_takes_price_snapshot_and_does_not_deduct_stock(): void
    {
        $order = $this->orderService->createOrder([
            'customer_id' => $this->customer->id,
            'tanggal_order' => '2026-09-04',
            'items' => [
                ['product_variant_id' => $this->variant->id, 'jumlah' => 20],
            ],
        ], $this->distribusiUser);

        $this->assertDatabaseHas('orders', [
            'id' => $order->id,
            'status_order' => 'baru',
            'total_harga' => 1200000.00, // 20 * 60.000
        ]);

        // Item price is snapshotted
        $this->assertDatabaseHas('order_items', [
            'order_id' => $order->id,
            'product_variant_id' => $this->variant->id,
            'jumlah' => 20,
            'harga_satuan' => 60000.00,
            'subtotal' => 1200000.00,
        ]);

        // Variant stock must NOT be deducted at order creation
        $this->variant->refresh();
        $this->assertEquals(100.00, (float) $this->variant->stok_saat_ini);
    }

    public function test_order_cancellation_does_not_touch_stock(): void
    {
        $order = $this->orderService->createOrder([
            'customer_id' => $this->customer->id,
            'tanggal_order' => '2026-09-04',
            'items' => [
                ['product_variant_id' => $this->variant->id, 'jumlah' => 15],
            ],
        ], $this->distribusiUser);

        $this->orderService->cancelOrder($order, 'Permintaan dibatalkan oleh toko');

        $this->assertEquals('dibatalkan', $order->fresh()->status_order);
        $this->variant->refresh();
        $this->assertEquals(100.00, (float) $this->variant->stok_saat_ini);
    }

    public function test_confirm_delivered_deducts_stock_and_records_movement(): void
    {
        $order = $this->orderService->createOrder([
            'customer_id' => $this->customer->id,
            'tanggal_order' => '2026-09-04',
            'items' => [
                ['product_variant_id' => $this->variant->id, 'jumlah' => 30],
            ],
        ], $this->distribusiUser);

        $shipment = $this->shipmentService->createShipment($order, [
            'kurir' => 'Kurir Internal Karwati',
            'tanggal_kirim' => '2026-09-04',
        ], $this->distribusiUser);

        $this->assertEquals('dikirim', $order->fresh()->status_order);
        $this->assertEquals(100.00, (float) $this->variant->fresh()->stok_saat_ini); // Still not deducted

        // Delivery Confirmation
        $this->shipmentService->confirmDelivered($shipment, $this->distribusiUser);

        $this->assertEquals('diterima', $shipment->fresh()->status_pengiriman);
        $this->assertEquals('selesai', $order->fresh()->status_order);

        // Stock must now be deducted
        $this->variant->refresh();
        $this->assertEquals(70.00, (float) $this->variant->stok_saat_ini); // 100 - 30

        // Product stock movement ledger must be recorded
        $this->assertDatabaseHas('product_stock_movements', [
            'product_variant_id' => $this->variant->id,
            'order_id' => $order->id,
            'jenis_transaksi' => 'keluar',
            'jumlah' => 30.00,
            'stok_sebelum' => 100.00,
            'stok_sesudah' => 70.00,
        ]);
    }
}
