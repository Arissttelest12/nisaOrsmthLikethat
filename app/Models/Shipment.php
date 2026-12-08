<?php

namespace App\Models;

use App\Traits\AppendOnlyLedger;
use App\Traits\Auditable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Shipment extends Model
{
    use HasFactory, Auditable, AppendOnlyLedger;

    protected array $ledgerProtected = ['no_surat_jalan', 'order_id'];

    protected $fillable = [
        'order_id',
        'user_id',
        'no_surat_jalan',
        'kurir',
        'tanggal_kirim',
        'tanggal_diterima',
        'status_pengiriman',
    ];

    protected function casts(): array
    {
        return [
            'tanggal_kirim' => 'date',
            'tanggal_diterima' => 'date',
        ];
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
