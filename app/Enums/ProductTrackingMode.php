<?php

namespace App\Enums;

enum ProductTrackingMode: string
{
    case FinishedStock = 'finished_stock';
    case ManualMaterials = 'manual_materials';
    case NotTracked = 'not_tracked';

    public function label(): string
    {
        return match ($this) {
            self::FinishedStock => 'Stok produk jadi',
            self::ManualMaterials => 'Bahan manual',
            self::NotTracked => 'Tanpa pelacakan stok',
        };
    }

    public function requiresStockItem(): bool
    {
        return $this === self::FinishedStock;
    }
}
