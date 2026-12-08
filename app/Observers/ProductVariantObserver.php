<?php

namespace App\Observers;

use App\Events\StockLevelChanged;
use App\Models\ProductVariant;

class ProductVariantObserver
{
    public function created(ProductVariant $productVariant): void
    {
        event(new StockLevelChanged($productVariant, 'produk_jadi'));
    }

    public function updated(ProductVariant $productVariant): void
    {
        if ($productVariant->wasChanged('stok_saat_ini') || $productVariant->wasChanged('stok_minimum') || $productVariant->wasChanged('stok_maksimum')) {
            event(new StockLevelChanged($productVariant, 'produk_jadi'));
        }
    }
}
