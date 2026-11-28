<?php

namespace App\Models;

use App\Models\Concerns\HasPublicUuid;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * @property-read MemberDepartment $pivot  the membership, present when the department was loaded through a member's relation
 */
class Department extends Model
{
    use HasPublicUuid, SoftDeletes;

    protected $fillable = [
        'name',
        'short_name',
        'description',
        'contact_email',
        'is_active',
        'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }

    /**
     * Users who manage this department.
     *
     * @return BelongsToMany<User, $this>
     */
    public function users(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'user_department')
            ->withTimestamps();
    }

    /**
     * Fee structures of this department.
     *
     * @return HasMany<FeeStructure, $this>
     */
    public function feeStructures(): HasMany
    {
        return $this->hasMany(FeeStructure::class);
    }

    /**
     * Active fee structures.
     *
     * @return HasMany<FeeStructure, $this>
     */
    public function activeFeeStructures(): HasMany
    {
        return $this->feeStructures()
            ->where('is_active', true)
            ->where('valid_from', '<=', now())
            ->where(function ($query) {
                $query->whereNull('valid_to')
                    ->orWhere('valid_to', '>=', now());
            });
    }

    /**
     * Members of this department.
     *
     * @return BelongsToMany<Member, $this, MemberDepartment, 'pivot'>
     */
    public function members(): BelongsToMany
    {
        return $this->belongsToMany(Member::class, 'member_department')
            ->using(MemberDepartment::class)
            ->withPivot(['fee_structure_id', 'joined_at', 'left_at', 'notes'])
            ->withTimestamps();
    }

    /**
     * Active members (not left the department).
     *
     * @return BelongsToMany<Member, $this, MemberDepartment, 'pivot'>
     */
    public function activeMembers(): BelongsToMany
    {
        return $this->members()->whereNull('member_department.left_at');
    }
}
