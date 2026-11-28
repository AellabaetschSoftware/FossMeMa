<?php

namespace App\Enums;

use App\Enums\Concerns\HasOptions;

enum SepaSequenceType: string
{
    use HasOptions;

    case First = 'FRST';
    case Recurring = 'RCUR';
    case OneOff = 'OOFF';
    case Final = 'FNAL';

    public function label(): string
    {
        return match ($this) {
            self::First => 'Erstlastschrift',
            self::Recurring => 'Folgelastschrift',
            self::OneOff => 'Einmallastschrift',
            self::Final => 'Letzte Lastschrift',
        };
    }
}
