<?php

namespace App\Modules\InstitutionalAccess;

use Illuminate\Database\Connection;

class LocalPasswordCustody
{
    public function allows(Connection $db): bool
    {
        if ($db->getDriverName() !== 'pgsql' || $db->getConfig('host') !== '127.0.0.1'
            || (string) $db->getConfig('port') !== '5432') {
            return false;
        }

        $identity = $db->selectOne('select current_user as role, current_database() as database');

        return $identity->role === 'exam_omr' && $identity->database === 'exam_omr';
    }
}
