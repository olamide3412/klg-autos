<?php

namespace App\Enums;

enum CarCondition: string
{
    case New = 'new';
    case ForeignUsed = 'foreign_used';
    case NigerianUsed = 'nigerian_used';

    public function label(): string
    {
        return match ($this) {
            self::New => 'Brand New',
            self::ForeignUsed => 'Foreign Used',
            self::NigerianUsed => 'Nigerian Used',
        };
    }

    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
