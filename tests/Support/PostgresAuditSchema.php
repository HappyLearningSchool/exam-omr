<?php

namespace Tests\Support;

use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use RuntimeException;

final class PostgresAuditSchema
{
    public static function validateUrl(string $url): void
    {
        $parts = parse_url($url);
        if (($parts['scheme'] ?? null) !== 'pgsql'
            || ($parts['host'] ?? null) !== '127.0.0.1'
            || ($parts['port'] ?? 0) < 1024
            || ($parts['path'] ?? null) !== '/exam_omr_audit'
            || ($parts['user'] ?? null) !== 'exam_omr_audit'
            || empty($parts['pass']) || isset($parts['query']) || isset($parts['fragment'])) {
            throw new RuntimeException('Use the isolated PostgreSQL audit database on loopback.');
        }
    }

    public static function configure(string $url, string $schema): void
    {
        self::validateUrl($url);
        if (! preg_match('/\Aomr_audit_[a-f0-9]{16}\z/', $schema)) {
            throw new RuntimeException('Invalid audit schema name.');
        }
        config([
            'database.connections.pgsql.url' => $url,
            'database.connections.pgsql.search_path' => $schema,
        ]);
        DB::setDefaultConnection('pgsql');
    }

    public static function verify(string $schema): void
    {
        $connection = DB::connection();
        if ($connection->getPdo()->getAttribute(\PDO::ATTR_DRIVER_NAME) !== 'pgsql'
            || $connection->scalar('select current_database()') !== 'exam_omr_audit'
            || $connection->scalar('select current_schema()') !== $schema) {
            throw new RuntimeException('The audit connection or schema is incorrect.');
        }
    }

    public static function open(string $url, callable $onClose): string
    {
        $schema = 'omr_audit_'.bin2hex(random_bytes(8));
        self::configure($url, $schema);
        $connection = DB::connection();
        $connection->statement('CREATE SCHEMA "'.$schema.'"');
        $onClose(static fn () => $connection->statement('DROP SCHEMA "'.$schema.'" CASCADE'));
        self::verify($schema);
        $connection->unprepared('CREATE ROLE exam_omr_runtime NOLOGIN; CREATE ROLE exam_omr_admin NOLOGIN');
        $onClose(static fn () => $connection->unprepared('DROP ROLE IF EXISTS exam_omr_runtime, exam_omr_admin'));
        if (Artisan::call('migrate', ['--force' => true]) !== 0) {
            throw new RuntimeException('Audit migrations failed.');
        }

        return $schema;
    }
}
