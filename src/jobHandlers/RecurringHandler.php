<?php
declare(strict_types=1);

namespace JCIT\jobqueue\jobHandlers;

use Closure;
use JCIT\jobqueue\interfaces\JobFactoryInterface;
use JCIT\jobqueue\interfaces\JobHandlerInterface;
use JCIT\jobqueue\interfaces\JobInterface;
use JCIT\jobqueue\interfaces\JobQueueInterface;
use JCIT\jobqueue\jobs\RecurringJob;
use JCIT\jobqueue\models\activeRecord\RecurringJob as ActiveRecordRecurringJob;
use yii\base\InvalidArgumentException;
use yii\db\ActiveRecordInterface;

class RecurringHandler implements JobHandlerInterface
{
    public int $delay = 1;
    public Closure $jobCreatedCallback;
    public int $priority = 2048;
    public Closure $queryModifier;
    public string $queuedAtAttribute = 'queuedAt';
    /** @var class-string<ActiveRecordRecurringJob> */
    public string $recurringJobClass = ActiveRecordRecurringJob::class;
    public string $jobDataAttribute = 'jobData';
    public int $ttr = 60;

    public function __construct(
        private JobFactoryInterface $jobFactory,
        private JobQueueInterface $jobQueue
    ) {
    }

    protected function createJob($recurringJob): JobInterface
    {
        if (!$recurringJob instanceof $this->recurringJobClass) {
            throw new InvalidArgumentException('Recurring job must be instance of ' . $this->recurringJobClass);
        }

        $job = $this->jobFactory->createFromArray($recurringJob->{$this->jobDataAttribute});

        if (isset($this->jobCreatedCallback)) {
            ($this->jobCreatedCallback)($job, $recurringJob);
        }

        return $job;
    }

    /**
     * The queued at attribute is set by the database, so it must be compared with the time (and timezone) of the database.
     */
    private function getDatabaseTime(): string
    {
        return (string) $this->recurringJobClass::getDb()->createCommand('SELECT NOW()')->queryScalar();
    }

    public function handle(JobInterface $job): void
    {
        $query = $this->recurringJobClass::find();
        if (isset($this->queryModifier)) {
            ($this->queryModifier)($query);
        }

        $now = $this->queuedAtAttribute ? $this->getDatabaseTime() : null;

        /** @var ActiveRecordRecurringJob $recurringJob */
        foreach ($query->each() as $recurringJob) {
            try {
                if ($recurringJob->isDue && !$this->isQueuedInMinute($recurringJob, $now)) {
                    $this->jobQueue->putJob(
                        job: $this->createJob($recurringJob),
                        priority: $recurringJob->priority ?? $this->priority,
                        delay: $recurringJob->delay ?? $this->delay,
                        ttr: $recurringJob->ttr ?? $this->ttr,
                    );
                    if ($this->queuedAtAttribute) {
                        $recurringJob->touch($this->queuedAtAttribute);
                    }
                }
            } catch (\Throwable $t) {
                // One failing job must not prevent the others from being queued
                \Yii::error($t, self::class);
            }
        }
    }

    /**
     * Cron has a precision of minutes, without this check a restart queues the jobs of the current minute again.
     */
    private function isQueuedInMinute(ActiveRecordInterface $recurringJob, ?string $now): bool
    {
        $queuedAt = $this->queuedAtAttribute ? $recurringJob->{$this->queuedAtAttribute} : null;

        // Compare up to the minutes: YYYY-MM-DD HH:MM
        return !is_null($queuedAt) && !is_null($now) && substr((string) $queuedAt, 0, 16) === substr($now, 0, 16);
    }
}
