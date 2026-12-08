<?php

namespace App\Policies;

use App\Models\ProductVariant;
use App\Models\User;

class ProductVariantPolicy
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

    public function view(User $user, ProductVariant $productVariant): bool
    {
        return $user->aktif;
    }

    public function create(User $user): bool
    {
        return $user->aktif && $user->isAdminGudang();
    }

    public function update(User $user, ProductVariant $productVariant): bool
    {
        return $user->aktif && $user->isAdminGudang();
    }

    public function delete(User $user, ProductVariant $productVariant): bool
    {
        return $user->aktif && $user->isAdminGudang();
    }
}
