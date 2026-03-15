<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Department extends Model
{
    use SoftDeletes;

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
     * Benutzer, die diese Abteilung verwalten.
     */
    public function users(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'user_department')
            ->withTimestamps();
    }
}
