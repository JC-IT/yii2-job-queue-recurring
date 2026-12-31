<?php
declare(strict_types=1);

namespace JCIT\jobqueue\tests\unit\jobs;

use Codeception\Test\Unit;
use JCIT\jobqueue\factories\JobFactory;
use JCIT\jobqueue\jobs\RecurringJob;

class RecurringJobTest extends Unit
{
    public function testCanBeQueued(): void
    {
        $jobFactory = new JobFactory();
        $job = $jobFactory->createFromJson($jobFactory->saveToJson(new RecurringJob()));
        $this->assertInstanceOf(RecurringJob::class, $job);
    }
}
