<?php
declare(strict_types=1);

namespace JCIT\jobqueue\tests\unit;

use yii\db\sqlite\QueryBuilder;

/**
 * Sqlite can drop columns since 3.35, but Yii does not support it
 */
class TestQueryBuilder extends QueryBuilder
{
    public function dropColumn($table, $column): string
    {
        return 'ALTER TABLE ' . $this->db->quoteTableName($table) . ' DROP COLUMN ' . $this->db->quoteColumnName($column);
    }
}
