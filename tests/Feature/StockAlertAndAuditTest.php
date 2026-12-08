<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\RawMaterial;
use App\Models\StockAlert;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StockAlertAndAuditTest extends TestCase
{
    use RefreshDatabase;

    public function test_stock_level_changed_triggers_alert_when_below_minimum(): void
    {
        $material = RawMaterial::create([
            'nama_bahan' => 'Bawang Goreng',
            'satuan' => 'kg',
            'stok_saat_ini' => 50.00,
            'stok_minimum' => 20.00,
            'stok_maksimum' => 100.00,
        ]);

        // Drop stock below minimum
        $material->stok_saat_ini = 15.00;
        $material->save();

        $this->assertDatabaseHas('stock_alerts', [
            'raw_material_id' => $material->id,
            'tipe_alert' => 'stok_minimum',
            'sudah_ditangani' => false,
        ]);

        // Restock above minimum
        $material->stok_saat_ini = 45.00;
        $material->save();

        $this->assertDatabaseHas('stock_alerts', [
            'raw_material_id' => $material->id,
            'sudah_ditangani' => true,
        ]);
    }

    public function test_model_changes_create_audit_logs(): void
    {
        $admin = User::create([
            'nama' => 'Admin Audit Test',
            'email' => 'admin.audit@siabon.id',
            'password' => bcrypt('password'),
            'role' => 'administrator',
            'aktif' => true,
        ]);

        $this->actingAs($admin);

        $material = RawMaterial::create([
            'nama_bahan' => 'Kacang Bumbu',
            'satuan' => 'kg',
            'stok_saat_ini' => 20.00,
            'stok_minimum' => 5.00,
            'stok_maksimum' => 40.00,
        ]);

        $this->assertDatabaseHas('audit_logs', [
            'auditable_type' => RawMaterial::class,
            'auditable_id' => $material->id,
            'aksi' => 'create',
        ]);

        $material->update(['nama_bahan' => 'Kacang Bumbu Sangrai']);

        $this->assertDatabaseHas('audit_logs', [
            'auditable_type' => RawMaterial::class,
            'auditable_id' => $material->id,
            'aksi' => 'update',
        ]);
    }
}
