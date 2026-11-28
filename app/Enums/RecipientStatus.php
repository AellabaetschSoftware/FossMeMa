<?php

namespace App\Enums;

use App\Enums\Concerns\HasOptions;

enum RecipientStatus: string
{
    use HasOptions;

    case Pending = 'pending';
    case Sent = 'sent';
    case Failed = 'failed';
    case Bounced = 'bounced';

    public function label(): string
    {
        return match ($this) {
            self::Pending => 'Ausstehend',
            self::Sent => 'Versendet',
            self::Failed => 'Fehlgeschlagen',
            self::Bounced => 'Zurückgewiesen',
        };
    }

    /**
     * Color of the badge (see the `x-badge` component).
     */
    public function badgeColor(): string
    {
        return match ($this) {
            self::Pending => 'gray',
            self::Sent => 'green',
            self::Failed => 'red',
            self::Bounced => 'orange',
        };
    }
}
