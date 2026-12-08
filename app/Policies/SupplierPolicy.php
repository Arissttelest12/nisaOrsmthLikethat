<?php

namespace App\Policies;

use App\Models\Supplier;
use App\Models\User;

class SupplierPolicy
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

    public function view(User $user, Supplier $supplier): bool
    {
        return $user->aktif;
    }

    public function create(User $user): bool
    {
        return $user->aktif && $user->isAdminGudang();
    }

    public function update(User $user, Supplier $supplier): bool
    {
        return $user->aktif && $user->isAdminGudang();
    }

    public function delete(User $user, Supplier $supplier): bool
    {
        return $user->aktif && $user->isAdminGudang();
    }
}
