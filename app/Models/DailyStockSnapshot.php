<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DailyStockSnapshot extends Model
{
    use HasFactory;

    public $timestamps = false;

    protected $fillable = [
        'snapshot_date',
        'tipe_item',
        'raw_material_id',
        'product_variant_id',
        'stok_saat_ini',
    ];

    protected function casts(): array
    {
        return [
            'snapshot_date' => 'date',
            'stok_saat_ini' => 'decimal:2',
            'created_at' => 'datetime',
        ];
    }

    public function rawMaterial(): BelongsTo
    {
        return $this->belongsTo(RawMaterial::class);
    }

    public function productVariant(): BelongsTo
    {
        return $this->belongsTo(ProductVariant::class);
    }
}
