<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('stock_alerts', function (Blueprint $table) {
            $table->id();
            $table->enum('tipe_item', ['bahan_baku', 'produk_jadi']);
            $table->foreignId('raw_material_id')->nullable()->constrained('raw_materials')->onDelete('restrict');
            $table->foreignId('product_variant_id')->nullable()->constrained('product_variants')->onDelete('restrict');
            $table->enum('tipe_alert', ['stok_minimum', 'stok_maksimum']);
            $table->decimal('stok_saat_alert', 12, 2);
            $table->dateTime('waktu_alert')->useCurrent();
            $table->boolean('sudah_ditangani')->default(false);
            $table->foreignId('ditangani_oleh')->nullable()->constrained('users')->onDelete('set null');
            $table->dateTime('waktu_ditangani')->nullable();

            $table->index('sudah_ditangani', 'idx_alerts_ditangani');
            $table->index('waktu_alert', 'idx_alerts_waktu');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('stock_alerts');
    }
};
