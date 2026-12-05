<?php

namespace App\Enums;

enum CostStatus: string
{
    case Known = 'known';
    case Estimated = 'estimated';
    case Unknown = 'unknown';

    public function label(): string
    {
        return match ($this) {
            self::Known => 'Biaya diketahui',
            self::Estimated => 'Estimasi biaya bahan',
            self::Unknown => 'Biaya belum diketahui',
        };
    }

    public function isComplete(): bool
    {
        return $this === self::Known;
    }
}
