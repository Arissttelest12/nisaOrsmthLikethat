<?php

namespace App\Traits;

use App\Models\AuditLog;
use Illuminate\Support\Facades\Auth;

trait Auditable
{
    /**
     * Sensitive fields that must never be stored in audit logs.
     *
     * @var list<string>
     */
    protected static array $auditExcludedKeys = [
        'password',
        'remember_token',
    ];

    public static function bootAuditable(): void
    {
        static::created(function ($model) {
            static::logAudit($model, 'create', null, static::sanitizeAuditData($model->getAttributes()));
        });

        static::updated(function ($model) {
            $changes = static::sanitizeAuditData($model->getChanges());
            $original = [];

            foreach (array_keys($changes) as $key) {
                $original[$key] = $model->getOriginal($key);
            }

            $original = static::sanitizeAuditData($original);

            // Skip audit noise when only updated_at or excluded columns changed
            $meaningfulChanges = array_diff_key($changes, ['updated_at' => true]);
            if ($meaningfulChanges === []) {
                return;
            }

            static::logAudit($model, 'update', $original, $changes);
        });

        static::deleted(function ($model) {
            static::logAudit($model, 'delete', static::sanitizeAuditData($model->getOriginal()), null);
        });
    }

    protected static function sanitizeAuditData(?array $data): ?array
    {
        if ($data === null) {
            return null;
        }

        foreach (static::$auditExcludedKeys as $excludedKey) {
            unset($data[$excludedKey]);
        }

        return $data;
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
