<?php

namespace Tests\Feature;

use App\Exceptions\InsufficientStockException;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\RawMaterial;
use App\Models\User;
use App\Services\ProductionService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProductionWorkflowTest extends TestCase
{
    use RefreshDatabase;

    protected User $gudangUser;
    protected RawMaterial $daging;
    protected RawMaterial $bumbu;
    protected ProductVariant $variant;
    protected ProductionService $service;

    protected function setUp(): void
    {
        parent::setUp();

        $this->service = app(ProductionService::class);

        $this->gudangUser = User::create([
            'nama' => 'Admin Gudang Test',
            'email' => 'gudang.test@siabon.id',
            'password' => bcrypt('password'),
            'role' => 'admin_gudang',
            'aktif' => true,
        ]);

        $this->daging = RawMaterial::create([
            'nama_bahan' => 'Daging Ayam Fillet',
            'satuan' => 'kg',
            'stok_saat_ini' => 100.00,
            'stok_minimum' => 20.00,
            'stok_maksimum' => 200.00,
        ]);

        $this->bumbu = RawMaterial::create([
            'nama_bahan' => 'Bumbu Racik',
            'satuan' => 'kg',
            'stok_saat_ini' => 30.00,
            'stok_minimum' => 5.00,
            'stok_maksimum' => 50.00,
        ]);

        $product = Product::create([
            'nama_produk' => 'Abon Ayam Original',
            'kategori' => 'abon',
        ]);

        $this->variant = ProductVariant::create([
            'product_id' => $product->id,
            'ukuran_kemasan' => '100g',
            'sku' => 'ABN-AYM-TEST-100G',
            'harga_jual' => 30000.00,
            'stok_saat_ini' => 50.00,
            'stok_minimum' => 10.00,
            'stok_maksimum' => 150.00,
        ]);
    }

    public function test_create_batch_deducts_raw_materials_and_logs_movements(): void
    {
        $batch = $this->service->createBatch([
            'product_variant_id' => $this->variant->id,
            'tanggal_produksi' => '2026-09-04',
            'jumlah_dihasilkan' => 100,
            'tanggal_kedaluwarsa' => '2027-03-04',
            'status_qc' => 'menunggu',
            'materials' => [
                ['raw_material_id' => $this->daging->id, 'jumlah_dipakai' => 25.00],
                ['raw_material_id' => $this->bumbu->id, 'jumlah_dipakai' => 5.00],
            ],
        ], $this->gudangUser);

        $this->assertDatabaseHas('production_batches', [
            'id' => $batch->id,
            'status_qc' => 'menunggu',
        ]);

        // Raw material stock must be deducted
        $this->daging->refresh();
        $this->bumbu->refresh();
        $this->assertEquals(75.00, (float) $this->daging->stok_saat_ini);
        $this->assertEquals(25.00, (float) $this->bumbu->stok_saat_ini);

        // Raw material movements must be recorded with exact snapshots
        $this->assertDatabaseHas('raw_material_movements', [
            'raw_material_id' => $this->daging->id,
            'jenis_transaksi' => 'keluar',
            'jumlah' => 25.00,
            'stok_sebelum' => 100.00,
            'stok_sesudah' => 75.00,
        ]);

        // Variant stock must NOT be added yet while status_qc is 'menunggu'
        $this->variant->refresh();
        $this->assertEquals(50.00, (float) $this->variant->stok_saat_ini);
    }

    public function test_create_batch_throws_exception_when_stock_insufficient(): void
    {
        $this->expectException(InsufficientStockException::class);

        $this->service->createBatch([
            'product_variant_id' => $this->variant->id,
            'tanggal_produksi' => '2026-09-04',
            'jumlah_dihasilkan' => 1000,
            'tanggal_kedaluwarsa' => '2027-03-04',
            'status_qc' => 'menunggu',
            'materials' => [
                ['raw_material_id' => $this->daging->id, 'jumlah_dipakai' => 150.00], // available: 100
            ],
        ], $this->gudangUser);
    }

    public function test_qc_approval_adds_product_stock_and_logs_movement(): void
    {
        $batch = $this->service->createBatch([
            'product_variant_id' => $this->variant->id,
            'tanggal_produksi' => '2026-09-04',
            'jumlah_dihasilkan' => 80,
            'tanggal_kedaluwarsa' => '2027-03-04',
            'status_qc' => 'menunggu',
            'materials' => [
                ['raw_material_id' => $this->daging->id, 'jumlah_dipakai' => 20.00],
            ],
        ], $this->gudangUser);

        // Approve QC
        $this->service->updateQcStatus($batch, 'lolos', 'Mutu prima lolos uji lab', $this->gudangUser);

        $this->variant->refresh();
        $this->assertEquals(130.00, (float) $this->variant->stok_saat_ini); // 50 + 80

        $this->assertDatabaseHas('product_stock_movements', [
            'product_variant_id' => $this->variant->id,
            'production_batch_id' => $batch->id,
            'jenis_transaksi' => 'masuk',
            'jumlah' => 80.00,
            'stok_sebelum' => 50.00,
            'stok_sesudah' => 130.00,
        ]);
    }
}
