<?php

namespace backend\models;

use Yii;
use yii\behaviors\TimestampBehavior;

/**
 * แผนบำรุงรักษารถแต่ละคันตามระยะเวลา / ระยะทาง พร้อมแจ้งเตือนล่วงหน้า 7 วัน
 *
 * @property int $id
 * @property int $vehicle_id
 * @property string $plan_name
 * @property string $plan_type date|mileage|both
 * @property int|null $interval_days
 * @property float|null $interval_km
 * @property string|null $last_done_date
 * @property float|null $last_done_mileage
 * @property string|null $next_due_date
 * @property float|null $next_due_mileage
 * @property int $alert_before_days
 * @property float $alert_before_km
 * @property string|null $note
 * @property int $status
 * @property int|null $created_at
 * @property int|null $updated_at
 *
 * @property Vehicle $vehicle
 */
class VehicleMaintenancePlan extends \yii\db\ActiveRecord
{
    const TYPE_DATE = 'date';
    const TYPE_MILEAGE = 'mileage';
    const TYPE_BOTH = 'both';

    private static $_tableEnsured = false;

    public static function tableName()
    {
        return 'vehicle_maintenance_plan';
    }

    public static function ensureTable()
    {
        Vehicle::ensureTable();
        if (self::$_tableEnsured) {
            return;
        }
        try {
            $db = Yii::$app->db;
            if ($db->getTableSchema(self::tableName(), true) === null) {
                $db->createCommand("
                    CREATE TABLE IF NOT EXISTS `vehicle_maintenance_plan` (
                        `id` int(11) NOT NULL AUTO_INCREMENT,
                        `vehicle_id` int(11) NOT NULL,
                        `plan_name` varchar(200) NOT NULL COMMENT 'ชื่อแผนบำรุงรักษา เช่น ถ่ายน้ำมันเครื่อง, ต่อ พรบ.',
                        `plan_type` varchar(20) NOT NULL DEFAULT 'both' COMMENT 'date, mileage, both',
                        `interval_days` int(11) DEFAULT NULL COMMENT 'รอบระยะเวลา (วัน)',
                        `interval_km` decimal(12,1) DEFAULT NULL COMMENT 'รอบระยะทาง (กม.)',
                        `last_done_date` date DEFAULT NULL COMMENT 'วันที่ทำล่าสุด',
                        `last_done_mileage` decimal(12,1) DEFAULT NULL COMMENT 'เลขไมล์ที่ทำล่าสุด',
                        `next_due_date` date DEFAULT NULL COMMENT 'วันที่ครบกำหนดถัดไป',
                        `next_due_mileage` decimal(12,1) DEFAULT NULL COMMENT 'เลขไมล์ครบกำหนดถัดไป',
                        `alert_before_days` int(11) NOT NULL DEFAULT 7 COMMENT 'แจ้งเตือนล่วงหน้า (วัน)',
                        `alert_before_km` decimal(10,1) NOT NULL DEFAULT 500.0 COMMENT 'แจ้งเตือนล่วงหน้า (กม.)',
                        `note` varchar(255) DEFAULT NULL,
                        `status` smallint(6) NOT NULL DEFAULT 1,
                        `created_at` int(11) DEFAULT NULL,
                        `updated_at` int(11) DEFAULT NULL,
                        PRIMARY KEY (`id`),
                        KEY `idx_vmp_vehicle` (`vehicle_id`),
                        KEY `idx_vmp_due_date` (`next_due_date`)
                    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
                ")->execute();
                $db->getSchema()->refreshTableSchema(self::tableName());
            }
            self::$_tableEnsured = true;
        } catch (\Throwable $e) {
            Yii::error('Failed to ensure vehicle_maintenance_plan table: ' . $e->getMessage(), __METHOD__);
        }
    }

    public function behaviors()
    {
        return [TimestampBehavior::class];
    }

    public function rules()
    {
        return [
            [['vehicle_id', 'plan_name'], 'required'],
            [['vehicle_id', 'interval_days', 'alert_before_days', 'status', 'created_at', 'updated_at'], 'integer'],
            [['interval_km', 'last_done_mileage', 'next_due_mileage', 'alert_before_km'], 'number', 'min' => 0],
            [['last_done_date', 'next_due_date'], 'safe'],
            [['plan_type'], 'in', 'range' => [self::TYPE_DATE, self::TYPE_MILEAGE, self::TYPE_BOTH]],
            [['plan_type'], 'default', 'value' => self::TYPE_BOTH],
            [['alert_before_days'], 'default', 'value' => 7],
            [['alert_before_km'], 'default', 'value' => 500],
            [['status'], 'default', 'value' => 1],
            [['plan_name'], 'string', 'max' => 200],
            [['note'], 'string', 'max' => 255],
            [['plan_name', 'note'], 'trim'],
        ];
    }

    public function getVehicle()
    {
        return $this->hasOne(Vehicle::class, ['id' => 'vehicle_id']);
    }

    /**
     * ประเมินสถานะแผนบำรุงรักษาเทียบกับวันที่ปัจจุบันและเลขไมล์ล่าสุดของรถ
     * @return array ['level' => 'overdue'|'due_soon'|'ok', 'messages' => string[]]
     */
    public function evaluateStatus(float $currentMileage = 0): array
    {
        $level = 'ok';
        $messages = [];
        $warnDays = max(1, (int)($this->alert_before_days ?: 7));
        $warnKm = max(0, (float)($this->alert_before_km ?: 500));

        if (($this->plan_type === self::TYPE_DATE || $this->plan_type === self::TYPE_BOTH) && !empty($this->next_due_date)) {
            $todayTs = strtotime(date('Y-m-d'));
            $dueTs = strtotime($this->next_due_date);
            if ($dueTs !== false) {
                $daysLeft = (int)round(($dueTs - $todayTs) / 86400);
                if ($daysLeft < 0) {
                    $level = 'overdue';
                    $messages[] = 'เกินกำหนดเวลาแล้ว ' . abs($daysLeft) . ' วัน (' . $this->next_due_date . ')';
                } elseif ($daysLeft === 0) {
                    $level = 'overdue';
                    $messages[] = 'ครบกำหนดวันนี้ (' . $this->next_due_date . ')';
                } elseif ($daysLeft <= $warnDays) {
                    if ($level !== 'overdue') $level = 'due_soon';
                    $messages[] = 'อีก ' . $daysLeft . ' วันครบกำหนด (' . $this->next_due_date . ')';
                }
            }
        }

        if (($this->plan_type === self::TYPE_MILEAGE || $this->plan_type === self::TYPE_BOTH) && $this->next_due_mileage > 0 && $currentMileage > 0) {
            $kmLeft = (float)$this->next_due_mileage - $currentMileage;
            if ($kmLeft <= 0) {
                $level = 'overdue';
                $messages[] = 'เกินระยะไมล์แล้ว ' . number_format(abs($kmLeft), 0) . ' กม. (กำหนด ' . number_format((float)$this->next_due_mileage, 0) . ')';
            } elseif ($kmLeft <= $warnKm) {
                if ($level !== 'overdue') $level = 'due_soon';
                $messages[] = 'เหลืออีก ' . number_format($kmLeft, 0) . ' กม. ถึงกำหนด (' . number_format((float)$this->next_due_mileage, 0) . ')';
            }
        }

        return [
            'level' => $level,
            'messages' => $messages,
        ];
    }
}
