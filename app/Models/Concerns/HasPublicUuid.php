<?php

namespace App\Models\Concerns;

use Illuminate\Database\Eloquent\Concerns\HasVersion4Uuids;

/**
 * Gives a model a random public identifier (`uuid` column) that is used in URLs
 * instead of the sequential integer primary key, which is easy to guess.
 *
 * The integer id stays the primary key for relations and internal use.
 * This is defense in depth only; access control is still enforced by permissions.
 *
 * @property string $uuid
 */
trait HasPublicUuid
{
    use HasVersion4Uuids;

    /**
     * Columns that receive a generated UUID on creation (not the primary key).
     *
     * @return array<int, string>
     */
    public function uniqueIds(): array
    {
        return ['uuid'];
    }

    public function getRouteKeyName(): string
    {
        return 'uuid';
    }
}
