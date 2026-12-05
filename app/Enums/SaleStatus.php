<?php

namespace App\Enums;

enum SaleStatus: string
{
    case Completed = 'completed';
    case Void = 'void';
    case Refunded = 'refunded';

    public function label(): string
    {
        return match ($this) {
            self::Completed => 'Selesai',
            self::Void => 'Dibatalkan',
            self::Refunded => 'Dikembalikan',
        };
    }

    public function isActiveSale(): bool
    {
        return $this === self::Completed;
    }
}
