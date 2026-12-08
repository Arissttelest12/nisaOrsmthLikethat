<?php

namespace App\Policies;

use App\Models\Shipment;
use App\Models\User;

class ShipmentPolicy
{
    public function before(User $user, string $ability): ?bool
    {
        if ($user->isAdmin()) {
            return true;
        }

        return null;
    }

    public function viewAny(User $user): bool
    {
        return $user->aktif;
    }

    public function view(User $user, Shipment $shipment): bool
    {
        return $user->aktif;
    }

    public function create(User $user): bool
    {
        return $user->aktif && $user->isStafDistribusi();
    }

    public function update(User $user, Shipment $shipment): bool
    {
        return $user->aktif && $user->isStafDistribusi();
    }

    public function delete(User $user, Shipment $shipment): bool
    {
        return $user->aktif && $user->isStafDistribusi();
    }
}
