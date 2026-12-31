<?php
declare(strict_types=1);

namespace JCIT\jobqueue\tests\unit\migrations;

use JCIT\jobqueue\migrations\M201103160000CreateRecurringJob;
use JCIT\jobqueue\migrations\M261229120000AddRecurringJobDelayPriorityTtr;
use JCIT\jobqueue\tests\unit\DatabaseTestCase;

class MigrationsTest extends DatabaseTestCase
{
    protected array $migrations = [
        M201103160000CreateRecurringJob::class,
        M261229120000AddRecurringJobDelayPriorityTtr::class,
    ];

    public function testDown(): void
    {
        $db = \Yii::$app->db;
        $columns = ['priority', 'delay', 'ttr'];
        $this->assertSame($columns, array_values(array_intersect($db->getTableSchema('{{%recurring_job}}', true)->columnNames, $columns)));

        (new M261229120000AddRecurringJobDelayPriorityTtr(['db' => $db, 'compact' => true]))->safeDown();
        $columnNames = $db->getTableSchema('{{%recurring_job}}', true)->columnNames;
        $this->assertEmpty(array_intersect($columnNames, $columns));
        $this->assertContains('cron', $columnNames);

        (new M201103160000CreateRecurringJob(['db' => $db, 'compact' => true]))->safeDown();
        $this->assertNull($db->getTableSchema('{{%recurring_job}}', true));
    }
}
