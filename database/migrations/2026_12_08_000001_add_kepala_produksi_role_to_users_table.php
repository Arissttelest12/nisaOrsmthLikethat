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

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        DB::table('users')
            ->where('role', 'kepala_produksi')
            ->update(['role' => 'admin_gudang']);

        Schema::table('users', function (Blueprint $table) {
            $table->enum('role', [
                'administrator',
                'manajer',
                'admin_gudang',
                'staf_distribusi',
            ])->default('admin_gudang')->change();
        });
    }
};
