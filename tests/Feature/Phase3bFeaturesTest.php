<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\Customer;
use App\Models\Order;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\RawMaterial;
use App\Models\RawMaterialMovement;
use App\Models\Shipment;
use App\Models\StockAlert;
use App\Models\Supplier;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class Phase3bFeaturesTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;
    protected User $manajer;
    protected User $gudang;
    protected User $produksi;
    protected User $distribusi;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->create(['role' => 'administrator', 'aktif' => true]);
        $this->manajer = User::factory()->create(['role' => 'manajer', 'aktif' => true]);
        $this->gudang = User::factory()->create(['role' => 'admin_gudang', 'aktif' => true]);
        $this->produksi = User::factory()->create(['role' => 'kepala_produksi', 'aktif' => true]);
        $this->distribusi = User::factory()->create(['role' => 'staf_distribusi', 'aktif' => true]);
    }

    public function test_unused_master_data_can_be_deleted_and_audit_logged(): void
    {
        $supplier = Supplier::create(['nama_pemasok' => 'Pemasok Bebas', 'status' => 'aktif']);
        $rawMaterial = RawMaterial::create([
            'nama_bahan' => 'Bahan Bebas',
            'satuan' => 'kg',
            'stok_saat_ini' => 0,
            'stok_minimum' => 5,
            'stok_maksimum' => 50,
        ]);
        $product = Product::create(['nama_produk' => 'Produk Bebas', 'kategori' => 'abon']);
        $variant = ProductVariant::create([
            'product_id' => $product->id,
            'ukuran_kemasan' => '100g',
            'sku' => 'FREE-100G',
            'harga_jual' => 30000,
            'stok_saat_ini' => 0,
            'stok_minimum' => 5,
            'stok_maksimum' => 50,
        ]);
        $customer = Customer::create(['nama_pelanggan' => 'Pelanggan Bebas', 'tipe_pelanggan' => 'retail_langsung']);

        // Cannot delete product while it still has variants
        $this->actingAs($this->gudang)->delete("/products/{$product->id}")
            ->assertRedirect(route('products.index'))
            ->assertSessionHas('error');
        $this->assertNotSoftDeleted($product);

        // Delete variant first, then product
        $this->actingAs($this->gudang)->delete("/products/variants/{$variant->id}")
            ->assertRedirect(route('products.index'))
            ->assertSessionHas('success');
        $this->assertSoftDeleted($variant);

        $this->actingAs($this->gudang)->delete("/products/{$product->id}")
            ->assertRedirect(route('products.index'))
            ->assertSessionHas('success');
        $this->assertSoftDeleted($product);

        $this->actingAs($this->gudang)->delete("/suppliers/{$supplier->id}")->assertRedirect(route('suppliers.index'));
        $this->assertSoftDeleted($supplier);

        $this->actingAs($this->gudang)->delete("/raw-materials/{$rawMaterial->id}")->assertRedirect(route('raw-materials.index'));
        $this->assertSoftDeleted($rawMaterial);

        $this->actingAs($this->distribusi)->delete("/customers/{$customer->id}")->assertRedirect(route('customers.index'));
        $this->assertSoftDeleted($customer);

        // Audit logs recorded delete actions
        $this->assertDatabaseHas('audit_logs', ['auditable_type' => ProductVariant::class, 'auditable_id' => $variant->id, 'aksi' => 'delete']);
        $this->assertDatabaseHas('audit_logs', ['auditable_type' => Product::class, 'auditable_id' => $product->id, 'aksi' => 'delete']);
        $this->assertDatabaseHas('audit_logs', ['auditable_type' => Supplier::class, 'auditable_id' => $supplier->id, 'aksi' => 'delete']);
        $this->assertDatabaseHas('audit_logs', ['auditable_type' => RawMaterial::class, 'auditable_id' => $rawMaterial->id, 'aksi' => 'delete']);
        $this->assertDatabaseHas('audit_logs', ['auditable_type' => Customer::class, 'auditable_id' => $customer->id, 'aksi' => 'delete']);
    }

    public function test_master_data_used_in_transactions_cannot_be_deleted(): void
    {
        $supplier = Supplier::create(['nama_pemasok' => 'Pemasok Terpakai', 'status' => 'aktif']);
        $rawMaterial = RawMaterial::create([
            'nama_bahan' => 'Bahan Terpakai',
            'satuan' => 'kg',
            'stok_saat_ini' => 50,
            'stok_minimum' => 5,
            'stok_maksimum' => 100,
        ]);
        RawMaterialMovement::create([
            'raw_material_id' => $rawMaterial->id,
            'supplier_id' => $supplier->id,
            'user_id' => $this->gudang->id,
            'jenis_transaksi' => 'masuk',
            'jumlah' => 50,
            'stok_sebelum' => 0,
            'stok_sesudah' => 50,
            'tanggal' => now()->toDateString(),
        ]);

        $product = Product::create(['nama_produk' => 'Produk Terpakai', 'kategori' => 'abon']);
        $variant = ProductVariant::create([
            'product_id' => $product->id,
            'ukuran_kemasan' => '100g',
            'sku' => 'USED-100G',
            'harga_jual' => 30000,
            'stok_saat_ini' => 50,
            'stok_minimum' => 5,
            'stok_maksimum' => 100,
        ]);

        $customer = Customer::create(['nama_pelanggan' => 'Pelanggan Terpakai', 'tipe_pelanggan' => 'minimarket']);
        $order = Order::create([
            'customer_id' => $customer->id,
            'user_id' => $this->distribusi->id,
            'kode_order' => 'ORD-USED-1',
            'tanggal_order' => now()->toDateString(),
            'status_order' => 'baru',
            'total_harga' => 30000,
        ]);
        $order->items()->create([
            'product_variant_id' => $variant->id,
            'jumlah' => 1,
            'harga_satuan' => 30000,
            'subtotal' => 30000,
        ]);

        $this->actingAs($this->gudang)->delete("/suppliers/{$supplier->id}")->assertSessionHas('error');
        $this->actingAs($this->gudang)->delete("/raw-materials/{$rawMaterial->id}")->assertSessionHas('error');
        $this->actingAs($this->gudang)->delete("/products/variants/{$variant->id}")->assertSessionHas('error');
        $this->actingAs($this->distribusi)->delete("/customers/{$customer->id}")->assertSessionHas('error');

        $this->assertNotSoftDeleted($supplier);
        $this->assertNotSoftDeleted($rawMaterial);
        $this->assertNotSoftDeleted($variant);
        $this->assertNotSoftDeleted($customer);
    }

    public function test_stock_alert_resolve_policy_and_action(): void
    {
        $rawMaterial = RawMaterial::create([
            'nama_bahan' => 'Bahan Alert',
            'satuan' => 'kg',
            'stok_saat_ini' => 2,
            'stok_minimum' => 10,
            'stok_maksimum' => 50,
        ]);

        $alert = StockAlert::create([
            'tipe_item' => 'bahan_baku',
            'raw_material_id' => $rawMaterial->id,
            'tipe_alert' => 'stok_minimum',
            'stok_saat_alert' => 2,
            'waktu_alert' => now(),
            'sudah_ditangani' => false,
        ]);

        // staf_distribusi is forbidden (403)
        $this->actingAs($this->distribusi)
            ->patch("/stock-alerts/{$alert->id}/resolve")
            ->assertForbidden();
        $this->assertFalse($alert->fresh()->sudah_ditangani);

        // admin_gudang can mark as resolved
        $this->actingAs($this->gudang)
            ->from('/dashboard')
            ->patch("/stock-alerts/{$alert->id}/resolve")
            ->assertRedirect('/dashboard')
            ->assertSessionHas('success');

        $fresh = $alert->fresh();
        $this->assertTrue($fresh->sudah_ditangani);
        $this->assertSame($this->gudang->id, $fresh->ditangani_oleh);
        $this->assertNotNull($fresh->waktu_ditangani);
    }

    public function test_excel_and_pdf_exports_return_valid_binary_documents(): void
    {
        $customer = Customer::create(['nama_pelanggan' => 'Toko Export', 'tipe_pelanggan' => 'toko_oleh_oleh']);
        $order = Order::create([
            'customer_id' => $customer->id,
            'user_id' => $this->distribusi->id,
            'kode_order' => 'ORD-EXP-1',
            'tanggal_order' => now()->toDateString(),
            'status_order' => 'dikirim',
            'total_harga' => 60000,
        ]);
        $shipment = Shipment::create([
            'order_id' => $order->id,
            'user_id' => $this->distribusi->id,
            'no_surat_jalan' => 'SJ-EXP-1',
            'kurir' => 'Kurir Export',
            'tanggal_kirim' => now()->toDateString(),
            'status_pengiriman' => 'dikirim',
        ]);

        $stockExcel = $this->actingAs($this->manajer)->get('/reports/export/stock-excel');
        $stockExcel->assertOk();
        $this->assertStringStartsWith('PK', file_get_contents($stockExcel->getFile()->getPathname()));

        $salesExcel = $this->actingAs($this->manajer)->get('/reports/export/sales-excel');
        $salesExcel->assertOk();
        $this->assertStringStartsWith('PK', file_get_contents($salesExcel->getFile()->getPathname()));

        $stockPdf = $this->actingAs($this->manajer)->get('/reports/export/stock-pdf');
        $stockPdf->assertOk();
        $this->assertStringStartsWith('%PDF-', $stockPdf->getContent());

        $shipmentPdf = $this->actingAs($this->distribusi)->get("/shipments/{$shipment->id}/pdf");
        $shipmentPdf->assertOk();
        $this->assertStringStartsWith('%PDF-', $shipmentPdf->getContent());
    }
}
