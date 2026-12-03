<?php

namespace App\Services;

use App\Models\AuditLog;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;

class AuditLogger
{
    public function log(string $action, Model $model, ?array $old, ?array $new): void
    {
        $user = Auth::user();

        AuditLog::create([
            'user_id'     => $user?->id,
            'user_login'  => $user?->login ?? 'system',
            'ip'          => request()->ip(),
            'action'      => $action,
            'entity_type' => class_basename($model),
            'entity_id'   => $model->getKey(),
            'old_values'  => $old,
            'new_values'  => $new,
        ]);
    }
}