<?php

use yii\helpers\Html;
use yii\helpers\Url;
use kartik\grid\GridView;
use kartik\grid\ActionColumn;
use yii\widgets\Pjax;
use backend\models\Quotation;
use kartik\select2\Select2;
use yii\helpers\ArrayHelper;
use backend\models\Customer;

/* @var $this yii\web\View */
/* @var $searchModel backend\models\QuotationSearch */
/* @var $dataProvider yii\data\ActiveDataProvider */

$this->title = 'ใบเสนอราคา';
$this->params['breadcrumbs'][] = $this->title;
?>
<div class="quotation-index">

    <div class="d-flex justify-content-between align-items-center mb-3">
        <div class="d-flex align-items-center">
            <span class="me-2">แสดง</span>
            <?= Html::dropDownList('per-page', $dataProvider->pagination->pageSize, [
                10 => '10',
                20 => '20',
                50 => '50',
                100 => '100'
            ], [
                'class' => 'form-select form-select-sm',
                'style' => 'width: auto;',
                'onchange' => 'changePageSize(this.value)',
                'id' => 'per-page-select'
            ]) ?>
            <span class="ms-2">รายการ</span>
        </div>
    </div>

    <?php Pjax::begin(); ?>

    <div class="card mb-3">
        <div class="card-body">
            <?php $form = \yii\widgets\ActiveForm::begin([
                'action' => ['index'],
                'method' => 'get',
                'options' => ['data-pjax' => 1],
            ]); ?>
            <div class="row align-items-end">
                <div class="col-md-3 mb-2 mb-md-0">
                    <label class="form-label font-weight-bold">วันที่เริ่มต้น</label>
                    <?= Html::textInput('date_from', $searchModel->date_from, [
                        'class' => 'form-control',
                        'type' => 'date',
                    ]) ?>
                </div>
                <div class="col-md-3 mb-2 mb-md-0">
                    <label class="form-label font-weight-bold">วันที่สิ้นสุด</label>
                    <?= Html::textInput('date_to', $searchModel->date_to, [
                        'class' => 'form-control',
                        'type' => 'date',
                    ]) ?>
                </div>
                <div class="col-md-6 mb-2 mb-md-0">
                    <?= Html::submitButton('<i class="fas fa-search"></i> ค้นหาตามช่วงเวลา', ['class' => 'btn btn-primary']) ?>
                    <?= Html::a('<i class="fas fa-redo"></i> รีเซ็ต', ['index'], ['class' => 'btn btn-secondary']) ?>
                    <?= Html::a('<i class="fas fa-file-excel"></i> Export to Express', array_merge(['export-express'], Yii::$app->request->queryParams), [
                        'class' => 'btn btn-info',
                        'data-pjax' => '0',
                        'target' => '_blank'
                    ]) ?>
                </div>
            </div>
            <?php \yii\widgets\ActiveForm::end(); ?>
        </div>
    </div>

    <?= GridView::widget([
        'dataProvider' => $dataProvider,
        'filterModel' => $searchModel,
        'layout' => '{items}{pager}',
        'pjax' => true,
        'bordered' => true,
        'striped' => false,
        'condensed' => false,
        'responsive' => true,
        'hover' => true,
        'floatHeader' => true,
        'showPageSummary' => false,
        'panel' => [
            'type' => GridView::TYPE_DEFAULT,
            'heading' => false,
            'before' => Html::a('<i class="fas fa-plus"></i> สร้างใหม่', ['create'], ['class' => 'btn btn-success']) . ' ' .
                Html::a('<i class="fas fa-file-excel"></i> Export to Express', array_merge(['export-express'], Yii::$app->request->queryParams), ['class' => 'btn btn-info', 'data-pjax' => '0']),
            'after' => false,
        ],
        'toolbar' => [
            '{export}',
            '{toggleData}',
        ],
        'export' => [
            'fontAwesome' => true,
            'showConfirmAlert' => false,
            'target' => GridView::TARGET_BLANK
        ],
        'columns' => [
            [
                'class' => 'kartik\grid\SerialColumn',
                'header' => '#',
                'headerOptions' => ['style' => 'width: 50px; text-align: center;'],
                'contentOptions' => ['style' => 'text-align: center;'],
            ],
            [
                'attribute' => 'company_id',
                'label' => 'บริษัท',
                'headerOptions' => ['style' => 'width: 130px; text-align: center;'],
                'contentOptions' => ['style' => 'text-align: center;'],
                'value' => function ($model) {
                    return \backend\models\Company::findName($model->company_id) ?: '-';
                },
                'filter' => ArrayHelper::map(\backend\models\Company::find()->all(), 'id', 'name'),
            ],
            [
                'attribute' => 'quotation_no',
                'label' => 'เลขที่ใบเสนอราคา',
                'headerOptions' => ['style' => 'width: 150px;'],
                'value' => function ($model) {
                    return $model->quotation_no ?: 'ยังไม่ได้กำหนด';
                },
            ],
            [
                'attribute' => 'quotation_date',
                'label' => 'วันที่',
                'headerOptions' => ['style' => 'width: 120px;'],
                'format' => ['date', 'php:d/m/Y'],
                'filter' => kartik\date\DatePicker::widget([
                    'model' => $searchModel,
                    'attribute' => 'quotation_date',
                    'options' => ['placeholder' => 'เลือกวันที่'],
                    'pluginOptions' => [
                        'autoclose' => true,
                        'format' => 'yyyy-mm-dd',
                    ]
                ]),
            ],
            [
                'attribute' => 'customer_id',
                'label' => 'ลูกค้า',
                'headerOptions' => ['style' => 'width: 200px;'],
                'value' => function ($model) {
                    return $model->customer ? $model->customer->name : '';
                },
                'filter' => Select2::widget([
                    'model' => $searchModel,
                    'attribute' => 'customer_id',
                    'data' => ArrayHelper::map(\backend\models\Customer::getAllowedCustomers()->all(), 'id', function($c) {
                        return trim((!empty($c->code) ? $c->code . ' ' : '') . $c->name);
                    }),
                    'options' => ['placeholder' => 'เลือกลูกค้า'],
                    'pluginOptions' => [
                        'allowClear' => true
                    ],
                ]),
            ],
            [
                'attribute' => 'total_amount',
                'label' => 'ยอดรวม',
                'headerOptions' => ['style' => 'width: 120px; text-align: right;'],
                'contentOptions' => ['style' => 'text-align: right;'],
                'value' => function ($model) {
                    $currencyCode = $model->currency ? $model->currency->code : 'THB';
                    return Yii::$app->formatter->asCurrency($model->total_amount, $currencyCode);
                },
            ],
            [
                'attribute' => 'approve_status',
                'label' => 'สถานะอนุมัติ',
                'headerOptions' => ['style' => 'width: 120px; text-align: center;'],
                'contentOptions' => ['style' => 'text-align: center;'],
                'filter' => [
                    Quotation::APPROVE_STATUS_PENDING => 'รอพิจารณา',
                    Quotation::APPROVE_STATUS_APPROVED => 'อนุมัติ',
                    Quotation::APPROVE_STATUS_REJECTED => 'ไม่อนุมัติ',
                ],
                'value' => function ($model) {
                    $recallBadge = '';
                    if (!empty($model->is_recall)) {
                        $recallBadge = ' <span class="badge bg-danger"><i class="fas fa-undo"></i> ขอ Recall</span>';
                    }
                    if ($model->approve_status == Quotation::APPROVE_STATUS_APPROVED) {
                        return '<span class="badge bg-success">อนุมัติ</span>' . $recallBadge;
                    } elseif ($model->approve_status == Quotation::APPROVE_STATUS_REJECTED) {
                        return '<span class="badge bg-danger">ไม่อนุมัติ</span>' . $recallBadge;
                    } else {
                        return '<span class="badge bg-warning">รอพิจารณา</span>' . $recallBadge;
                    }
                },
                'format' => 'raw',
            ],
//            [
//                    'attribute' => 'job_no',
//                    'label' => 'เลขที่ใบงาน',
//                    'value' => function ($model) {
//                        return $model->job->job_no ?: '';
//                    }
//                ],
            [
                'class' => ActionColumn::class,
                'header' => 'ตัวเลือก',
                'headerOptions' => ['style' => 'width: 150px; text-align: center;'],
                'contentOptions' => ['style' => 'text-align: center;'],
                'template' => '{view} {print} {update} {delete}',
                'buttons' => [
                    'view' => function ($url, $model, $key) {
                        return Html::a('<i class="fas fa-eye"></i>', $url, [
                            'title' => 'ดูรายละเอียด',
                            'class' => 'btn btn-sm btn-outline-info me-1',
                            'data-pjax' => '0'
                        ]);
                    },
                    'print' => function ($url, $model, $key) {
                        return Html::a('<i class="fas fa-print"></i>', ['print', 'id' => $model->id], [
                            'title' => 'พิมพ์',
                            'class' => 'btn btn-sm btn-outline-secondary me-1',
                            'target' => '_blank',
                            'data-pjax' => '0'
                        ]);
                    },
                    'update' => function ($url, $model, $key) {
                        return Html::a('<i class="fas fa-edit"></i>', $url, [
                            'title' => 'แก้ไข',
                            'class' => 'btn btn-sm btn-outline-primary me-1',
                            'data-pjax' => '0'
                        ]);
                    },
                    'delete' => function ($url, $model, $key) {
                        return $model->approve_status == Quotation::APPROVE_STATUS_PENDING ? Html::a('<i class="fas fa-trash"></i>', $url, [
                            'title' => 'ลบ',
                            'class' => 'btn btn-sm btn-outline-danger',
                            'data-confirm' => 'คุณแน่ใจหรือไม่ที่จะลบรายการนี้?',
                            'data-method' => 'post',
                            'data-pjax' => '0'
                        ]):null;
                    },
                ],
                'urlCreator' => function ($action, $model, $key, $index) {
                    return Url::toRoute([$action, 'id' => $model->id]);
                }
            ],
        ],
    ]); ?>

    <?php Pjax::end(); ?>

    <div class="mt-3">
        <?php
        $totalCount = $dataProvider->totalCount;
        $currentPage = $dataProvider->pagination->page + 1;
        $pageSize = $dataProvider->pagination->pageSize;
        $startRecord = ($currentPage - 1) * $pageSize + 1;
        $endRecord = min($currentPage * $pageSize, $totalCount);
        ?>
        <small class="text-muted">
            แสดง <?= $startRecord ?> - <?= $endRecord ?> ของทั้งหมด <?= $totalCount ?> รายการ
        </small>
    </div>

</div>

<script>
    function changePageSize(pageSize) {
        var url = new URL(window.location);
        url.searchParams.set('per-page', pageSize);
        url.searchParams.delete('page'); // Reset to first page
        window.location = url.toString();
    }

    // Handle page size from URL parameter
    $(document).ready(function() {
        var urlParams = new URLSearchParams(window.location.search);
        var perPage = urlParams.get('per-page');
        if (perPage) {
            $('#per-page-select').val(perPage);
        }
    });
</script>

<style>
    .kv-grid-table {
        font-size: 14px;
    }

    .grid-view .summary {
        display: none;
    }

    .badge {
        font-size: 12px;
        padding: 0.4em 0.8em;
    }

    .btn-group .btn {
        margin-right: 2px;
    }

    .btn-group .btn:last-child {
        margin-right: 0;
    }
</style>