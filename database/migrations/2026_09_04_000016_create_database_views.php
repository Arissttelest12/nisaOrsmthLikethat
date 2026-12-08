<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $isSqlite = DB::getDriverName() === 'sqlite';
        $createPrefix = $isSqlite ? 'CREATE VIEW' : 'CREATE OR REPLACE VIEW';

        if ($isSqlite) {
            DB::statement("DROP VIEW IF EXISTS v_status_stok_bahan_baku;");
            DB::statement("DROP VIEW IF EXISTS v_status_stok_produk;");
            DB::statement("DROP VIEW IF EXISTS v_ringkasan_penjualan_harian;");
        }

        DB::statement("
            {$createPrefix} v_status_stok_bahan_baku AS
            SELECT
                rm.id, rm.nama_bahan, rm.satuan, rm.stok_saat_ini, rm.stok_minimum, rm.stok_maksimum,
                CASE
                    WHEN rm.stok_saat_ini < rm.stok_minimum THEN 'kritis'
                    WHEN rm.stok_saat_ini > rm.stok_maksimum THEN 'overstock'
                    ELSE 'aman'
                END AS status_stok
            FROM raw_materials rm
            WHERE rm.deleted_at IS NULL;
        ");

        DB::statement("
            {$createPrefix} v_status_stok_produk AS
            SELECT
                pv.id, p.nama_produk, pv.ukuran_kemasan, pv.sku, pv.stok_saat_ini, pv.stok_minimum, pv.stok_maksimum,
                CASE
                    WHEN pv.stok_saat_ini < pv.stok_minimum THEN 'kritis'
                    WHEN pv.stok_saat_ini > pv.stok_maksimum THEN 'overstock'
                    ELSE 'aman'
                END AS status_stok
            FROM product_variants pv
            JOIN products p ON p.id = pv.product_id
            WHERE pv.deleted_at IS NULL AND p.deleted_at IS NULL;
        ");

        DB::statement("
            {$createPrefix} v_ringkasan_penjualan_harian AS
            SELECT
                o.tanggal_order,
                COUNT(DISTINCT o.id) AS jumlah_order,
                SUM(o.total_harga) AS total_penjualan
            FROM orders o
            WHERE o.status_order != 'dibatalkan'
            GROUP BY o.tanggal_order;
        ");
    }

    public function down(): void
    {
        DB::statement("DROP VIEW IF EXISTS v_ringkasan_penjualan_harian;");
        DB::statement("DROP VIEW IF EXISTS v_status_stok_produk;");
        DB::statement("DROP VIEW IF EXISTS v_status_stok_bahan_baku;");
    }
};
