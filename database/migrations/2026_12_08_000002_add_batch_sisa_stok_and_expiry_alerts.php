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
            $table->decimal('sisa_stok', 12, 2)->default(0);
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
                ->constrained('production_batches')
                ->onDelete('cascade');
        });

        if (DB::getDriverName() === 'pgsql') {
            DB::statement('ALTER TABLE stock_alerts DROP CONSTRAINT IF EXISTS stock_alerts_tipe_alert_check');
            DB::statement("ALTER TABLE stock_alerts ADD CONSTRAINT stock_alerts_tipe_alert_check CHECK (tipe_alert IN ('stok_minimum', 'stok_maksimum', 'akan_kedaluwarsa', 'kedaluwarsa'))");
        } else {
            Schema::table('stock_alerts', function (Blueprint $table) {
                $table->enum('tipe_alert', [
                    'stok_minimum',
                    'stok_maksimum',
                    'akan_kedaluwarsa',
                    'kedaluwarsa',
                ])->change();
            });
        }
    }

    public function down(): void
    {
        DB::table('stock_alerts')
            ->whereIn('tipe_alert', ['akan_kedaluwarsa', 'kedaluwarsa'])
            ->delete();

        Schema::table('stock_alerts', function (Blueprint $table) {
            $table->dropForeign(['production_batch_id']);
            $table->dropColumn('production_batch_id');
        });

        if (DB::getDriverName() === 'pgsql') {
            DB::statement('ALTER TABLE stock_alerts DROP CONSTRAINT IF EXISTS stock_alerts_tipe_alert_check');
            DB::statement("ALTER TABLE stock_alerts ADD CONSTRAINT stock_alerts_tipe_alert_check CHECK (tipe_alert IN ('stok_minimum', 'stok_maksimum'))");
        } else {
            Schema::table('stock_alerts', function (Blueprint $table) {
                $table->enum('tipe_alert', [
                    'stok_minimum',
                    'stok_maksimum',
                ])->change();
            });
        }

        Schema::table('production_batches', function (Blueprint $table) {
            $table->dropIndex('idx_batch_fefo');
            $table->dropColumn('sisa_stok');
        });
    }
};
