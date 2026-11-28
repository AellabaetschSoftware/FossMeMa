<?php

namespace App\Observers;

use App\Enums\AuditAction;
use App\Models\AuditLog;
use Illuminate\Database\Eloquent\Model;

class AuditObserver
{
    /**
     * Fields that should not be logged.
     *
     * @var array<int, string>
     */
    private array $excludedFields = [
        'password',
        'remember_token',
        'iban',
        'bic',
        'updated_at',
        'created_at',
        // Public URL identifier, generated automatically
        'uuid',
        // Per-user preferences and session bookkeeping are not audit-relevant
        'dark_mode',
        'last_login_at',
        'last_login_ip',
    ];

    public function created(Model $model): void
    {
        $this->log($model, AuditAction::Created, [], $this->filterValues($model->getAttributes()));
    }

    public function updated(Model $model): void
    {
        $dirty = $model->getDirty();
        if (empty($dirty)) {
            return;
        }

        $oldValues = [];
        $newValues = [];

        foreach ($dirty as $key => $value) {
            if (in_array($key, $this->excludedFields)) {
                continue;
            }
            $oldValues[$key] = $model->getOriginal($key);
            $newValues[$key] = $value;
        }

        if (empty($newValues)) {
            return;
        }

        $this->log($model, AuditAction::Updated, $oldValues, $newValues);
    }

    public function deleted(Model $model): void
    {
        $this->log($model, AuditAction::Deleted, $this->filterValues($model->getAttributes()), []);
    }

    /**
     * @param  array<string, mixed>  $oldValues
     * @param  array<string, mixed>  $newValues
     */
    private function log(Model $model, AuditAction $action, array $oldValues, array $newValues): void
    {
        AuditLog::record($action, $model, $oldValues, $newValues);
    }

    /**
     * @param  array<string, mixed>  $values
     * @return array<string, mixed>
     */
    private function filterValues(array $values): array
    {
        return collect($values)
            ->reject(fn ($value, $key) => in_array($key, $this->excludedFields))
            ->toArray();
    }
}
