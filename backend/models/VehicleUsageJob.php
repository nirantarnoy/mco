<?php

namespace backend\models;

use Yii;

/**
 * ตารางแบ่งระยะทางและค่าใช้จ่ายของ 1 เที่ยวรถออกเป็นหลาย Job (TOR Rev.04 เมนู 10 คืนรถ)
 *
 * @property int $id
 * @property int $vehicle_usage_id
 * @property int|null $job_id
 * @property string $job_no
 * @property string|null $job_description
 * @property float $distance_km
 * @property float $fuel_cost
 * @property float $toll_cost
 * @property float $other_cost
 * @property float $total_cost
 * @property string|null $note
 * @property int|null $created_at
 */
class VehicleUsageJob extends \yii\db\ActiveRecord
{
    private static $_tableEnsured = false;

    public static function tableName()
    {
        return 'vehicle_usage_job';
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
                    CREATE TABLE IF NOT EXISTS `vehicle_usage_job` (
                        `id` int(11) NOT NULL AUTO_INCREMENT,
                        `vehicle_usage_id` int(11) NOT NULL,
                        `job_id` int(11) DEFAULT NULL,
                        `job_no` varchar(100) NOT NULL,
                        `job_description` varchar(255) DEFAULT NULL,
                        `distance_km` decimal(12,1) DEFAULT 0.0,
                        `fuel_cost` decimal(12,2) DEFAULT 0.00,
                        `toll_cost` decimal(12,2) DEFAULT 0.00,
                        `other_cost` decimal(12,2) DEFAULT 0.00,
                        `total_cost` decimal(12,2) DEFAULT 0.00,
                        `note` varchar(255) DEFAULT NULL,
                        `created_at` int(11) DEFAULT NULL,
                        PRIMARY KEY (`id`),
                        KEY `idx_vuj_usage` (`vehicle_usage_id`),
                        KEY `idx_vuj_job` (`job_no`)
                    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
                ")->execute();
                $db->getSchema()->refreshTableSchema(self::tableName());
            }
            self::$_tableEnsured = true;
        } catch (\Throwable $e) {
            Yii::error('Failed to ensure vehicle_usage_job table: ' . $e->getMessage(), __METHOD__);
        }
    }

    public function rules()
    {
        return [
            [['vehicle_usage_id', 'job_no'], 'required'],
            [['vehicle_usage_id', 'job_id', 'created_at'], 'integer'],
            [['distance_km', 'fuel_cost', 'toll_cost', 'other_cost', 'total_cost'], 'number', 'min' => 0],
            [['distance_km', 'fuel_cost', 'toll_cost', 'other_cost', 'total_cost'], 'default', 'value' => 0],
            [['job_no'], 'string', 'max' => 100],
            [['job_description', 'note'], 'string', 'max' => 255],
        ];
    }

    public function getVehicleUsage()
    {
        return $this->hasOne(VehicleUsage::class, ['id' => 'vehicle_usage_id']);
    }
}
