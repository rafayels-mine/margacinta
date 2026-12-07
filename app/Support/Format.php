<?php

namespace App\Support;

/** Format tampilan Indonesia (rupiah, angka). */
class Format
{
    public static function rupiah(float|int|string|null $nilai, int $desimal = 0): string
    {
        $n = (float) ($nilai ?? 0);

        return ($n < 0 ? '-' : '').'Rp '.number_format(abs($n), $desimal, ',', '.');
    }

    /** Angka tanpa nol desimal tak berguna untuk mengisi form: "12500.00" → "12500", "2.50" → "2.5". */
    public static function mentah(float|int|string|null $nilai): string
    {
        $s = (string) ($nilai ?? '');

        return str_contains($s, '.') ? rtrim(rtrim($s, '0'), '.') : $s;
    }

    public static function angka(float|int|string|null $nilai, int $desimal = 0): string
    {
        return number_format((float) ($nilai ?? 0), $desimal, ',', '.');
    }
}
