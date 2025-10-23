<?php

namespace App\Support;

use App\Models\AuditLog;

class Audit
{
    public static function write($userId, $aksi, $entitas = null, $entitasId = null, $before = null, $after = null, $ip = null)
    {
        return AuditLog::create([
            'user_id' => $userId,
            'aksi' => $aksi,
            'entitas' => $entitas,
            'entitas_id' => $entitasId,
            'before_json' => $before ? json_encode($before) : null,
            'after_json'  => $after  ? json_encode($after)  : null,
            'ip_addr' => $ip,
        ]);
    }
}
