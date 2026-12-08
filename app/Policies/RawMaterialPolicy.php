<?php

namespace App\Policies;

use App\Models\RawMaterial;
use App\Models\User;

class RawMaterialPolicy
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
        return (bool) ($user->aktif ?? true);
    }

    public function view(User $user, RawMaterial $rawMaterial): bool
    {
        return (bool) ($user->aktif ?? true);
    }

    public function create(User $user): bool
    {
        return (bool) ($user->aktif ?? true) && $user->isAdminGudang();
    }

    public function update(User $user, RawMaterial $rawMaterial): bool
    {
        return (bool) ($user->aktif ?? true) && $user->isAdminGudang();
    }

    public function delete(User $user, RawMaterial $rawMaterial): bool
    {
        return (bool) ($user->aktif ?? true) && $user->isAdminGudang();
    }
}
