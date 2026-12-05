<?php

namespace App\Enums;

enum ProductionStatus: string
{
    case Posted = 'posted';
    case Reversed = 'reversed';

    public function label(): string
    {
        return match ($this) {
            self::Posted => 'Diposting',
            self::Reversed => 'Dibalik',
        };
    }
}
