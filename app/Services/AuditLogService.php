<?php

namespace App\Services;

use App\Models\AdminUser;
use App\Models\AuditLog;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class AuditLogService
{
    private const REDACTED_KEYS = [
        'password',
        'password_hash',
        'password_confirmation',
        'current_password',
        'remember_token',
        'token',
        'secret',
        '_token',
    ];

    public function record(
        string $action,
        string $entityType,
        ?int $entityId,
        string $summary,
        ?array $oldValues = null,
        ?array $newValues = null,
        ?AdminUser $actor = null,
        ?Request $request = null,
    ): AuditLog {
        $actor ??= Auth::guard('admin')->user();
        $request ??= request();

        return AuditLog::create([
            'admin_user_id' => $actor?->id,
            'action' => $action,
            'entity_type' => $entityType,
            'entity_id' => $entityId,
            'summary' => mb_substr($summary, 0, 255),
            'old_values_json' => $oldValues !== null ? $this->redact($oldValues) : null,
            'new_values_json' => $newValues !== null ? $this->redact($newValues) : null,
            'ip_address' => $request?->ip(),
            'user_agent' => $request?->userAgent() ? mb_substr((string) $request->userAgent(), 0, 500) : null,
            'created_at' => now(),
        ]);
    }

    private function redact(array $values): array
    {
        $sanitized = [];

        foreach ($values as $key => $value) {
            $normalizedKey = strtolower((string) $key);

            if (in_array($normalizedKey, self::REDACTED_KEYS, true)) {
                $sanitized[$key] = '[REDACTED]';

                continue;
            }

            if (is_array($value)) {
                $sanitized[$key] = $this->redact($value);

                continue;
            }

            $sanitized[$key] = $value;
        }

        return $sanitized;
    }
}
