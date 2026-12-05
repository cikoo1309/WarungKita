<?php

namespace App\Enums;

enum ExpenseStatus: string
{
    case Posted = 'posted';
    case Void = 'void';

    public function label(): string
    {
        return match ($this) {
            self::Posted => 'Tercatat',
            self::Void => 'Dibatalkan',
        };
    }

    public function isPosted(): bool
    {
        return $this === self::Posted;
    }
}
