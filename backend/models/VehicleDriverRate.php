<?php

namespace backend\models;

use Yii;
use yii\behaviors\TimestampBehavior;
use yii\behaviors\BlameableBehavior;

/**
 * @property int $id
 * @property int|null $employee_id
 * @property string $driver_name
 * @property float|null $daily_rate
 * @property int|null $status
 * @property string|null $note
 * @property int|null $created_at
 * @property int|null $updated_at
 * @property int|null $created_by
 * @property int|null $updated_by
 */
class VehicleDriverRate extends \yii\db\ActiveRecord
{
    const STATUS_INACTIVE = 0;
    const STATUS_ACTIVE = 1;

    private static $_tableEnsured = false;

    public static function tableName()
    {
        return 'vehicle_driver_rate';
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
                    CREATE TABLE IF NOT EXISTS `vehicle_driver_rate` (
                        `id` int(11) NOT NULL AUTO_INCREMENT,
                        `employee_id` int(11) DEFAULT NULL,
                        `driver_name` varchar(150) NOT NULL COMMENT 'ชื่อพนักงาน',
                        `daily_rate` decimal(10,2) DEFAULT 0.00 COMMENT 'Rate/วัน',
                        `status` smallint(6) DEFAULT 1,
                        `note` varchar(255) DEFAULT NULL,
                        `created_at` int(11) DEFAULT NULL,
                        `updated_at` int(11) DEFAULT NULL,
                        `created_by` int(11) DEFAULT NULL,
                        `updated_by` int(11) DEFAULT NULL,
                        PRIMARY KEY (`id`),
                        KEY `idx_vdr_status` (`status`)
                    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
                ")->execute();
                $db->getSchema()->refreshTableSchema(self::tableName());
            }
            self::$_tableEnsured = true;
        } catch (\Exception $e) {
            Yii::error('Failed to ensure vehicle_driver_rate table: ' . $e->getMessage());
        }
    }

    public function behaviors()
    {
        return [
            TimestampBehavior::class,
            [
                'class' => BlameableBehavior::class,
                'value' => function () {
                    return (Yii::$app->has('user') && Yii::$app->user && !Yii::$app->user->isGuest) ? Yii::$app->user->id : 1;
                },
            ],
        ];
    }

    public function rules()
    {
        return [
            [['driver_name'], 'required'],
            [['driver_name'], 'trim'],
            [['daily_rate'], 'number', 'min' => 0],
            [['daily_rate'], 'default', 'value' => 0],
            [['status'], 'default', 'value' => self::STATUS_ACTIVE],
            [['employee_id', 'status', 'created_at', 'updated_at', 'created_by', 'updated_by'], 'integer'],
            [['driver_name'], 'string', 'max' => 150],
            [['note'], 'string', 'max' => 255],
        ];
    }

    public function attributeLabels()
    {
        return [
            'id' => 'ID',
            'employee_id' => 'พนักงาน',
            'driver_name' => 'ชื่อพนักงาน',
            'daily_rate' => 'Rate/วัน (บาท)',
            'status' => 'สถานะ',
            'note' => 'หมายเหตุ',
        ];
    }
}
