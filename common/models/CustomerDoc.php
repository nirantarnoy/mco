<?php

namespace common\models;

use Yii;

/**
 * This is the model class for table "customer_doc".
 *
 * @property int $id
 * @property int|null $customer_id
 * @property string|null $doc_name
 * @property string|null $note
 * @property int|null $created_at
 * @property int|null $created_by
 */
class CustomerDoc extends \yii\db\ActiveRecord
{
    /**
     * {@inheritdoc}
     */
    public static function tableName()
    {
        return 'customer_doc';
    }

    private static $_tableEnsured = false;

    public static function ensureTable()
    {
        if (self::$_tableEnsured) {
            return;
        }
        try {
            $db = Yii::$app->db;
            if ($db->getTableSchema(self::tableName(), true) === null) {
                $db->createCommand("
                    CREATE TABLE IF NOT EXISTS `customer_doc` (
                        `id` int(11) NOT NULL AUTO_INCREMENT,
                        `customer_id` int(11) DEFAULT NULL,
                        `doc_name` varchar(255) DEFAULT NULL,
                        `note` varchar(255) DEFAULT NULL,
                        `created_at` int(11) DEFAULT NULL,
                        `created_by` int(11) DEFAULT NULL,
                        PRIMARY KEY (`id`),
                        KEY `idx_customer_doc_customer_id` (`customer_id`)
                    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
                ")->execute();
                $db->getSchema()->refreshTableSchema(self::tableName());
            }
            self::$_tableEnsured = true;
        } catch (\Exception $e) {
            Yii::error('Failed to ensure customer_doc table: ' . $e->getMessage());
        }
    }

    /**
     * {@inheritdoc}
     */
    public function rules()
    {
        return [
            [['customer_id', 'doc_name', 'note', 'created_at', 'created_by'], 'default', 'value' => null],
            [['customer_id', 'created_at', 'created_by'], 'integer'],
            [['doc_name', 'note'], 'string', 'max' => 255],
        ];
    }

    /**
     * {@inheritdoc}
     */
    public function attributeLabels()
    {
        return [
            'id' => 'ID',
            'customer_id' => 'Customer ID',
            'doc_name' => 'Doc Name',
            'note' => 'Note',
            'created_at' => 'Created At',
            'created_by' => 'Created By',
        ];
    }
}
