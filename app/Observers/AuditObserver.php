<?php

namespace App\Observers;

use App\Models\AuditLog;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Request;

class AuditObserver
{
    /**
     * Felder, die nicht protokolliert werden sollen.
     */
    private array $excludedFields = [
        'password',
        'remember_token',
        'iban',
        'bic',
        'updated_at',
        'created_at',
    ];

    public function created(Model $model): void
    {
        $this->log($model, 'created', [], $this->filterValues($model->getAttributes()));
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

        $this->log($model, 'updated', $oldValues, $newValues);
    }

    public function deleted(Model $model): void
    {
        $this->log($model, 'deleted', $this->filterValues($model->getAttributes()), []);
    }

    private function log(Model $model, string $action, array $oldValues, array $newValues): void
    {
        AuditLog::create([
            'user_id' => Auth::id(),
            'action' => $action,
            'auditable_type' => $model::class,
            'auditable_id' => $model->getKey(),
            'old_values' => $oldValues ?: null,
            'new_values' => $newValues ?: null,
            'ip_address' => Request::ip(),
            'user_agent' => Request::userAgent(),
        ]);
    }

    private function filterValues(array $values): array
    {
        return collect($values)
            ->reject(fn ($value, $key) => in_array($key, $this->excludedFields))
            ->toArray();
    }
}
