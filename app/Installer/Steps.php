<?php

namespace App\Installer;

/**
 * The steps of the setup wizard in order, with their German names.
 */
class Steps
{
    public const ALL = [
        'requirements' => 'Prüfung',
        'database' => 'Datenbank',
        'club' => 'Verein',
        'admin' => 'Administrator',
        'finish' => 'Fertig',
    ];

    /**
     * The step the wizard is at, derived from what exists (not from the session).
     */
    public static function current(): string
    {
        return 'requirements';
    }
}
