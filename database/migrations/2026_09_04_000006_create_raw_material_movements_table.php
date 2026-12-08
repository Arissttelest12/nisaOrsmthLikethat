<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('raw_material_movements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('raw_material_id')->constrained('raw_materials')->onDelete('restrict');
            $table->foreignId('supplier_id')->nullable()->constrained('suppliers')->onDelete('restrict');
            $table->foreignId('user_id')->constrained('users')->onDelete('restrict');
            $table->enum('jenis_transaksi', ['masuk', 'keluar']);
            $table->decimal('jumlah', 12, 2);
            $table->decimal('stok_sebelum', 12, 2)->comment('snapshot stok sebelum transaksi, untuk audit');
            $table->decimal('stok_sesudah', 12, 2)->comment('snapshot stok sesudah transaksi, untuk audit');
            $table->date('tanggal');
            $table->string('catatan_qc', 255)->nullable();
            $table->timestamp('created_at')->useCurrent();

            $table->index('tanggal', 'idx_rmm_tanggal');
            $table->index(['raw_material_id', 'tanggal'], 'idx_rmm_material_tanggal');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('raw_material_movements');
    }
};
