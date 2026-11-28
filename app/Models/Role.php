<?php

namespace App\Models;

use App\Models\Concerns\HasPublicUuid;
use Spatie\Permission\Models\Role as SpatieRole;

/**
 * Spatie's role with a public UUID (used in URLs instead of the integer id).
 * Registered in config/permission.php.
 */
class Role extends SpatieRole
{
    use HasPublicUuid;
}
