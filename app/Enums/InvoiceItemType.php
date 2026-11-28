<?php

namespace App\Enums;

use App\Enums\Concerns\HasOptions;

enum InvoiceItemType: string
{
    use HasOptions;

    case MembershipFee = 'membership_fee';
    case OneTimeFee = 'one_time_fee';

    public function label(): string
    {
        return match ($this) {
            self::MembershipFee => 'Mitgliedsbeitrag',
            self::OneTimeFee => 'Einmalige Gebühr',
        };
    }
}
