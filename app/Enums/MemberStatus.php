<?php

namespace App\Enums;

use App\Enums\Concerns\HasOptions;

enum MemberStatus: string
{
    use HasOptions;

    case Active = 'active';
    case Passive = 'passive';
    case Exited = 'exited';
    case Deceased = 'deceased';

    public function label(): string
    {
        return match ($this) {
            self::Active => 'Aktiv',
            self::Passive => 'Passiv',
            self::Exited => 'Ausgetreten',
            self::Deceased => 'Verstorben',
        };
    }

    /**
     * Color of the status badge (see the `x-badge` component).
     */
    public function badgeColor(): string
    {
        return match ($this) {
            self::Active => 'green',
            self::Passive => 'yellow',
            self::Exited => 'red',
            self::Deceased => 'gray',
        };
    }
}
