<?php

namespace App\Enums;

enum StockMovementType: string
{
    case OpeningBalance = 'opening_balance';
    case Adjustment = 'adjustment';
    case Consumption = 'consumption';
    case Purchase = 'purchase';
    case Sale = 'sale';
    case Production = 'production';
    case Reversal = 'reversal';

    public function label(): string
    {
        return match ($this) {
            self::OpeningBalance => 'Saldo awal',
            self::Adjustment => 'Penyesuaian',
            self::Consumption => 'Konsumsi',
            self::Purchase => 'Pembelian',
            self::Sale => 'Penjualan',
            self::Production => 'Produksi',
            self::Reversal => 'Pembalik',
        };
    }
}
