<?php

namespace App\Enums;

enum CarRequestStatus: string
{
    case New = 'new';
    case Contacted = 'contacted';
    case InProgress = 'in_progress';
    case ClosedWon = 'closed_won';
    case ClosedLost = 'closed_lost';

    public function label(): string
    {
        return match ($this) {
            self::New => 'New',
            self::Contacted => 'Contacted',
            self::InProgress => 'In Progress',
            self::ClosedWon => 'Closed (Won)',
            self::ClosedLost => 'Closed (Lost)',
        };
    }

    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
