<?php

namespace App\Enums;

enum PaymentMethod: string
{
    case Cash = 'cash';
    case BankTransfer = 'bank_transfer';
    case Qris = 'qris';

    public function label(): string
    {
        return match ($this) {
            self::Cash => 'Tunai',
            self::BankTransfer => 'Transfer bank',
            self::Qris => 'QRIS',
        };
    }

    public function isCash(): bool
    {
        return $this === self::Cash;
    }
}
