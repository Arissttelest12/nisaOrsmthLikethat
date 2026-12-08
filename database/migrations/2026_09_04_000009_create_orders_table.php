<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('orders', function (Blueprint $table) {
            $table->id();
            $table->foreignId('customer_id')->constrained('customers')->onDelete('restrict');
            $table->foreignId('user_id')->constrained('users')->onDelete('restrict');
            $table->string('kode_order', 30)->unique()->comment('format: ORD-YYYYMMDD-###');
            $table->date('tanggal_order');
            $table->enum('status_order', ['baru', 'diverifikasi', 'diproses', 'dikirim', 'selesai', 'dibatalkan'])->default('baru');
            $table->decimal('total_harga', 14, 2)->default(0);
            $table->string('catatan', 255)->nullable();
            $table->timestamps();

            $table->index('status_order', 'idx_orders_status');
            $table->index(['customer_id', 'tanggal_order'], 'idx_orders_customer_tanggal');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('orders');
    }
};
