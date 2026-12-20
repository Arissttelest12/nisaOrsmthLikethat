<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('production_batches', function (Blueprint $table) {
            $table->decimal('sisa_stok', 12, 2)->default(0)->after('jumlah_dihasilkan');
            $table->index(['product_variant_id', 'status_qc', 'tanggal_kedaluwarsa'], 'idx_batch_fefo');
        });

        // Backfill sisa_stok for existing QC-passed batches, capped by each variant's current stock (newest expiry kept)
        $variantIds = DB::table('production_batches')
            ->where('status_qc', 'lolos')
            ->distinct()
            ->pluck('product_variant_id');

        foreach ($variantIds as $variantId) {
            $remainingStock = (float) (DB::table('product_variants')->where('id', $variantId)->value('stok_saat_ini') ?? 0);
            $batches = DB::table('production_batches')
                ->where('product_variant_id', $variantId)
                ->where('status_qc', 'lolos')
                ->orderBy('tanggal_kedaluwarsa', 'desc')
                ->orderBy('id', 'desc')
                ->get();

            foreach ($batches as $batch) {
                $alloc = max(0.0, min($remainingStock, (float) $batch->jumlah_dihasilkan));
                DB::table('production_batches')
                    ->where('id', $batch->id)
                    ->update(['sisa_stok' => $alloc]);
                $remainingStock -= $alloc;
            }
        }

        Schema::table('stock_alerts', function (Blueprint $table) {
            $table->foreignId('production_batch_id')
                ->nullable()
                ->after('product_variant_id')
                ->constrained('production_batches')
                ->onDelete('cascade');

            $table->enum('tipe_alert', [
                'stok_minimum',
                'stok_maksimum',
                'akan_kedaluwarsa',
                'kedaluwarsa',
            ])->change();
        });
    }

    public function down(): void
    {
        DB::table('stock_alerts')
            ->whereIn('tipe_alert', ['akan_kedaluwarsa', 'kedaluwarsa'])
            ->delete();

        Schema::table('stock_alerts', function (Blueprint $table) {
            $table->dropForeign(['production_batch_id']);
            $table->dropColumn('production_batch_id');

            $table->enum('tipe_alert', [
                'stok_minimum',
                'stok_maksimum',
            ])->change();
        });

        Schema::table('production_batches', function (Blueprint $table) {
            $table->dropIndex('idx_batch_fefo');
            $table->dropColumn('sisa_stok');
        });
    }
};
