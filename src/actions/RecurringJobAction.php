<?php
declare(strict_types=1);

namespace JCIT\jobqueue\actions;

use JCIT\jobqueue\jobs\RecurringJob;
use League\Tactician\CommandBus;
use yii\base\Action;
use yii\base\InvalidConfigException;
use yii\console\Application;
use yii\db\Connection;
use yii\di\Instance;

class RecurringJobAction extends Action
{
    /**
     * Closed after every round, otherwise the action keeps failing when the database has been restarted
     */
    public Connection|array|string $db = 'db';

    public function __construct(
        $id,
        $controller,
        private CommandBus $commandBus,
        $config = []
    ) {
        parent::__construct($id, $controller, $config);
    }

    /**
     * Cron has a precision of minutes, so every minute must have a round. Waiting for a fixed time would skip a minute now
     * and then. Starts a second after the minute, so small differences with the clock of the database do not matter.
     */
    protected function getSecondsToNextRound(float $now): float
    {
        return 61 - fmod($now, 60);
    }

    public function init()
    {
        if (!$this->controller->module instanceof Application) {
            throw new InvalidConfigException('This action can only be used in a console application.');
        }

        $this->db = Instance::ensure($this->db, Connection::class);

        parent::init();
    }

    public function run(): void
    {
        while (true) {
            try {
                $this->commandBus->handle(new RecurringJob());
            } catch (\Throwable $throwable) {
                \Yii::error($throwable);
            }

            $this->db->close();
            \Yii::getLogger()->flush(true);

            $this->wait($this->getSecondsToNextRound(microtime(true)));
        }
    }

    protected function wait(float $seconds): void
    {
        usleep((int) ($seconds * 1000000));
    }
}
