<?php

use yii\db\Migration;

/**
 * Adds companion_ids and companions columns to vehicle_usage.
 */
class m261208_101500_add_companions_to_vehicle_usage extends Migration
{
    public function safeUp()
    {
        $table = $this->db->getTableSchema('{{%vehicle_usage}}', true);
        if ($table !== null) {
            if (!isset($table->columns['companion_ids'])) {
                $this->addColumn('{{%vehicle_usage}}', 'companion_ids', $this->text()->null()->after('driver_name')->comment('JSON ID ผู้ติดตามจาก vehicle_driver_rate'));
            }
            if (!isset($table->columns['companions'])) {
                $this->addColumn('{{%vehicle_usage}}', 'companions', $this->text()->null()->after('companion_ids')->comment('รายชื่อผู้ติดตาม'));
            }
        }
    }

    public function safeDown()
    {
        $table = $this->db->getTableSchema('{{%vehicle_usage}}', true);
        if ($table !== null) {
            foreach (['companions', 'companion_ids'] as $col) {
                if (isset($table->columns[$col])) {
                    $this->dropColumn('{{%vehicle_usage}}', $col);
                }
            }
        }
    }
}
