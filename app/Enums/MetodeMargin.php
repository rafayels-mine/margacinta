<?php

namespace App\Enums;

/**
 * PRD 8.2: sistem harus membedakan markup (dari HPP) dan margin (dari harga jual).
 */
enum MetodeMargin: string
{
    case Markup = 'markup';   // Harga = HPP * (1 + persen/100)
    case Margin = 'margin';   // Harga = HPP / (1 - persen/100)
}
