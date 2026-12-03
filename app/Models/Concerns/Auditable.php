<?php

namespace App\Models\Concerns;

use App\Services\AuditLogger;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Arr;


trait Auditable
{
    private const AUDIT_IGNORED = ['created_at', 'updated_at'];

    public static function bootAuditable(): void
    {
        static::created(function (Model $model) {
            app(AuditLogger::class)->log(
                'created', $model, null,
                Arr::except($model->getAttributes(), self::AUDIT_IGNORED)
            );
        });

        static::updated(function (Model $model) {
            // Только изменившиеся поля: старые и новые значения
            $new = Arr::except($model->getChanges(), self::AUDIT_IGNORED);

            if ($new === []) {
                return;
            }

            $old = [];
            foreach (array_keys($new) as $field) {
                $old[$field] = $model->getRawOriginal($field);
            }

            app(AuditLogger::class)->log('updated', $model, $old, $new);
        });

        static::deleted(function (Model $model) {
            app(AuditLogger::class)->log(
                'deleted', $model,
                Arr::except($model->getAttributes(), self::AUDIT_IGNORED),
                null
            );
        });
    }
}