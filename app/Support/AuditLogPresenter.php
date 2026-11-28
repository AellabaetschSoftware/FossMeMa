<?php

namespace App\Support;

use App\Enums\AuditAction;
use App\Models\AuditLog;
use App\Models\BillingRun;
use App\Models\Club;
use App\Models\Department;
use App\Models\FeeStructure;
use App\Models\Invoice;
use App\Models\Member;
use App\Models\OneTimeFee;
use App\Models\PaymentDetail;
use App\Models\Role;
use App\Models\SepaExport;
use App\Models\User;

/**
 * Turns an audit entry into what the list, the detail page and the dashboard show.
 */
class AuditLogPresenter
{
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
        AuditLog::class => 'Protokoll',
    ];

    public function __construct(private readonly AuditLog $log) {}

    public function typeLabel(): string
    {
        return self::TYPE_LABELS[$this->log->auditable_type] ?? class_basename($this->log->auditable_type);
    }

    /**
     * Who did it: the user, "Nicht angemeldet" for failed logins, otherwise the system.
     */
    public function actor(): string
    {
        return $this->log->user->name ?? ($this->log->action === AuditAction::LoginFailed ? 'Nicht angemeldet' : 'System');
    }

    /**
     * What happened, as the rest of a sentence after the actor ("hat Mitglied #8 erstellt").
     */
    public function summary(): string
    {
        $log = $this->log;
        $object = $this->typeLabel().($log->auditable_id ? ' #'.$log->auditable_id : '');

        return match ($log->action) {
            AuditAction::Created => "hat {$object} erstellt",
            AuditAction::Updated => "hat {$object} bearbeitet",
            AuditAction::Deleted => "hat {$object} gelöscht",
            AuditAction::Exported => "hat Daten exportiert ({$this->typeLabel()})",
            AuditAction::Login => 'hat sich angemeldet',
            AuditAction::Logout => 'hat sich abgemeldet',
            AuditAction::LoginFailed => 'Anmeldeversuch fehlgeschlagen'.(isset($log->new_values['email']) ? " ({$log->new_values['email']})" : ''),
            AuditAction::Pruned => 'Protokoll bereinigt ('.($log->new_values['deleted'] ?? 0).' Einträge)',
            AuditAction::SystemUpdated => 'hat die Anwendung von '.($log->new_values['from'] ?? '?').' auf '.($log->new_values['to'] ?? '?').' aktualisiert',
            AuditAction::SystemUpdateFailed => 'Update'.(isset($log->new_values['to']) ? ' auf '.$log->new_values['to'] : '').' fehlgeschlagen: '.($log->new_values['reason'] ?? 'unbekannter Grund'),
        };
    }

    /**
     * Short description of the browser and system of the request.
     */
    public function client(): string
    {
        return UserAgent::describe($this->log->user_agent);
    }

    /**
     * The values of this entry as rows for display: one per changed field.
     * Lists (e.g. permissions) are compared and reported as added/removed entries.
     *
     * @return array<int, array{label: string, old: ?string, new: ?string, added: array<int, string>, removed: array<int, string>}>
     */
    public function changes(): array
    {
        $old = $this->log->old_values ?? [];
        $new = $this->log->new_values ?? [];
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
}
