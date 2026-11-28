<?php

namespace App\Enums;

use App\Enums\Concerns\HasOptions;

enum BillingCycle: string
{
    use HasOptions;

    case Monthly = 'monthly';
    case Quarterly = 'quarterly';
    case Halfyearly = 'halfyearly';
    case Yearly = 'yearly';

    public function label(): string
    {
        return match ($this) {
            self::Monthly => 'Monatlich',
            self::Quarterly => 'Quartalsweise',
            self::Halfyearly => 'Halbjährlich',
            self::Yearly => 'Jährlich',
        };
    }
}
