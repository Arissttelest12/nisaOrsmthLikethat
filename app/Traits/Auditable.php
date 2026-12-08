<?php

namespace App\Traits;

use App\Models\AuditLog;
use Illuminate\Support\Facades\Auth;

trait Auditable
{
    public static function bootAuditable(): void
    {
        static::created(function ($model) {
            static::logAudit($model, 'create', null, $model->getAttributes());
        });

        static::updated(function ($model) {
            $changes = $model->getChanges();
            $original = [];
            foreach (array_keys($changes) as $key) {
                $original[$key] = $model->getOriginal($key);
            }

            // Exclude updated_at if it's the only change
            if (count($changes) === 1 && isset($changes['updated_at'])) {
                return;
            }

            static::logAudit($model, 'update', $original, $changes);
        });

        static::deleted(function ($model) {
            static::logAudit($model, 'delete', $model->getOriginal(), null);
        });
    }

    protected static function logAudit($model, string $action, ?array $oldData, ?array $newData): void
    {
        try {
            AuditLog::create([
                'user_id' => Auth::id(),
                'auditable_type' => get_class($model),
                'auditable_id' => $model->getKey(),
                'aksi' => $action,
                'data_lama' => $oldData,
                'data_baru' => $newData,
            ]);
        } catch (\Throwable $e) {
            // Logging should not break the main transaction in edge cases
            report($e);
        }
    }
}
