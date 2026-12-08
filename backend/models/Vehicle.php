<?php

namespace backend\models;

use Yii;
use yii\behaviors\TimestampBehavior;
use yii\behaviors\BlameableBehavior;

class Vehicle extends \common\models\Vehicle
{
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

    public function getDisplayName()
    {
        $parts = array_filter([
            trim((string)$this->license_plate),
            trim((string)$this->brand),
            trim((string)$this->model),
        ]);
        return implode(' ', $parts);
    }

    public static function getStatusList()
    {
        return [
            self::STATUS_ACTIVE => 'ใช้งาน',
            self::STATUS_INACTIVE => 'ไม่ใช้งาน',
        ];
    }
}
