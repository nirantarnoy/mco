<?php

use backend\models\Vehicle;
use yii\helpers\Html;
use yii\grid\GridView;
use yii\widgets\ActiveForm;

/** @var yii\web\View $this */
/** @var backend\models\VehicleSearch $searchModel */
/** @var yii\data\ActiveDataProvider $dataProvider */

$this->title = 'ข้อมูลรถยนต์';
$this->params['breadcrumbs'][] = $this->title;
?>
<div class="vehicle-index">
    <div class="card shadow-sm">
        <div class="card-header d-flex justify-content-between align-items-center">
            <h5 class="mb-0"><i class="fas fa-car text-primary mr-2"></i> <?= Html::encode($this->title) ?></h5>
            <div>
                <?= Html::a('<i class="fas fa-plus"></i> เพิ่มรถยนต์', ['create'], ['class' => 'btn btn-success btn-sm']) ?>
            </div>
        </div>
        <div class="card-body">
            <?php $form = ActiveForm::begin([
                'action' => ['index'],
                'method' => 'get',
                'options' => ['class' => 'mb-3'],
            ]); ?>
            <div class="row">
                <div class="col-md-4">
                    <?= $form->field($searchModel, 'globalSearch')->textInput(['placeholder' => 'ค้นหา ทะเบียน / ยี่ห้อ / รุ่น...'])->label(false) ?>
                </div>
                <div class="col-md-2">
                    <?= $form->field($searchModel, 'status')->dropDownList(Vehicle::getStatusList(), ['prompt' => '-- สถานะทั้งหมด --'])->label(false) ?>
                </div>
                <div class="col-md-3">
                    <?= Html::submitButton('<i class="fas fa-search"></i> ค้นหา', ['class' => 'btn btn-primary']) ?>
                    <?= Html::a('<i class="fas fa-redo"></i> รีเซ็ต', ['index'], ['class' => 'btn btn-secondary']) ?>
                </div>
            </div>
            <?php ActiveForm::end(); ?>

            <div class="table-responsive">
                <?= GridView::widget([
                    'dataProvider' => $dataProvider,
                    'tableOptions' => ['class' => 'table table-bordered table-striped table-hover'],
                    'summary' => 'แสดง {begin} - {end} ของทั้งหมด {totalCount} รายการ',
                    'emptyText' => '<div class="text-center text-muted py-3">ยังไม่มีข้อมูลรถยนต์</div>',
                    'columns' => [
                        [
                            'class' => 'yii\grid\SerialColumn',
                            'headerOptions' => ['style' => 'width: 50px; text-align: center;'],
                            'contentOptions' => ['style' => 'text-align: center;'],
                        ],
                        [
                            'attribute' => 'license_plate',
                            'contentOptions' => ['class' => 'font-weight-bold'],
                        ],
                        'brand',
                        'model',
                        [
                            'attribute' => 'fuel_rate',
                            'label' => 'Fuel Rate (บาท/กม.)',
                            'headerOptions' => ['style' => 'width: 160px; text-align: right;'],
                            'contentOptions' => ['style' => 'text-align: right; font-weight: bold;'],
                            'value' => function ($model) {
                                return number_format((float)$model->fuel_rate, 2);
                            },
                        ],
                        [
                            'attribute' => 'status',
                            'format' => 'raw',
                            'headerOptions' => ['style' => 'width: 110px; text-align: center;'],
                            'contentOptions' => ['style' => 'text-align: center;'],
                            'value' => function ($model) {
                                return $model->status == Vehicle::STATUS_ACTIVE
                                    ? '<span class="badge badge-success">ใช้งาน</span>'
                                    : '<span class="badge badge-secondary">ไม่ใช้งาน</span>';
                            },
                        ],
                        [
                            'class' => 'yii\grid\ActionColumn',
                            'header' => 'ตัวเลือก',
                            'headerOptions' => ['style' => 'width: 140px; text-align: center;'],
                            'contentOptions' => ['style' => 'text-align: center; white-space: nowrap;'],
                            'template' => '{view} {update} {delete}',
                            'buttons' => [
                                'view' => function ($url) {
                                    return Html::a('<i class="fas fa-eye"></i>', $url, ['class' => 'btn btn-xs btn-info', 'title' => 'ดูรายละเอียด']);
                                },
                                'update' => function ($url) {
                                    return Html::a('<i class="fas fa-edit"></i>', $url, ['class' => 'btn btn-xs btn-warning', 'title' => 'แก้ไข']);
                                },
                                'delete' => function ($url) {
                                    return Html::a('<i class="fas fa-trash"></i>', $url, [
                                        'class' => 'btn btn-xs btn-danger',
                                        'title' => 'ลบ',
                                        'data' => [
                                            'confirm' => 'ยืนยันการลบข้อมูลรถยนต์นี้?',
                                            'method' => 'post',
                                        ],
                                    ]);
                                },
                            ],
                        ],
                    ],
                ]); ?>
            </div>
        </div>
    </div>
</div>
