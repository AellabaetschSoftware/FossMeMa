<?php

namespace App\Enums;

use App\Enums\Concerns\HasOptions;

enum CorrespondenceType: string
{
    use HasOptions;

    case Email = 'email';
    case Letter = 'letter';

    public function label(): string
    {
        return match ($this) {
            self::Email => 'E-Mail',
            self::Letter => 'Brief',
        };
    }
}
