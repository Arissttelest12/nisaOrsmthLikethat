<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class UserManagementTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->create([
            'nama' => 'Admin Utama',
            'email' => 'admin.manage@siabon.id',
            'role' => 'administrator',
            'aktif' => true,
        ]);
    }

    public function test_non_admin_roles_receive_403_on_user_management_endpoints(): void
    {
        $target = User::factory()->create(['role' => 'admin_gudang']);

        foreach (['manajer', 'admin_gudang', 'kepala_produksi', 'staf_distribusi'] as $role) {
            $actor = User::factory()->create(['role' => $role, 'aktif' => true]);

            $this->actingAs($actor)->get('/users')->assertForbidden();
            $this->actingAs($actor)->post('/users', [
                'nama' => 'Baru',
                'email' => "baru.{$role}@siabon.id",
                'role' => 'admin_gudang',
                'password' => 'Password123',
                'password_confirmation' => 'Password123',
            ])->assertForbidden();
            $this->actingAs($actor)->patch("/users/{$target->id}", [
                'nama' => 'Ubah',
                'email' => $target->email,
                'role' => 'kepala_produksi',
            ])->assertForbidden();
            $this->actingAs($actor)->patch("/users/{$target->id}/toggle-active")->assertForbidden();
            $this->actingAs($actor)->patch("/users/{$target->id}/reset-password", [
                'password' => 'Password123',
                'password_confirmation' => 'Password123',
            ])->assertForbidden();
        }
    }

    public function test_admin_can_create_user_and_weak_password_is_rejected(): void
    {
        $this->actingAs($this->admin)->get('/users')->assertOk();

        $weakResponse = $this->actingAs($this->admin)->post('/users', [
            'nama' => 'Staf Baru',
            'email' => 'staf.baru@siabon.id',
            'role' => 'kepala_produksi',
            'password' => 'lemah',
            'password_confirmation' => 'lemah',
        ]);
        $weakResponse->assertSessionHasErrors('password');
        $this->assertDatabaseMissing('users', ['email' => 'staf.baru@siabon.id']);

        $okResponse = $this->actingAs($this->admin)->post('/users', [
            'nama' => 'Staf Produksi Baru',
            'email' => 'staf.baru@siabon.id',
            'role' => 'kepala_produksi',
            'password' => 'Produksi123',
            'password_confirmation' => 'Produksi123',
        ]);
        $okResponse->assertRedirect(route('users.index'));
        $this->assertDatabaseHas('users', [
            'email' => 'staf.baru@siabon.id',
            'role' => 'kepala_produksi',
            'aktif' => true,
        ]);
    }

    public function test_admin_can_update_role_toggle_active_and_reset_password(): void
    {
        $target = User::factory()->create([
            'nama' => 'User Target',
            'email' => 'target@siabon.id',
            'role' => 'admin_gudang',
            'aktif' => true,
        ]);

        // Update role to kepala_produksi
        $this->actingAs($this->admin)
            ->patch("/users/{$target->id}", [
                'nama' => 'User Target Updated',
                'email' => 'target@siabon.id',
                'role' => 'kepala_produksi',
            ])
            ->assertRedirect(route('users.index'));

        $this->assertSame('kepala_produksi', $target->fresh()->role);

        // Deactivate target
        $this->actingAs($this->admin)
            ->patch("/users/{$target->id}/toggle-active")
            ->assertRedirect(route('users.index'));
        $this->assertFalse($target->fresh()->aktif);

        // Reactivate target
        $this->actingAs($this->admin)
            ->patch("/users/{$target->id}/toggle-active")
            ->assertRedirect(route('users.index'));
        $this->assertTrue($target->fresh()->aktif);

        // Reset password
        $this->actingAs($this->admin)
            ->patch("/users/{$target->id}/reset-password", [
                'password' => 'ResetPass99',
                'password_confirmation' => 'ResetPass99',
            ])
            ->assertRedirect(route('users.index'));
        $this->assertTrue(Hash::check('ResetPass99', $target->fresh()->password));
    }

    public function test_admin_cannot_deactivate_self(): void
    {
        $response = $this->actingAs($this->admin)
            ->patch("/users/{$this->admin->id}/toggle-active");

        $response->assertForbidden();
        $this->assertTrue($this->admin->fresh()->aktif);
    }
}
