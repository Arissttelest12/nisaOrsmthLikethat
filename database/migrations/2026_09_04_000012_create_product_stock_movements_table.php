<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('product_stock_movements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_variant_id')->constrained('product_variants')->onDelete('restrict');
            $table->foreignId('production_batch_id')->nullable()->constrained('production_batches')->onDelete('restrict');
            $table->foreignId('order_id')->nullable()->constrained('orders')->onDelete('restrict');
            $table->foreignId('user_id')->constrained('users')->onDelete('restrict');
            $table->enum('jenis_transaksi', ['masuk', 'keluar']);
            $table->decimal('jumlah', 12, 2);
            $table->decimal('stok_sebelum', 12, 2);
            $table->decimal('stok_sesudah', 12, 2);
            $table->date('tanggal');
            $table->timestamp('created_at')->useCurrent();

            $table->index('tanggal', 'idx_psm_tanggal');
            $table->index(['product_variant_id', 'tanggal'], 'idx_psm_variant_tanggal');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('product_stock_movements');
    }
};
