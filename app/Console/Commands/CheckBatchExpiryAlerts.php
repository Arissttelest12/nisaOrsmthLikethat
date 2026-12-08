<?php

namespace App\Console\Commands;

use App\Services\StockAlertService;
use Illuminate\Console\Command;
use Illuminate\Support\Carbon;

class CheckBatchExpiryAlerts extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'stock:check-expiry {--date= : Tanggal acuan pengecekan (YYYY-MM-DD), default hari ini}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Periksa batch produk yang mendekati kedaluwarsa (H-30) atau sudah kedaluwarsa dan buat alert stok';

    /**
     * Execute the console command.
     */
    public function handle(StockAlertService $alertService): int
    {
        $dateOption = $this->option('date');
        $referenceDate = $dateOption ? Carbon::parse($dateOption) : Carbon::today();

        $created = $alertService->evaluateBatchExpiries($referenceDate);

        $this->info("Pemeriksaan kedaluwarsa selesai ({$referenceDate->format('Y-m-d')}): {$created} alert baru dibuat.");

        return Command::SUCCESS;
    }
}
