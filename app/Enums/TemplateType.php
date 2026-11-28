<?php

namespace App\Enums;

use App\Enums\Concerns\HasOptions;

enum TemplateType: string
{
    use HasOptions;

    case Email = 'email';
    case Letter = 'letter';
    case SepaMandate = 'sepa_mandate';

    public function label(): string
    {
        return match ($this) {
            self::Email => 'E-Mail',
            self::Letter => 'Brief',
            self::SepaMandate => 'SEPA-Mandat',
        };
    }
}
