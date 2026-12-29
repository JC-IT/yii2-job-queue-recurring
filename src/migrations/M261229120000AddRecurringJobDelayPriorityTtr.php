<?php
declare(strict_types=1);

namespace JCIT\jobqueue\migrations;

use yii\db\Migration;

class M261229120000AddRecurringJobDelayPriorityTtr extends Migration
{
    private const array COLUMNS = ['priority', 'delay', 'ttr'];

    public function safeUp()
    {
        // The columns were already required by the model, so they may have been added by the project
        $table = $this->db->getTableSchema('{{%recurring_job}}', true);
        foreach (self::COLUMNS as $column) {
            if (is_null($table->getColumn($column))) {
                $this->addColumn('{{%recurring_job}}', $column, $this->integer()->null());
            }
        }
    }

    public function safeDown()
    {
        foreach (self::COLUMNS as $column) {
            $this->dropColumn('{{%recurring_job}}', $column);
        }
    }
}
