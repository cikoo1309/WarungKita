<?php

namespace App\Enums;

enum StockMovementType: string
{
    case OpeningBalance = 'opening_balance';
    case Adjustment = 'adjustment';
    case Consumption = 'consumption';
    case Purchase = 'purchase';
    case Sale = 'sale';
    case ProductionInput = 'production_input';
    case ProductionOutput = 'production_output';
    case Reversal = 'reversal';

    public function label(): string
    {
        return match ($this) {
            self::OpeningBalance => 'Saldo awal',
            self::Adjustment => 'Penyesuaian',
            self::Consumption => 'Konsumsi',
            self::Purchase => 'Pembelian',
            self::Sale => 'Penjualan',
            self::ProductionInput => 'Bahan produksi',
            self::ProductionOutput => 'Hasil produksi',
            self::Reversal => 'Pembalik',
        };
    }
}
