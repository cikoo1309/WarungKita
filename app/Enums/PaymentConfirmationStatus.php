<?php

namespace App\Enums;

enum PaymentConfirmationStatus: string
{
    case Pending = 'pending';
    case Confirmed = 'confirmed';
    case Reversed = 'reversed';

    public function label(): string
    {
        return match ($this) {
            self::Pending => 'Menunggu konfirmasi',
            self::Confirmed => 'Dikonfirmasi',
            self::Reversed => 'Dibalik',
        };
    }
}
