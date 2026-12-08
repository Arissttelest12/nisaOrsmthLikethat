<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('product_variants', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_id')->constrained('products')->onDelete('restrict');
            $table->string('ukuran_kemasan', 20);
            $table->string('sku', 40)->unique()->comment('kode unik produk, contoh: ABN-AYM-100G');
            $table->decimal('harga_jual', 14, 2);
            $table->decimal('stok_saat_ini', 12, 2)->default(0);
            $table->decimal('stok_minimum', 12, 2)->default(0);
            $table->decimal('stok_maksimum', 12, 2)->default(0);
            $table->timestamps();
            $table->softDeletes();
        });

        // Add check constraint for non-negative stock on MySQL
        if (DB::getDriverName() === 'mysql') {
            DB::statement('ALTER TABLE product_variants ADD CONSTRAINT chk_pv_stok_nonneg CHECK (stok_saat_ini >= 0)');
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('product_variants');
    }
};
