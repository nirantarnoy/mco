<?php

use yii\helpers\Html;
use yii\helpers\Url;
use kartik\grid\GridView;
use kartik\grid\ActionColumn;
use yii\widgets\Pjax;
use backend\models\Purch;

use kartik\select2\Select2;

/* @var $this yii\web\View */
/* @var $searchModel backend\models\PurchSearch */
/* @var $dataProvider yii\data\ActiveDataProvider */

$this->title = 'คำสั่งซื้อ';
$this->params['breadcrumbs'][] = $this->title;
?>
<div class="purch-index" style="max-width: 100%; overflow-x: hidden;">

    <?php
    $currentUserId = Yii::$app->user->id;
    $isAdmin = \backend\models\User::isUserAdmin();
    $returnedPos = [];
    try {
        Purch::ensureRejectColumns();
        $twoDaysAgo = date('Y-m-d 00:00:00', strtotime('-2 days'));
        $twoDaysAgoTimestamp = strtotime($twoDaysAgo);
        $returnedPoQuery = Purch::find()
            ->where(['approve_status' => Purch::APPROVE_STATUS_RETURNED]);
        if (!$isAdmin) {
            $returnedPoQuery->andWhere(['created_by' => $currentUserId]);
        }
        $sessionCompanyId = Yii::$app->session->get('company_id');
        if ($sessionCompanyId && $sessionCompanyId != 100) {
            $returnedPoQuery->andWhere(['company_id' => $sessionCompanyId]);
        }
        // แสดงรายการตีกลับให้แก้ไขเฉพาะ 2 วันล่าสุดเท่านั้น
        $returnedPoQuery->andWhere([
            'or',
            ['>=', 'rejected_at', $twoDaysAgo],
            [
                'and',
                ['or', ['rejected_at' => null], ['rejected_at' => '']],
                ['>=', 'updated_at', $twoDaysAgoTimestamp]
            ]
        ]);
        $returnedPos = $returnedPoQuery->orderBy(['id' => SORT_DESC])->all();
    } catch (\Exception $e) {
        \Yii::error('Error loading returned POs: ' . $e->getMessage());
    }
    ?>
    <?php if (!empty($returnedPos)): ?>
    <div class="alert alert-warning border border-warning shadow-sm mb-4" role="alert" style="border-left: 5px solid #ffc107 !important; background-color: #fff9e6;">
        <div class="d-flex justify-content-between align-items-center mb-2 flex-wrap">
            <div class="d-flex align-items-center mb-1">
                <span class="badge badge-warning bg-warning text-dark p-2 me-2 mr-2" style="font-size: 0.95rem;">
                    <i class="fas fa-undo-alt"></i> งานตีกลับแก้ไข
                </span>
                <h5 class="alert-heading mb-0 font-weight-bold fw-bold text-dark">
                    <?= $isAdmin ? 'มีใบสั่งซื้อ (PO) ที่ถูกส่งกลับแก้ไข (2 วันล่าสุด)' : 'คุณมีใบสั่งซื้อ (PO) ที่ถูกส่งกลับแก้ไข (2 วันล่าสุด)' ?> 
                    <span class="badge badge-danger bg-danger text-white"><?= count($returnedPos) ?> รายการ</span>
                </h5>
            </div>
            <small class="text-muted"><i class="fas fa-info-circle"></i> กดปุ่ม "แก้ไขทันที" เพื่อเปิดฟอร์มแก้ไขและส่งอนุมัติใหม่</small>
        </div>
        
        <div class="table-responsive bg-white rounded shadow-sm border mt-2">
            <table class="table table-hover table-striped mb-0 align-middle" style="font-size: 13px;">
                <thead class="thead-dark bg-dark text-white">
                    <tr>
                        <th style="width: 160px;">เลขที่ใบสั่งซื้อ</th>
                        <th style="width: 180px;">ผู้ขาย (Vendor)</th>
                        <th>รายละเอียดที่ต้องปรับปรุง/แก้ไข</th>
                        <?php if ($isAdmin): ?>
                            <th style="width: 140px;">ผู้จัดทำ</th>
                        <?php endif; ?>
                        <th style="width: 140px;">ผู้ส่งกลับ</th>
                        <th style="width: 130px;">เวลาที่ส่งกลับ</th>
                        <th style="width: 160px; text-align: center;">ดำเนินการ</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($returnedPos as $rPo): ?>
                    <tr>
                        <td class="font-weight-bold fw-bold align-middle">
                            <span class="badge badge-info bg-info text-white me-1"><i class="fas fa-file-invoice"></i></span>
                            <?= Html::a(Html::encode($rPo->purch_no), ['view', 'id' => $rPo->id], ['class' => 'font-weight-bold fw-bold text-primary', 'target' => '_blank', 'title' => 'ดูรายละเอียด']) ?>
                        </td>
                        <td class="align-middle"><?= Html::encode($rPo->vendor_name ?: ($rPo->vendor ? $rPo->vendor->name : '-')) ?></td>
                        <td class="align-middle text-danger font-weight-bold" style="white-space: pre-wrap;">
                            <i class="fas fa-comment-dots text-warning"></i> <?= Html::encode($rPo->reject_reason ?: 'ไม่ระบุรายละเอียด') ?>
                        </td>
                        <?php if ($isAdmin): ?>
                            <td class="align-middle"><i class="fas fa-user-edit text-muted"></i> <?= Html::encode(\backend\models\User::findEmployeeNameByUserId($rPo->created_by) ?: '-') ?></td>
                        <?php endif; ?>
                        <td class="align-middle"><i class="fas fa-user-check text-muted"></i> <?= Html::encode(\backend\models\User::findEmployeeNameByUserId($rPo->rejected_by) ?: '-') ?></td>
                        <td class="align-middle text-muted"><?= $rPo->rejected_at ? date('d/m/Y H:i', strtotime($rPo->rejected_at)) : '-' ?></td>
                        <td class="align-middle text-center" style="white-space: nowrap;">
                            <a href="<?= Url::to(['update', 'id' => $rPo->id]) ?>" class="btn btn-sm btn-warning text-dark font-weight-bold shadow-sm">
                                <i class="fas fa-edit"></i> แก้ไขทันที
                            </a>
                            <a href="<?= Url::to(['view', 'id' => $rPo->id]) ?>" class="btn btn-sm btn-outline-secondary">
                                <i class="fas fa-eye"></i> ดู
                            </a>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
    <?php endif; ?>

    <div class="row m-0 mb-3">
        <div class="col-md-6 d-flex align-items-center px-0">
            <span class="me-2">แสดง</span>
            <?= Html::dropDownList('per-page', Yii::$app->request->get('per-page', 20), [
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
                <div class="col-md-2 mb-2 mb-md-0">
                    <label class="form-label font-weight-bold">วันที่เริ่มต้น</label>
                    <?= Html::textInput('date_from', $searchModel->date_from, [
                        'class' => 'form-control',
                        'type' => 'date',
                    ]) ?>
                </div>
                <div class="col-md-2 mb-2 mb-md-0">
                    <label class="form-label font-weight-bold">วันที่สิ้นสุด</label>
                    <?= Html::textInput('date_to', $searchModel->date_to, [
                        'class' => 'form-control',
                        'type' => 'date',
                    ]) ?>
                </div>
                <div class="col-md-3 mb-2 mb-md-0 col-vendor-select">
                    <label class="form-label font-weight-bold">ผู้ขาย</label>
                    <?= Select2::widget([
                        'name' => 'vendor_id',
                        'value' => Yii::$app->request->get('vendor_id'),
                        'data' => \yii\helpers\ArrayHelper::map(
                            \backend\models\Vendor::find()
                                ->andFilterWhere(['company_id' => Yii::$app->session->get('company_id') == 100 ? null : Yii::$app->session->get('company_id')])
                                ->all(), 
                            'id', 
                            'name'
                        ),
                        'options' => ['placeholder' => 'ทั้งหมด'],
                        'pluginOptions' => [
                            'allowClear' => true
                        ],
                    ]) ?>
                </div>
                <div class="col-md-2 mb-2 mb-md-0">
                    <label class="form-label font-weight-bold">สกุลเงิน</label>
                    <?= Select2::widget([
                        'name' => 'PurchSearch[currency_id]',
                        'value' => $searchModel->currency_id,
                        'data' => \yii\helpers\ArrayHelper::map(\backend\models\Currency::find()->all(), 'id', 'code'),
                        'options' => ['placeholder' => 'ทั้งหมด'],
                        'pluginOptions' => [
                            'allowClear' => true
                        ],
                    ]) ?>
                </div>
                <div class="col-md-3 mb-2 mb-md-0">
                    <?= Html::submitButton('<i class="fas fa-search"></i> ค้นหา', ['class' => 'btn btn-primary']) ?>
                    <?= Html::a('<i class="fas fa-redo"></i> รีเซ็ต', ['index'], ['class' => 'btn btn-secondary']) ?>
                    <?= Html::a('<i class="fas fa-file-excel"></i> Export PO', array_merge(['export-express'], Yii::$app->request->queryParams), [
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
        'responsive' => false,
        'responsiveWrap' => false,
        'containerOptions' => ['style' => 'overflow-x: auto; max-width: 100%;'],
        'hover' => true,
        'floatHeader' => false,
        'showPageSummary' => false,
        'panel' => [
            'type' => GridView::TYPE_DEFAULT,
            'heading' => false,
            'before' => Html::a('<i class="fas fa-plus"></i> สร้างใหม่', ['create'], ['class' => 'btn btn-success']) . ' ' .
                Html::a('<i class="fas fa-file-excel"></i> Export PO (Express)', array_merge(['export-express'], Yii::$app->request->queryParams), ['class' => 'btn btn-info', 'data-pjax' => '0']),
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
                'attribute' => 'purch_no',
                'label' => 'ชื่อ',
                'headerOptions' => ['style' => 'width: 150px;'],
                'value' => function ($model) {
                    return $model->purch_no ?: 'ยังไม่ได้กำหนด';
                },
            ],
            [
                'attribute' => 'rev',
                'label' => 'Rev',
                'headerOptions' => ['style' => 'width: 50px; text-align: center;'],
                'contentOptions' => ['style' => 'text-align: center;'],
            ],
            [
                'attribute' => 'purch_date',
                'label' => 'วันที่',
                'headerOptions' => ['style' => 'width: 120px;'],
                'format' => ['date', 'php:m/d/Y'],
                'filter' => false,
            ],
            [
                'attribute' => 'vendor_name',
                'label' => 'ผู้ขาย',
                'headerOptions' => ['style' => 'width: 200px;'],
                'value' => 'vendor.name',
            ],

            [
                'attribute' => 'net_amount',
                'label' => 'ยอดเงินรวม',
                'headerOptions' => ['style' => 'width: 120px; text-align: right;'],
                'contentOptions' => ['style' => 'text-align: right;'],
                'value' => function ($model) {
                    return number_format($model->net_amount, 2);
                },
            ],
            [
                'attribute' => 'currency_id',
                'label' => 'สกุลเงิน',
                'headerOptions' => ['style' => 'width: 80px; text-align: center;'],
                'contentOptions' => ['style' => 'text-align: center;'],
                'filter' => false,
                'value' => function ($model) {
                    $currency = \backend\models\Currency::findCode($model->currency_id);
                    return $currency ? $currency : 'THB';
                },
            ],
            [
                'attribute' => 'exchange_rate',
                'label' => 'อัตราแลกเปลี่ยน',
                'headerOptions' => ['style' => 'width: 100px; text-align: right;'],
                'contentOptions' => ['style' => 'text-align: right;'],
                'value' => function ($model) {
                    return $model->exchange_rate > 0 ? number_format($model->exchange_rate, 4) : '1.0000';
                },
            ],
            [
                'label' => 'ยอดเงิน (THB)',
                'headerOptions' => ['style' => 'width: 120px; text-align: right;'],
                'contentOptions' => ['style' => 'text-align: right;'],
                'value' => function ($model) {
                    $rate = $model->exchange_rate > 0 ? $model->exchange_rate : 1;
                    return number_format($model->net_amount * $rate, 2);
                },
            ],
            [
                'label' => 'เอกสารแนบ',
                'headerOptions' => ['style' => 'width: 250px; text-align: center;'],
                'contentOptions' => ['style' => 'text-align: center;'],

                'format' => 'raw',
                'value' => function ($model) {
                    $docs = $model->getAttachedDocuments();
                    $badges = [];
                    $badgeStyles = [
                        1 => 'bg-primary',
                        2 => 'bg-info text-dark',
                        3 => 'bg-success',
                        4 => 'bg-warning text-dark',
                        5 => 'text-white',
                    ];

                    foreach ($docs['doc_types'] as $typeId) {
                        $label = \backend\helpers\PurchDocType::getTypeById($typeId);
                        $cls = $badgeStyles[$typeId] ?? 'bg-secondary';
                        $extraStyle = ($typeId === 5) ? 'background-color: #6f42c1;' : '';
                        $badges[] = '<span class="badge ' . $cls . ' me-1 mb-1" style="' . $extraStyle . '" title="' . Html::encode($label) . '">' . Html::encode($label) . '</span>';
                    }

                    if ($docs['deposit']) $badges[] = '<span class="badge bg-secondary me-1 mb-1" title="มัดจำ">มัดจำ</span>';
                    if ($docs['deposit_return']) $badges[] = '<span class="badge bg-dark me-1 mb-1" title="รับมัดจำคืน">รับมัดจำคืน</span>';
                    if ($docs['vendor_bill']) $badges[] = '<span class="badge bg-dark me-1 mb-1" title="ใบวางบิล">ใบวางบิล</span>';

                    return !empty($badges) ? implode('<br/>', $badges) : '<span class="text-muted">-</span>';
                },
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
                'label' => 'การดำเนินงาน',
                'format' => 'raw',
                'headerOptions' => ['style' => 'width: 150px; text-align: center;'],
                'contentOptions' => ['style' => 'text-align: center;'],
                'value' => function ($model) {
                    $seqData = $model->getDocumentSequenceData();
                    $badgeClass = 'bg-info';
                    if (!empty($seqData['latest_status']) && $seqData['latest_status'] == 2) {
                        $badgeClass = ($model->approve_status == \backend\models\Purch::APPROVE_STATUS_REJECTED) ? 'bg-danger' : 'bg-warning text-dark';
                    }
                    return '<div class="mb-1"><span class="badge ' . $badgeClass . '">' . $seqData['latest'] . '</span></div>' .
                           '<button type="button" class="btn btn-xs btn-outline-secondary" onclick="showSeqModal(this)" data-html="' . htmlspecialchars($seqData['html'], ENT_QUOTES, 'UTF-8') . '"><i class="fas fa-list"></i> ลำดับ</button>';
                },
            ],
            [
                'attribute' => 'approve_status',
                'label' => 'สถานะ',
                'headerOptions' => ['style' => 'width: 120px; text-align: center;'],
                'contentOptions' => ['style' => 'text-align: center;'],
                'filter' => [
                    Purch::APPROVE_STATUS_PENDING => 'รอพิจารณา',
                    Purch::APPROVE_STATUS_APPROVED => 'อนุมัติ',
                    Purch::APPROVE_STATUS_REJECTED => 'ไม่อนุมัติ',
                    Purch::STATUS_CANCELLED => 'ไม่อนุมัติ',
                ],
                'value' => function ($model) {
                    if ($model->status == Purch::STATUS_COMPLETED) {
                        return '<span class="badge bg-success">สำเร็จ</span>';
                    }
                    if ($model->is_recall == 1) {
                        return '<span class="badge bg-warning text-dark"><i class="fas fa-undo-alt"></i> ขอ Recall</span>';
                    }
                    $po_remain = \backend\models\Purch::checkPoremain($model->id);
                    if ($model->approve_status == Purch::APPROVE_STATUS_APPROVED && !empty($po_remain)) {
                        return '<span class="badge bg-info">อนุมัติ</span>';
                    } elseif($model->approve_status == Purch::APPROVE_STATUS_PENDING && !empty($po_remain)) {
                        return '<span class="badge bg-warning">รอพิจารณา</span>';
                    }elseif($model->approve_status == Purch::STATUS_CANCELLED) {
                        return '<span class="badge bg-danger">ยกเลิก</span>';
                    } elseif(empty($po_remain)) {
                        return '<span class="badge bg-success">สำเร็จ</span>';
                    }
                },
                'format' => 'raw',
            ],
            [
                'class' => ActionColumn::class,
                'header' => 'ตัวเลือก',
                'headerOptions' => ['style' => 'width: 120px; text-align: center;'],
                'contentOptions' => ['style' => 'text-align: center;'],
                'template' => '{view} {update} {approve} {return} {reject} {delete}',
                'buttons' => [
                    'view' => function ($url, $model, $key) {
                        return Html::a('<i class="fas fa-eye"></i>', $url, [
                            'title' => 'ดูรายละเอียด',
                            'class' => 'btn btn-sm btn-outline-info me-1 mb-1',
                            'data-pjax' => '0'
                        ]);
                    },
                    'update' => function ($url, $model, $key) {
                        if ($model->approve_status == Purch::APPROVE_STATUS_REJECTED && !\backend\models\User::isUserAdmin()) {
                            return '';
                        }
                        return Html::a('<i class="fas fa-edit"></i>', $url, [
                            'title' => 'แก้ไข',
                            'class' => 'btn btn-sm btn-outline-primary me-1 mb-1',
                            'data-pjax' => '0'
                        ]);
                    },
                    'approve' => function ($url, $model, $key) {
                        if (($model->approve_status == Purch::APPROVE_STATUS_PENDING || $model->approve_status == Purch::APPROVE_STATUS_RETURNED) && \Yii::$app->user->can('purch/approve')) {
                            return Html::a('<i class="fas fa-check"></i>', ['approve', 'id' => $model->id], [
                                'title' => 'อนุมัติ',
                                'class' => 'btn btn-sm btn-outline-success me-1 mb-1',
                                'data-confirm' => 'คุณแน่ใจหรือไม่ที่จะอนุมัติใบสั่งซื้อนี้?',
                                'data-method' => 'post',
                                'data-pjax' => '0'
                            ]);
                        }
                        return '';
                    },
                    'return' => function ($url, $model, $key) {
                        if (($model->approve_status == Purch::APPROVE_STATUS_PENDING || $model->approve_status == Purch::APPROVE_STATUS_RETURNED) && (\Yii::$app->user->can('purch/reject') || \backend\models\User::isUserAdmin())) {
                            return Html::button('<i class="fas fa-undo-alt"></i>', [
                                'title' => 'ส่งกลับแก้ไข',
                                'class' => 'btn btn-sm btn-outline-warning me-1 mb-1 btn-return-index',
                                'data-id' => $model->id,
                                'data-no' => $model->purch_no,
                                'data-url' => Url::to(['return', 'id' => $model->id]),
                                'data-pjax' => '0'
                            ]);
                        }
                        return '';
                    },
                    'reject' => function ($url, $model, $key) {
                        if (($model->approve_status == Purch::APPROVE_STATUS_PENDING || $model->approve_status == Purch::APPROVE_STATUS_RETURNED) && (\Yii::$app->user->can('purch/reject') || \backend\models\User::isUserAdmin())) {
                            return Html::button('<i class="fas fa-times"></i>', [
                                'title' => 'ไม่อนุมัติ',
                                'class' => 'btn btn-sm btn-outline-danger me-1 mb-1 btn-reject-index',
                                'data-id' => $model->id,
                                'data-no' => $model->purch_no,
                                'data-url' => Url::to(['reject', 'id' => $model->id]),
                                'data-pjax' => '0'
                            ]);
                        }
                        return '';
                    },
                    'delete' => function ($url, $model, $key) {
                        return '';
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
        white-space: nowrap;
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

<!-- Modal สำหรับแสดงลำดับการดำเนินงาน -->
<div class="modal fade" id="seqModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-sm">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title fs-6"><i class="fas fa-tasks"></i> ลำดับการดำเนินงาน</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>
      <div class="modal-body" id="seqModalBody">
      </div>
    </div>
  </div>
</div>
<!-- Modal สำหรับไม่อนุมัติ / ส่งกลับแก้ไข ในหน้า Index -->
<div class="modal fade" id="rejectIndexModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog">
    <div class="modal-content">
      <form id="rejectIndexForm" method="post" action="">
        <input type="hidden" name="<?= Yii::$app->request->csrfParam ?>" value="<?= Yii::$app->request->csrfToken ?>" />
        <div class="modal-header">
          <h5 class="modal-title fs-6" id="rejectIndexTitle"></h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal" data-dismiss="modal" aria-label="Close"></button>
        </div>
        <div class="modal-body">
          <div class="form-group mb-3">
            <label class="form-label fw-bold" id="rejectIndexLabel"></label>
            <textarea name="reject_reason" id="rejectIndexReason" class="form-control" rows="4" required></textarea>
          </div>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-secondary" data-bs-dismiss="modal" data-dismiss="modal">ยกเลิก</button>
          <button type="submit" id="rejectIndexSubmitBtn"></button>
        </div>
      </form>
    </div>
  </div>
</div>

<script>
function showSeqModal(btn) {
    var html = $(btn).data('html');
    $('#seqModalBody').html(html);
    $('#seqModal').modal('show');
}

$(document).on('click', '.btn-return-index', function() {
    var url = $(this).data('url');
    var no = $(this).data('no');
    $('#rejectIndexForm').attr('action', url);
    $('#rejectIndexTitle').html('<i class="fas fa-undo-alt text-warning"></i> ส่งกลับแก้ไข ใบสั่งซื้อ (' + no + ')');
    $('#rejectIndexLabel').html('ระบุรายละเอียดที่ต้องการให้ปรับหรือแก้ไข <span class="text-danger">*</span>');
    $('#rejectIndexReason').attr('placeholder', 'ระบุสิ่งที่ต้องการให้ปรับปรุงหรือแก้ไข เพื่อแจ้งให้ผู้จัดทำทราบ...').val('');
    $('#rejectIndexSubmitBtn').attr('class', 'btn btn-warning').html('<i class="fas fa-paper-plane"></i> ยืนยันส่งกลับแก้ไข');
    $('#rejectIndexModal').modal('show');
});

$(document).on('click', '.btn-reject-index', function() {
    var url = $(this).data('url');
    var no = $(this).data('no');
    $('#rejectIndexForm').attr('action', url);
    $('#rejectIndexTitle').html('<i class="fas fa-times-circle text-danger"></i> ไม่อนุมัติ ใบสั่งซื้อ (' + no + ')');
    $('#rejectIndexLabel').html('ระบุเหตุผลที่ไม่อนุมัติ <span class="text-danger">*</span>');
    $('#rejectIndexReason').attr('placeholder', 'ระบุเหตุผลที่ไม่อนุมัติใบสั่งซื้อนี้ (รายการจะถูกยกเลิก/ปิดจบ)...').val('');
    $('#rejectIndexSubmitBtn').attr('class', 'btn btn-danger').html('<i class="fas fa-times-circle"></i> ยืนยันไม่อนุมัติ');
    $('#rejectIndexModal').modal('show');
});
</script>