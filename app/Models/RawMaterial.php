<?php

namespace App\Models;

use App\Traits\Auditable;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class RawMaterial extends Model
{
    use HasFactory, SoftDeletes, Auditable;

    protected $fillable = [
        'nama_bahan',
        'satuan',
        'stok_saat_ini',
        'stok_minimum',
        'stok_maksimum',
    ];

    protected function casts(): array
    {
        return [
            'stok_saat_ini' => 'decimal:2',
            'stok_minimum' => 'decimal:2',
            'stok_maksimum' => 'decimal:2',
        ];
    }

    protected function statusStok(): Attribute
    {
        return Attribute::make(
            get: function () {
                if ($this->stok_saat_ini < $this->stok_minimum) {
                    return 'kritis';
                }
                if ($this->stok_saat_ini > $this->stok_maksimum) {
                    return 'overstock';
                }
                return 'aman';
            }
        );
    }

    public function movements(): HasMany
    {
        return $this->hasMany(RawMaterialMovement::class);
    }

    public function batchMaterials(): HasMany
    {
        return $this->hasMany(ProductionBatchMaterial::class);
    }

    public function stockAlerts(): HasMany
    {
        return $this->hasMany(StockAlert::class);
    }
}
