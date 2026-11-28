<?php

namespace App\Enums;

use App\Enums\Concerns\HasOptions;

enum AuditAction: string
{
    use HasOptions;

    case Created = 'created';
    case Updated = 'updated';
    case Deleted = 'deleted';
    case Exported = 'exported';
    case Login = 'login';
    case Logout = 'logout';
    case LoginFailed = 'login_failed';
    case Pruned = 'pruned';

    public function label(): string
    {
        return match ($this) {
            self::Created => 'Erstellt',
            self::Updated => 'Bearbeitet',
            self::Deleted => 'Gelöscht',
            self::Exported => 'Exportiert',
            self::Login => 'Anmeldung',
            self::Logout => 'Abmeldung',
            self::LoginFailed => 'Anmeldung fehlgeschlagen',
            self::Pruned => 'Bereinigt',
        };
    }

    /**
     * Color of the badge (see the `x-badge` component).
     */
    public function badgeColor(): string
    {
        return match ($this) {
            self::Created => 'green',
            self::Updated => 'blue',
            self::Deleted => 'red',
            self::Exported => 'purple',
            self::LoginFailed => 'orange',
            self::Login, self::Logout, self::Pruned => 'gray',
        };
    }
}
