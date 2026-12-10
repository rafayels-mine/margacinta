<?php

namespace App\Support;

/**
 * Penanda versi aset (?v=...) untuk membongkar cache browser.
 *
 * Di hosting, folder yang dilayani web server (DOCUMENT_ROOT) bisa berbeda dari
 * public/ milik repo (mis. folder domain cPanel berisi salinan public/). Versi
 * dihitung dari isi file yang benar-benar dilayani, sehingga URL baru muncul
 * tepat saat file di sana berubah, dan tidak lebih awal.
 */
class Aset
{
    public static function versi(string $path): string
    {
        $path = ltrim($path, '/');
        $root = rtrim((string) ($_SERVER['DOCUMENT_ROOT'] ?? ''), '/\\');
        $berkas = ($root !== '' && is_file($root.'/'.$path)) ? $root.'/'.$path : public_path($path);

        return is_file($berkas) ? substr((string) md5_file($berkas), 0, 10) : '0';
    }
}
