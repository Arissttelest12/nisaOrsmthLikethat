<?php

namespace App\Models;

use App\Traits\AppendOnlyLedger;
use App\Traits\Auditable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ProductionBatch extends Model
{
    use HasFactory, Auditable, AppendOnlyLedger;

    protected array $ledgerProtected = ['jumlah_dihasilkan', 'kode_batch'];

    protected $fillable = [
        'product_variant_id',
        'user_id',
        'kode_batch',
        'tanggal_produksi',
        'jumlah_dihasilkan',
        'tanggal_kedaluwarsa',
        'status_qc',
        'catatan_qc',
    ];

    protected function casts(): array
    {
        return [
            'jumlah_dihasilkan' => 'decimal:2',
            'tanggal_produksi' => 'date',
            'tanggal_kedaluwarsa' => 'date',
        ];
    }

    public function productVariant(): BelongsTo
    {
        return $this->belongsTo(ProductVariant::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function batchMaterials(): HasMany
    {
        return $this->hasMany(ProductionBatchMaterial::class);
    }

    public function rawMaterials(): BelongsToMany
    {
        return $this->belongsToMany(RawMaterial::class, 'production_batch_materials')
            ->withPivot('jumlah_dipakai');
    }

    public function productStockMovements(): HasMany
    {
        return $this->hasMany(ProductStockMovement::class);
    }
}
