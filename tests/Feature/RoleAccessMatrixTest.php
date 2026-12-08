<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\Order;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\ProductionBatch;
use App\Models\RawMaterial;
use App\Models\Shipment;
use App\Models\Supplier;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RoleAccessMatrixTest extends TestCase
{
    use RefreshDatabase;

    /** @var array<string, User> */
    protected array $users = [];
    protected Supplier $supplier;
    protected RawMaterial $rawMaterial;
    protected Product $product;
    protected ProductVariant $variant;
    protected ProductionBatch $batch;
    protected Customer $customer;
    protected Order $order;
    protected Shipment $shipment;

    protected function setUp(): void
    {
        parent::setUp();

        foreach (['administrator', 'manajer', 'admin_gudang', 'kepala_produksi', 'staf_distribusi'] as $role) {
            $this->users[$role] = User::factory()->create([
                'email' => "{$role}.matrix@siabon.id",
                'role' => $role,
                'aktif' => true,
            ]);
        }

        $this->supplier = Supplier::create([
            'nama_pemasok' => 'Pemasok Matrix',
            'kontak' => '0811111111',
            'alamat' => 'Cianjur',
            'status' => 'aktif',
        ]);

        $this->rawMaterial = RawMaterial::create([
            'nama_bahan' => 'Daging Sapi Matrix',
            'satuan' => 'kg',
            'stok_saat_ini' => 200,
            'stok_minimum' => 20,
            'stok_maksimum' => 500,
        ]);

        $this->product = Product::create([
            'nama_produk' => 'Abon Sapi Matrix',
            'kategori' => 'abon',
        ]);

        $this->variant = ProductVariant::create([
            'product_id' => $this->product->id,
            'ukuran_kemasan' => '100g',
            'sku' => 'MTX-100G',
            'harga_jual' => 35000,
            'stok_saat_ini' => 100,
            'stok_minimum' => 10,
            'stok_maksimum' => 300,
        ]);

        $this->batch = ProductionBatch::create([
            'product_variant_id' => $this->variant->id,
            'user_id' => $this->users['kepala_produksi']->id,
            'kode_batch' => 'BTC-MTX-001',
            'tanggal_produksi' => '2026-09-04',
            'jumlah_dihasilkan' => 50,
            'tanggal_kedaluwarsa' => '2027-03-04',
            'status_qc' => 'menunggu',
        ]);

        $this->customer = Customer::create([
            'nama_pelanggan' => 'Toko Matrix',
            'tipe_pelanggan' => 'toko_oleh_oleh',
            'alamat' => 'Cianjur',
            'kontak' => '0822222222',
        ]);

        $this->order = Order::create([
            'customer_id' => $this->customer->id,
            'user_id' => $this->users['staf_distribusi']->id,
            'kode_order' => 'ORD-MTX-001',
            'tanggal_order' => '2026-09-04',
            'status_order' => 'baru',
            'total_harga' => 350000,
        ]);

        $this->shipment = Shipment::create([
            'order_id' => $this->order->id,
            'user_id' => $this->users['staf_distribusi']->id,
            'no_surat_jalan' => 'SJ-MTX-001',
            'kurir' => 'Kurir Matrix',
            'tanggal_kirim' => '2026-09-04',
            'status_pengiriman' => 'dikirim',
        ]);
    }

    public function test_all_roles_can_read_operational_modules(): void
    {
        foreach ($this->users as $role => $user) {
            $this->actingAs($user)->get('/suppliers')->assertOk();
            $this->actingAs($user)->get('/raw-materials')->assertOk();
            $this->actingAs($user)->get('/products')->assertOk();
            $this->actingAs($user)->get('/production')->assertOk();
            $this->actingAs($user)->get("/production/{$this->batch->id}")->assertOk();
            $this->actingAs($user)->get('/customers')->assertOk();
            $this->actingAs($user)->get('/orders')->assertOk();
            $this->actingAs($user)->get("/orders/{$this->order->id}")->assertOk();
            $this->actingAs($user)->get('/shipments')->assertOk();
            $this->actingAs($user)->get("/shipments/{$this->shipment->id}")->assertOk();
        }
    }

    public function test_gudang_module_write_matrix(): void
    {
        $allowed = ['administrator', 'admin_gudang'];
        $denied = ['manajer', 'kepala_produksi', 'staf_distribusi'];

        foreach ($allowed as $index => $role) {
            $user = $this->users[$role];

            $this->actingAs($user)->post('/suppliers', [
                'nama_pemasok' => "Pemasok Baru {$role}",
                'kontak' => '08123',
                'status' => 'aktif',
            ])->assertRedirect();

            $this->actingAs($user)->post('/raw-materials', [
                'nama_bahan' => "Bahan Baru {$role}",
                'satuan' => 'kg',
                'stok_minimum' => 5,
                'stok_maksimum' => 50,
            ])->assertRedirect();

            $this->actingAs($user)->post('/raw-materials/movement', [
                'raw_material_id' => $this->rawMaterial->id,
                'jenis_transaksi' => 'masuk',
                'jumlah' => 5,
                'tanggal' => '2026-09-05',
            ])->assertRedirect();

            $this->actingAs($user)->post('/products', [
                'nama_produk' => "Produk Baru {$role}",
                'kategori' => 'abon',
            ])->assertRedirect();

            $this->actingAs($user)->post('/products/variants', [
                'product_id' => $this->product->id,
                'ukuran_kemasan' => '250g',
                'sku' => "SKU-{$index}-250",
                'harga_jual' => 60000,
                'stok_minimum' => 10,
                'stok_maksimum' => 100,
            ])->assertRedirect();
        }

        foreach ($denied as $role) {
            $user = $this->users[$role];

            $this->actingAs($user)->post('/suppliers', [
                'nama_pemasok' => 'Ditolak',
                'status' => 'aktif',
            ])->assertForbidden();

            $this->actingAs($user)->put("/suppliers/{$this->supplier->id}", [
                'nama_pemasok' => 'Ditolak',
                'status' => 'aktif',
            ])->assertForbidden();

            $this->actingAs($user)->delete("/suppliers/{$this->supplier->id}")->assertForbidden();

            $this->actingAs($user)->post('/raw-materials', [
                'nama_bahan' => 'Ditolak',
                'satuan' => 'kg',
                'stok_minimum' => 5,
                'stok_maksimum' => 50,
            ])->assertForbidden();

            $this->actingAs($user)->post('/raw-materials/movement', [
                'raw_material_id' => $this->rawMaterial->id,
                'jenis_transaksi' => 'masuk',
                'jumlah' => 5,
                'tanggal' => '2026-09-05',
            ])->assertForbidden();

            $this->actingAs($user)->post('/products', [
                'nama_produk' => 'Ditolak',
                'kategori' => 'abon',
            ])->assertForbidden();

            $this->actingAs($user)->post('/products/variants', [
                'product_id' => $this->product->id,
                'ukuran_kemasan' => '500g',
                'sku' => 'DENIED-500',
                'harga_jual' => 100000,
                'stok_minimum' => 5,
                'stok_maksimum' => 50,
            ])->assertForbidden();
        }
    }

    public function test_production_and_qc_module_write_matrix(): void
    {
        $allowed = ['administrator', 'kepala_produksi'];
        $denied = ['manajer', 'admin_gudang', 'staf_distribusi'];

        foreach ($allowed as $role) {
            $user = $this->users[$role];

            $this->actingAs($user)->get('/production/create')->assertOk();
            $this->actingAs($user)->post('/production', [
                'product_variant_id' => $this->variant->id,
                'tanggal_produksi' => '2026-09-05',
                'jumlah_dihasilkan' => 10,
                'tanggal_kedaluwarsa' => '2027-03-05',
                'status_qc' => 'menunggu',
                'materials' => [
                    ['raw_material_id' => $this->rawMaterial->id, 'jumlah_dipakai' => 2],
                ],
            ])->assertRedirect();
        }

        // Kepala produksi can update QC
        $this->actingAs($this->users['kepala_produksi'])
            ->patch("/production/{$this->batch->id}/qc", [
                'status_qc' => 'lolos',
                'catatan_qc' => 'Lolos uji',
            ])
            ->assertRedirect();

        foreach ($denied as $role) {
            $user = $this->users[$role];

            $this->actingAs($user)->get('/production/create')->assertForbidden();
            $this->actingAs($user)->post('/production', [
                'product_variant_id' => $this->variant->id,
                'tanggal_produksi' => '2026-09-05',
                'jumlah_dihasilkan' => 10,
                'tanggal_kedaluwarsa' => '2027-03-05',
                'status_qc' => 'menunggu',
                'materials' => [
                    ['raw_material_id' => $this->rawMaterial->id, 'jumlah_dipakai' => 2],
                ],
            ])->assertForbidden();

            $this->actingAs($user)->patch("/production/{$this->batch->id}/qc", [
                'status_qc' => 'lolos',
            ])->assertForbidden();
        }
    }

    public function test_distribution_module_write_matrix(): void
    {
        $allowed = ['administrator', 'staf_distribusi'];
        $denied = ['manajer', 'admin_gudang', 'kepala_produksi'];

        foreach ($allowed as $role) {
            $user = $this->users[$role];

            $this->actingAs($user)->post('/customers', [
                'nama_pelanggan' => "Pelanggan {$role}",
                'tipe_pelanggan' => 'minimarket',
            ])->assertRedirect();

            $this->actingAs($user)->get('/orders/create')->assertOk();
            $this->actingAs($user)->post('/orders', [
                'customer_id' => $this->customer->id,
                'tanggal_order' => '2026-09-05',
                'items' => [
                    ['product_variant_id' => $this->variant->id, 'jumlah' => 2],
                ],
            ])->assertRedirect();
        }

        foreach ($denied as $role) {
            $user = $this->users[$role];

            $this->actingAs($user)->post('/customers', [
                'nama_pelanggan' => 'Ditolak',
                'tipe_pelanggan' => 'minimarket',
            ])->assertForbidden();

            $this->actingAs($user)->delete("/customers/{$this->customer->id}")->assertForbidden();

            $this->actingAs($user)->get('/orders/create')->assertForbidden();
            $this->actingAs($user)->post('/orders', [
                'customer_id' => $this->customer->id,
                'tanggal_order' => '2026-09-05',
                'items' => [
                    ['product_variant_id' => $this->variant->id, 'jumlah' => 2],
                ],
            ])->assertForbidden();

            $this->actingAs($user)->patch("/orders/{$this->order->id}/status", [
                'status' => 'diverifikasi',
            ])->assertForbidden();

            $this->actingAs($user)->patch("/orders/{$this->order->id}/cancel")->assertForbidden();

            $this->actingAs($user)->get("/shipments/create/{$this->order->id}")->assertForbidden();
            $this->actingAs($user)->post("/shipments/{$this->order->id}", [
                'kurir' => 'Ditolak',
                'tanggal_kirim' => '2026-09-05',
            ])->assertForbidden();

            $this->actingAs($user)->patch("/shipments/{$this->shipment->id}/confirm")->assertForbidden();
        }
    }

    public function test_reports_and_audit_trail_access_matrix(): void
    {
        foreach (['administrator', 'manajer'] as $role) {
            $user = $this->users[$role];

            $this->actingAs($user)->get('/reports')->assertOk();
            $this->actingAs($user)->get('/audit-logs')->assertOk();
            $this->actingAs($user)->getJson('/api/reports/stock-status')->assertOk();
        }

        foreach (['admin_gudang', 'kepala_produksi', 'staf_distribusi'] as $role) {
            $user = $this->users[$role];

            $this->actingAs($user)->get('/reports')->assertForbidden();
            $this->actingAs($user)->get('/reports/export/stock-excel')->assertForbidden();
            $this->actingAs($user)->get('/reports/export/sales-excel')->assertForbidden();
            $this->actingAs($user)->get('/reports/export/stock-pdf')->assertForbidden();
            $this->actingAs($user)->get('/audit-logs')->assertForbidden();
            $this->actingAs($user)->getJson('/api/reports/stock-status')->assertForbidden();
        }
    }
}
