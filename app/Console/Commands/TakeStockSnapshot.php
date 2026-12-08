<?php

namespace App\Console\Commands;

use App\Models\DailyStockSnapshot;
use App\Models\ProductVariant;
use App\Models\RawMaterial;
use Illuminate\Console\Command;
use Illuminate\Support\Carbon;

class TakeStockSnapshot extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'stock:snapshot {--date= : The snapshot date (YYYY-MM-DD), defaults to today}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Ambil snapshot harian stok bahan baku dan produk jadi untuk analisis tren';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $date = $this->option('date') ?: Carbon::today()->format('Y-m-d');
        $this->info("Mengambil snapshot stok untuk tanggal: {$date}");

        $rawMaterials = RawMaterial::all();
        $variants = ProductVariant::all();
        $count = 0;

        foreach ($rawMaterials as $rm) {
            DailyStockSnapshot::updateOrCreate(
                [
                    'snapshot_date' => $date,
                    'tipe_item' => 'bahan_baku',
                    'raw_material_id' => $rm->id,
                    'product_variant_id' => null,
                ],
                [
                    'stok_saat_ini' => $rm->stok_saat_ini,
                ]
            );
            $count++;
        }

        foreach ($variants as $pv) {
            DailyStockSnapshot::updateOrCreate(
                [
                    'snapshot_date' => $date,
                    'tipe_item' => 'produk_jadi',
                    'raw_material_id' => null,
                    'product_variant_id' => $pv->id,
                ],
                [
                    'stok_saat_ini' => $pv->stok_saat_ini,
                ]
            );
            $count++;
        }

        $this->info("Berhasil menyimpan {$count} snapshot stok ke daily_stock_snapshots.");
        return Command::SUCCESS;
    }
}
