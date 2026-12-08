<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProductionBatchMaterial extends Model
{
    use HasFactory;

    public $timestamps = false;

    protected $fillable = [
        'production_batch_id',
        'raw_material_id',
        'jumlah_dipakai',
    ];

    protected function casts(): array
    {
        return [
            'jumlah_dipakai' => 'decimal:2',
        ];
    }

    public function productionBatch(): BelongsTo
    {
        return $this->belongsTo(ProductionBatch::class);
    }

    public function rawMaterial(): BelongsTo
    {
        return $this->belongsTo(RawMaterial::class);
    }
}
