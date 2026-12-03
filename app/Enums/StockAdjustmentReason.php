<?php

namespace App\Enums;

enum StockAdjustmentReason: string
{
    case StockCountCorrection = 'stock_count_correction';
    case Damage = 'damage';
    case Expiry = 'expiry';
    case InternalUse = 'internal_use';
    case Spillage = 'spillage';
    case Other = 'other';

    public function label(): string
    {
        return match ($this) {
            self::StockCountCorrection => 'Koreksi hitung stok',
            self::Damage => 'Rusak',
            self::Expiry => 'Kedaluwarsa',
            self::InternalUse => 'Pemakaian internal',
            self::Spillage => 'Tumpah',
            self::Other => 'Lainnya',
        };
    }

    public function requiresNotes(): bool
    {
        return $this === self::Other;
    }
}
