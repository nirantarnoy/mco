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
            [['usage_date', 'vehicle_id', 'driver_name'], 'required'],
            [['usage_date'], 'safe'],
            [['vehicle_id', 'driver_rate_id', 'job_id', 'passenger_count', 'status', 'created_at', 'updated_at', 'created_by', 'updated_by'], 'integer'],
            [['daily_rate', 'fuel_rate', 'start_mileage', 'end_mileage', 'distance_km', 'fuel_cost', 'fuel_liters', 'refuel_mileage', 'actual_fuel_cost', 'toll_cost', 'other_cost', 'total_cost'], 'number', 'min' => 0],
            [['daily_rate', 'fuel_rate', 'start_mileage', 'distance_km', 'fuel_cost', 'fuel_liters', 'actual_fuel_cost', 'toll_cost', 'other_cost', 'total_cost'], 'default', 'value' => 0],
            [['passenger_count'], 'default', 'value' => 1],
            [['purpose', 'companion_ids', 'companions'], 'string'],
            [['driver_name'], 'string', 'max' => 150],
            [['start_time', 'end_time'], 'string', 'max' => 10],
            [['job_no'], 'string', 'max' => 100],
            [['job_description', 'destination'], 'string', 'max' => 255],
            [['driver_name', 'job_no', 'job_description', 'destination'], 'trim'],
        ];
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
