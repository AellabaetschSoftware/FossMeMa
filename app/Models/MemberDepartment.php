<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\Pivot;

/**
 * Membership of a member in a department (table member_department). It is the `pivot` of the
 * relations between Member and Department and only exists to describe the columns.
 *
 * @property int $id
 * @property int $member_id
 * @property int $department_id
 * @property int $fee_structure_id
 * @property string $joined_at Date (Y-m-d) the member joined the department
 * @property string|null $left_at Date (Y-m-d) the member left; null while the membership is active
 * @property string|null $notes
 */
class MemberDepartment extends Pivot
{
    protected $table = 'member_department';

    // The table has an id column
    public $incrementing = true;
}
