<?php

namespace App\Observers;

use App\Models\ActivityLog;
use App\Models\Setting;
use App\Services\ActivityLogService;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;

class AuditableObserver
{
    public function created(Model $model): void
    {
        $this->audit('created', $model, [], $this->filterValues($model->getAttributes()));
    }

    public function updated(Model $model): void
    {
        $changes = $model->getChanges();
        unset($changes['updated_at'], $changes['created_at']);
        if ($changes === []) {
            return;
        }

        $oldValues = [];
        $newValues = [];
        foreach (array_keys($changes) as $key) {
            $oldValues[$key] = $model->getOriginal($key);
            $newValues[$key] = $model->getAttribute($key);
        }

        $this->audit('updated', $model, $this->filterValues($oldValues), $this->filterValues($newValues));
    }

    public function deleted(Model $model): void
    {
        $this->audit('deleted', $model, $this->filterValues($model->getOriginal()), []);
    }

    private function audit(string $event, Model $model, array $oldValues, array $newValues): void
    {
        if ($model instanceof ActivityLog) {
            return;
        }
        if ($model instanceof Setting && str_starts_with((string) $model->key, 'counter.')) {
            return;
        }

        $recordId = (int) ($model->getKey() ?? 0);
        if ($recordId <= 0) {
            return;
        }

        app(ActivityLogService::class)->log(
            $event,
            $model->getTable(),
            $recordId,
            $oldValues,
            $newValues,
            Auth::id(),
            request()
        );
    }

    private function filterValues(array $values): array
    {
        unset($values['password'], $values['remember_token']);
        return $values;
    }
}
