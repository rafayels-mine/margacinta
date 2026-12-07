<?php

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;

/**
 * Bahan baku dan BOM: pemilik mengelola; karyawan produksi hanya melihat;
 * kasir tidak memiliki akses.
 */
class MasterDataPolicy
{
    public function viewAny(User $user): bool
    {
        return $this->bolehLihat($user);
    }

    public function view(User $user, Model $model): bool
    {
        return $this->bolehLihat($user);
    }

    public function create(User $user): bool
    {
        return $user->isPemilik();
    }

    public function update(User $user, Model $model): bool
    {
        return $user->isPemilik();
    }

    public function delete(User $user, Model $model): bool
    {
        return $user->isPemilik();
    }

    protected function bolehLihat(User $user): bool
    {
        return $user->hasRole(UserRole::Pemilik, UserRole::KaryawanProduksi);
    }
}
