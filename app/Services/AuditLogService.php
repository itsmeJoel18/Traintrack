<?php

namespace App\Services;

use App\Models\AuditLog;
use App\Models\User;
use App\Models\UserNotification;
use Illuminate\Support\Facades\Auth;

class AuditLogService
{
    public function log(
        string $action,
        string $module,
        ?string $recordReference = null,
        ?array $previousValue = null,
        ?array $newValue = null,
        ?int $userId = null
    ): AuditLog {
        $request = request();

        return AuditLog::create([
            'user_id' => $userId ?? Auth::id(),
            'action' => $action,
            'module' => $module,
            'record_reference' => $recordReference,
            'previous_value' => $previousValue,
            'new_value' => $newValue,
            'ip_address' => $request?->ip(),
            'user_agent' => $request ? substr((string) $request->userAgent(), 0, 250) : null,
            'created_at' => now(),
        ]);
    }

    public function notify(
        User|int $user,
        string $title,
        string $message,
        string $type = 'info',
        ?string $link = null
    ): UserNotification {
        $userId = $user instanceof User ? $user->id : $user;

        return UserNotification::create([
            'user_id' => $userId,
            'title' => $title,
            'message' => $message,
            'type' => $type,
            'link' => $link,
        ]);
    }
}
