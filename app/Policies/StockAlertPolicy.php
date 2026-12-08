<?php

namespace App\Policies;

use App\Models\StockAlert;
use App\Models\User;

class StockAlertPolicy
{
    public function resolve(User $user, StockAlert $stockAlert): bool
    {
        return $user->aktif && in_array($user->role, [
            'administrator',
            'manajer',
            'admin_gudang',
            'kepala_produksi',
        ], true);
    }
}
