<?php

use yii\db\Migration;

/**
 * Handles the creation of table `{{%customer_doc}}`.
 */
class m261203_120000_create_customer_doc_table extends Migration
{
    /**
     * {@inheritdoc}
     */
    public function safeUp()
    {
        if ($this->db->getTableSchema('{{%customer_doc}}', true) === null) {
            $tableOptions = null;
            if ($this->db->driverName === 'mysql') {
                $tableOptions = 'CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci ENGINE=InnoDB';
            }

            $this->createTable('{{%customer_doc}}', [
                'id' => $this->primaryKey(),
                'customer_id' => $this->integer()->null(),
                'doc_name' => $this->string(255)->null(),
                'note' => $this->string(255)->null(),
                'created_at' => $this->integer()->null(),
                'created_by' => $this->integer()->null(),
            ], $tableOptions);

            $this->createIndex(
                'idx_customer_doc_customer_id',
                '{{%customer_doc}}',
                'customer_id'
            );
        }
    }

    /**
     * {@inheritdoc}
     */
    public function safeDown()
    {
        if ($this->db->getTableSchema('{{%customer_doc}}', true) !== null) {
            $this->dropTable('{{%customer_doc}}');
        }
    }
}
