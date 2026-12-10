<?php

namespace App\Services;

use App\Models\AuditLog;
use App\Models\User;

class AuditLogger
{
    /**
     * Persist an immutable audit trail entry in D6 audit_logs.
     */
    public function log(?User $user, string $action, string $entityType, ?int $entityId = null, array $metadata = []): AuditLog
    {
        return AuditLog::query()->create([
            'user_id' => $user?->id,
            'action' => $action,
            'entity_type' => $entityType,
            'entity_id' => $entityId,
            'metadata_json' => array_merge($metadata, [
                'ip' => request()?->ip(),
            ]),
            'occurred_at' => now(),
        ]);
    }
}
