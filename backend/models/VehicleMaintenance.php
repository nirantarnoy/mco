<?php

namespace backend\models;

use Yii;
use yii\behaviors\TimestampBehavior;
use yii\behaviors\BlameableBehavior;

/**
 * เมนู 23: ระบบแจ้งซ่อมรถและบำรุงรักษา (TOR Rev.04 หน้า 6)
 *
 * @property int $id
 * @property int $vehicle_id
 * @property string $report_date วันที่แจ้ง / ส่งซ่อม
 * @property float|null $current_mileage เลขไมล์ขณะส่งซ่อม
 * @property string $symptom อาการ / สาเหตุที่แจ้งซ่อม
 * @property string|null $work_done รายละเอียดงานที่ทำ / อู่ซ่อม
 * @property float $parts_cost ค่าอะไหล่
 * @property float $labor_cost ค่าแรงซ่อม
 * @property float $total_cost รวมค่าซ่อม
 * @property string $reminder_type ประเภทการเตือนครั้งถัดไป: none | mileage | date
 * @property float|null $next_reminder_mileage เตือนเมื่อถึงเลขไมล์
 * @property string|null $next_reminder_date เตือนเมื่อถึงวันที่
 * @property string|null $symptom_photo รูปภาพอาการ
 * @property string|null $bill_photo รูปภาพบิลค่าซ่อม
 * @property int $status 1=แจ้งซ่อม/กำลังซ่อม, 2=ซ่อมเสร็จแล้ว
 * @property int|null $created_at
 * @property int|null $updated_at
 * @property int|null $created_by
 * @property int|null $updated_by
 *
 * @property Vehicle $vehicle
 */
class VehicleMaintenance extends \yii\db\ActiveRecord
{
    const STATUS_IN_PROGRESS = 1;
    const STATUS_COMPLETED = 2;

    const REMINDER_NONE = 'none';
    const REMINDER_MILEAGE = 'mileage';
    const REMINDER_DATE = 'date';

    private static $_tableEnsured = false;

    public static function tableName()
    {
        return 'vehicle_maintenance';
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
                    CREATE TABLE IF NOT EXISTS `vehicle_maintenance` (
                        `id` int(11) NOT NULL AUTO_INCREMENT,
                        `vehicle_id` int(11) NOT NULL,
                        `report_date` date NOT NULL COMMENT 'วันที่ส่งซ่อม/แจ้งซ่อม',
                        `current_mileage` decimal(12,1) DEFAULT NULL COMMENT 'เลขไมล์ขณะส่งซ่อม',
                        `symptom` text NOT NULL COMMENT 'อาการที่แจ้ง',
                        `work_done` text DEFAULT NULL COMMENT 'งานที่ทำ / อู่ซ่อม',
                        `parts_cost` decimal(12,2) DEFAULT 0.00 COMMENT 'ค่าอะไหล่',
                        `labor_cost` decimal(12,2) DEFAULT 0.00 COMMENT 'ค่าแรงซ่อม',
                        `total_cost` decimal(12,2) DEFAULT 0.00 COMMENT 'รวมค่าซ่อม',
                        `reminder_type` varchar(20) DEFAULT 'none' COMMENT 'none, mileage, date',
                        `next_reminder_mileage` decimal(12,1) DEFAULT NULL COMMENT 'เตือนครั้งถัดไปตามเลขไมล์',
                        `next_reminder_date` date DEFAULT NULL COMMENT 'เตือนครั้งถัดไปตามวันที่',
                        `symptom_photo` varchar(255) DEFAULT NULL COMMENT 'รูปอาการ',
                        `bill_photo` varchar(255) DEFAULT NULL COMMENT 'รูปบิลค่าซ่อม',
                        `status` smallint(6) DEFAULT 1 COMMENT '1=กำลังซ่อม, 2=เสร็จสิ้น',
                        `created_at` int(11) DEFAULT NULL,
                        `updated_at` int(11) DEFAULT NULL,
                        `created_by` int(11) DEFAULT NULL,
                        `updated_by` int(11) DEFAULT NULL,
                        PRIMARY KEY (`id`),
                        KEY `idx_vm_vehicle` (`vehicle_id`),
                        KEY `idx_vm_date` (`report_date`),
                        KEY `idx_vm_status` (`status`)
                    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
                ")->execute();
                $db->getSchema()->refreshTableSchema(self::tableName());
            }
            self::$_tableEnsured = true;
        } catch (\Throwable $e) {
            Yii::error('Failed to ensure vehicle_maintenance table: ' . $e->getMessage(), __METHOD__);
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
            [['vehicle_id', 'report_date', 'symptom'], 'required'],
            [['vehicle_id', 'status', 'created_at', 'updated_at', 'created_by', 'updated_by'], 'integer'],
            [['current_mileage', 'parts_cost', 'labor_cost', 'total_cost', 'next_reminder_mileage'], 'number', 'min' => 0],
            [['parts_cost', 'labor_cost', 'total_cost'], 'default', 'value' => 0],
            [['status'], 'default', 'value' => self::STATUS_IN_PROGRESS],
            [['reminder_type'], 'default', 'value' => self::REMINDER_NONE],
            [['reminder_type'], 'in', 'range' => [self::REMINDER_NONE, self::REMINDER_MILEAGE, self::REMINDER_DATE]],
            [['report_date', 'next_reminder_date'], 'safe'],
            [['symptom', 'work_done'], 'string'],
            [['symptom_photo', 'bill_photo'], 'string', 'max' => 255],
        ];
    }

    public function beforeSave($insert)
    {
        if (parent::beforeSave($insert)) {
            $this->total_cost = round((float)$this->parts_cost + (float)$this->labor_cost, 2);
            if ($this->reminder_type === self::REMINDER_NONE) {
                $this->next_reminder_mileage = null;
                $this->next_reminder_date = null;
            } elseif ($this->reminder_type === self::REMINDER_MILEAGE) {
                $this->next_reminder_date = null;
            } elseif ($this->reminder_type === self::REMINDER_DATE) {
                $this->next_reminder_mileage = null;
            }
            return true;
        }
        return false;
    }

    public function getVehicle()
    {
        return $this->hasOne(Vehicle::class, ['id' => 'vehicle_id']);
    }

    /**
     * ตรวจสอบว่ารายการนี้ถึงกำหนดเตือนเช็คระยะ/ซ่อมครั้งถัดไปหรือยัง
     * คืนค่า null (ยังไม่ถึง) หรือข้อความแจ้งเตือน
     */
    public function getDueReminderAlert(?float $latestVehicleMileage = null): ?string
    {
        if ($this->reminder_type === self::REMINDER_DATE && !empty($this->next_reminder_date)) {
            $today = date('Y-m-d');
            $soon = date('Y-m-d', strtotime('+7 days'));
            if ($this->next_reminder_date <= $today) {
                return 'ครบกำหนดซ่อม/เช็คระยะแล้ว (' . date('d/m/Y', strtotime($this->next_reminder_date)) . ')';
            }
            if ($this->next_reminder_date <= $soon) {
                return 'ใกล้ครบกำหนดเช็คระยะ (' . date('d/m/Y', strtotime($this->next_reminder_date)) . ')';
            }
        }
        if ($this->reminder_type === self::REMINDER_MILEAGE && !empty($this->next_reminder_mileage)) {
            $cur = $latestVehicleMileage !== null ? $latestVehicleMileage : (VehicleUsage::getPreviousEndMileage($this->vehicle_id) ?? 0);
            $target = (float)$this->next_reminder_mileage;
            if ($cur >= $target) {
                return 'ครบระยะเลขไมล์แล้ว (ปัจจุบัน ' . number_format($cur, 0) . ' / กำหนด ' . number_format($target, 0) . ' กม.)';
            }
            if (($target - $cur) <= 500) {
                return 'ใกล้ครบระยะเลขไมล์ (เหลือ ' . number_format($target - $cur, 0) . ' กม.)';
            }
        }
        return null;
    }
}
