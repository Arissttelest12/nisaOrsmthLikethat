<?php

namespace App\Listeners;

use App\Events\StockLevelChanged;
use App\Services\StockAlertService;

class EvaluateStockAlert
{
    public function __construct(
        protected StockAlertService $stockAlertService
    ) {}

    public function handle(StockLevelChanged $event): void
    {
        $this->stockAlertService->evaluate($event->item);
    }
}
