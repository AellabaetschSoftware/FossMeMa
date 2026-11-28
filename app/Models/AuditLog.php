<?php

namespace App\Models;

use App\Models\Concerns\HasPublicUuid;
use App\Support\UserAgent;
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

    /**
     * Names of the audited object types, used in the list, the filter and the detail page.
     *
     * @var array<class-string, string>
     */
    public const TYPE_LABELS = [
        Club::class => 'Vereinsdaten',
        Member::class => 'Mitglied',
        Department::class => 'Abteilung',
        FeeStructure::class => 'Beitragsstruktur',
        PaymentDetail::class => 'Zahlungsdaten',
        BillingRun::class => 'Abrechnungslauf',
        User::class => 'Benutzer',
        Role::class => 'Rolle',
        // Entries written before roles had their own model
        \Spatie\Permission\Models\Role::class => 'Rolle',
        OneTimeFee::class => 'Einmalige Gebühr',
        Invoice::class => 'Rechnung',
        SepaExport::class => 'SEPA-Export',
        self::class => 'Protokoll',
    ];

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
    public static function record(string $action, Model $model, array $oldValues = [], array $newValues = [], ?int $userId = null): self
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
            'action' => 'exported',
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
            'action' => 'login_failed',
            'auditable_type' => User::class,
            'auditable_id' => $user?->getKey(),
            'auditable_uuid' => $user?->uuid,
            'new_values' => ['email' => Str::limit($email, 255, '')],
            'ip_address' => Request::ip(),
            'user_agent' => Request::userAgent(),
        ]);
    }

    /**
     * Human-readable action name.
     */
    public function getActionLabelAttribute(): string
    {
        return match ($this->action) {
            'created' => 'Erstellt',
            'updated' => 'Bearbeitet',
            'deleted' => 'Gelöscht',
            'exported' => 'Exportiert',
            'login' => 'Anmeldung',
            'logout' => 'Abmeldung',
            'login_failed' => 'Anmeldung fehlgeschlagen',
            'pruned' => 'Bereinigt',
            default => $this->action,
        };
    }

    /**
     * Human-readable model type name.
     */
    public function getAuditableTypeLabelAttribute(): string
    {
        return self::TYPE_LABELS[$this->auditable_type] ?? class_basename($this->auditable_type);
    }

    /**
     * Badge color name for the action (see x-badge).
     */
    public function getActionColorAttribute(): string
    {
        return match ($this->action) {
            'created' => 'green',
            'updated' => 'blue',
            'deleted' => 'red',
            'exported' => 'purple',
            'login_failed' => 'orange',
            default => 'gray',
        };
    }

    /**
     * Who did it: the user, "Nicht angemeldet" for failed logins, otherwise the system.
     */
    public function getActorLabelAttribute(): string
    {
        return $this->user->name ?? ($this->action === 'login_failed' ? 'Nicht angemeldet' : 'System');
    }

    /**
     * What happened, as the rest of a sentence after the actor ("hat Mitglied #8 erstellt").
     */
    public function getSummaryAttribute(): string
    {
        $object = $this->auditable_type_label.($this->auditable_id ? ' #'.$this->auditable_id : '');

        return match ($this->action) {
            'created' => "hat {$object} erstellt",
            'updated' => "hat {$object} bearbeitet",
            'deleted' => "hat {$object} gelöscht",
            'exported' => "hat Daten exportiert ({$this->auditable_type_label})",
            'login' => 'hat sich angemeldet',
            'logout' => 'hat sich abgemeldet',
            'login_failed' => 'Anmeldeversuch fehlgeschlagen'.(isset($this->new_values['email']) ? " ({$this->new_values['email']})" : ''),
            'pruned' => 'Protokoll bereinigt ('.($this->new_values['deleted'] ?? 0).' Einträge)',
            default => "{$this->action_label}: {$object}",
        };
    }

    /**
     * The values of this entry as rows for display: one per changed field.
     * Lists (e.g. permissions) are compared and reported as added/removed entries.
     *
     * @return array<int, array{label: string, old: ?string, new: ?string, added: array<int, string>, removed: array<int, string>}>
     */
    public function getChangesAttribute(): array
    {
        $old = $this->old_values ?? [];
        $new = $this->new_values ?? [];
        $rows = [];

        foreach (array_unique([...array_keys($new), ...array_keys($old)]) as $field) {
            $before = $old[$field] ?? null;
            $after = $new[$field] ?? null;
            $isList = (is_array($before) && array_is_list($before)) || (is_array($after) && array_is_list($after));

            if ($isList) {
                $beforeList = array_map('strval', (array) $before);
                $afterList = array_map('strval', (array) $after);

                $rows[] = [
                    'label' => self::fieldLabel((string) $field),
                    'old' => $beforeList === [] ? null : implode(', ', $beforeList),
                    'new' => $afterList === [] ? null : implode(', ', $afterList),
                    'added' => array_values(array_diff($afterList, $beforeList)),
                    'removed' => array_values(array_diff($beforeList, $afterList)),
                ];

                continue;
            }

            $rows[] = [
                'label' => self::fieldLabel((string) $field),
                'old' => self::formatValue($before),
                'new' => self::formatValue($after),
                'added' => [],
                'removed' => [],
            ];
        }

        return $rows;
    }

    /**
     * German field name from the validation attributes, otherwise the raw field name.
     */
    public static function fieldLabel(string $field): string
    {
        $key = 'validation.attributes.'.$field;
        $label = trans($key);

        return $label === $key ? $field : $label;
    }

    private static function formatValue(mixed $value): ?string
    {
        return match (true) {
            $value === null || $value === '' => null,
            is_bool($value) => $value ? 'Ja' : 'Nein',
            is_array($value) && array_is_list($value) => implode(', ', array_map('strval', $value)),
            is_array($value) => collect($value)->map(fn ($v, $k) => $k.': '.(is_array($v) ? json_encode($v, JSON_UNESCAPED_UNICODE) : $v))->implode(', '),
            default => (string) $value,
        };
    }

    /**
     * Short description of the browser and system of the request.
     */
    public function getClientDescriptionAttribute(): string
    {
        return UserAgent::describe($this->user_agent);
    }
}
