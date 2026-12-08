<?php

namespace common\models;

use Yii;

/**
 * This is the model class for table "vehicle".
 *
 * @property int $id
 * @property string $license_plate เลขทะเบียนรถ
 * @property string|null $brand ยี่ห้อ
 * @property string|null $model รุ่น
 * @property float|null $fuel_rate อัตราค่าน้ำมัน (บาท/กม.)
 * @property int|null $status สถานะ 1=ใช้งาน, 0=ไม่ใช้งาน
 * @property string|null $note หมายเหตุ
 * @property int|null $company_id
 * @property int|null $created_at
 * @property int|null $updated_at
 * @property int|null $created_by
 * @property int|null $updated_by
 */
class Vehicle extends \yii\db\ActiveRecord
{
    const STATUS_INACTIVE = 0;
    const STATUS_ACTIVE = 1;

    private static $_tableEnsured = false;

    /**
     * {@inheritdoc}
     */
    public static function tableName()
    {
        return 'vehicle';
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
                    CREATE TABLE IF NOT EXISTS `vehicle` (
                        `id` int(11) NOT NULL AUTO_INCREMENT,
                        `license_plate` varchar(50) NOT NULL COMMENT 'เลขทะเบียนรถ',
                        `brand` varchar(100) DEFAULT NULL COMMENT 'ยี่ห้อ',
                        `model` varchar(100) DEFAULT NULL COMMENT 'รุ่น',
                        `fuel_rate` decimal(10,2) DEFAULT 0.00 COMMENT 'อัตราค่าน้ำมัน (บาท/กม.)',
                        `status` smallint(6) DEFAULT 1 COMMENT 'สถานะ 1=ใช้งาน, 0=ไม่ใช้งาน',
                        `note` text DEFAULT NULL COMMENT 'หมายเหตุ',
                        `company_id` int(11) DEFAULT 0,
                        `created_at` int(11) DEFAULT NULL,
                        `updated_at` int(11) DEFAULT NULL,
                        `created_by` int(11) DEFAULT NULL,
                        `updated_by` int(11) DEFAULT NULL,
                        PRIMARY KEY (`id`),
                        KEY `idx_vehicle_license_plate` (`license_plate`),
                        KEY `idx_vehicle_status` (`status`)
                    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
                ")->execute();
                $db->getSchema()->refreshTableSchema(self::tableName());
            }
            self::$_tableEnsured = true;
        } catch (\Exception $e) {
            Yii::error('Failed to ensure vehicle table: ' . $e->getMessage());
        }
    }

    /**
     * {@inheritdoc}
     */
    public function rules()
    {
        return [
            [['license_plate'], 'required'],
            [['fuel_rate'], 'number', 'min' => 0],
            [['fuel_rate'], 'default', 'value' => 0],
            [['status'], 'default', 'value' => self::STATUS_ACTIVE],
            [['company_id'], 'default', 'value' => 0],
            [['status', 'company_id', 'created_at', 'updated_at', 'created_by', 'updated_by'], 'integer'],
            [['note'], 'string'],
            [['license_plate'], 'string', 'max' => 50],
            [['brand', 'model'], 'string', 'max' => 100],
            [['license_plate'], 'trim'],
            [['license_plate'], 'unique', 'message' => 'เลขทะเบียนรถนี้มีอยู่ในระบบแล้ว'],
        ];
    }

    /**
     * {@inheritdoc}
     */
    public function attributeLabels()
    {
        return [
            'id' => 'ID',
            'license_plate' => 'เลขทะเบียน',
            'brand' => 'ยี่ห้อ',
            'model' => 'รุ่น',
            'fuel_rate' => 'Fuel Rate (บาท/กม.)',
            'status' => 'สถานะ',
            'note' => 'หมายเหตุ',
            'company_id' => 'บริษัท',
            'created_at' => 'สร้างเมื่อ',
            'updated_at' => 'แก้ไขเมื่อ',
            'created_by' => 'สร้างโดย',
            'updated_by' => 'แก้ไขโดย',
        ];
    }
}
