<?php

namespace App\Enums;

enum StockItemType: string
{
    case Product = 'product';
    case Ingredient = 'ingredient';

    public function label(): string
    {
        return match ($this) {
            self::Product => 'Produk',
            self::Ingredient => 'Bahan',
        };
    }
}
