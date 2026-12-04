<?php

namespace App\Repositories;

use Illuminate\Support\Facades\DB;

class AuditLogRepository
{
    public function insertCoreAuditLog(array $data): void
    {
        DB::table('core_audit_logs')->insert($data);
    }
}
