<?php

namespace App\Models;

use App\Traits\Auditable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Customer extends Model
{
    use HasFactory, SoftDeletes, Auditable;

    protected $fillable = [
        'nama_pelanggan',
        'tipe_pelanggan',
        'alamat',
        'kontak',
    ];

    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }
}
