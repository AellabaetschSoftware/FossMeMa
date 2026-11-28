<?php

namespace App\Enums;

use App\Enums\Concerns\HasOptions;

enum OneTimeFeeStatus: string
{
    use HasOptions;

    case Pending = 'pending';
    case Invoiced = 'invoiced';
    case Paid = 'paid';
    case Cancelled = 'cancelled';

    public function label(): string
    {
        return match ($this) {
            self::Pending => 'Offen',
            self::Invoiced => 'Abgerechnet',
            self::Paid => 'Bezahlt',
            self::Cancelled => 'Storniert',
        };
    }

    /**
     * Color of the badge (see the `x-badge` component).
     */
    public function badgeColor(): string
    {
        return match ($this) {
            self::Pending => 'yellow',
            self::Invoiced => 'blue',
            self::Paid => 'green',
            self::Cancelled => 'red',
        };
    }

    /**
     * Fees that still count as owed: not yet invoiced or invoiced but not paid.
     *
     * @return array<int, self>
     */
    public static function open(): array
    {
        return [self::Pending, self::Invoiced];
    }
}
