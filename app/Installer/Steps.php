<?php

namespace App\Installer;

use App\Models\Club;
use App\Models\User;
use Illuminate\Support\Facades\Schema;
use Throwable;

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
     * The step the wizard is at, derived from what exists (not from the session): without tables it is the
     * database step, then the club data, then the administrator.
     */
    public static function current(): string
    {
        try {
            if (! Schema::hasTable('users')) {
                return 'database';
            }

            if (blank(Club::query()->value('name'))) {
                return 'club';
            }

            if (! User::role('admin')->exists()) {
                return 'admin';
            }
        } catch (Throwable) {
            return 'database';
        }

        return 'finish';
    }
}
