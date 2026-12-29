<?php

namespace App\Support;

use App\Models\ActivityLog;
use Illuminate\Database\Eloquent\Model;
use Throwable;

/**
 * Failsafe editorial & system audit logger.
 */
final class ActivityLogger
{
    /**
     * @param  array<string, mixed>  $meta
     */
    public static function log(string $action, string $description, ?Model $subject = null, array $meta = []): void
    {
        try {
            $request = request();

            ActivityLog::query()->create([
                'user_id' => $request?->user()?->id,
                'action' => $action,
                'subject_type' => $subject ? class_basename($subject) : null,
                'subject_id' => $subject?->getKey(),
                'description' => mb_substr($description, 0, 350),
                'ip_address' => $request?->ip(),
                'meta' => $meta !== [] ? $meta : null,
            ]);
        } catch (Throwable) {
            // Never interrupt editorial workflows if audit logging fails.
        }
    }
}
