<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class SecurityHardeningTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_view_has_no_prefilled_credentials_or_demo_buttons(): void
    {
        $response = $this->get('/login');

        $response->assertOk();
        $response->assertDontSee('admin@siabon.id');
        $response->assertDontSee('value="password"', false);
        $response->assertDontSee('Akses Cepat Demo Akun');
        $response->assertDontSee('fillLogin');
    }

    public function test_inactive_user_cannot_login(): void
    {
        $user = User::factory()->create([
            'aktif' => false,
        ]);

        $response = $this->post('/login', [
            'email' => $user->email,
            'password' => 'password',
        ]);

        $this->assertGuest();
        $response->assertSessionHasErrors('email');
    }

    public function test_login_rate_limits_after_5_failed_attempts_and_throttles_by_ip(): void
    {
        $user = User::factory()->create();

        for ($i = 0; $i < 5; $i++) {
            $this->post('/login', [
                'email' => $user->email,
                'password' => 'WrongPass1',
            ]);
        }

        // 6th attempt with same email+IP triggers LoginRequest rate limiter
        $response = $this->post('/login', [
            'email' => $user->email,
            'password' => 'WrongPass1',
        ]);
        $response->assertSessionHasErrors('email');

        // Additional attempts across different emails from same IP hit route IP throttle (429)
        $hitTooMany = false;
        for ($i = 0; $i < 10; $i++) {
            $ipResp = $this->post('/login', [
                'email' => "other{$i}@siabon.id",
                'password' => 'WrongPass1',
            ]);
            if ($ipResp->getStatusCode() === 429) {
                $hitTooMany = true;
                break;
            }
        }

        $this->assertTrue($hitTooMany, 'Route IP throttle harus memblokir permintaan berlebih dari IP yang sama.');
    }

    public function test_deactivated_authenticated_user_is_logged_out_immediately(): void
    {
        $user = User::factory()->create(['aktif' => true]);

        $this->actingAs($user);
        $this->get('/dashboard')->assertOk();

        // Admin deactivates the user while session is active
        $user->update(['aktif' => false]);

        $response = $this->get('/dashboard');

        $response->assertRedirect(route('login'));
        $this->assertGuest();
    }

    public function test_security_headers_are_present_on_responses(): void
    {
        $response = $this->get('/login');

        $response->assertHeader('X-Frame-Options', 'DENY');
        $response->assertHeader('X-Content-Type-Options', 'nosniff');
        $response->assertHeader('Referrer-Policy', 'same-origin');
    }

    public function test_auditable_excludes_password_and_remember_token(): void
    {
        $user = User::create([
            'nama' => 'Audit User Test',
            'email' => 'audit.user@siabon.id',
            'password' => Hash::make('SecretPass123'),
            'role' => 'admin_gudang',
            'aktif' => true,
            'remember_token' => 'secret-remember-token',
        ]);

        $createLog = AuditLog::where('auditable_type', User::class)
            ->where('auditable_id', $user->id)
            ->where('aksi', 'create')
            ->first();

        $this->assertNotNull($createLog);
        $this->assertArrayNotHasKey('password', $createLog->data_baru);
        $this->assertArrayNotHasKey('remember_token', $createLog->data_baru);

        $user->update([
            'nama' => 'Audit User Updated',
            'password' => Hash::make('NewSecretPass456'),
            'remember_token' => 'another-token',
        ]);

        $updateLog = AuditLog::where('auditable_type', User::class)
            ->where('auditable_id', $user->id)
            ->where('aksi', 'update')
            ->latest('id')
            ->first();

        $this->assertNotNull($updateLog);
        $this->assertArrayNotHasKey('password', $updateLog->data_lama);
        $this->assertArrayNotHasKey('password', $updateLog->data_baru);
        $this->assertArrayNotHasKey('remember_token', $updateLog->data_lama);
        $this->assertArrayNotHasKey('remember_token', $updateLog->data_baru);
        $this->assertSame('Audit User Updated', $updateLog->data_baru['nama']);
    }

    public function test_prune_audit_logs_command_deletes_only_old_records(): void
    {
        $user = User::factory()->create();

        $oldLog = AuditLog::create([
            'user_id' => $user->id,
            'auditable_type' => User::class,
            'auditable_id' => $user->id,
            'aksi' => 'update',
            'data_lama' => ['nama' => 'Lama'],
            'data_baru' => ['nama' => 'Baru'],
        ]);
        // Set created_at directly in DB to 120 days ago
        AuditLog::where('id', $oldLog->id)->update(['created_at' => now()->subDays(120)]);

        $recentLog = AuditLog::create([
            'user_id' => $user->id,
            'auditable_type' => User::class,
            'auditable_id' => $user->id,
            'aksi' => 'update',
            'data_lama' => ['nama' => 'Baru'],
            'data_baru' => ['nama' => 'Terbaru'],
        ]);

        $this->artisan('audit:prune', ['--days' => 90])->assertSuccessful();

        $this->assertDatabaseMissing('audit_logs', ['id' => $oldLog->id]);
        $this->assertDatabaseHas('audit_logs', ['id' => $recentLog->id]);
    }

    public function test_seeder_fails_in_production_when_seed_password_is_empty(): void
    {
        $originalEnv = app()->environment();
        $originalServer = $_SERVER['SEED_PASSWORD'] ?? null;
        $originalEnvVar = $_ENV['SEED_PASSWORD'] ?? null;

        app()->detectEnvironment(fn () => 'production');
        config(['app.seed_password' => null]);
        putenv('SEED_PASSWORD=');
        unset($_SERVER['SEED_PASSWORD'], $_ENV['SEED_PASSWORD']);

        try {
            $this->expectException(\RuntimeException::class);
            app(DatabaseSeeder::class)->run();
        } finally {
            app()->detectEnvironment(fn () => $originalEnv);
            if ($originalServer !== null) {
                $_SERVER['SEED_PASSWORD'] = $originalServer;
            }
            if ($originalEnvVar !== null) {
                $_ENV['SEED_PASSWORD'] = $originalEnvVar;
            }
            config(['app.seed_password' => 'SiAbon2026!']);
        }
    }

    public function test_seeder_creates_all_five_roles_with_seed_password(): void
    {
        config(['app.seed_password' => 'CustomSeed99']);

        $this->seed(DatabaseSeeder::class);

        $this->assertDatabaseHas('users', ['email' => 'admin@siabon.id', 'role' => 'administrator']);
        $this->assertDatabaseHas('users', ['email' => 'manajer@siabon.id', 'role' => 'manajer']);
        $this->assertDatabaseHas('users', ['email' => 'gudang@siabon.id', 'role' => 'admin_gudang']);
        $this->assertDatabaseHas('users', ['email' => 'produksi@siabon.id', 'role' => 'kepala_produksi']);
        $this->assertDatabaseHas('users', ['email' => 'distribusi@siabon.id', 'role' => 'staf_distribusi']);

        $produksi = User::where('email', 'produksi@siabon.id')->first();
        $this->assertTrue(Hash::check('CustomSeed99', $produksi->password));
    }
}
