<?php

namespace backend\models;

use Yii;

/**
 * @property int $id
 * @property int $vehicle_usage_id
 * @property string|null $photo_type
 * @property string $file_name
 * @property int|null $created_at
 * @property int|null $created_by
 */
class VehicleUsagePhoto extends \yii\db\ActiveRecord
{
    const TYPE_START_MILEAGE = 'start_mileage';
    const TYPE_END_MILEAGE = 'end_mileage';
    const TYPE_VEHICLE = 'vehicle';
    const TYPE_RECEIPT = 'receipt';
    const TYPE_OTHER = 'other';

    private static $_tableEnsured = false;

    public static function tableName()
    {
        return 'vehicle_usage_photo';
    }

    public static function ensureTable()
    {
        if (self::$_tableEnsured) {
            return;
        }
        try {
            $db = Yii::$app->db;
            if ($db->getTableSchema(self::tableName(), true) === null) {
                $db->createCommand("
                    CREATE TABLE IF NOT EXISTS `vehicle_usage_photo` (
                        `id` int(11) NOT NULL AUTO_INCREMENT,
                        `vehicle_usage_id` int(11) NOT NULL,
                        `photo_type` varchar(50) DEFAULT 'other',
                        `file_name` varchar(255) NOT NULL,
                        `created_at` int(11) DEFAULT NULL,
                        `created_by` int(11) DEFAULT NULL,
                        PRIMARY KEY (`id`),
                        KEY `idx_vup_usage` (`vehicle_usage_id`)
                    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
                ")->execute();
                $db->getSchema()->refreshTableSchema(self::tableName());
            }
            self::$_tableEnsured = true;
        } catch (\Exception $e) {
            Yii::error('Failed to ensure vehicle_usage_photo table: ' . $e->getMessage());
        }
    }

    public function rules()
    {
        return [
            [['vehicle_usage_id', 'file_name'], 'required'],
            [['vehicle_usage_id', 'created_at', 'created_by'], 'integer'],
            [['photo_type'], 'string', 'max' => 50],
            [['file_name'], 'string', 'max' => 255],
        ];
    }

    public static function getTypeLabels()
    {
        return [
            self::TYPE_START_MILEAGE => 'เลขไมล์ก่อนออก',
            self::TYPE_END_MILEAGE => 'เลขไมล์หลังใช้',
            self::TYPE_VEHICLE => 'สภาพรถ',
            self::TYPE_RECEIPT => 'สลิป/ใบเสร็จ',
            self::TYPE_OTHER => 'อื่นๆ',
        ];
    }

    public function getTypeLabel()
    {
        $labels = self::getTypeLabels();
        return $labels[$this->photo_type] ?? 'รูปแนบ';
    }
}
