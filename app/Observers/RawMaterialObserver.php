<?php

namespace App\Observers;

use App\Events\StockLevelChanged;
use App\Models\RawMaterial;

class RawMaterialObserver
{
    public function created(RawMaterial $rawMaterial): void
    {
        event(new StockLevelChanged($rawMaterial, 'bahan_baku'));
    }

    public function updated(RawMaterial $rawMaterial): void
    {
        if ($rawMaterial->wasChanged('stok_saat_ini') || $rawMaterial->wasChanged('stok_minimum') || $rawMaterial->wasChanged('stok_maksimum')) {
            event(new StockLevelChanged($rawMaterial, 'bahan_baku'));
        }
    }
}
