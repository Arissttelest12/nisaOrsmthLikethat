<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StockAlert extends Model
{
    use HasFactory;

    public $timestamps = false;

    protected $fillable = [
        'tipe_item',
        'raw_material_id',
        'product_variant_id',
        'production_batch_id',
        'tipe_alert',
        'stok_saat_alert',
        'waktu_alert',
        'sudah_ditangani',
        'ditangani_oleh',
        'waktu_ditangani',
    ];

    protected function casts(): array
    {
        return [
            'stok_saat_alert' => 'decimal:2',
            'waktu_alert' => 'datetime',
            'sudah_ditangani' => 'boolean',
            'waktu_ditangani' => 'datetime',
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

    public function productionBatch(): BelongsTo
    {
        return $this->belongsTo(ProductionBatch::class);
    }

    public function handler(): BelongsTo
    {
        return $this->belongsTo(User::class, 'ditangani_oleh');
    }
}
