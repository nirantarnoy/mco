<?php

use yii\db\Migration;

/**
 * Adds job_id, job_description, fuel_liters, refuel_mileage, passenger_count to vehicle_usage.
 */
class m261208_100000_add_job_and_fuel_fields_to_vehicle_usage extends Migration
{
    public function safeUp()
    {
        $table = $this->db->getTableSchema('{{%vehicle_usage}}', true);
        if ($table !== null) {
            if (!isset($table->columns['job_id'])) {
                $this->addColumn('{{%vehicle_usage}}', 'job_id', $this->integer()->null()->after('total_cost')->comment('FK ตาราง job'));
                $this->createIndex('idx_vu_job_id', '{{%vehicle_usage}}', 'job_id');
            }
            if (!isset($table->columns['job_description'])) {
                $this->addColumn('{{%vehicle_usage}}', 'job_description', $this->string(255)->null()->after('job_no')->comment('รายละเอียด Job เช่น งานออฟฟิต'));
            }
            if (!isset($table->columns['fuel_liters'])) {
                $this->addColumn('{{%vehicle_usage}}', 'fuel_liters', $this->decimal(10, 2)->defaultValue(0)->after('fuel_cost')->comment('ปริมาณน้ำมันที่เติม (ลิตร)'));
            }
            if (!isset($table->columns['refuel_mileage'])) {
                $this->addColumn('{{%vehicle_usage}}', 'refuel_mileage', $this->decimal(12, 1)->null()->after('fuel_liters')->comment('เลขไมล์ตอนเติมน้ำมัน'));
            }
            if (!isset($table->columns['passenger_count'])) {
                $this->addColumn('{{%vehicle_usage}}', 'passenger_count', $this->integer()->defaultValue(1)->after('driver_name')->comment('จำนวนผู้ใช้รถ'));
            }
        }
    }

    public function safeDown()
    {
        $table = $this->db->getTableSchema('{{%vehicle_usage}}', true);
        if ($table !== null) {
            foreach (['passenger_count', 'refuel_mileage', 'fuel_liters', 'job_description', 'job_id'] as $col) {
                if (isset($table->columns[$col])) {
                    $this->dropColumn('{{%vehicle_usage}}', $col);
                }
            }
        }
    }
}
