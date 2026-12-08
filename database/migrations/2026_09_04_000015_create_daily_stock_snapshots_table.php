<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('daily_stock_snapshots', function (Blueprint $table) {
            $table->id();
            $table->date('snapshot_date');
            $table->enum('tipe_item', ['bahan_baku', 'produk_jadi']);
            $table->foreignId('raw_material_id')->nullable()->constrained('raw_materials')->onDelete('restrict');
            $table->foreignId('product_variant_id')->nullable()->constrained('product_variants')->onDelete('restrict');
            $table->decimal('stok_saat_ini', 12, 2);
            $table->timestamp('created_at')->useCurrent();

            $table->unique(['snapshot_date', 'tipe_item', 'raw_material_id', 'product_variant_id'], 'uq_snapshot_per_hari');
            $table->index('snapshot_date', 'idx_snapshot_date');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('daily_stock_snapshots');
    }
};
