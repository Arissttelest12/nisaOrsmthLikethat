<?php

namespace App\Events;

use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class StockLevelChanged
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public Model $item;
    public string $tipeItem;

    /**
     * @param Model $item RawMaterial or ProductVariant
     * @param string $tipeItem 'bahan_baku' or 'produk_jadi'
     */
    public function __construct(Model $item, string $tipeItem)
    {
        $this->item = $item;
        $this->tipeItem = $tipeItem;
    }
}
