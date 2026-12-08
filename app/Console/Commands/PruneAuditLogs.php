<?php

namespace App\Console\Commands;

use App\Models\AuditLog;
use Illuminate\Console\Command;
use Illuminate\Support\Carbon;

class PruneAuditLogs extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'audit:prune {--days=90 : Hapus log audit yang lebih lama dari jumlah hari ini}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Membersihkan entri audit log lama sesuai retensi hari yang ditentukan';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $days = max(1, (int) $this->option('days'));
        $cutoff = Carbon::now()->subDays($days);

        $deleted = AuditLog::where('created_at', '<', $cutoff)->delete();

        $this->info("Berhasil menghapus {$deleted} entri audit log yang lebih lama dari {$days} hari.");

        return Command::SUCCESS;
    }
}
