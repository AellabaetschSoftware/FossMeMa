<?php

namespace App\Enums;

use App\Enums\Concerns\HasOptions;

enum InvoiceStatus: string
{
    use HasOptions;

    case Open = 'open';
    case Paid = 'paid';
    case Partial = 'partial';
    case Overdue = 'overdue';
    case Cancelled = 'cancelled';
    case Refunded = 'refunded';

    public function label(): string
    {
        return match ($this) {
            self::Open => 'Offen',
            self::Paid => 'Bezahlt',
            self::Partial => 'Teilbezahlt',
            self::Overdue => 'Überfällig',
            self::Cancelled => 'Storniert',
            self::Refunded => 'Erstattet',
        };
    }

    /**
     * Color of the badge (see the `x-badge` component).
     */
    public function badgeColor(): string
    {
        return match ($this) {
            self::Open => 'yellow',
            self::Paid => 'green',
            self::Partial => 'gray',
            self::Overdue => 'red',
            self::Cancelled => 'gray',
            self::Refunded => 'gray',
        };
    }
}
