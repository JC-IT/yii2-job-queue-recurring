<?php
declare(strict_types=1);

namespace JCIT\jobqueue\tests\unit;

use yii\db\ColumnSchema;

/**
 * Sqlite stores json as string, make it behave like the other databases
 */
class JsonColumnSchema extends ColumnSchema
{
    public function dbTypecast($value)
    {
        return $this->dbType === 'json' && is_array($value) ? json_encode($value) : parent::dbTypecast($value);
    }

    public function phpTypecast($value)
    {
        return $this->dbType === 'json' && is_string($value) ? json_decode($value, true) : parent::phpTypecast($value);
    }
}
