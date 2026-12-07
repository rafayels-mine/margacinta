<?php

/*
| Struktur menu sidebar mengikuti mockup dashboard + PRD bagian 11.
| - Grup tanpa `judul`  : tautan tingkat atas.
| - Grup dengan `judul` : kelompok yang dapat dilipat.
| `route` memakai prefix `halaman.` agar tidak bertabrakan dengan rute API; menu yang
| rutenya belum ada (dibangun pada Tahap 4) tampil nonaktif dengan label "Segera".
| `roles`: pemilik | kasir | karyawan_produksi
*/
return [
    [
        'judul' => null,
        'items' => [
            ['label' => 'Dashboard', 'route' => 'dashboard', 'icon' => 'home', 'roles' => ['pemilik', 'kasir', 'karyawan_produksi']],
            ['label' => 'Produk', 'route' => 'halaman.produk', 'icon' => 'bag', 'roles' => ['pemilik', 'karyawan_produksi']],
            ['label' => 'Penjualan', 'route' => 'halaman.kasir', 'icon' => 'cart', 'roles' => ['pemilik', 'kasir']],
            ['label' => 'Riwayat Transaksi', 'route' => 'halaman.transaksi', 'icon' => 'receipt', 'roles' => ['pemilik', 'kasir']],
            ['label' => 'Pengeluaran', 'route' => 'halaman.biaya', 'icon' => 'wallet', 'roles' => ['pemilik']],
            ['label' => 'Pembelian', 'route' => 'halaman.pembelian', 'icon' => 'truck', 'roles' => ['pemilik']],
        ],
    ],
    [
        'judul' => 'Perhitungan',
        'icon' => 'calculator',
        'items' => [
            ['label' => 'HPP', 'route' => 'halaman.hpp', 'icon' => 'calculator', 'roles' => ['pemilik']],
            ['label' => 'Analisis Keuntungan', 'route' => 'halaman.margin', 'icon' => 'trending', 'roles' => ['pemilik']],
            ['label' => 'Harga Rekomendasi (AI)', 'route' => 'halaman.rekomendasi', 'icon' => 'sparkles', 'roles' => ['pemilik']],
        ],
    ],
    [
        'judul' => 'Master Data',
        'icon' => 'package',
        'items' => [
            ['label' => 'Bahan Baku', 'route' => 'halaman.bahan-baku', 'icon' => 'package', 'roles' => ['pemilik', 'karyawan_produksi']],
            ['label' => 'Tenaga Kerja', 'route' => 'halaman.tenaga-kerja', 'icon' => 'users', 'roles' => ['pemilik']],
            ['label' => 'Overhead', 'route' => 'halaman.overhead', 'icon' => 'zap', 'roles' => ['pemilik']],
        ],
    ],
    [
        'judul' => null,
        'items' => [
            ['label' => 'Laporan', 'route' => 'halaman.laporan', 'icon' => 'chart', 'roles' => ['pemilik']],
        ],
    ],
    [
        'judul' => 'Pengembangan',
        'icon' => 'palette',
        'debug' => true,
        'items' => [
            ['label' => 'Panduan UI', 'route' => 'panduan-ui', 'icon' => 'palette', 'roles' => ['pemilik']],
        ],
    ],
];
