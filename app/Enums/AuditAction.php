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
    case SystemUpdated = 'system_updated';
    case SystemUpdateFailed = 'system_update_failed';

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
            self::SystemUpdated => 'Anwendung aktualisiert',
            self::SystemUpdateFailed => 'Update fehlgeschlagen',
        };
    }

    /**
     * Color of the badge (see the `x-badge` component).
     */
    public function badgeColor(): string
    {
        return match ($this) {
            self::Created, self::SystemUpdated => 'green',
            self::Updated => 'blue',
            self::Deleted, self::SystemUpdateFailed => 'red',
            self::Exported => 'purple',
            self::LoginFailed => 'orange',
            self::Login, self::Logout, self::Pruned => 'gray',
        };
    }
}
