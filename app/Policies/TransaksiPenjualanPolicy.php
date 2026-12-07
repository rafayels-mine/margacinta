<?php

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\TransaksiPenjualan;
use App\Models\User;

/**
 * Kasir hanya mencatat penjualan dan melihat transaksinya sendiri; pemilik
 * melihat semua. Transaksi tidak dapat diubah/dihapus siapa pun (BR-10).
 */
class TransaksiPenjualanPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasRole(UserRole::Pemilik, UserRole::Kasir);
    }

    public function view(User $user, TransaksiPenjualan $transaksi): bool
    {
        return $user->isPemilik()
            || ($user->hasRole(UserRole::Kasir) && $transaksi->id_user === $user->id_user);
    }

    public function create(User $user): bool
    {
        return $user->hasRole(UserRole::Pemilik, UserRole::Kasir);
    }

    public function update(User $user, TransaksiPenjualan $transaksi): bool
    {
        return false;
    }

    public function delete(User $user, TransaksiPenjualan $transaksi): bool
    {
        return false;
    }
}
