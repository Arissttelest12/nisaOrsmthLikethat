<?php

namespace App\Models;

use App\Traits\Auditable;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class ProductVariant extends Model
{
    use HasFactory, SoftDeletes, Auditable;

    protected $fillable = [
        'product_id',
        'ukuran_kemasan',
        'sku',
        'harga_jual',
        'stok_saat_ini',
        'stok_minimum',
        'stok_maksimum',
    ];

    protected function casts(): array
    {
        return [
            'harga_jual' => 'decimal:2',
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

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function productionBatches(): HasMany
    {
        return $this->hasMany(ProductionBatch::class);
    }

    public function movements(): HasMany
    {
        return $this->hasMany(ProductStockMovement::class);
    }

    public function orderItems(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    public function stockAlerts(): HasMany
    {
        return $this->hasMany(StockAlert::class);
    }

    public function availableStock(): float
    {
        $reserved = array_key_exists('reserved_qty', $this->attributes)
            ? (float) ($this->attributes['reserved_qty'] ?? 0)
            : (float) $this->orderItems()
                ->whereHas('order', fn ($q) => $q->whereNotIn('status_order', ['selesai', 'dibatalkan']))
                ->sum('jumlah');

        $effectivePhysical = (float) $this->stok_saat_ini;

        $hasPassedBatches = $this->productionBatches()
            ->where('status_qc', 'lolos')
            ->exists();

        if ($hasPassedBatches) {
            $nonExpiredStock = (float) $this->productionBatches()
                ->where('status_qc', 'lolos')
                ->where('sisa_stok', '>', 0)
                ->whereDate('tanggal_kedaluwarsa', '>=', now()->toDateString())
                ->sum('sisa_stok');

            $effectivePhysical = min($effectivePhysical, $nonExpiredStock);
        }

        return max(0.0, $effectivePhysical - $reserved);
    }
}
