<?php

use yii\helpers\Html;
use yii\helpers\Url;
use kartik\grid\GridView;
use kartik\grid\ActionColumn;
use yii\widgets\Pjax;
use backend\models\PurchReq;

/* @var $this yii\web\View */
/* @var $searchModel backend\models\PurchReqSearch */
/* @var $dataProvider yii\data\ActiveDataProvider */

$this->title = 'ใบขอซื้อ';
$this->params['breadcrumbs'][] = $this->title;
?>
<div class="purch-req-index" style="max-width: 100%; overflow-x: hidden;">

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

    <?= GridView::widget([
        'dataProvider' => $dataProvider,
        'filterModel' => $searchModel,
        'layout' => '{items}{pager}',
        'pjax' => true,
        'bordered' => true,
        'striped' => false,
        'condensed' => false,
        'responsive' => false,
        'responsiveWrap' => false,
        'tableOptions' => ['style' => 'white-space: nowrap;'],
        'containerOptions' => ['style' => 'overflow-x: auto; max-width: 100%;'],
        'hover' => true,
        'floatHeader' => false,
        'showPageSummary' => false,
        'panel' => [
            'type' => GridView::TYPE_DEFAULT,
            'heading' => false,
            'before' => Html::a('<i class="fas fa-plus"></i> สร้างใหม่', ['create'], ['class' => 'btn btn-success']),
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
                'attribute' => 'purch_req_no',
                'label' => 'เลขที่ใบขอซื้อ',
                'headerOptions' => ['style' => 'width: 150px;'],
                'value' => function ($model) {
                    return $model->purch_req_no ?: 'ยังไม่ได้กำหนด';
                },
            ],
            [
                'attribute' => 'purch_req_date',
                'label' => 'วันที่',
                'headerOptions' => ['style' => 'width: 120px;'],
                'format' => ['date', 'php:m/d/Y'],
                'filter' => kartik\date\DatePicker::widget([
                    'model' => $searchModel,
                    'attribute' => 'purch_req_date',
                    'options' => ['placeholder' => 'เลือกวันที่'],
                    'pluginOptions' => [
                        'autoclose' => true,
                        'format' => 'yyyy-mm-dd',
                    ]
                ]),
            ],
            [
                'attribute' => 'required_date',
                'label' => 'วันที่ต้องการใช้',
                'headerOptions' => ['style' => 'width: 120px;'],
                'format' => ['date', 'php:m/d/Y'],
                'filter' => kartik\date\DatePicker::widget([
                    'model' => $searchModel,
                    'attribute' => 'required_date',
                    'options' => ['placeholder' => 'เลือกวันที่'],
                    'pluginOptions' => [
                        'autoclose' => true,
                        'format' => 'yyyy-mm-dd',
                    ]
                ]),
            ],
            [
                'attribute' => 'company_id',
                'label' => 'บริษัท',
                'headerOptions' => ['style' => 'width: 150px; text-align: center;'],
                'contentOptions' => ['style' => 'text-align: center;'],
                'filter' => \yii\helpers\ArrayHelper::map(\backend\models\Company::find()->all(), 'id', 'name'),
                'value' => function ($model) {
                    return $model->company_id ? \backend\models\Company::findName($model->company_id) : 'ไม่ระบุ';
                },
                'visible' => \Yii::$app->session->get('company_id') == 100,
            ],
//            [
//                'attribute' => 'vendor_id',
//                'label' => 'ผู้ขาย',
//                'headerOptions' => ['style' => 'width: 200px;'],
//                'value' => function ($model) {
//                    return $model->vendor_id ? \backend\models\Vendor::findName($model->vendor_id) : 'ไม่ระบุ';
//                },
//            ],
            [
                'attribute' => 'vendor_name',
                'label' => 'ผู้ขาย',
                'headerOptions' => ['style' => 'width: 200px;'],
                'value' => 'vendor.name', // ✅ แสดงชื่อ vendor
            ],
            [
                    'attribute' => 'job_id',
                    'label' => 'ใบงาน',
                'headerOptions' => ['style' => 'text-align: center;width: 100px;'],
                'contentOptions' => ['style' => 'text-align: center;'],
                'value' => function ($model) {
                    return $model->job_id ? $model->job->job_no : 'ไม่ระบุ';
                }
             ],
            [
                'attribute' => 'net_amount',
                'label' => 'ยอดรวมสุทธิ',
                'headerOptions' => ['style' => 'width: 120px; text-align: right;'],
                'contentOptions' => ['style' => 'text-align: right;'],
                'format' => ['currency', 'THB'],
            ],
            [
                'label' => 'เอกสารแนบ',
                'headerOptions' => ['style' => 'width: 250px; text-align: center;'],
                'contentOptions' => ['style' => 'text-align: center;'],
                'format' => 'raw',
                'value' => function ($model) {
                    $reqDocs = $model->purchReqDocs;
                    if (empty($reqDocs)) {
                        return '<span class="text-muted">-</span>';
                    }
                    $badges = [];
                    $notes = [];
                    $fileNames = [];
                    foreach ($reqDocs as $doc) {
                        if (!empty($doc->doc_name)) {
                            $fileNames[] = $doc->doc_name;
                        }
                        $note = trim((string)$doc->note);
                        if ($note !== '' && !in_array($note, $notes, true)) {
                            $notes[] = $note;
                        }
                    }
                    if (!empty($notes)) {
                        foreach ($notes as $n) {
                            $badges[] = '<span class="badge bg-primary me-1 mb-1" title="' . Html::encode($n) . '">' . Html::encode($n) . '</span>';
                        }
                    } else {
                        $count = count($reqDocs);
                        $title = implode(', ', $fileNames);
                        $badges[] = '<span class="badge bg-primary me-1 mb-1" title="' . Html::encode($title) . '">เอกสารแนบ (' . $count . ' ไฟล์)</span>';
                    }
                    return implode('<br/>', $badges);
                },
            ],
            [
                'attribute' => 'purch_id',
                'label' => 'สถานะ PO',
                'headerOptions' => ['style' => 'width: 100px; text-align: center;'],
                'contentOptions' => ['style' => 'text-align: center;'],
                'filter' => [
                    '1' => 'แปลงแล้ว',
                    '0' => 'ยังไม่แปลง',
                ],
                'value' => function ($model) {
                    if ($model->purch_id) {
                        return '<span class="badge bg-success">แปลงแล้ว</span>';
                    } else {
                        return '<span class="badge bg-secondary">ยังไม่แปลง</span>';
                    }
                },
                'format' => 'raw',
            ],
            [
                'label' => 'สถานะ PV',
                'format' => 'raw',
                'headerOptions' => ['style' => 'width: 150px; text-align: center;'],
                'contentOptions' => ['style' => 'text-align: center;'],
                'value' => function ($model) {
                    return $model->getPvStatusText();
                },
            ],
            [
                'attribute' => 'approve_status',
                'label' => 'สถานะ',
                'headerOptions' => ['style' => 'width: 120px; text-align: center;'],
                'contentOptions' => ['style' => 'text-align: center;'],
                'filter' => [
                    PurchReq::APPROVE_STATUS_PENDING => 'รอพิจารณา',
                    PurchReq::APPROVE_STATUS_APPROVED => 'อนุมัติ',
                    PurchReq::APPROVE_STATUS_REJECTED => 'ไม่อนุมัติ',
                    PurchReq::STATUS_CANCELLED => 'ยกเลิก',
                ],
                'value' => function ($model) {
                    $recallBadge = '';
                    if (!empty($model->is_recall)) {
                        $recallBadge = ' <span class="badge bg-danger"><i class="fas fa-undo"></i> ขอ Recall</span>';
                    }
                    if ($model->approve_status == PurchReq::APPROVE_STATUS_APPROVED) {
                        return '<span class="badge bg-success">อนุมัติ</span>' . $recallBadge;
                    } elseif ($model->approve_status == PurchReq::APPROVE_STATUS_REJECTED) {
                        return '<span class="badge bg-danger">ไม่อนุมัติ</span>' . $recallBadge;
                    } elseif ($model->approve_status == PurchReq::STATUS_CANCELLED) {
                        return '<span class="badge bg-danger">ยกเลิก</span>' . $recallBadge;
                    } else {
                        return '<span class="badge bg-warning">รอพิจารณา</span>' . $recallBadge;
                    }
                },
                'format' => 'raw',
            ],
            [
                'class' => ActionColumn::class,
                'header' => 'ตัวเลือก',
                'headerOptions' => ['style' => 'width: 120px; text-align: center;'],
                'contentOptions' => ['style' => 'text-align: center;'],
                'template' => '{view} {convert} {print} {update} {delete}',
                'buttons' => [
                    'view' => function ($url, $model, $key) {
                        return Html::a('<i class="fas fa-eye"></i>', $url, [
                            'title' => 'ดูรายละเอียด',
                            'class' => 'btn btn-sm btn-outline-info me-1',
                            'data-pjax' => '0'
                        ]);
                    },
                    'convert' => function ($url, $model, $key) {
                        if ($model->approve_status == PurchReq::APPROVE_STATUS_APPROVED && !$model->purch_id) {
                            return Html::a('<i class="fas fa-exchange-alt"></i>', ['convert-to-purchase-order', 'id' => $model->id], [
                                'title' => 'แปลงเป็นใบสั่งซื้อ',
                                'class' => 'btn btn-sm btn-outline-success me-1',
                                'data-confirm' => 'คุณต้องการแปลงใบขอซื้อนี้เป็นใบสั่งซื้อหรือไม่?',
                                'data-method' => 'post',
                                'data-pjax' => '0'
                            ]);
                        } elseif ($model->purch_id) {
                            return Html::a('<i class="fas fa-external-link-alt"></i>', ['/purch/view', 'id' => $model->purch_id], [
                                'title' => 'ดูใบสั่งซื้อ',
                                'class' => 'btn btn-sm btn-outline-success me-1',
                                'target' => '_blank',
                                'data-pjax' => '0'
                            ]);
                        } else {
                            return '';
                        }
                    },
                    'print' => function ($url, $model, $key) {
                        return Html::a('<i class="fas fa-print"></i>', ['print-pr', 'id' => $model->id], [
                            'title' => 'พิมพ์',
                            'class' => 'btn btn-sm btn-outline-secondary me-1',
                            'target' => '_blank',
                            'data-pjax' => '0'
                        ]);
                    },
                    'update' => function ($url, $model, $key) {
                        if ($model->approve_status == \backend\models\PurchReq::APPROVE_STATUS_APPROVED) {
                            return null;
                        }
                        return Html::a('<i class="fas fa-edit"></i>', $url, [
                            'title' => 'แก้ไข',
                            'class' => 'btn btn-sm btn-outline-primary me-1',
                            'data-pjax' => '0'
                        ]);
                    },
                    'delete' => function ($url, $model, $key) {
                        return null;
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