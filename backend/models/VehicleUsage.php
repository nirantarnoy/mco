<?php

namespace backend\models;

use Yii;
use yii\behaviors\TimestampBehavior;
use yii\behaviors\BlameableBehavior;

/**
 * @property int $id
 * @property string $usage_date
 * @property int $vehicle_id
 * @property int|null $driver_rate_id
 * @property string $driver_name
 * @property float|null $daily_rate
 * @property float|null $fuel_rate
 * @property string|null $start_time
 * @property string|null $end_time
 * @property float|null $start_mileage
 * @property float|null $end_mileage
 * @property float|null $distance_km
 * @property float|null $fuel_cost
 * @property float|null $actual_fuel_cost
 * @property float|null $toll_cost
 * @property float|null $other_cost
 * @property float|null $total_cost
 * @property string|null $job_no
 * @property string|null $destination
 * @property string|null $purpose
 * @property int|null $status
 * @property int|null $created_at
 * @property int|null $updated_at
 * @property int|null $created_by
 * @property int|null $updated_by
 *
 * @property Vehicle $vehicle
 * @property VehicleUsagePhoto[] $photos
 */
class VehicleUsage extends \yii\db\ActiveRecord
{
    const STATUS_IN_USE = 1;
    const STATUS_COMPLETED = 2;

    private static $_tableEnsured = false;

    public static function tableName()
    {
        return 'vehicle_usage';
    }

    public static function ensureTables()
    {
        Vehicle::ensureTable();
        VehicleDriverRate::ensureTable();
        VehicleUsagePhoto::ensureTable();
        VehicleUsageJob::ensureTable();

        if (self::$_tableEnsured) {
            return;
        }
        try {
            $db = Yii::$app->db;
            if ($db->getTableSchema(self::tableName(), true) === null) {
                $db->createCommand("
                    CREATE TABLE IF NOT EXISTS `vehicle_usage` (
                        `id` int(11) NOT NULL AUTO_INCREMENT,
                        `usage_date` date NOT NULL COMMENT 'วันที่ใช้รถ',
                        `vehicle_id` int(11) NOT NULL COMMENT 'รหัสรถยนต์',
                        `driver_rate_id` int(11) DEFAULT NULL COMMENT 'รหัส Rate พนักงาน',
                        `driver_name` varchar(150) NOT NULL COMMENT 'ชื่อพนักงาน',
                        `daily_rate` decimal(10,2) DEFAULT 0.00 COMMENT 'Rate/วัน',
                        `fuel_rate` decimal(10,2) DEFAULT 0.00 COMMENT 'Fuel Rate บาท/กม.',
                        `start_time` varchar(10) DEFAULT NULL COMMENT 'เวลาออก',
                        `end_time` varchar(10) DEFAULT NULL COMMENT 'เวลาคืน',
                        `start_mileage` decimal(12,1) DEFAULT 0.0 COMMENT 'เลขไมล์ก่อนออก',
                        `end_mileage` decimal(12,1) DEFAULT NULL COMMENT 'เลขไมล์หลังใช้',
                        `distance_km` decimal(12,1) DEFAULT 0.0 COMMENT 'ระยะทาง (กม.)',
                        `fuel_cost` decimal(12,2) DEFAULT 0.00 COMMENT 'ค่าน้ำมันตาม Rate',
                        `actual_fuel_cost` decimal(12,2) DEFAULT 0.00 COMMENT 'ค่าน้ำมันเติมจริง',
                        `toll_cost` decimal(12,2) DEFAULT 0.00 COMMENT 'ค่าทางด่วน',
                        `other_cost` decimal(12,2) DEFAULT 0.00 COMMENT 'ค่าใช้จ่ายอื่นๆ',
                        `total_cost` decimal(12,2) DEFAULT 0.00 COMMENT 'รวมค่าใช้จ่าย',
                        `job_no` varchar(100) DEFAULT NULL COMMENT 'เลขที่งาน / Job No.',
                        `destination` varchar(255) DEFAULT NULL COMMENT 'สถานที่ / จุดหมาย',
                        `purpose` text DEFAULT NULL COMMENT 'รายละเอียดงาน / หมายเหตุ',
                        `status` smallint(6) DEFAULT 1 COMMENT '1=กำลังใช้งาน, 2=เสร็จสิ้น',
                        `created_at` int(11) DEFAULT NULL,
                        `updated_at` int(11) DEFAULT NULL,
                        `created_by` int(11) DEFAULT NULL,
                        `updated_by` int(11) DEFAULT NULL,
                        PRIMARY KEY (`id`),
                        KEY `idx_vu_date` (`usage_date`),
                        KEY `idx_vu_vehicle` (`vehicle_id`),
                        KEY `idx_vu_status` (`status`)
                    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
                ")->execute();
                $db->getSchema()->refreshTableSchema(self::tableName());
            } else {
                // Ensure new columns exist on existing table
                $tbl = $db->getTableSchema(self::tableName(), true);
                if ($tbl) {
                    $altered = false;
                    if (!isset($tbl->columns['job_id'])) {
                        $db->createCommand()->addColumn(self::tableName(), 'job_id', 'INT(11) NULL AFTER total_cost')->execute();
                        $altered = true;
                    }
                    if (!isset($tbl->columns['job_description'])) {
                        $db->createCommand()->addColumn(self::tableName(), 'job_description', 'VARCHAR(255) NULL AFTER job_no')->execute();
                        $altered = true;
                    }
                    if (!isset($tbl->columns['fuel_liters'])) {
                        $db->createCommand()->addColumn(self::tableName(), 'fuel_liters', 'DECIMAL(10,2) DEFAULT 0 AFTER fuel_cost')->execute();
                        $altered = true;
                    }
                    if (!isset($tbl->columns['refuel_mileage'])) {
                        $db->createCommand()->addColumn(self::tableName(), 'refuel_mileage', 'DECIMAL(12,1) NULL AFTER fuel_liters')->execute();
                        $altered = true;
                    }
                    if (!isset($tbl->columns['passenger_count'])) {
                        $db->createCommand()->addColumn(self::tableName(), 'passenger_count', 'INT(11) DEFAULT 1 AFTER driver_name')->execute();
                        $altered = true;
                    }
                    if (!isset($tbl->columns['companion_ids'])) {
                        $db->createCommand()->addColumn(self::tableName(), 'companion_ids', 'TEXT NULL AFTER driver_name')->execute();
                        $altered = true;
                    }
                    if (!isset($tbl->columns['companions'])) {
                        $db->createCommand()->addColumn(self::tableName(), 'companions', 'TEXT NULL AFTER companion_ids')->execute();
                        $altered = true;
                    }
                    if (!isset($tbl->columns['fuel_station'])) {
                        $db->createCommand()->addColumn(self::tableName(), 'fuel_station', 'VARCHAR(150) NULL AFTER fuel_liters')->execute();
                        $altered = true;
                    }
                    if (!isset($tbl->columns['mileage_ocr_note'])) {
                        $db->createCommand()->addColumn(self::tableName(), 'mileage_ocr_note', 'VARCHAR(255) NULL AFTER end_mileage')->execute();
                        $altered = true;
                    }
                    if (!isset($tbl->columns['mileage_gap_km'])) {
                        $db->createCommand()->addColumn(self::tableName(), 'mileage_gap_km', 'DECIMAL(12,1) DEFAULT 0 AFTER distance_km')->execute();
                        $altered = true;
                    }
                    if (!isset($tbl->columns['is_mileage_anomaly'])) {
                        $db->createCommand()->addColumn(self::tableName(), 'is_mileage_anomaly', 'TINYINT(1) DEFAULT 0 AFTER mileage_gap_km')->execute();
                        $altered = true;
                    }
                    if (!isset($tbl->columns['fuel_variance_pct'])) {
                        $db->createCommand()->addColumn(self::tableName(), 'fuel_variance_pct', 'DECIMAL(8,2) NULL AFTER actual_fuel_cost')->execute();
                        $altered = true;
                    }
                    if (!isset($tbl->columns['is_fuel_anomaly'])) {
                        $db->createCommand()->addColumn(self::tableName(), 'is_fuel_anomaly', 'TINYINT(1) DEFAULT 0 AFTER fuel_variance_pct')->execute();
                        $altered = true;
                    }
                    if ($altered) {
                        $db->getSchema()->refreshTableSchema(self::tableName());
                    }
                }
            }
            self::$_tableEnsured = true;
        } catch (\Exception $e) {
            Yii::error('Failed to ensure vehicle_usage table: ' . $e->getMessage());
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
            [['usage_date', 'vehicle_id', 'driver_name', 'start_time', 'start_mileage'], 'required', 'message' => 'กรุณากรอก {attribute}'],
            [['usage_date'], 'date', 'format' => 'php:Y-m-d', 'message' => 'รูปแบบวันที่ใช้รถไม่ถูกต้อง (YYYY-MM-DD)'],
            [['vehicle_id'], 'integer', 'min' => 1, 'message' => 'กรุณาเลือกรถยนต์ที่ถูกต้อง'],
            [['vehicle_id'], 'exist', 'targetClass' => Vehicle::class, 'targetAttribute' => ['vehicle_id' => 'id'], 'message' => 'ไม่พบข้อมูลรถยนต์ที่เลือกในระบบ'],
            [['driver_rate_id', 'job_id', 'status', 'is_mileage_anomaly', 'is_fuel_anomaly', 'created_at', 'updated_at', 'created_by', 'updated_by'], 'integer'],
            [['passenger_count'], 'integer', 'min' => 1, 'max' => 50, 'tooSmall' => 'จำนวนผู้โดยสารต้องอย่างน้อย 1 คน'],
            [['start_mileage'], 'number', 'min' => 0.1, 'max' => 9999999.9, 'tooSmall' => 'กรุณากรอกเลขไมล์ก่อนออก (ต้องมากกว่า 0)'],
            [['end_mileage'], 'number', 'min' => 0.1, 'max' => 9999999.9, 'skipOnEmpty' => true],
            [['refuel_mileage'], 'number', 'min' => 0, 'max' => 9999999.9, 'skipOnEmpty' => true],
            [['fuel_liters'], 'number', 'min' => 0, 'max' => 9999.99],
            [['daily_rate', 'fuel_rate', 'distance_km', 'fuel_cost', 'actual_fuel_cost', 'toll_cost', 'other_cost', 'total_cost'], 'number', 'min' => 0, 'max' => 9999999.99],
            [['start_time'], 'match', 'pattern' => '/^([01]\d|2[0-3]):[0-5]\d(:[0-5]\d)?$/', 'message' => 'รูปแบบเวลาออกไม่ถูกต้อง (HH:MM)'],
            [['end_time'], 'match', 'pattern' => '/^([01]\d|2[0-3]):[0-5]\d(:[0-5]\d)?$/', 'skipOnEmpty' => true, 'message' => 'รูปแบบเวลาคืนรถไม่ถูกต้อง (HH:MM)'],
            [['end_mileage'], 'validateEndMileage'],
            [['end_time'], 'validateEndTime'],
            [['refuel_mileage'], 'validateRefuelMileage'],
            [['mileage_gap_km', 'fuel_variance_pct'], 'number'],
            [['daily_rate', 'fuel_rate', 'distance_km', 'mileage_gap_km', 'fuel_cost', 'fuel_liters', 'actual_fuel_cost', 'toll_cost', 'other_cost', 'total_cost'], 'default', 'value' => 0],
            [['is_mileage_anomaly', 'is_fuel_anomaly'], 'default', 'value' => 0],
            [['passenger_count'], 'default', 'value' => 1],
            [['companion_ids', 'companions'], 'string'],
            [['purpose'], 'string', 'max' => 2000],
            [['driver_name'], 'string', 'min' => 2, 'max' => 150, 'tooShort' => 'ชื่อคนขับรถต้องมีอย่างน้อย 2 ตัวอักษร'],
            [['fuel_station'], 'string', 'max' => 150],
            [['job_no'], 'string', 'max' => 100],
            [['job_description', 'destination', 'mileage_ocr_note'], 'string', 'max' => 255],
            [['driver_name', 'fuel_station', 'job_no', 'job_description', 'destination', 'mileage_ocr_note', 'purpose'], 'trim'],
        ];
    }

    public function validateRefuelMileage($attribute)
    {
        if ($this->$attribute === null || $this->$attribute === '') {
            return;
        }
        $refuel = (float)$this->$attribute;
        $start = (float)$this->start_mileage;
        if ($start > 0 && $refuel < $start) {
            $this->addError($attribute, 'เลขไมล์ตอนเติมน้ำมัน (' . number_format($refuel, 1) . ') ต้องไม่น้อยกว่าเลขไมล์ก่อนออก (' . number_format($start, 1) . ')');
        }
        if ($this->end_mileage !== null && $this->end_mileage !== '' && $refuel > (float)$this->end_mileage) {
            $this->addError($attribute, 'เลขไมล์ตอนเติมน้ำมัน (' . number_format($refuel, 1) . ') ต้องไม่มากกว่าเลขไมล์หลังใช้ (' . number_format((float)$this->end_mileage, 1) . ')');
        }
    }

    public function validateEndMileage($attribute)
    {
        if ($this->$attribute === null || $this->$attribute === '') {
            return;
        }
        $start = (float)$this->start_mileage;
        $end = (float)$this->$attribute;
        if ($start <= 0) {
            $this->addError($attribute, 'กรุณากรอกเลขไมล์ก่อนออกให้เรียบร้อยก่อนกรอกเลขไมล์หลังใช้');
        } elseif ($end < $start) {
            $this->addError($attribute, 'เลขไมล์หลังใช้ (' . number_format($end, 1) . ') ต้องมากกว่าหรือเท่ากับเลขไมล์ก่อนออก (' . number_format($start, 1) . ')');
        }
    }

    public function validateEndTime($attribute)
    {
        $end = trim((string)$this->$attribute);
        $start = trim((string)$this->start_time);
        if ($end === '') {
            return;
        }
        if ($start === '') {
            $this->addError($attribute, 'กรุณากรอกเวลาออกรถก่อนกรอกเวลาคืนรถ');
        } elseif ($end < $start) {
            $this->addError($attribute, 'เวลาคืนรถ (' . $end . ') ต้องไม่น้อยกว่าเวลาออกรถ (' . $start . ')');
        }
    }

    public function attributeLabels()
    {
        return [
            'id' => 'ID',
            'usage_date' => 'วันที่ใช้รถ',
            'vehicle_id' => 'รถยนต์',
            'driver_rate_id' => 'พนักงานขับรถ',
            'driver_name' => 'ชื่อพนักงาน',
            'daily_rate' => 'Rate/วัน',
            'fuel_rate' => 'Fuel Rate (บาท/กม.)',
            'start_time' => 'เวลาออก',
            'end_time' => 'เวลาคืน',
            'start_mileage' => 'เลขไมล์ก่อนออก',
            'end_mileage' => 'เลขไมล์หลังใช้',
            'distance_km' => 'ระยะทาง (กม.)',
            'fuel_cost' => 'ค่าน้ำมัน (ตาม Rate)',
            'actual_fuel_cost' => 'ค่าน้ำมัน (เติมจริง)',
            'toll_cost' => 'ค่าทางด่วน',
            'other_cost' => 'ค่าใช้จ่ายอื่นๆ',
            'total_cost' => 'รวมค่าใช้จ่าย',
            'job_no' => 'Job No.',
            'destination' => 'สถานที่ / จุดหมาย',
            'purpose' => 'รายละเอียดงาน / หมายเหตุ',
            'status' => 'สถานะ',
        ];
    }

    public function getVehicle()
    {
        return $this->hasOne(Vehicle::class, ['id' => 'vehicle_id']);
    }

    public function getJob()
    {
        return $this->hasOne(Job::class, ['id' => 'job_id']);
    }

    /**
     * สรุปต้นทุนการใช้รถทั้งหมดของ Job ที่ระบุ
     */
    public static function getJobTotalCost($jobId, $jobNo = null)
    {
        self::ensureTables();
        $query = self::find();
        if (!empty($jobId) && !empty($jobNo)) {
            $query->where(['or', ['job_id' => $jobId], ['job_no' => $jobNo]]);
        } elseif (!empty($jobId)) {
            $query->where(['job_id' => $jobId]);
        } elseif (!empty($jobNo)) {
            $query->where(['job_no' => $jobNo]);
        } else {
            return 0;
        }
        return (float)($query->sum('total_cost') ?: 0);
    }

    public function getDriverRate()
    {
        return $this->hasOne(VehicleDriverRate::class, ['id' => 'driver_rate_id']);
    }

    public function getPhotos()
    {
        return $this->hasMany(VehicleUsagePhoto::class, ['vehicle_usage_id' => 'id'])->orderBy(['id' => SORT_ASC]);
    }

    public function getJobSplits()
    {
        return $this->hasMany(VehicleUsageJob::class, ['vehicle_usage_id' => 'id'])->orderBy(['id' => SORT_ASC]);
    }

    /**
     * ดึงเลขไมล์ล่าสุดของรถคันนี้ (ใช้ตรวจไมล์ถอยหลังหรือไมล์ขาดช่วง)
     */
    public static function getPreviousEndMileage($vehicleId, $excludeId = null): ?float
    {
        $query = self::find()
            ->where(['vehicle_id' => (int)$vehicleId])
            ->andWhere(['is not', 'end_mileage', null])
            ->andWhere(['>', 'end_mileage', 0])
            ->orderBy(['usage_date' => SORT_DESC, 'id' => SORT_DESC]);
        if ($excludeId) {
            $query->andWhere(['!=', 'id', (int)$excludeId]);
        }
        $last = $query->one();
        return $last ? (float)$last->end_mileage : null;
    }

    /**
     * ตรวจความผิดปกติของเลขไมล์ และค่าน้ำมันจริงต่อ กม. เทียบค่ากลางเกิน ±25% (TOR Rev.04 หน้า 6)
     */
    public function evaluateAnomalies()
    {
        // 1. ตรวจไมล์ถอยหลัง / ไมล์ขาดช่วง
        $this->mileage_gap_km = 0;
        $this->is_mileage_anomaly = 0;
        if (!empty($this->vehicle_id) && (float)$this->start_mileage > 0) {
            $prevEnd = self::getPreviousEndMileage($this->vehicle_id, $this->id);
            if ($prevEnd !== null) {
                $gap = round((float)$this->start_mileage - $prevEnd, 1);
                $this->mileage_gap_km = $gap;
                // ผิดปกติเมื่อไมล์ถอยหลัง (< 0) หรือขาดช่วงเกิน 5 กม.
                if ($gap < 0 || $gap > 5) {
                    $this->is_mileage_anomaly = 1;
                }
            }
        }
        // ผิดปกติเมื่อไมล์ปลายทางน้อยกว่าไมล์ต้นทาง
        if ($this->end_mileage !== null && $this->end_mileage !== '' && (float)$this->end_mileage < (float)$this->start_mileage) {
            $this->is_mileage_anomaly = 1;
        }

        // 2. ตรวจค่าน้ำมันจริงต่อ กม. ต่างจากค่ากลางน้ำมันรายคันเกิน ±25%
        $this->fuel_variance_pct = null;
        $this->is_fuel_anomaly = 0;
        $actualFuel = (float)$this->actual_fuel_cost;
        $dist = (float)$this->distance_km;
        $rate = (float)$this->fuel_rate;
        if ($actualFuel > 0 && $dist > 0 && $rate > 0) {
            $actualPerKm = $actualFuel / $dist;
            $variancePct = round((($actualPerKm - $rate) / $rate) * 100, 2);
            $this->fuel_variance_pct = $variancePct;
            if (abs($variancePct) > 25) {
                $this->is_fuel_anomaly = 1;
            }
        }
    }

    public function calculateTotals()
    {
        $start = (float)$this->start_mileage;
        $end = ($this->end_mileage !== null && $this->end_mileage !== '') ? (float)$this->end_mileage : null;

        if ($end !== null && $end >= $start) {
            $this->distance_km = round($end - $start, 1);
            $this->status = self::STATUS_COMPLETED;
        } else {
            $this->distance_km = 0;
            if (empty($this->status)) {
                $this->status = self::STATUS_IN_USE;
            }
        }

        $this->fuel_cost = round((float)$this->distance_km * (float)$this->fuel_rate, 2);
        $this->total_cost = round(
            (float)$this->daily_rate
            + (float)$this->fuel_cost
            + (float)$this->toll_cost
            + (float)$this->other_cost,
            2
        );

        $this->evaluateAnomalies();
    }

    public function beforeSave($insert)
    {
        if (parent::beforeSave($insert)) {
            $this->calculateTotals();
            return true;
        }
        return false;
    }
}
