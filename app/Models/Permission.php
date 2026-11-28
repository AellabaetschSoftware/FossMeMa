<?php

namespace App\Models;

use App\Models\Concerns\HasPublicUuid;
use Spatie\Permission\Models\Permission as SpatiePermission;

/**
 * Spatie's permission with a public UUID. Registered in config/permission.php.
 */
class Permission extends SpatiePermission
{
    use HasPublicUuid;
}
