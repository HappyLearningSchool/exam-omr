<?php

namespace App\Modules\InstitutionalAccess;

use Illuminate\Database\Connection;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class TeacherAdminConnection
{
    public function open(): Connection
    {
        if (PHP_SAPI !== 'cli' || ! app()->runningInConsole()) {
            throw new RuntimeException('Administrative CLI credentials are unavailable.');
        }

        $file = getenv('OMR_TEACHER_ADMIN_PASSWORD_FILE');
        $password = $file === '/run/secrets/teacher_admin_password'
            ? @file_get_contents($file)
            : ($file === false ? getenv('OMR_TEACHER_ADMIN_PASSWORD') : false);
        if (! is_string($password) || ($password = rtrim($password, "\r\n")) === '') {
            throw new RuntimeException('Administrative CLI credentials are unavailable.');
        }

        $connection = config('database.connections.pgsql');
        unset($connection['url'], $connection['read'], $connection['write']);
        $connection['username'] = 'exam_omr_admin';
        $connection['password'] = $password;
        $db = DB::build($connection);
        if ($db->scalar('select current_user') !== 'exam_omr_admin') {
            throw new RuntimeException('Unexpected administrative database identity.');
        }

        return $db;
    }
}
