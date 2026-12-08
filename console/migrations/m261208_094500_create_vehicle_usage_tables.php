<?php

use yii\db\Migration;

/**
 * Handles the creation of tables `vehicle_driver_rate`, `vehicle_usage`, and `vehicle_usage_photo`.
 */
class m261208_094500_create_vehicle_usage_tables extends Migration
{
    public function safeUp()
    {
        $tableOptions = null;
        if ($this->db->driverName === 'mysql') {
            $tableOptions = 'CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci ENGINE=InnoDB';
        }

        if ($this->db->getTableSchema('{{%vehicle_driver_rate}}', true) === null) {
            $this->createTable('{{%vehicle_driver_rate}}', [
                'id' => $this->primaryKey(),
                'employee_id' => $this->integer()->null(),
                'driver_name' => $this->string(150)->notNull()->comment('ชื่อพนักงาน'),
                'daily_rate' => $this->decimal(10, 2)->defaultValue(0)->comment('Rate/วัน'),
                'status' => $this->smallInteger()->defaultValue(1),
                'note' => $this->string(255)->null(),
                'created_at' => $this->integer()->null(),
                'updated_at' => $this->integer()->null(),
                'created_by' => $this->integer()->null(),
                'updated_by' => $this->integer()->null(),
            ], $tableOptions);
            $this->createIndex('idx_vdr_status', '{{%vehicle_driver_rate}}', 'status');
        }

        if ($this->db->getTableSchema('{{%vehicle_usage}}', true) === null) {
            $this->createTable('{{%vehicle_usage}}', [
                'id' => $this->primaryKey(),
                'usage_date' => $this->date()->notNull()->comment('วันที่ใช้รถ'),
                'vehicle_id' => $this->integer()->notNull()->comment('รหัสรถยนต์'),
                'driver_rate_id' => $this->integer()->null()->comment('รหัส Rate พนักงาน'),
                'driver_name' => $this->string(150)->notNull()->comment('ชื่อพนักงาน'),
                'daily_rate' => $this->decimal(10, 2)->defaultValue(0)->comment('Rate/วัน'),
                'fuel_rate' => $this->decimal(10, 2)->defaultValue(0)->comment('Fuel Rate บาท/กม.'),
                'start_time' => $this->string(10)->null()->comment('เวลาออก'),
                'end_time' => $this->string(10)->null()->comment('เวลาคืน'),
                'start_mileage' => $this->decimal(12, 1)->defaultValue(0)->comment('เลขไมล์ก่อนออก'),
                'end_mileage' => $this->decimal(12, 1)->null()->comment('เลขไมล์หลังใช้'),
                'distance_km' => $this->decimal(12, 1)->defaultValue(0)->comment('ระยะทาง (กม.)'),
                'fuel_cost' => $this->decimal(12, 2)->defaultValue(0)->comment('ค่าน้ำมันตาม Rate'),
                'actual_fuel_cost' => $this->decimal(12, 2)->defaultValue(0)->comment('ค่าน้ำมันเติมจริง'),
                'toll_cost' => $this->decimal(12, 2)->defaultValue(0)->comment('ค่าทางด่วน'),
                'other_cost' => $this->decimal(12, 2)->defaultValue(0)->comment('ค่าใช้จ่ายอื่นๆ'),
                'total_cost' => $this->decimal(12, 2)->defaultValue(0)->comment('รวมค่าใช้จ่าย'),
                'job_no' => $this->string(100)->null()->comment('เลขที่งาน / Job No.'),
                'destination' => $this->string(255)->null()->comment('สถานที่ / จุดหมาย'),
                'purpose' => $this->text()->null()->comment('รายละเอียดงาน / หมายเหตุ'),
                'status' => $this->smallInteger()->defaultValue(1)->comment('1=กำลังใช้งาน, 2=เสร็จสิ้น'),
                'created_at' => $this->integer()->null(),
                'updated_at' => $this->integer()->null(),
                'created_by' => $this->integer()->null(),
                'updated_by' => $this->integer()->null(),
            ], $tableOptions);
            $this->createIndex('idx_vu_date', '{{%vehicle_usage}}', 'usage_date');
            $this->createIndex('idx_vu_vehicle', '{{%vehicle_usage}}', 'vehicle_id');
            $this->createIndex('idx_vu_status', '{{%vehicle_usage}}', 'status');
        }

        if ($this->db->getTableSchema('{{%vehicle_usage_photo}}', true) === null) {
            $this->createTable('{{%vehicle_usage_photo}}', [
                'id' => $this->primaryKey(),
                'vehicle_usage_id' => $this->integer()->notNull(),
                'photo_type' => $this->string(50)->defaultValue('other')->comment('start_mileage, end_mileage, vehicle, receipt, other'),
                'file_name' => $this->string(255)->notNull(),
                'created_at' => $this->integer()->null(),
                'created_by' => $this->integer()->null(),
            ], $tableOptions);
            $this->createIndex('idx_vup_usage', '{{%vehicle_usage_photo}}', 'vehicle_usage_id');
        }
    }

    public function safeDown()
    {
        if ($this->db->getTableSchema('{{%vehicle_usage_photo}}', true) !== null) {
            $this->dropTable('{{%vehicle_usage_photo}}');
        }
        if ($this->db->getTableSchema('{{%vehicle_usage}}', true) !== null) {
            $this->dropTable('{{%vehicle_usage}}');
        }
        if ($this->db->getTableSchema('{{%vehicle_driver_rate}}', true) !== null) {
            $this->dropTable('{{%vehicle_driver_rate}}');
        }
    }
}
