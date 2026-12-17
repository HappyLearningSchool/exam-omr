<?php

namespace Tests\Support;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\RefreshDatabaseState;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use LogicException;
use PDO;
use Tests\TestCase;

abstract class IsolatedExamTestCase extends TestCase
{
    use RefreshDatabase;

    public static function assertIsolated(array $config, bool $cached, bool $auditOverride): void
    {
        $sqlite = $config['database']['connections']['sqlite'] ?? [];

        if ($cached || $auditOverride
            || ($config['app']['env'] ?? null) !== 'testing'
            || ($config['database']['default'] ?? null) !== 'sqlite'
            || ($sqlite['driver'] ?? null) !== 'sqlite'
            || ($sqlite['database'] ?? null) !== ':memory:'
            || ($sqlite['url'] ?? '') !== ''
            || isset($sqlite['read']) || isset($sqlite['write'])) {
            throw new LogicException('EXM-01A requires uncached testing with SQLite :memory: only.');
        }
    }

    // Laravel invokes this hook before restoring a cached PDO or refreshing the schema.
    final protected function beforeRefreshingDatabase(): void
    {
        self::assertIsolated(
            config()->all(),
            $this->app->configurationIsCached(),
            getenv('OMR_PG_AUDIT_URL') !== false || isset($_ENV['OMR_PG_AUDIT_URL']) || isset($_SERVER['OMR_PG_AUDIT_URL']),
        );

        config()->set([
            'database.connections' => ['sqlite' => config('database.connections.sqlite')],
            'app.key' => 'base64:'.base64_encode(random_bytes(32)),
            'session.driver' => 'array',
            'cache.default' => 'array',
            'inertia.pages.paths' => [resource_path('js/Pages')],
        ]);
        Http::preventStrayRequests();

        DB::purge('sqlite');
        $pdo = RefreshDatabaseState::$inMemoryConnections['sqlite'] ?? DB::connection('sqlite')->getPdo();
        if ($pdo->getAttribute(PDO::ATTR_DRIVER_NAME) !== 'sqlite'
            || $pdo->query('PRAGMA database_list')->fetchAll(PDO::FETCH_COLUMN, 2) !== ['']) {
            throw new LogicException('EXM-01A rejected a non-isolated database connection.');
        }
    }
}
