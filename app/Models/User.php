<?php

namespace App\Models;

use App\Enums\UserRole;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    use HasFactory, Notifiable;

    /**
     * Primary key sesuai PRD: id_user.
     */
    protected $primaryKey = 'id_user';

    /**
     * Atribut yang dapat diisi massal.
     */
    protected $fillable = [
        'name',
        'email',
        'password',
        'role',
    ];

    /**
     * Atribut yang disembunyikan saat serialisasi.
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Cast atribut.
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'role' => UserRole::class,
        ];
    }

    /**
     * Relasi: user mencatat banyak transaksi penjualan.
     */
    public function transaksiPenjualan()
    {
        return $this->hasMany(TransaksiPenjualan::class, 'id_user', 'id_user');
    }

    /**
     * Relasi: user mencatat banyak pencatatan biaya.
     */
    public function pencatatanBiaya()
    {
        return $this->hasMany(PencatatanBiaya::class, 'id_user', 'id_user');
    }

    /**
     * Relasi: user melakukan banyak aktivitas.
     */
    public function logAktivitas()
    {
        return $this->hasMany(LogAktivitas::class, 'id_user', 'id_user');
    }

    /**
     * Relasi: user menghitung banyak HPP.
     */
    public function hpp()
    {
        return $this->hasMany(Hpp::class, 'id_user', 'id_user');
    }

    public function hasRole(UserRole|string ...$roles): bool
    {
        foreach ($roles as $role) {
            $role = $role instanceof UserRole ? $role : UserRole::tryFrom($role);
            if ($role !== null && $this->role === $role) {
                return true;
            }
        }

        return false;
    }

    public function isPemilik(): bool
    {
        return $this->hasRole(UserRole::Pemilik);
    }
}
