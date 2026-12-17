<?php

namespace backend\models;

use Yii;
use yii\behaviors\TimestampBehavior;
use yii\behaviors\BlameableBehavior;

/**
 * เมนู 02: ลงชั่วโมงหน้างานรายทีม / รายคน ผูกกับ Job และเที่ยวรถ (TOR Rev.04 หน้า 5-6)
 * รองรับให้ผู้ขับ/ผู้แทนบันทึกให้ทีมครั้งเดียว, ตรวจช่วงเวลาซ้อน, และให้แต่ละคนกดยืนยันหรือทักท้วงเวลาของตน
 *
 * @property int $id
 * @property string $work_date วันที่ทำงาน
 * @property int|null $vehicle_usage_id อ้างอิงเที่ยวรถ (ถ้ามี)
 * @property int|null $driver_rate_id รหัสพนักงาน (vehicle_driver_rate)
 * @property string $member_name ชื่อพนักงาน
 * @property string $job_no เลขที่ Job
 * @property string $start_time เวลาเริ่ม (HH:MM)
 * @property string $end_time เวลาสิ้นสุด (HH:MM)
 * @property float $normal_hours ชั่วโมงปกติ
 * @property float $ot_hours ชั่วโมง OT
 * @property int $is_overlap พบช่วงเวลาซ้อนกับรายการอื่นของคนเดียวกัน
 * @property int $confirm_status 0=รอยืนยัน, 1=ยืนยันแล้ว, 2=ทักท้วง
 * @property string|null $dispute_reason เหตุผลการทักท้วง
 * @property int|null $confirmed_at เวลาที่ยืนยัน/ทักท้วง
 * @property int|null $confirmed_by ผู้ยืนยัน/ทักท้วง
 * @property string|null $note หมายเหตุ
 * @property int|null $created_at
 * @property int|null $updated_at
 * @property int|null $created_by
 * @property int|null $updated_by
 */
class TeamJobLog extends \yii\db\ActiveRecord
{
    const CONFIRM_PENDING = 0;
    const CONFIRM_CONFIRMED = 1;
    const CONFIRM_DISPUTED = 2;

    private static $_tableEnsured = false;

    public static function tableName()
    {
        return 'team_job_log';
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
                    CREATE TABLE IF NOT EXISTS `team_job_log` (
                        `id` int(11) NOT NULL AUTO_INCREMENT,
                        `work_date` date NOT NULL,
                        `vehicle_usage_id` int(11) DEFAULT NULL,
                        `driver_rate_id` int(11) DEFAULT NULL,
                        `member_name` varchar(150) NOT NULL,
                        `job_no` varchar(100) NOT NULL,
                        `start_time` varchar(10) NOT NULL,
                        `end_time` varchar(10) NOT NULL,
                        `normal_hours` decimal(6,2) DEFAULT 0.00,
                        `ot_hours` decimal(6,2) DEFAULT 0.00,
                        `is_overlap` tinyint(1) DEFAULT 0,
                        `confirm_status` smallint(6) DEFAULT 0 COMMENT '0=รอยืนยัน, 1=ยืนยันแล้ว, 2=ทักท้วง',
                        `dispute_reason` varchar(255) DEFAULT NULL,
                        `confirmed_at` int(11) DEFAULT NULL,
                        `confirmed_by` int(11) DEFAULT NULL,
                        `note` varchar(255) DEFAULT NULL,
                        `created_at` int(11) DEFAULT NULL,
                        `updated_at` int(11) DEFAULT NULL,
                        `created_by` int(11) DEFAULT NULL,
                        `updated_by` int(11) DEFAULT NULL,
                        PRIMARY KEY (`id`),
                        KEY `idx_tjl_date` (`work_date`),
                        KEY `idx_tjl_member` (`member_name`),
                        KEY `idx_tjl_job` (`job_no`),
                        KEY `idx_tjl_status` (`confirm_status`)
                    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
                ")->execute();
                $db->getSchema()->refreshTableSchema(self::tableName());
            }
            self::$_tableEnsured = true;
        } catch (\Throwable $e) {
            Yii::error('Failed to ensure team_job_log table: ' . $e->getMessage(), __METHOD__);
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
            [['work_date', 'member_name', 'job_no', 'start_time', 'end_time'], 'required'],
            [['vehicle_usage_id', 'driver_rate_id', 'is_overlap', 'confirm_status', 'confirmed_at', 'confirmed_by', 'created_at', 'updated_at', 'created_by', 'updated_by'], 'integer'],
            [['normal_hours', 'ot_hours'], 'number', 'min' => 0],
            [['normal_hours', 'ot_hours'], 'default', 'value' => 0],
            [['is_overlap', 'confirm_status'], 'default', 'value' => 0],
            [['work_date'], 'safe'],
            [['member_name'], 'string', 'max' => 150],
            [['job_no'], 'string', 'max' => 100],
            [['start_time', 'end_time'], 'string', 'max' => 10],
            [['dispute_reason', 'note'], 'string', 'max' => 255],
        ];
    }

    /**
     * ตรวจช่วงเวลาซ้อนของพนักงานคนเดียวกันในวันเดียวกัน
     */
    public function checkOverlap(): bool
    {
        if (empty($this->work_date) || empty($this->member_name) || empty($this->start_time) || empty($this->end_time)) {
            return false;
        }

        $query = self::find()
            ->where(['work_date' => $this->work_date, 'member_name' => $this->member_name])
            ->andWhere(['<', 'start_time', $this->end_time])
            ->andWhere(['>', 'end_time', $this->start_time]);

        if (!empty($this->id)) {
            $query->andWhere(['!=', 'id', $this->id]);
        }

        return $query->exists();
    }

    /**
     * คำนวณชั่วโมงทำงานอัตโนมัติ (แยกเวลาปกติ 08:00-17:00 และ OT)
     */
    public function calculateHoursIfEmpty()
    {
        if ((float)$this->normal_hours > 0 || (float)$this->ot_hours > 0) {
            return;
        }
        $s = strtotime($this->work_date . ' ' . $this->start_time);
        $e = strtotime($this->work_date . ' ' . $this->end_time);
        if ($s && $e && $e > $s) {
            $totalHrs = round(($e - $s) / 3600, 2);
            // หักพักเที่ยง 1 ชม. หากคร่อมช่วง 12:00-13:00
            $noonStart = strtotime($this->work_date . ' 12:00');
            $noonEnd = strtotime($this->work_date . ' 13:00');
            if ($s < $noonStart && $e > $noonEnd) {
                $totalHrs = max(0, round($totalHrs - 1, 2));
            }
            if ($totalHrs > 8) {
                $this->normal_hours = 8.00;
                $this->ot_hours = round($totalHrs - 8, 2);
            } else {
                $this->normal_hours = $totalHrs;
                $this->ot_hours = 0.00;
            }
        }
    }

    public function beforeSave($insert)
    {
        if (parent::beforeSave($insert)) {
            $this->calculateHoursIfEmpty();
            $this->is_overlap = $this->checkOverlap() ? 1 : 0;
            return true;
        }
        return false;
    }

    public function getVehicleUsage()
    {
        return $this->hasOne(VehicleUsage::class, ['id' => 'vehicle_usage_id']);
    }
}
