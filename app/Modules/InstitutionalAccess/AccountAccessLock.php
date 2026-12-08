<?php

namespace App\Modules\InstitutionalAccess;

use Illuminate\Database\Connection;

final class AccountAccessLock
{
    public static function acquire(Connection $db, int $userId): void
    {
        if ($db->getDriverName() === 'pgsql') {
            $db->selectOne("select pg_advisory_xact_lock(hashtextextended('exam-omr:account-access:' || cast(? as text), 0))", [$userId]);
        }
    }
}
