<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\Order;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\ProductionBatch;
use App\Models\RawMaterial;
use App\Models\RawMaterialMovement;
use App\Models\Shipment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BusinessRulesP0Test extends TestCase
{
    use RefreshDatabase;

    protected User $admin;
    protected User $gudang;
    protected User $produksi;
    protected User $distribusi;
    protected RawMaterial $daging;
    protected ProductVariant $variant;
    protected Customer $customer;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->create(['role' => 'administrator', 'aktif' => true]);
        $this->gudang = User::factory()->create(['role' => 'admin_gudang', 'aktif' => true]);
        $this->produksi = User::factory()->create(['role' => 'kepala_produksi', 'aktif' => true]);
        $this->distribusi = User::factory()->create(['role' => 'staf_distribusi', 'aktif' => true]);

        $this->daging = RawMaterial::create([
            'nama_bahan' => 'Daging Ayam P0',
            'satuan' => 'kg',
            'stok_saat_ini' => 100,
            'stok_minimum' => 10,
            'stok_maksimum' => 500,
        ]);

        $product = Product::create([
            'nama_produk' => 'Abon Ayam P0',
            'kategori' => 'abon',
        ]);

        $this->variant = ProductVariant::create([
            'product_id' => $product->id,
            'ukuran_kemasan' => '100g',
            'sku' => 'P0-AYM-100G',
            'harga_jual' => 30000,
            'stok_saat_ini' => 10,
            'stok_minimum' => 5,
            'stok_maksimum' => 200,
        ]);

        $this->customer = Customer::create([
            'nama_pelanggan' => 'Pelanggan P0',
            'tipe_pelanggan' => 'toko_oleh_oleh',
        ]);
    }

    public function test_b1_qc_cannot_be_changed_after_final_and_new_batch_ignores_input_status(): void
    {
        // Even if input sends status_qc=lolos, new batch must start as 'menunggu'
        $createResponse = $this->actingAs($this->produksi)->post('/production', [
            'product_variant_id' => $this->variant->id,
            'tanggal_produksi' => '2026-09-05',
            'jumlah_dihasilkan' => 100,
            'tanggal_kedaluwarsa' => '2027-03-05',
            'status_qc' => 'lolos',
            'materials' => [
                ['raw_material_id' => $this->daging->id, 'jumlah_dipakai' => 10],
            ],
        ]);
        $createResponse->assertRedirect();

        $batch = ProductionBatch::latest('id')->firstOrFail();
        $this->assertSame('menunggu', $batch->status_qc);
        $this->assertEquals(10.0, (float) $this->variant->fresh()->stok_saat_ini);

        // First QC decision: menunggu -> lolos (adds 100, stock becomes 110)
        $this->actingAs($this->produksi)->patch("/production/{$batch->id}/qc", [
            'status_qc' => 'lolos',
            'catatan_qc' => 'Lolos pertama',
        ])->assertRedirect();

        $this->assertSame('lolos', $batch->fresh()->status_qc);
        $this->assertEquals(110.0, (float) $this->variant->fresh()->stok_saat_ini);

        // Attempting lolos -> ditolak -> lolos must be rejected and never double stock
        $this->actingAs($this->produksi)->patch("/production/{$batch->id}/qc", [
            'status_qc' => 'ditolak',
            'catatan_qc' => 'Coba ubah ke ditolak',
        ]);
        $this->assertSame('lolos', $batch->fresh()->status_qc);

        $this->actingAs($this->produksi)->patch("/production/{$batch->id}/qc", [
            'status_qc' => 'lolos',
            'catatan_qc' => 'Coba lolos kedua kali',
        ]);
        $this->assertEquals(110.0, (float) $this->variant->fresh()->stok_saat_ini);
    }

    public function test_b2_shipment_always_starts_as_dikirim_and_confirm_deducts_stock(): void
    {
        $order = Order::create([
            'customer_id' => $this->customer->id,
            'user_id' => $this->distribusi->id,
            'kode_order' => 'ORD-B2-001',
            'tanggal_order' => '2026-09-05',
            'status_order' => 'baru',
            'total_harga' => 150000,
        ]);
        $order->items()->create([
            'product_variant_id' => $this->variant->id,
            'jumlah' => 5,
            'harga_satuan' => 30000,
            'subtotal' => 150000,
        ]);

        // Even if payload tries to inject status_pengiriman=diterima, shipment must start as 'dikirim'
        $response = $this->actingAs($this->distribusi)->post("/shipments/{$order->id}", [
            'kurir' => 'Kurir B2',
            'tanggal_kirim' => '2026-09-05',
            'status_pengiriman' => 'diterima',
        ]);
        $response->assertRedirect();

        $shipment = Shipment::where('order_id', $order->id)->firstOrFail();
        $this->assertSame('dikirim', $shipment->status_pengiriman);
        $this->assertEquals(10.0, (float) $this->variant->fresh()->stok_saat_ini);

        // Confirming delivery deducts stock once
        $this->actingAs($this->distribusi)->patch("/shipments/{$shipment->id}/confirm")
            ->assertRedirect();

        $this->assertSame('diterima', $shipment->fresh()->status_pengiriman);
        $this->assertEquals(5.0, (float) $this->variant->fresh()->stok_saat_ini);
    }

    public function test_b3_orders_reserve_available_stock_and_aggregate_duplicate_variant_items(): void
    {
        // Initial stock = 10. Order 1 requests 8 -> succeeds (available becomes 2).
        $this->actingAs($this->distribusi)->post('/orders', [
            'customer_id' => $this->customer->id,
            'tanggal_order' => '2026-09-05',
            'items' => [
                ['product_variant_id' => $this->variant->id, 'jumlah' => 8],
            ],
        ])->assertRedirect();

        $this->assertDatabaseCount('orders', 1);

        // Order 2 requests 8 -> exceeds remaining available stock (2), must be rejected!
        $resp2 = $this->actingAs($this->distribusi)->from('/orders/create')->post('/orders', [
            'customer_id' => $this->customer->id,
            'tanggal_order' => '2026-09-05',
            'items' => [
                ['product_variant_id' => $this->variant->id, 'jumlah' => 8],
            ],
        ]);
        $resp2->assertSessionHas('error');
        $this->assertDatabaseCount('orders', 1);

        // Order 3 splits same variant into 2+2 (=4 > 2 available) -> must also be rejected!
        $resp3 = $this->actingAs($this->distribusi)->from('/orders/create')->post('/orders', [
            'customer_id' => $this->customer->id,
            'tanggal_order' => '2026-09-05',
            'items' => [
                ['product_variant_id' => $this->variant->id, 'jumlah' => 2],
                ['product_variant_id' => $this->variant->id, 'jumlah' => 2],
            ],
        ]);
        $resp3->assertSessionHas('error');
        $this->assertDatabaseCount('orders', 1);
    }

    public function test_b4_order_status_cannot_move_backward_from_dikirim(): void
    {
        $order = Order::create([
            'customer_id' => $this->customer->id,
            'user_id' => $this->distribusi->id,
            'kode_order' => 'ORD-B4-001',
            'tanggal_order' => '2026-09-05',
            'status_order' => 'dikirim',
            'total_harga' => 60000,
        ]);

        $response = $this->actingAs($this->distribusi)
            ->from("/orders/{$order->id}")
            ->patch("/orders/{$order->id}/status", [
                'status' => 'baru',
            ]);

        $this->assertSame('dikirim', $order->fresh()->status_order);
        $this->assertTrue($response->isRedirect() || $response->status() === 422);
    }

    public function test_b5_updating_raw_material_cannot_modify_stock_and_create_logs_initial_movement(): void
    {
        // Creating a new raw material with initial stock 25 must record a 'masuk' movement
        $this->actingAs($this->gudang)->post('/raw-materials', [
            'nama_bahan' => 'Gula Merah B5',
            'satuan' => 'kg',
            'stok_saat_ini' => 25,
            'stok_minimum' => 5,
            'stok_maksimum' => 100,
        ])->assertRedirect();

        $gula = RawMaterial::where('nama_bahan', 'Gula Merah B5')->firstOrFail();
        $this->assertEquals(25.0, (float) $gula->stok_saat_ini);
        $this->assertDatabaseHas('raw_material_movements', [
            'raw_material_id' => $gula->id,
            'jenis_transaksi' => 'masuk',
            'jumlah' => 25,
            'stok_sebelum' => 0,
            'stok_sesudah' => 25,
        ]);

        // Updating raw material must reject/ignore stok_saat_ini tampering
        $beforeMovements = RawMaterialMovement::where('raw_material_id', $this->daging->id)->count();

        $this->actingAs($this->gudang)->from('/raw-materials')->put("/raw-materials/{$this->daging->id}", [
            'nama_bahan' => 'Daging Ayam P0 Edited',
            'satuan' => 'kg',
            'stok_saat_ini' => 9999,
            'stok_minimum' => 10,
            'stok_maksimum' => 500,
        ]);

        $this->assertEquals(100.0, (float) $this->daging->fresh()->stok_saat_ini);
        $this->assertSame($beforeMovements, RawMaterialMovement::where('raw_material_id', $this->daging->id)->count());
    }

    public function test_b6_outgoing_raw_material_exceeding_stock_returns_form_error_not_500(): void
    {
        $response = $this->actingAs($this->gudang)
            ->from('/raw-materials')
            ->post('/raw-materials/movement', [
                'raw_material_id' => $this->daging->id,
                'jenis_transaksi' => 'keluar',
                'jumlah' => 500, // available: 100
                'tanggal' => '2026-09-05',
            ]);

        $this->assertNotEquals(500, $response->getStatusCode());
        $response->assertRedirect('/raw-materials');
        $response->assertSessionHas('error');
        $this->assertEquals(100.0, (float) $this->daging->fresh()->stok_saat_ini);
    }

    public function test_confirm_delivery_twice_does_not_double_deduct_stock_and_invalid_shipment_order_is_rejected(): void
    {
        $cancelledOrder = Order::create([
            'customer_id' => $this->customer->id,
            'user_id' => $this->distribusi->id,
            'kode_order' => 'ORD-CANCEL-1',
            'tanggal_order' => '2026-09-05',
            'status_order' => 'dibatalkan',
            'total_harga' => 30000,
        ]);

        $this->actingAs($this->distribusi)
            ->from('/shipments')
            ->post("/shipments/{$cancelledOrder->id}", [
                'kurir' => 'Kurir',
                'tanggal_kirim' => '2026-09-05',
            ])
            ->assertSessionHas('error');

        $this->assertDatabaseMissing('shipments', ['order_id' => $cancelledOrder->id]);

        $order = Order::create([
            'customer_id' => $this->customer->id,
            'user_id' => $this->distribusi->id,
            'kode_order' => 'ORD-DUP-CONFIRM',
            'tanggal_order' => '2026-09-05',
            'status_order' => 'baru',
            'total_harga' => 90000,
        ]);
        $order->items()->create([
            'product_variant_id' => $this->variant->id,
            'jumlah' => 3,
            'harga_satuan' => 30000,
            'subtotal' => 90000,
        ]);

        // Forward order status transitions work, backward does not
        $this->actingAs($this->distribusi)->patch("/orders/{$order->id}/status", ['status' => 'diverifikasi'])->assertRedirect();
        $this->assertSame('diverifikasi', $order->fresh()->status_order);

        $this->actingAs($this->distribusi)->patch("/orders/{$order->id}/status", ['status' => 'baru'])->assertRedirect();
        $this->assertSame('diverifikasi', $order->fresh()->status_order);

        $this->actingAs($this->distribusi)->post("/shipments/{$order->id}", [
            'kurir' => 'Kurir',
            'tanggal_kirim' => '2026-09-05',
        ])->assertRedirect();

        $shipment = Shipment::where('order_id', $order->id)->firstOrFail();

        // Confirm delivery twice -> stock deducted only once (10 -> 7)
        $this->actingAs($this->distribusi)->patch("/shipments/{$shipment->id}/confirm")->assertRedirect();
        $this->actingAs($this->distribusi)->patch("/shipments/{$shipment->id}/confirm")->assertRedirect();

        $this->assertEquals(7.0, (float) $this->variant->fresh()->stok_saat_ini);
        $this->assertDatabaseCount('product_stock_movements', 1);

        // Order cannot be cancelled once shipped/completed
        $this->actingAs($this->distribusi)->patch("/orders/{$order->id}/cancel", ['alasan' => 'Telat'])
            ->assertSessionHas('error');
        $this->assertSame('selesai', $order->fresh()->status_order);
    }
}
