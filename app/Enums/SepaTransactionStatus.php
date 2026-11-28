<?php

namespace App\Enums;

use App\Enums\Concerns\HasOptions;

enum SepaTransactionStatus: string
{
    use HasOptions;

    case Pending = 'pending';
    case Success = 'success';
    case Returned = 'returned';
    case Rejected = 'rejected';

    public function label(): string
    {
        return match ($this) {
            self::Pending => 'Ausstehend',
            self::Success => 'Erfolgreich',
            self::Returned => 'Rückgabe',
            self::Rejected => 'Abgelehnt',
        };
    }

    /**
     * Color of the badge (see the `x-badge` component).
     */
    public function badgeColor(): string
    {
        return match ($this) {
            self::Pending => 'yellow',
            self::Success => 'green',
            self::Returned => 'orange',
            self::Rejected => 'red',
        };
    }
}
