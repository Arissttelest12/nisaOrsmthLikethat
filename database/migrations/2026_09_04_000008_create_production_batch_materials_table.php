<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('production_batch_materials', function (Blueprint $table) {
            $table->id();
            $table->foreignId('production_batch_id')->constrained('production_batches')->onDelete('cascade');
            $table->foreignId('raw_material_id')->constrained('raw_materials')->onDelete('restrict');
            $table->decimal('jumlah_dipakai', 12, 2);

            $table->unique(['production_batch_id', 'raw_material_id'], 'uq_batch_material');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('production_batch_materials');
    }
};
