<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('raw_materials', function (Blueprint $table) {
            $table->id();
            $table->string('nama_bahan', 100);
            $table->string('satuan', 20)->default('kg');
            $table->decimal('stok_saat_ini', 12, 2)->default(0);
            $table->decimal('stok_minimum', 12, 2)->default(0);
            $table->decimal('stok_maksimum', 12, 2)->default(0);
            $table->timestamps();
            $table->softDeletes();
        });

        // Add check constraint for non-negative stock on MySQL
        if (DB::getDriverName() === 'mysql') {
            DB::statement('ALTER TABLE raw_materials ADD CONSTRAINT chk_rm_stok_nonneg CHECK (stok_saat_ini >= 0)');
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('raw_materials');
    }
};
