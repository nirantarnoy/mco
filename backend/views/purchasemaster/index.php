<?php

use backend\models\PurchaseMaster;
use yii\helpers\Html;
use yii\helpers\Url;
use yii\grid\ActionColumn;
use yii\grid\GridView;
use yii\widgets\ActiveForm;

/** @var yii\web\View $this */
/** @var backend\models\PurchaseMasterSearch $searchModel */
/** @var yii\data\ActiveDataProvider $dataProvider */

$this->title = 'บันทึกการซื้อ (None Purchase Requisition)';
$this->params['breadcrumbs'][] = $this->title;
?>
<div class="purchase-master-index">

    <?php
    $currentUserId = Yii::$app->user->id;
    $isAdmin = \backend\models\User::isUserAdmin();
    $returnedPms = [];
    try {
        PurchaseMaster::ensureRejectColumns();
        $returnedPmQuery = PurchaseMaster::find()
            ->where(['approve_status' => PurchaseMaster::APPROVE_STATUS_RETURNED]);
        if (!$isAdmin) {
            $returnedPmQuery->andWhere(['created_by' => $currentUserId]);
        }
        $returnedPms = $returnedPmQuery->orderBy(['id' => SORT_DESC])->all();
    } catch (\Exception $e) {
        \Yii::error('Error loading returned NPRs: ' . $e->getMessage());
    }
    ?>
    <?php if (!empty($returnedPms)): ?>
    <div class="alert alert-warning border border-warning shadow-sm mb-4" role="alert" style="border-left: 5px solid #ffc107 !important; background-color: #fff9e6;">
        <div class="d-flex justify-content-between align-items-center mb-2 flex-wrap">
            <div class="d-flex align-items-center mb-1">
                <span class="badge badge-warning bg-warning text-dark p-2 me-2 mr-2" style="font-size: 0.95rem;">
                    <i class="fas fa-undo-alt"></i> งานตีกลับแก้ไข
                </span>
                <h5 class="alert-heading mb-0 font-weight-bold fw-bold text-dark">
                    <?= $isAdmin ? 'มีบันทึกการซื้อ (NPR) ที่ถูกส่งกลับแก้ไข' : 'คุณมีบันทึกการซื้อ (NPR) ที่ถูกส่งกลับแก้ไข' ?> 
                    <span class="badge badge-danger bg-danger text-white"><?= count($returnedPms) ?> รายการ</span>
                </h5>
            </div>
            <small class="text-muted"><i class="fas fa-info-circle"></i> กดปุ่ม "แก้ไขทันที" เพื่อเปิดฟอร์มแก้ไขและส่งอนุมัติใหม่</small>
        </div>
        
        <div class="table-responsive bg-white rounded shadow-sm border mt-2">
            <table class="table table-hover table-striped mb-0 align-middle" style="font-size: 13px;">
                <thead class="thead-dark bg-dark text-white">
                    <tr>
                        <th style="width: 160px;">เลขที่เอกสาร (NPR)</th>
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
                    <?php foreach ($returnedPms as $rPm): ?>
                    <tr>
                        <td class="font-weight-bold fw-bold align-middle">
                            <span class="badge badge-warning bg-warning text-dark me-1"><i class="fas fa-receipt"></i></span>
                            <?= Html::a(Html::encode($rPm->docnum), ['view', 'id' => $rPm->id], ['class' => 'font-weight-bold fw-bold text-primary', 'target' => '_blank', 'title' => 'ดูรายละเอียด']) ?>
                        </td>
                        <td class="align-middle"><?= Html::encode($rPm->supnam ?: '-') ?></td>
                        <td class="align-middle text-danger font-weight-bold" style="white-space: pre-wrap;">
                            <i class="fas fa-comment-dots text-warning"></i> <?= Html::encode($rPm->reject_reason ?: 'ไม่ระบุรายละเอียด') ?>
                        </td>
                        <?php if ($isAdmin): ?>
                            <td class="align-middle"><i class="fas fa-user-edit text-muted"></i> <?= Html::encode(\backend\models\User::findEmployeeNameByUserId($rPm->created_by) ?: '-') ?></td>
                        <?php endif; ?>
                        <td class="align-middle"><i class="fas fa-user-check text-muted"></i> <?= Html::encode(\backend\models\User::findEmployeeNameByUserId($rPm->rejected_by) ?: '-') ?></td>
                        <td class="align-middle text-muted"><?= $rPm->rejected_at ? date('d/m/Y H:i', strtotime($rPm->rejected_at)) : '-' ?></td>
                        <td class="align-middle text-center" style="white-space: nowrap;">
                            <a href="<?= Url::to(['update', 'id' => $rPm->id]) ?>" class="btn btn-sm btn-warning text-dark font-weight-bold shadow-sm">
                                <i class="fas fa-edit"></i> แก้ไขทันที
                            </a>
                            <a href="<?= Url::to(['view', 'id' => $rPm->id]) ?>" class="btn btn-sm btn-outline-secondary">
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

    <div class="card">
        <div class="card-header">
            <h3 class="card-title"><?= Html::encode($this->title) ?></h3>
            <div class="card-tools">
                <?= Html::a('<i class="fas fa-plus"></i> สร้างใบซื้อใหม่', ['create'], ['class' => 'btn btn-success btn-sm']) ?>
            </div>
        </div>
        <div class="card-body">

            <!-- ฟอร์มค้นหาและ Export -->
            <div class="mb-3">
                <?php $form = ActiveForm::begin([
                    'action' => ['index'],
                    'method' => 'get',
                ]); ?>

                <div class="row">
                    <div class="col-md-3">
                        <?= $form->field($searchModel, 'date_from')->input('date', ['class' => 'form-control'])->label('วันที่เริ่มต้น') ?>
                    </div>
                    <div class="col-md-3">
                        <?= $form->field($searchModel, 'date_to')->input('date', ['class' => 'form-control'])->label('วันที่สิ้นสุด') ?>
                    </div>
                    <div class="col-md-3">
                        <?= $form->field($searchModel, 'docnum')->textInput(['class' => 'form-control'])->label('เลขที่เอกสาร') ?>
                    </div>
                    <div class="col-md-3">
                        <?= $form->field($searchModel, 'supnam')->textInput(['class' => 'form-control'])->label('ชื่อผู้จำหน่าย') ?>
                    </div>
                    <div class="col-md-3 mt-2">
                        <?= $form->field($searchModel, 'currency_id')->widget(\kartik\select2\Select2::className(),[
                            'data'=>\yii\helpers\ArrayHelper::map(\backend\models\Currency::find()->all(),'id','code'),
                            'options'=>['placeholder'=>'ทั้งหมด'],
                            'pluginOptions' => ['allowClear' => true]
                        ])->label('สกุลเงิน') ?>
                    </div>
                </div>

                <div class="row">
                    <div class="col-md-12">
                        <?= Html::submitButton('<i class="fas fa-search"></i> ค้นหา', ['class' => 'btn btn-primary']) ?>
                        <?= Html::a('<i class="fas fa-redo"></i> รีเซ็ต', ['index'], ['class' => 'btn btn-secondary']) ?>
                        <?= Html::a('<i class="fas fa-file-excel"></i> Export Excel',
                            ['export',
                                'date_from' => $searchModel->date_from,
                                'date_to' => $searchModel->date_to
                            ],
                            ['class' => 'btn btn-success', 'target' => '_blank']
                        ) ?>
                        <?= Html::a('<i class="fas fa-file-excel"></i> Export PO (Express)',
                            ['export-express',
                                'date_from' => $searchModel->date_from,
                                'date_to' => $searchModel->date_to
                            ],
                            ['class' => 'btn btn-info', 'target' => '_blank']
                        ) ?>
                    </div>
                </div>

                <?php ActiveForm::end(); ?>
            </div>
            
            <div class="table-responsive">
            <?= GridView::widget([
                'dataProvider' => $dataProvider,
                'filterModel' => $searchModel,
                'tableOptions' => ['class' => 'table table-striped table-bordered table-hover'],
                'layout' => "{items}\n<div class='d-flex justify-content-between align-items-center flex-wrap mt-3'>\n<div class='text-muted small'>{summary}</div>\n<div>{pager}</div>\n</div>",
                'summary' => 'แสดง {begin} - {end} จากทั้งหมด {totalCount} รายการ',
                'pager' => [
                    'class' => \yii\bootstrap4\LinkPager::class,
                    'options' => ['class' => 'pagination pagination-sm mb-0'],
                    'firstPageLabel' => '<i class="fas fa-angle-double-left"></i>',
                    'lastPageLabel' => '<i class="fas fa-angle-double-right"></i>',
                    'prevPageLabel' => '<i class="fas fa-angle-left"></i>',
                    'nextPageLabel' => '<i class="fas fa-angle-right"></i>',
                    'maxButtonCount' => 7,
                ],
                'columns' => [
                    ['class' => 'yii\grid\SerialColumn'],
                    'docnum',
                    [
                        'attribute' => 'rev',
                        'label' => 'Rev',
                        'headerOptions' => ['style' => 'width: 50px; text-align: center;'],
                        'contentOptions' => ['style' => 'text-align: center;'],
                    ],
                    [
                        'attribute' => 'docdat',
                        'value' => function ($model) {
                            return date('m/d/Y', strtotime($model->docdat));
                        }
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
                    [
                        'attribute' => 'job_no',
                        'label' => 'JOB / Quotation No.',
                        'value' => function ($model) {
                            $jobNo = \backend\models\Job::findJobNo($model->job_no);
                            if (empty($jobNo) && !empty($model->job_no)) {
                                $jobNo = $model->job_no;
                            }
                            if (empty($jobNo) && !empty($model->refnum)) {
                                $jobNo = $model->refnum;
                            }
                            return !empty($jobNo) ? $jobNo : '-';
                        }
                    ],
                    [
                        'label' => 'รหัสลูกค้า',
                        'headerOptions' => ['style' => 'width: 100px; text-align: center;'],
                        'contentOptions' => ['style' => 'text-align: center;'],
                        'value' => function ($model) {
                            $job = \backend\models\Job::findOne($model->job_no);
                            if (!$job && !empty($model->job_no)) {
                                $job = \backend\models\Job::find()->where(['job_no' => $model->job_no])->one();
                            }
                            if ($job) {
                                if ($job->customer && !empty($job->customer->code)) {
                                    return $job->customer->code;
                                }
                                if ($job->quotation && $job->quotation->customer && !empty($job->quotation->customer->code)) {
                                    return $job->quotation->customer->code;
                                }
                            }
                            $qt = \backend\models\Quotation::findOne($model->job_no);
                            if (!$qt && !empty($model->job_no)) {
                                $qt = \backend\models\Quotation::find()->where(['quotation_no' => $model->job_no])->one();
                            }
                            if ($qt && $qt->customer && !empty($qt->customer->code)) {
                                return $qt->customer->code;
                            }
                            return '-';
                        }
                    ],
                    [
                        'attribute' => 'supcod',
                        'value' => function ($model) {
                            $vendor = $model->getVendor();
                            if ($vendor && !empty($vendor->code)) {
                                return $vendor->code;
                            }
                            return $model->supcod ?: '';
                        }
                    ],
                    [
                        'attribute' => 'supnam',
                        'value' => function ($model) {
                            $vendor = $model->getVendor();
                            if ($vendor && !empty($vendor->name)) {
                                return $vendor->name;
                            }
                            return $model->supnam ?: '';
                        }
                    ],
                    [
                        'label' => 'เอกสารแนบ',
                        'format' => 'raw',
                        'value' => function($model) {
                            $badges = [];
                            $seenKeys = [];

                            $docs = \common\models\PurchNonePrDoc::find()
                                ->where(['purchase_master_id' => $model->id])
                                ->orderBy(['doc_type_id' => SORT_ASC, 'id' => SORT_ASC])
                                ->all();

                            $badgeStyles = [
                                1 => 'badge-primary',
                                2 => 'badge-info',
                                3 => 'badge-warning text-dark',
                            ];

                            foreach ($docs as $doc) {
                                $typeId = (int)$doc->doc_type_id;
                                $label = \backend\helpers\PurchNonePrDocType::getTypeById($typeId);
                                if ($typeId === 2) {
                                    $label = 'ใบแจ้งหนี้ / ใบกำกับภาษี / ใบเสร็จ';
                                }
                                $desc = trim((string)$doc->type_description);
                                if ($typeId === 3 && $desc !== '') {
                                    $label = 'เอกสารอื่นๆ (' . $desc . ')';
                                }
                                $dedupKey = $typeId . '|' . $label;
                                if (isset($seenKeys[$dedupKey])) {
                                    continue;
                                }
                                $seenKeys[$dedupKey] = true;
                                $cls = $badgeStyles[$typeId] ?? 'badge-secondary';
                                $badges[] = '<span class="badge ' . $cls . ' mr-1" style="margin-bottom:2px;" title="' . Html::encode($label) . '">' . Html::encode($label) . '</span>';
                            }

                            // เอกสารมัดจำ / รับมัดจำคืน
                            $deposit = \backend\models\PurchNonePrDeposit::find()
                                ->where(['purchase_master_id' => $model->id])
                                ->one();
                            if ($deposit) {
                                $depositLines = \backend\models\PurchNonePrDepositLine::find()
                                    ->where(['purch_none_pr_deposit_id' => $deposit->id])
                                    ->all();
                                $hasDepositDoc = false;
                                $hasReceiveDoc = false;
                                foreach ($depositLines as $dLine) {
                                    if (!empty($dLine->deposit_doc)) {
                                        $hasDepositDoc = true;
                                    }
                                    if (!empty($dLine->receive_doc)) {
                                        $hasReceiveDoc = true;
                                    }
                                }
                                if ($hasDepositDoc) {
                                    $badges[] = '<span class="badge badge-secondary mr-1" style="margin-bottom:2px;">มัดจำ</span>';
                                }
                                if ($hasReceiveDoc) {
                                    $badges[] = '<span class="badge badge-dark mr-1" style="margin-bottom:2px;">รับมัดจำคืน</span>';
                                }
                            }

                            return !empty($badges) ? implode('<br/>', $badges) : '<span class="text-muted">-</span>';
                        }
                    ],
                    [
                        'attribute' => 'currency_id',
                        'label' => 'สกุลเงิน',
                        'headerOptions' => ['style' => 'width: 80px; text-align: center;'],
                        'contentOptions' => ['style' => 'text-align: center;'],
                        'value' => function($model) {
                            $currency = \backend\models\Currency::find()->where(['id' => $model->currency_id])->one();
                            return $currency ? $currency->code : '';
                        },
                        'filter' => false,
                    ],
                    [
                        'attribute' => 'exchange_rate',
                        'label' => 'อัตราแลกเปลี่ยน',
                        'headerOptions' => ['style' => 'width: 100px; text-align: right;'],
                        'contentOptions' => ['style' => 'text-align: right;'],
                        'format' => ['decimal', 4],
                    ],
                    [
                        'attribute' => 'vatpr0',
                        'label' => 'ก่อน VAT',
                        'format' => 'raw',
                        'contentOptions' => ['class' => 'text-right'],
                        'value' => function ($model) {
                            return number_format($model->vatpr0, 2);
                        }
                    ],
                    [
                        'label' => 'ก่อนหัก ณ ที่จ่าย',
                        'format' => 'raw',
                        'contentOptions' => ['class' => 'text-right'],
                        'value' => function ($model) {
                            $beforeWht = $model->vatpr0 + $model->vat_amount;
                            return number_format($beforeWht, 2);
                        }
                    ],
                    [
                        'attribute' => 'total_amount',
                        'label' => 'ยอดรวมสุทธิ',
                        'format' => 'raw',
                        'contentOptions' => ['class' => 'text-right'],
                        'value' => function ($model) {
                            $originalAmount = number_format($model->total_amount, 2);
                            $thbAmount = number_format($model->total_amount * ($model->exchange_rate ?: 1), 2);
                            return $originalAmount . '<br><small class="text-muted">(THB: ' . $thbAmount . ')</small>';
                        }
                    ],
                    [
                        'attribute' => 'status',
                        'format' => 'raw',
                        'value' => function($model) {
                            return $model->getStatusLabel();
                        },
                        'filter' => [
                            \backend\models\PurchaseMaster::STATUS_DRAFT => 'ร่าง',
                            \backend\models\PurchaseMaster::STATUS_ACTIVE => 'ใช้งาน',
                            \backend\models\PurchaseMaster::STATUS_CANCELLED => 'ยกเลิก',
                        ],
                    ],
                    [
                        'label' => 'การดำเนินงาน',
                        'format' => 'raw',
                        'headerOptions' => ['style' => 'width: 150px; text-align: center;'],
                        'contentOptions' => ['style' => 'text-align: center;'],
                        'value' => function ($model) {
                            $seqData = $model->getDocumentSequenceData();
                            $badgeClass = 'badge-info';
                            if (!empty($seqData['latest_status']) && $seqData['latest_status'] == 2) {
                                $badgeClass = ($model->approve_status == \backend\models\PurchaseMaster::APPROVE_STATUS_REJECTED) ? 'badge-danger bg-danger' : 'badge-warning bg-warning text-dark';
                            }
                            return '<div class="mb-1"><span class="badge ' . $badgeClass . '">' . $seqData['latest'] . '</span></div>' .
                                   '<button type="button" class="btn btn-xs btn-outline-secondary" onclick="showSeqModal(this)" data-html="' . htmlspecialchars($seqData['html'], ENT_QUOTES, 'UTF-8') . '"><i class="fas fa-list"></i> ลำดับ</button>';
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
                        'attribute' => 'approve_status',
                        'format' => 'raw',
                        'value' => function($model) {
                            $badge = $model->getApproveStatusBadge();
                            if (!empty($model->is_recall)) {
                                $badge .= ' <span class="badge badge-danger"><i class="fas fa-undo"></i> ขอ Recall</span>';
                            }
                            return $badge;
                        },
                        'filter' => [
                            \backend\models\PurchaseMaster::APPROVE_STATUS_PENDING => 'รอพิจารณา',
                            \backend\models\PurchaseMaster::APPROVE_STATUS_APPROVED => 'อนุมัติแล้ว',
                            \backend\models\PurchaseMaster::APPROVE_STATUS_REJECTED => 'ไม่อนุมัติ',
                            \backend\models\PurchaseMaster::APPROVE_STATUS_RETURNED => 'ส่งกลับแก้ไข',
                        ],
                    ],
                    [
                        'label' => 'สถานะรับเข้าคลัง',
                        'format' => 'raw',
                        'headerOptions' => ['style' => 'width: 140px; text-align: center;'],
                        'contentOptions' => ['style' => 'text-align: center;'],
                        'value' => function ($model) {
                            return $model->getReceiveStatusBadge();
                        },
                    ],
                    [
                        'class' => ActionColumn::class,
                        'template' => '{view} {receive} {print} {update} {delete}',
                        'buttons' => [
                            'view' => function ($url, $model) {
                                return Html::a('<i class="fas fa-eye"></i>', ['view', 'id' => $model->id], [
                                    'class' => 'btn btn-info btn-sm',
                                    'title' => 'ดูรายละเอียด',
                                ]);
                            },
                            'receive' => function ($url, $model) {
                                if ($model->status != \backend\models\PurchaseMaster::STATUS_CANCELLED && ($model->approve_status == \backend\models\PurchaseMaster::APPROVE_STATUS_APPROVED || $model->status == \backend\models\PurchaseMaster::STATUS_ACTIVE)) {
                                    return Html::a('<i class="fas fa-box"></i>', ['receive', 'id' => $model->id], [
                                        'class' => 'btn btn-success btn-sm',
                                        'title' => 'รับสินค้าเข้าคลัง',
                                    ]);
                                }
                                return '';
                            },
                            'print' => function ($url, $model) {
                                return Html::a('<i class="fas fa-print"></i>', ['print', 'id' => $model->id], [
                                    'class' => 'btn btn-secondary btn-sm',
                                    'title' => 'พิมพ์เอกสาร',
                                    'target' => '_blank',
                                ]);
                            },
                            'update' => function ($url, $model) {
                                return Html::a('<i class="fas fa-edit"></i>', ['update', 'id' => $model->id], [
                                    'class' => 'btn btn-warning btn-sm',
                                    'title' => 'แก้ไข',
                                ]);
                            },
                            'delete' => function ($url, $model) {
                                return Html::a('<i class="fas fa-trash"></i>', ['delete', 'id' => $model->id], [
                                    'class' => 'btn btn-danger btn-sm',
                                    'title' => 'ลบ',
                                    'data' => [
                                        'confirm' => 'คุณแน่ใจหรือไม่ที่จะลบรายการนี้?',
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

<style>
    .purchase-master-index .table {
        white-space: nowrap;
    }
</style>

<!-- Modal สำหรับแสดงลำดับการดำเนินงาน -->
<div class="modal fade" id="seqModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-sm">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title fs-6"><i class="fas fa-tasks"></i> ลำดับการดำเนินงาน</h5>
        <button type="button" class="close" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">&times;</span></button>
      </div>
      <div class="modal-body" id="seqModalBody">
      </div>
    </div>
  </div>
</div>
<script>
function showSeqModal(btn) {
    var html = $(btn).data('html');
    $('#seqModalBody').html(html);
    $('#seqModal').modal('show');
}
</script>