<?php

namespace App\Models;

use App\Enums\AuditAction;
use App\Models\Concerns\HasPublicUuid;
use App\Support\AuditLogPresenter;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Request;
use Illuminate\Support\Str;

class AuditLog extends Model
{
    use HasPublicUuid;

    const UPDATED_AT = null;

    protected $fillable = [
        'user_id',
        'action',
        'auditable_type',
        'auditable_id',
        'auditable_uuid',
        'old_values',
        'new_values',
        'ip_address',
        'user_agent',
    ];

    protected $casts = [
        'action' => AuditAction::class,
        'old_values' => 'array',
        'new_values' => 'array',
        'created_at' => 'datetime',
    ];

    /**
     * User who made the change.
     *
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Polymorphic relation to the changed object.
     *
     * @return MorphTo<Model, $this>
     */
    public function auditable(): MorphTo
    {
        return $this->morphTo();
    }

    /**
     * Record an audit entry for a model with the current user and request context.
     *
     * @param  array<string, mixed>  $oldValues
     * @param  array<string, mixed>  $newValues
     */
    public static function record(AuditAction $action, Model $model, array $oldValues = [], array $newValues = [], ?int $userId = null): self
    {
        return self::create([
            'user_id' => $userId ?? Auth::id(),
            'action' => $action,
            'auditable_type' => $model::class,
            'auditable_id' => $model->getKey(),
            // Snapshot, so the entry still names the object after it was deleted
            'auditable_uuid' => $model->getAttribute('uuid'),
            'old_values' => $oldValues ?: null,
            'new_values' => $newValues ?: null,
            'ip_address' => Request::ip(),
            'user_agent' => Request::userAgent(),
        ]);
    }

    /**
     * Record a data export that is not tied to a single record (e.g. a filtered list).
     *
     * @param  class-string<Model>  $modelClass
     * @param  array<string, mixed>  $details
     */
    public static function recordExport(string $modelClass, array $details): self
    {
        return self::create([
            'user_id' => Auth::id(),
            'action' => AuditAction::Exported,
            'auditable_type' => $modelClass,
            'auditable_id' => null,
            'new_values' => $details,
            'ip_address' => Request::ip(),
            'user_agent' => Request::userAgent(),
        ]);
    }

    /**
     * Record a failed login attempt.
     *
     * Only the entered email is stored, never the password. The entry points at the
     * matching user when the email belongs to an account; otherwise auditable_id stays empty.
     */
    public static function recordFailedLogin(string $email, ?User $user = null): self
    {
        return self::create([
            'user_id' => null,
            'action' => AuditAction::LoginFailed,
            'auditable_type' => User::class,
            'auditable_id' => $user?->getKey(),
            'auditable_uuid' => $user?->uuid,
            'new_values' => ['email' => Str::limit($email, 255, '')],
            'ip_address' => Request::ip(),
            'user_agent' => Request::userAgent(),
        ]);
    }

    /**
     * What the views show for this entry (labels, summary, changes).
     */
    public function present(): AuditLogPresenter
    {
        return new AuditLogPresenter($this);
    }
}
