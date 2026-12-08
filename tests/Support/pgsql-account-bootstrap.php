<?php

use App\Modules\InstitutionalAccess\LocalPasswordCustody;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Database\Connection;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Symfony\Component\Console\Tester\CommandTester;
use Tests\Support\PostgresAuditSchema;

require dirname(__DIR__, 2).'/vendor/autoload.php';
$app = require dirname(__DIR__, 2).'/bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();

[, $id, $schema, $isolation, $operation, $institution] = $argv;
PostgresAuditSchema::configure(getenv('OMR_PG_AUDIT_URL'), $schema);
PostgresAuditSchema::verify($schema);
if (! in_array($isolation, ['READ COMMITTED', 'REPEATABLE READ'], true)) {
    exit(2);
}
DB::statement('SET SESSION CHARACTERISTICS AS TRANSACTION ISOLATION LEVEL '.$isolation);
DB::selectOne("select set_config('application_name', ?, false)", [$schema]);
config(['cuaderno.institution_code' => $institution]);
$app->instance(LocalPasswordCustody::class, new class($schema) extends LocalPasswordCustody
{
    public function __construct(private string $schema) {}

    public function allows(Connection $db): bool
    {
        PostgresAuditSchema::verify($this->schema);

        return $db->scalar('select current_user') === 'exam_omr_audit';
    }
});

$tester = new CommandTester(Artisan::all()['exam-omr:authorize-account']);
$tester->setInputs(['approver-fixture', 'custodian-fixture', 'approval-fixture', 'bootstrap fixture']);
$status = $tester->execute(['user_id' => $id, 'operation' => $operation]);
echo $tester->getDisplay();
exit($status);
