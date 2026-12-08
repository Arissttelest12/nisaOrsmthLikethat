<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('shipments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->unique()->constrained('orders')->onDelete('restrict');
            $table->foreignId('user_id')->constrained('users')->onDelete('restrict');
            $table->string('no_surat_jalan', 30)->unique()->comment('format: SJ-YYYYMMDD-###');
            $table->string('kurir', 100);
            $table->date('tanggal_kirim')->nullable();
            $table->date('tanggal_diterima')->nullable();
            $table->enum('status_pengiriman', ['dijadwalkan', 'dikirim', 'diterima', 'gagal'])->default('dijadwalkan');
            $table->timestamps();

            $table->index('status_pengiriman', 'idx_shipments_status');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('shipments');
    }
};
