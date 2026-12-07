<?php

namespace App\Policies;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;

/**
 * Data keuangan sensitif (tenaga kerja, overhead, HPP, rekomendasi harga,
 * pembelian, pencatatan biaya, log): hanya pemilik.
 */
class PemilikOnlyPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isPemilik();
    }

    public function view(User $user, Model $model): bool
    {
        return $user->isPemilik();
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
}
