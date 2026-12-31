<?php
declare(strict_types=1);

namespace JCIT\jobqueue\tests\unit\jobHandlers;

use JCIT\jobqueue\factories\JobFactory;
use JCIT\jobqueue\interfaces\JobInterface;
use JCIT\jobqueue\interfaces\JobQueueInterface;
use JCIT\jobqueue\jobHandlers\RecurringHandler;
use JCIT\jobqueue\jobs\HelloJob;
use JCIT\jobqueue\jobs\RecurringJob;
use JCIT\jobqueue\migrations\M201103160000CreateRecurringJob;
use JCIT\jobqueue\migrations\M261229120000AddRecurringJobDelayPriorityTtr;
use JCIT\jobqueue\models\activeRecord\RecurringJob as ActiveRecordRecurringJob;
use JCIT\jobqueue\tests\unit\DatabaseTestCase;
use yii\base\InvalidArgumentException;
use yii\db\ActiveQuery;

class RecurringHandlerTest extends DatabaseTestCase
{
    protected array $migrations = [
        M201103160000CreateRecurringJob::class,
        M261229120000AddRecurringJobDelayPriorityTtr::class,
    ];

    /** @var array<string> */
    private array $queued = [];
    private RecurringHandler $handler;
    private string $now = '2026-01-01 03:00:10';

    protected function _before(): void
    {
        parent::_before();
        // Freeze the time of the database
        @\Yii::$app->db->pdo->sqliteCreateFunction('NOW', fn () => $this->now);

        $jobQueue = $this->createMock(JobQueueInterface::class);
        $jobQueue->method('putJob')->willReturnCallback(function (JobInterface $job) {
            $this->queued[] = $job->getName();
        });
        $this->handler = new RecurringHandler(new JobFactory(), $jobQueue);
    }

    private function createRecurringJob(string $name, string $class = HelloJob::class): void
    {
        \Yii::$app->db->createCommand()->insert('{{%recurring_job}}', [
            'name' => $name,
            'cron' => '* * * * *',
            'jobData' => json_encode(['class' => $class, 'data' => ['name' => $name]]),
        ])->execute();
    }

    public function testContinuesAfterFailingJob(): void
    {
        $this->createRecurringJob('removed', 'app\jobs\RemovedJob');
        $this->createRecurringJob('good');

        $this->handler->handle(new RecurringJob());

        $this->assertSame(['good'], $this->queued);
    }

    public function testQueuesOncePerMinute(): void
    {
        $this->createRecurringJob('job');

        $this->handler->handle(new RecurringJob());
        $this->now = '2026-01-01 03:00:50';
        $this->handler->handle(new RecurringJob());
        $this->assertCount(1, $this->queued);

        $this->now = '2026-01-01 03:01:01';
        $this->handler->handle(new RecurringJob());
        $this->assertCount(2, $this->queued);
    }

    public function testCallbacks(): void
    {
        $this->createRecurringJob('first');
        $this->createRecurringJob('second');

        $created = [];
        $this->handler->queryModifier = fn (ActiveQuery $query) => $query->andWhere(['name' => 'second']);
        $this->handler->jobCreatedCallback = function (HelloJob $job, ActiveRecordRecurringJob $recurringJob) use (&$created) {
            $created[] = [$job->getName(), $recurringJob->name];
        };
        $this->handler->handle(new RecurringJob());

        $this->assertSame(['second'], $this->queued);
        $this->assertSame([['second', 'second']], $created);
    }

    public function testCreateJobRequiresRecurringJobClass(): void
    {
        $handler = new class (new JobFactory(), $this->createMock(JobQueueInterface::class)) extends RecurringHandler {
            public function createJob($recurringJob): JobInterface
            {
                return parent::createJob($recurringJob);
            }
        };

        $this->expectException(InvalidArgumentException::class);
        $handler->createJob(new \stdClass());
    }
}
