<?php

use yii\db\Migration;

/**
 * Handles the creation of table `{{%vehicle}}`.
 */
class m261208_093000_create_vehicle_table extends Migration
{
    /**
     * {@inheritdoc}
     */
    public function safeUp()
    {
        if ($this->db->getTableSchema('{{%vehicle}}', true) === null) {
            $tableOptions = null;
            if ($this->db->driverName === 'mysql') {
                $tableOptions = 'CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci ENGINE=InnoDB';
            }

            $this->createTable('{{%vehicle}}', [
                'id' => $this->primaryKey(),
                'license_plate' => $this->string(50)->notNull()->comment('เลขทะเบียนรถ'),
                'brand' => $this->string(100)->null()->comment('ยี่ห้อ'),
                'model' => $this->string(100)->null()->comment('รุ่น'),
                'fuel_rate' => $this->decimal(10, 2)->defaultValue(0)->comment('อัตราค่าน้ำมัน (บาท/กม.)'),
                'status' => $this->smallInteger()->defaultValue(1)->comment('สถานะ 1=ใช้งาน, 0=ไม่ใช้งาน'),
                'note' => $this->text()->null()->comment('หมายเหตุ'),
                'company_id' => $this->integer()->defaultValue(0),
                'created_at' => $this->integer()->null(),
                'updated_at' => $this->integer()->null(),
                'created_by' => $this->integer()->null(),
                'updated_by' => $this->integer()->null(),
            ], $tableOptions);

            $this->createIndex('idx_vehicle_license_plate', '{{%vehicle}}', 'license_plate');
            $this->createIndex('idx_vehicle_status', '{{%vehicle}}', 'status');
        }
    }

    /**
     * {@inheritdoc}
     */
    public function safeDown()
    {
        if ($this->db->getTableSchema('{{%vehicle}}', true) !== null) {
            $this->dropTable('{{%vehicle}}');
        }
    }
}
