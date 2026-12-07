<?php

namespace App\Enums;

enum UserRole: string
{
    case Pemilik = 'pemilik';
    case Kasir = 'kasir';
    case KaryawanProduksi = 'karyawan_produksi';

    public function label(): string
    {
        return match ($this) {
            self::Pemilik => 'Pemilik UMKM',
            self::Kasir => 'Kasir',
            self::KaryawanProduksi => 'Karyawan Produksi',
        };
    }
}
