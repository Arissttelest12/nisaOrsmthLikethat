<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('customers', function (Blueprint $table) {
            $table->id();
            $table->string('nama_pelanggan', 150);
            $table->enum('tipe_pelanggan', ['retail_langsung', 'minimarket', 'toko_oleh_oleh', 'distributor'])->default('retail_langsung');
            $table->string('alamat', 255)->nullable();
            $table->string('kontak', 50)->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index('tipe_pelanggan', 'idx_customers_tipe');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('customers');
    }
};
