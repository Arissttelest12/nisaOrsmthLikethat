<?php

namespace App\Policies;

use App\Models\Order;
use App\Models\User;

class OrderPolicy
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

    public function view(User $user, Order $order): bool
    {
        return $user->aktif;
    }

    public function create(User $user): bool
    {
        return $user->aktif && $user->isStafDistribusi();
    }

    public function update(User $user, Order $order): bool
    {
        return $user->aktif && $user->isStafDistribusi();
    }

    public function delete(User $user, Order $order): bool
    {
        return $user->aktif && $user->isStafDistribusi();
    }
}
