<?php

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\User;

/**
 * Sama dengan data master, tetapi kasir juga boleh melihat produk
 * (daftar produk dan harga untuk kasir visual).
 */
class ProdukPolicy extends MasterDataPolicy
{
    protected function bolehLihat(User $user): bool
    {
        return $user->hasRole(UserRole::Pemilik, UserRole::KaryawanProduksi, UserRole::Kasir);
    }
}
