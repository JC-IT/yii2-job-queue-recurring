<?php
declare(strict_types=1);

namespace JCIT\jobqueue\tests\unit\models;

use JCIT\jobqueue\jobs\HelloJob;
use JCIT\jobqueue\migrations\M201103160000CreateRecurringJob;
use JCIT\jobqueue\migrations\M261229120000AddRecurringJobDelayPriorityTtr;
use JCIT\jobqueue\models\activeRecord\RecurringJob;
use JCIT\jobqueue\tests\unit\DatabaseTestCase;

class RecurringJobTest extends DatabaseTestCase
{
    // The last one twice, since the columns may already exist
    protected array $migrations = [
        M201103160000CreateRecurringJob::class,
        M261229120000AddRecurringJobDelayPriorityTtr::class,
        M261229120000AddRecurringJobDelayPriorityTtr::class,
    ];

    public function testSave(): void
    {
        $recurringJob = new RecurringJob([
            'name' => 'Test',
            'cron' => '* * * * *',
            'jobData' => ['class' => HelloJob::class, 'data' => ['name' => 'world']],
            'ttr' => 300,
        ]);

        $this->assertTrue($recurringJob->save(), json_encode($recurringJob->errors));
        $recurringJob->refresh();
        $this->assertNotNull($recurringJob->createdAt);
        $this->assertNotNull($recurringJob->updatedAt);
        $this->assertTrue($recurringJob->isDue);
    }

    public function testInvalidCron(): void
    {
        $recurringJob = new RecurringJob(['cron' => 'invalid']);
        $this->assertFalse($recurringJob->validate(['cron']));
    }

    public function testInvalidJobData(): void
    {
        $recurringJob = new RecurringJob(['jobData' => ['class' => 'app\jobs\RemovedJob', 'data' => []]]);
        $this->assertFalse($recurringJob->validate(['jobData']));
    }
}
