<?php

use backend\models\Vehicle;
use yii\helpers\Html;
use yii\widgets\DetailView;

/** @var yii\web\View $this */
/** @var backend\models\Vehicle $model */

$this->title = $model->license_plate;
$this->params['breadcrumbs'][] = ['label' => 'ข้อมูลรถยนต์', 'url' => ['index']];
$this->params['breadcrumbs'][] = $this->title;
?>
<div class="vehicle-view">
    <div class="card shadow-sm">
        <div class="card-header d-flex justify-content-between align-items-center">
            <h5 class="mb-0"><i class="fas fa-car text-primary mr-2"></i> <?= Html::encode($model->getDisplayName()) ?></h5>
            <div>
                <?= Html::a('<i class="fas fa-edit"></i> แก้ไข', ['update', 'id' => $model->id], ['class' => 'btn btn-warning btn-sm']) ?>
                <?= Html::a('<i class="fas fa-trash"></i> ลบ', ['delete', 'id' => $model->id], [
                    'class' => 'btn btn-danger btn-sm',
                    'data' => [
                        'confirm' => 'ยืนยันการลบข้อมูลรถยนต์นี้?',
                        'method' => 'post',
                    ],
                ]) ?>
                <?= Html::a('<i class="fas fa-arrow-left"></i> กลับ', ['index'], ['class' => 'btn btn-secondary btn-sm']) ?>
            </div>
        </div>
        <div class="card-body">
            <?= DetailView::widget([
                'model' => $model,
                'attributes' => [
                    'license_plate',
                    'brand',
                    'model',
                    [
                        'attribute' => 'fuel_rate',
                        'value' => number_format((float)$model->fuel_rate, 2) . ' บาท/กม.',
                    ],
                    [
                        'attribute' => 'status',
                        'format' => 'raw',
                        'value' => $model->status == Vehicle::STATUS_ACTIVE
                            ? '<span class="badge badge-success">ใช้งาน</span>'
                            : '<span class="badge badge-secondary">ไม่ใช้งาน</span>',
                    ],
                    'note:ntext',
                ],
            ]) ?>
        </div>
    </div>
</div>
