<?php

namespace backend\models;

use Yii;

/**
 * ประวัติการปรับอัตราต้นทุนรถ (บาท/กม.) รายคัน พร้อมวันที่เริ่มใช้และเหตุผล (TOR Rev.04 หน้า 6)
 *
 * @property int $id
 * @property int $vehicle_id
 * @property float $fuel_rate อัตราบาท/กม.
 * @property string $effective_date วันที่เริ่มใช้
 * @property string|null $reason เหตุผลที่ปรับอัตรา
 * @property int|null $created_by
 * @property int|null $created_at
 */
class VehicleRateHistory extends \yii\db\ActiveRecord
{
    private static $_tableEnsured = false;

    public static function tableName()
    {
        return 'vehicle_rate_history';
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
                    CREATE TABLE IF NOT EXISTS `vehicle_rate_history` (
                        `id` int(11) NOT NULL AUTO_INCREMENT,
                        `vehicle_id` int(11) NOT NULL,
                        `fuel_rate` decimal(10,2) NOT NULL DEFAULT 0.00,
                        `effective_date` date NOT NULL,
                        `reason` varchar(255) DEFAULT NULL,
                        `created_by` int(11) DEFAULT NULL,
                        `created_at` int(11) DEFAULT NULL,
                        PRIMARY KEY (`id`),
                        KEY `idx_vrh_vehicle_date` (`vehicle_id`, `effective_date`)
                    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
                ")->execute();
                $db->getSchema()->refreshTableSchema(self::tableName());
            }
            self::$_tableEnsured = true;
        } catch (\Throwable $e) {
            Yii::error('Failed to ensure vehicle_rate_history table: ' . $e->getMessage(), __METHOD__);
        }
    }

    public function rules()
    {
        return [
            [['vehicle_id', 'fuel_rate', 'effective_date'], 'required'],
            [['vehicle_id', 'created_by', 'created_at'], 'integer'],
            [['fuel_rate'], 'number', 'min' => 0],
            [['effective_date'], 'safe'],
            [['reason'], 'string', 'max' => 255],
        ];
    }

    /**
     * บันทึกประวัติการปรับเรทและอัปเดตค่า fuel_rate ปัจจุบันบนตาราง vehicle
     */
    public static function recordRateChange(int $vehicleId, float $newRate, ?string $effectiveDate = null, ?string $reason = null): bool
    {
        self::ensureTable();
        $h = new self();
        $h->vehicle_id = $vehicleId;
        $h->fuel_rate = $newRate;
        $h->effective_date = $effectiveDate ?: date('Y-m-d');
        $h->reason = trim((string)$reason) ?: 'ปรับอัตราต้นทุนรถ';
        $h->created_by = (Yii::$app->has('user') && !Yii::$app->user->isGuest) ? Yii::$app->user->id : 1;
        $h->created_at = time();
        if ($h->save()) {
            $v = Vehicle::findOne($vehicleId);
            if ($v) {
                $v->fuel_rate = $newRate;
                $v->save(false);
            }
            return true;
        }
        return false;
    }

    public function getVehicle()
    {
        return $this->hasOne(Vehicle::class, ['id' => 'vehicle_id']);
    }
}
