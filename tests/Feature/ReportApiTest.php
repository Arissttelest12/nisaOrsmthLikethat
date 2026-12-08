<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ReportApiTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;
    protected User $stafDistribusi;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::create([
            'nama' => 'Admin API Test',
            'email' => 'admin.api@siabon.id',
            'password' => bcrypt('password'),
            'role' => 'administrator',
            'aktif' => true,
        ]);

        $this->stafDistribusi = User::create([
            'nama' => 'Distribusi API Test',
            'email' => 'distribusi.api@siabon.id',
            'password' => bcrypt('password'),
            'role' => 'staf_distribusi',
            'aktif' => true,
        ]);
    }

    public function test_admin_can_access_stock_status_api(): void
    {
        $response = $this->actingAs($this->admin)->getJson('/api/reports/stock-status');

        $response->assertOk()
            ->assertJsonStructure([
                'status',
                'timestamp',
                'data' => [
                    'bahan_baku',
                    'produk_jadi',
                ],
            ]);
    }

    public function test_admin_can_access_sales_summary_api(): void
    {
        $response = $this->actingAs($this->admin)->getJson('/api/reports/sales-summary?days=30');

        $response->assertOk()
            ->assertJsonStructure([
                'status',
                'timestamp',
                'data',
            ]);
    }

    public function test_admin_can_access_stock_trend_api(): void
    {
        $response = $this->actingAs($this->admin)->getJson('/api/reports/stock-trend?days=30');

        $response->assertOk()
            ->assertJsonStructure([
                'status',
                'timestamp',
                'data',
            ]);
    }

    public function test_unauthorized_role_cannot_access_reports_api(): void
    {
        $response = $this->actingAs($this->stafDistribusi)->getJson('/api/reports/stock-status');

        $response->assertForbidden();
    }
}
