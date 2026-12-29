<?php
declare(strict_types=1);

namespace JCIT\jobqueue\tests\unit\actions;

use JCIT\jobqueue\actions\RecurringJobAction;
use JCIT\jobqueue\tests\unit\DatabaseTestCase;
use League\Tactician\CommandBus;
use League\Tactician\Middleware;
use yii\console\Controller;

class RecurringJobActionTest extends DatabaseTestCase
{
    public function testRounds(): void
    {
        $commandBus = new CommandBus([
            new class implements Middleware {
                public function execute($command, callable $next)
                {
                    \Yii::$app->db->open();
                    throw new \RuntimeException('Must not stop the action');
                }
            }
        ]);
        $action = new class ('recurring', new Controller('job-queue', \Yii::$app), $commandBus) extends RecurringJobAction {
            public array $waits = [];

            public function getSecondsToNextRound(float $now): float
            {
                return parent::getSecondsToNextRound($now);
            }

            protected function wait(float $seconds): void
            {
                $this->waits[] = [$seconds, $this->db->isActive];
                if (count($this->waits) === 2) {
                    throw new \LogicException('Stop');
                }
            }
        };

        try {
            $action->run();
        } catch (\LogicException) {
        }

        $this->assertCount(2, $action->waits);
        foreach ($action->waits as [$seconds, $databaseIsActive]) {
            $this->assertGreaterThan(1, $seconds);
            $this->assertLessThanOrEqual(61, $seconds);
            $this->assertFalse($databaseIsActive);
        }
        $this->assertEqualsWithDelta(60, $action->getSecondsToNextRound(1767225601.0), 0.001);
        $this->assertEqualsWithDelta(1.1, $action->getSecondsToNextRound(1767225659.9), 0.001);
    }
}
