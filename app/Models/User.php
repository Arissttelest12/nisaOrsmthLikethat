<?php

namespace App\Models;

use App\Traits\Auditable;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable, SoftDeletes, Auditable;

    public const ROLES = [
        'administrator' => 'Administrator',
        'manajer' => 'Manajer Operasional',
        'admin_gudang' => 'Admin Gudang',
        'kepala_produksi' => 'Kepala Produksi',
        'staf_distribusi' => 'Staf Distribusi',
    ];

    protected $fillable = [
        'nama',
        'name',
        'email',
        'password',
        'role',
        'aktif',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'aktif' => 'boolean',
        ];
    }

    // Accessor and Mutator for name to support Laravel Breeze seamlessly
    protected function name(): Attribute
    {
        return Attribute::make(
            get: fn ($value, $attributes) => $attributes['nama'] ?? ($value ?? ''),
            set: fn ($value) => ['nama' => $value]
        );
    }

    public function isAdmin(): bool
    {
        return $this->role === 'administrator';
    }

    public function isManajer(): bool
    {
        return $this->role === 'manajer';
    }

    public function isAdminGudang(): bool
    {
        return $this->role === 'admin_gudang';
    }

    public function isKepalaProduksi(): bool
    {
        return $this->role === 'kepala_produksi';
    }

    public function isStafDistribusi(): bool
    {
        return $this->role === 'staf_distribusi';
    }

    public function roleLabel(): string
    {
        return self::ROLES[$this->role] ?? str_replace('_', ' ', ucfirst($this->role));
    }
}
