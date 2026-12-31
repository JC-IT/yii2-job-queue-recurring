<?php
declare(strict_types=1);

namespace JCIT\jobqueue\tests\unit;

use Codeception\Test\Unit;
use JCIT\jobqueue\factories\JobFactory;
use JCIT\jobqueue\interfaces\JobFactoryInterface;
use yii\base\BaseObject;
use yii\console\Application;
use yii\db\Connection;
use yii\db\Migration;
use yii\db\sqlite\QueryBuilder;
use yii\db\sqlite\Schema;

abstract class DatabaseTestCase extends Unit
{
    /** @var array<class-string<Migration>> */
    protected array $migrations = [];

    protected function _before(): void
    {
        parent::_before();
        if (!class_exists(\Yii::class, false)) {
            require_once dirname((new \ReflectionClass(BaseObject::class))->getFileName(), 2) . '/Yii.php';
        }

        new Application([
            'id' => 'test',
            'basePath' => __DIR__,
            'components' => [
                'db' => [
                    'class' => Connection::class,
                    'dsn' => 'sqlite::memory:',
                    'schemaMap' => ['sqlite' => ['class' => Schema::class, 'columnSchemaClass' => JsonColumnSchema::class]],
                    'on afterOpen' => function ($event) {
                        @$event->sender->pdo->sqliteCreateFunction('NOW', fn () => date('Y-m-d H:i:s'));
                    },
                ],
            ],
        ]);
        \Yii::$container->set(JobFactoryInterface::class, JobFactory::class);
        \Yii::$container->set(QueryBuilder::class, TestQueryBuilder::class);

        foreach ($this->migrations as $migration) {
            (new $migration(['db' => \Yii::$app->db, 'compact' => true]))->safeUp();
        }
    }
}
