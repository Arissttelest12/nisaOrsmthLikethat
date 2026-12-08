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

class CrudViewsAuditTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->create([
            'role' => 'administrator',
            'aktif' => true,
        ]);
    }

    public function test_modals_and_forms_are_never_nested_inside_tables_or_tbody(): void
    {
        $supplier = Supplier::create(['nama_pemasok' => 'Pemasok DOM', 'status' => 'aktif']);
        $material = RawMaterial::create([
            'nama_bahan' => 'Bawang DOM',
            'satuan' => 'kg',
            'stok_saat_ini' => 20,
            'stok_minimum' => 5,
            'stok_maksimum' => 100,
        ]);
        $product = Product::create(['nama_produk' => 'Abon DOM', 'kategori' => 'abon']);
        $variant = ProductVariant::create([
            'product_id' => $product->id,
            'ukuran_kemasan' => '100g',
            'sku' => 'DOM-100G',
            'harga_jual' => 30000,
            'stok_saat_ini' => 10,
            'stok_minimum' => 5,
            'stok_maksimum' => 100,
        ]);
        $batch = ProductionBatch::create([
            'product_variant_id' => $variant->id,
            'user_id' => $this->admin->id,
            'kode_batch' => 'BTC-DOM-1',
            'tanggal_produksi' => now()->toDateString(),
            'jumlah_dihasilkan' => 10,
            'tanggal_kedaluwarsa' => now()->addMonths(6)->toDateString(),
            'status_qc' => 'menunggu',
        ]);
        $customer = Customer::create(['nama_pelanggan' => 'Pelanggan DOM', 'tipe_pelanggan' => 'minimarket']);
        $order = Order::create([
            'customer_id' => $customer->id,
            'user_id' => $this->admin->id,
            'kode_order' => 'ORD-DOM-1',
            'tanggal_order' => now()->toDateString(),
            'status_order' => 'baru',
            'total_harga' => 30000,
        ]);
        $shipment = Shipment::create([
            'order_id' => $order->id,
            'user_id' => $this->admin->id,
            'no_surat_jalan' => 'SJ-DOM-1',
            'kurir' => 'Kurir DOM',
            'tanggal_kirim' => now()->toDateString(),
            'status_pengiriman' => 'dikirim',
        ]);

        $urls = [
            '/suppliers',
            '/raw-materials',
            '/products',
            '/customers',
            '/users',
            "/orders/{$order->id}",
            "/production/{$batch->id}",
            "/shipments/{$shipment->id}",
        ];

        foreach ($urls as $url) {
            $html = $this->actingAs($this->admin)->get($url)->assertOk()->getContent();

            $dom = new \DOMDocument();
            libxml_use_internal_errors(true);
            $dom->loadHTML($html);
            libxml_clear_errors();

            $xpath = new \DOMXPath($dom);

            // No modal or form may ever live inside a <table>
            $modalsInTable = $xpath->query('//table//*[contains(concat(" ", normalize-space(@class), " "), " modal ")]');
            $this->assertSame(0, $modalsInTable->length, "Found modal nested inside <table> on {$url}");

            $formsInTable = $xpath->query('//table//form');
            $this->assertSame(0, $formsInTable->length, "Found <form> nested inside <table> on {$url}");

            // Every modal trigger target (#modal...) must exist as an id on the page
            $triggers = $xpath->query('//*[@data-bs-target]');
            foreach ($triggers as $trigger) {
                $target = $trigger->getAttribute('data-bs-target');
                if (str_starts_with($target, '#modal')) {
                    $id = substr($target, 1);
                    $found = $xpath->query("//*[@id='{$id}']");
                    $this->assertSame(1, $found->length, "Missing modal target #{$id} on {$url}");
                }
            }
        }
    }

    public function test_all_master_crud_create_edit_and_delete_endpoints_work(): void
    {
        // 1. Supplier CRUD
        $this->actingAs($this->admin)->post('/suppliers', [
            'nama_pemasok' => 'Pemasok CRUD',
            'kontak' => '081234',
            'alamat' => 'Cianjur',
            'status' => 'aktif',
        ])->assertRedirect(route('suppliers.index'))->assertSessionHas('success');

        $sup = Supplier::where('nama_pemasok', 'Pemasok CRUD')->firstOrFail();

        $this->actingAs($this->admin)->put("/suppliers/{$sup->id}", [
            'nama_pemasok' => 'Pemasok CRUD Updated',
            'kontak' => '085678',
            'alamat' => 'Bandung',
            'status' => 'nonaktif',
        ])->assertRedirect(route('suppliers.index'))->assertSessionHas('success');

        $this->assertDatabaseHas('suppliers', ['id' => $sup->id, 'nama_pemasok' => 'Pemasok CRUD Updated', 'status' => 'nonaktif']);

        $this->actingAs($this->admin)->delete("/suppliers/{$sup->id}")
            ->assertRedirect(route('suppliers.index'))->assertSessionHas('success');
        $this->assertSoftDeleted($sup);

        // 2. Customer CRUD
        $this->actingAs($this->admin)->post('/customers', [
            'nama_pelanggan' => 'Pelanggan CRUD',
            'tipe_pelanggan' => 'minimarket',
            'kontak' => '08111',
            'alamat' => 'Cianjur',
        ])->assertRedirect(route('customers.index'))->assertSessionHas('success');

        $cust = Customer::where('nama_pelanggan', 'Pelanggan CRUD')->firstOrFail();

        $this->actingAs($this->admin)->put("/customers/{$cust->id}", [
            'nama_pelanggan' => 'Pelanggan CRUD Updated',
            'tipe_pelanggan' => 'distributor',
            'kontak' => '08222',
            'alamat' => 'Jakarta',
        ])->assertRedirect(route('customers.index'))->assertSessionHas('success');

        $this->assertDatabaseHas('customers', ['id' => $cust->id, 'nama_pelanggan' => 'Pelanggan CRUD Updated', 'tipe_pelanggan' => 'distributor']);

        $this->actingAs($this->admin)->delete("/customers/{$cust->id}")
            ->assertRedirect(route('customers.index'))->assertSessionHas('success');
        $this->assertSoftDeleted($cust);

        // 3. Raw Material CRUD (initial stock = 0 so it can also be deleted cleanly)
        $this->actingAs($this->admin)->post('/raw-materials', [
            'nama_bahan' => 'Bawang CRUD',
            'satuan' => 'kg',
            'stok_saat_ini' => 0,
            'stok_minimum' => 10,
            'stok_maksimum' => 100,
        ])->assertRedirect(route('raw-materials.index'))->assertSessionHas('success');

        $mat = RawMaterial::where('nama_bahan', 'Bawang CRUD')->firstOrFail();

        $this->actingAs($this->admin)->put("/raw-materials/{$mat->id}", [
            'nama_bahan' => 'Bawang CRUD Updated',
            'satuan' => 'gram',
            'stok_minimum' => 20,
            'stok_maksimum' => 200,
        ])->assertRedirect(route('raw-materials.index'))->assertSessionHas('success');

        $this->assertDatabaseHas('raw_materials', ['id' => $mat->id, 'nama_bahan' => 'Bawang CRUD Updated', 'satuan' => 'gram']);

        $this->actingAs($this->admin)->delete("/raw-materials/{$mat->id}")
            ->assertRedirect(route('raw-materials.index'))->assertSessionHas('success');
        $this->assertSoftDeleted($mat);

        // 4. Product & Variant CRUD
        $this->actingAs($this->admin)->post('/products', [
            'nama_produk' => 'Abon CRUD',
            'kategori' => 'abon',
            'deskripsi' => 'Awal',
        ])->assertRedirect(route('products.index'))->assertSessionHas('success');

        $prod = Product::where('nama_produk', 'Abon CRUD')->firstOrFail();

        $this->actingAs($this->admin)->put("/products/{$prod->id}", [
            'nama_produk' => 'Abon CRUD Updated',
            'kategori' => 'gepuk',
            'deskripsi' => 'Baru',
        ])->assertRedirect(route('products.index'))->assertSessionHas('success');

        $this->assertDatabaseHas('products', ['id' => $prod->id, 'nama_produk' => 'Abon CRUD Updated', 'kategori' => 'gepuk']);

        $this->actingAs($this->admin)->post('/products/variants', [
            'product_id' => $prod->id,
            'ukuran_kemasan' => '100g',
            'sku' => 'CRUD-100G',
            'harga_jual' => 35000,
            'stok_minimum' => 10,
            'stok_maksimum' => 100,
        ])->assertRedirect(route('products.index'))->assertSessionHas('success');

        $var = ProductVariant::where('sku', 'CRUD-100G')->firstOrFail();

        $this->actingAs($this->admin)->put("/products/variants/{$var->id}", [
            'product_id' => $prod->id,
            'ukuran_kemasan' => '250g',
            'sku' => 'CRUD-250G',
            'harga_jual' => 65000,
            'stok_minimum' => 15,
            'stok_maksimum' => 150,
        ])->assertRedirect(route('products.index'))->assertSessionHas('success');

        $this->assertDatabaseHas('product_variants', ['id' => $var->id, 'sku' => 'CRUD-250G', 'ukuran_kemasan' => '250g']);

        $this->actingAs($this->admin)->delete("/products/variants/{$var->id}")
            ->assertRedirect(route('products.index'))->assertSessionHas('success');
        $this->assertSoftDeleted($var);

        $this->actingAs($this->admin)->delete("/products/{$prod->id}")
            ->assertRedirect(route('products.index'))->assertSessionHas('success');
        $this->assertSoftDeleted($prod);
    }
}
