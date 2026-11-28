<?php

namespace App\Models;

use App\Models\Concerns\HasPublicUuid;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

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
     */
    public function users(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'user_department')
            ->withTimestamps();
    }

    /**
     * Fee structures of this department.
     */
    public function feeStructures(): HasMany
    {
        return $this->hasMany(FeeStructure::class);
    }

    /**
     * Active fee structures.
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
     */
    public function members(): BelongsToMany
    {
        return $this->belongsToMany(Member::class, 'member_department')
            ->withPivot(['fee_structure_id', 'joined_at', 'left_at', 'notes'])
            ->withTimestamps();
    }

    /**
     * Active members (not left the department).
     */
    public function activeMembers(): BelongsToMany
    {
        return $this->members()->whereNull('member_department.left_at');
    }
}
