<?php

namespace App\Services;

use App\Repositories\AuditLogRepository;
use Illuminate\Support\Facades\Auth;

class AuditLogService
{
    public function __construct(private AuditLogRepository $logs) {}

    public function recordCoreLog(
        string $category,
        string $action,
        string $subjectType,
        string $subjectId,
        ?array $oldValues = null,
        ?array $newValues = null,
        ?int $actorId = null
    ): void {
        $this->logs->insertCoreAuditLog([
            'category' => $category,
            'action' => $action,
            'subject_type' => $subjectType,
            'subject_id' => $subjectId,
            'actor_id' => $actorId ?? Auth::id(),
            'old_values' => $oldValues === null ? null : json_encode($oldValues, JSON_THROW_ON_ERROR),
            'new_values' => $newValues === null ? null : json_encode($newValues, JSON_THROW_ON_ERROR),
            'occurred_at' => now('UTC')->format('Y-m-d H:i:s'),
        ]);
    }
}
