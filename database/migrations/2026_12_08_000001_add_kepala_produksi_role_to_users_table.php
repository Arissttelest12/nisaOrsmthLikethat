<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (DB::getDriverName() === 'pgsql') {
            DB::statement('ALTER TABLE users DROP CONSTRAINT IF EXISTS users_role_check');
            DB::statement("ALTER TABLE users ADD CONSTRAINT users_role_check CHECK (role IN ('administrator', 'manajer', 'admin_gudang', 'kepala_produksi', 'staf_distribusi'))");
        } else {
            Schema::table('users', function (Blueprint $table) {
                $table->enum('role', [
                    'administrator',
                    'manajer',
                    'admin_gudang',
                    'kepala_produksi',
                    'staf_distribusi',
                ])->default('admin_gudang')->change();
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        DB::table('users')
            ->where('role', 'kepala_produksi')
            ->update(['role' => 'admin_gudang']);

        if (DB::getDriverName() === 'pgsql') {
            DB::statement('ALTER TABLE users DROP CONSTRAINT IF EXISTS users_role_check');
            DB::statement("ALTER TABLE users ADD CONSTRAINT users_role_check CHECK (role IN ('administrator', 'manajer', 'admin_gudang', 'staf_distribusi'))");
        } else {
            Schema::table('users', function (Blueprint $table) {
                $table->enum('role', [
                    'administrator',
                    'manajer',
                    'admin_gudang',
                    'staf_distribusi',
                ])->default('admin_gudang')->change();
            });
        }
    }
};
