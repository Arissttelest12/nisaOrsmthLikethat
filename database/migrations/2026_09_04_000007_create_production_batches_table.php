<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('production_batches', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_variant_id')->constrained('product_variants')->onDelete('restrict');
            $table->foreignId('user_id')->constrained('users')->onDelete('restrict');
            $table->string('kode_batch', 30)->unique()->comment('format: BTC-YYYYMMDD-###');
            $table->date('tanggal_produksi');
            $table->decimal('jumlah_dihasilkan', 12, 2);
            $table->date('tanggal_kedaluwarsa');
            $table->enum('status_qc', ['lolos', 'ditolak', 'menunggu'])->default('menunggu');
            $table->string('catatan_qc', 255)->nullable();
            $table->timestamps();

            $table->index('tanggal_produksi', 'idx_batch_tanggal');
            $table->index('tanggal_kedaluwarsa', 'idx_batch_expiry');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('production_batches');
    }
};
