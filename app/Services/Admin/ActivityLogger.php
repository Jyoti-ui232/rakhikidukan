<?php

namespace App\Services\Admin;

use App\Models\ActivityLog;
use App\Models\Admin;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;

class ActivityLogger
{
    public function log(
        string $action,
        ?string $module = null,
        ?Model $subject = null,
        array $properties = [],
        ?Admin $admin = null,
        ?Request $request = null,
    ): ActivityLog {
        $request ??= request();
        $admin ??= $request?->user('admin');

        return ActivityLog::query()->create([
            'admin_id' => $admin?->id,
            'action' => $action,
            'module' => $module,
            'subject_type' => $subject?->getMorphClass(),
            'subject_id' => $subject?->getKey(),
            'properties' => $properties === [] ? null : $properties,
            'ip' => $request?->ip(),
            'user_agent' => substr((string) $request?->userAgent(), 0, 512) ?: null,
            'created_at' => now(),
        ]);
    }
}
