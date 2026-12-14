<?php

use yii\helpers\Html;
use yii\widgets\DetailView;
use kartik\grid\GridView;
use backend\models\Quotation;
use yii\data\ActiveDataProvider;

/* @var $this yii\web\View */
/* @var $model backend\models\Quotation */

$this->title = 'ใบเสนอราคา: ' . $model->quotation_no;
$this->params['breadcrumbs'][] = ['label' => 'ใบเสนอราคา', 'url' => ['index']];
$this->params['breadcrumbs'][] = $this->title;
\yii\web\YiiAsset::register($this);
?>

<?php
$currencyCode = $model->currency ? $model->currency->code : 'THB';
$sub_total_amount = 0;
$modelline = \backend\models\QuotationLine::find()->where(['quotation_id' => $model->id])->all();
foreach ($modelline as $line) {
    $sub_total_amount += $line->line_total;
}
?>
<div class="quotation-view">
    <!-- Flash Messages -->
    <?php if (\Yii::$app->session->hasFlash('success')): ?>
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            <i class="fas fa-check-circle me-2"></i>
            <?= \Yii::$app->session->getFlash('success') ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    <?php endif; ?>

    <?php if (\Yii::$app->session->hasFlash('error')): ?>
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
            <i class="fas fa-exclamation-circle me-2"></i>
            <?= \Yii::$app->session->getFlash('error') ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    <?php endif; ?>

    <?php if (\Yii::$app->session->hasFlash('warning')): ?>
        <div class="alert alert-warning alert-dismissible fade show" role="alert">
            <i class="fas fa-exclamation-triangle me-2"></i>
            <?= \Yii::$app->session->getFlash('warning') ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    <?php endif; ?>

    <?php if (\Yii::$app->session->hasFlash('info')): ?>
        <div class="alert alert-info alert-dismissible fade show" role="alert">
            <i class="fas fa-info-circle me-2"></i>
            <?= \Yii::$app->session->getFlash('info') ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    <?php endif; ?>
    <div class="d-flex justify-content-between align-items-center mb-4">

        <div>
            <?= Html::a('<i class="fas fa-print"></i> พิมพ์', ['print', 'id' => $model->id], [
                'class' => 'btn btn-info',
                'target' => '_blank'
            ]) ?>
            <?= Html::a('<i class="fas fa-file-pdf"></i> PDF', ['pdf', 'id' => $model->id], [
                'class' => 'btn btn-warning',
                'target' => '_blank'
            ]) ?>
            <?= Html::a('<i class="fas fa-file-excel"></i> Export to Express', ['export-express', 'id' => $model->id], [
                'class' => 'btn btn-success',
                'target' => '_blank'
            ]) ?>

            <?= Html::a('แก้ไข', ['update', 'id' => $model->id], ['class' => 'btn btn-primary']) ?>
            <?php if (\backend\models\User::isUserAdmin()): ?>
                <button type="button" class="btn btn-outline-warning" data-toggle="modal" data-target="#change-company-modal" data-bs-toggle="modal" data-bs-target="#change-company-modal">
                    <i class="fas fa-exchange-alt"></i> ย้ายบริษัท
                </button>
            <?php endif; ?>
            <?php if ($model->approve_status == Quotation::APPROVE_STATUS_PENDING): ?>
                <?= Html::a('อนุมัติ', ['approve', 'id' => $model->id], [
                    'class' => 'btn btn-success',
                    'data-confirm' => 'คุณแน่ใจหรือไม่ที่จะอนุมัติใบเสนอราคานี้?',
                    'data-method' => 'post',
                ]) ?>
                <?= Html::a('ไม่อนุมัติ', ['reject', 'id' => $model->id], [
                    'class' => 'btn btn-warning',
                    'data-confirm' => 'คุณแน่ใจหรือไม่ที่จะไม่อนุมัติใบเสนอราคานี้?',
                    'data-method' => 'post',
                ]) ?>
            <?php endif; ?>
            <?php if ($model->approve_status == Quotation::APPROVE_STATUS_APPROVED): ?>
                <?php if ($model->is_recall != 1): ?>
                    <button type="button" class="btn btn-warning" data-toggle="modal" data-target="#recall-modal" data-bs-toggle="modal" data-bs-target="#recall-modal">
                        <i class="fas fa-undo-alt"></i> ร้องขอแก้ไข (Recall)
                    </button>
                <?php endif; ?>
            <?php endif; ?>

            <?php if ($model->is_recall == 1): ?>
                <?php if (\Yii::$app->user->can('quotation/approve') || \backend\models\User::isUserAdmin()): ?>
                    <?= Html::a('<i class="fas fa-check"></i> อนุมัติ Recall (ดึงกลับมาแก้ไข)', ['approve-recall', 'id' => $model->id], [
                        'class' => 'btn btn-success',
                        'data' => [
                            'confirm' => 'ยืนยันการอนุมัติ Recall? เอกสารนี้จะถูกปลดสถานะอนุมัติและสามารถแก้ไขได้',
                            'method' => 'post',
                        ],
                    ]) ?>
                    <button type="button" class="btn btn-danger" data-toggle="modal" data-target="#reject-recall-modal" data-bs-toggle="modal" data-bs-target="#reject-recall-modal">
                        <i class="fas fa-times"></i> ปฏิเสธ Recall
                    </button>
                <?php else: ?>
                    <span class="badge bg-warning text-dark p-2 align-self-center"><i class="fas fa-hourglass-half"></i> อยู่ระหว่างรออนุมัติ Recall จากผู้มีอำนาจ</span>
                <?php endif; ?>
            <?php endif; ?>

            <?php if ($model->approve_status != Quotation::APPROVE_STATUS_APPROVED && $model->approve_status != Quotation::APPROVE_STATUS_REJECTED && \Yii::$app->user->can('quotation/delete')): ?>
                <?= Html::a('ลบ', ['delete', 'id' => $model->id], [
                    'class' => 'btn btn-danger',
                    'data-confirm' => 'คุณแน่ใจหรือไม่ที่จะลบใบเสนอราคานี้?',
                    'data-method' => 'post',
                ]) ?>
            <?php endif; ?>
            <?= Html::a('กลับ', ['index'], ['class' => 'btn btn-secondary']) ?>
        </div>
    </div>

    <?php if ($model->is_recall == 1): ?>
        <div class="alert alert-warning border border-warning shadow-sm mb-3">
            <h5><i class="fas fa-exclamation-triangle"></i> เอกสารนี้มีคำร้องขอ Recall เพื่อแก้ไข</h5>
            <p class="mb-1"><strong>ผู้ร้องขอ:</strong> <?= \backend\models\User::findEmployeeNameByUserId($model->recall_by) ?> (วันที่: <?= $model->recall_at ? date('d/m/Y H:i:s', strtotime($model->recall_at)) : '-' ?>)</p>
            <p class="mb-0"><strong>เหตุผล:</strong> <?= Html::encode($model->recall_reason) ?></p>
        </div>
    <?php endif; ?>

    <div class="row">
        <div class="col-md-8">
            <div class="card">
                <div class="card-header">
                    <h5 class="card-title mb-0">ข้อมูลใบเสนอราคา</h5>
                </div>
                <div class="card-body">
                    <?= DetailView::widget([
                        'model' => $model,
                        'attributes' => [
                            'quotation_no:text:เลขที่ใบเสนอราคา',
                            [
                                'attribute' => 'company_id',
                                'label' => 'สังกัดบริษัท',
                                'format' => 'raw',
                                'value' => function ($model) {
                                    $cName = \backend\models\Company::findName($model->company_id);
                                    return '<span class="badge badge-info bg-info text-white px-2 py-1"><i class="fas fa-building"></i> ' . Html::encode($cName ?: 'ไม่ระบุ') . '</span>';
                                },
                            ],
                            [
                                'attribute' => 'quotation_date',
                                'label' => 'วันที่',
                                'attribute' => 'updated_at',
                                'label' => 'วันที่แก้ไข',
                                'format' => ['datetime', 'php:d/m/Y H:i'],
                            ],
                            'updated_by:text:แก้ไขโดย',
                            [
                                'attribute' => 'approve_by',
                                'label' => 'อนุมัติโดย',
                                'value' => $model->getApproveByName(),
                            ],
                        ],
                    ]) ?>
                </div>
            </div>

            <?php if (!empty($model->total_amount_text)): ?>
                <div class="card mt-3">
                    <div class="card-header">
                        <h5 class="card-title mb-0">จำนวนเงิน (ตัวอักษร)</h5>
                    </div>
                    <div class="card-body">
                        <p class="mb-0"><?= Html::encode($model->total_amount_text) ?></p>
                    </div>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <?php
    // ดึงเอกสารที่เชื่อมโยงกับใบเสนอราคานี้ (ใบงาน / ใบแจ้งหนี้ / ใบกำกับภาษี / ใบวางบิล / ใบเสร็จ)
    $linkedJobs = \backend\models\Job::find()
        ->where(['quotation_id' => $model->id])
        ->orderBy(['id' => SORT_DESC])
        ->all();
    $linkedJobIds = array_map(function ($j) { return (int)$j->id; }, $linkedJobs);

    // 1. ดึงเอกสารในตาราง invoices ที่ผูกตรงกับ quotation_id หรือ job_id
    $directInvQuery = \backend\models\Invoice::find()
        ->where(['quotation_id' => $model->id]);
    if (!empty($linkedJobIds)) {
        $directInvQuery->orWhere(['job_id' => $linkedJobIds]);
    }
    $directInvoices = $directInvQuery->orderBy(['invoice_date' => SORT_DESC, 'id' => SORT_DESC])->all();

    $allInvoicesMap = [];
    foreach ($directInvoices as $inv) {
        $allInvoicesMap[$inv->id] = $inv;
    }

    // 2. ดึงเอกสารลูก (เช่น ใบวางบิล BP / ใบเสร็จ RE) ผ่าน invoice_relations (รองรับหลายชั้น)
    $frontierIds = array_keys($allInvoicesMap);
    for ($depth = 0; $depth < 3 && !empty($frontierIds); $depth++) {
        $childIds = \backend\models\InvoiceRelation::find()
            ->select('child_invoice_id')
            ->where(['parent_invoice_id' => $frontierIds])
            ->column();
        $newIds = array_values(array_diff(array_map('intval', $childIds), array_keys($allInvoicesMap)));
        if (empty($newIds)) {
            break;
        }
        $childInvs = \backend\models\Invoice::find()->where(['id' => $newIds])->all();
        $frontierIds = [];
        foreach ($childInvs as $cinv) {
            $allInvoicesMap[$cinv->id] = $cinv;
            $frontierIds[] = $cinv->id;
        }
    }

    $allLinkedInvoices = array_values($allInvoicesMap);
    usort($allLinkedInvoices, function ($a, $b) {
        return strcmp((string)$b->invoice_date, (string)$a->invoice_date) ?: ($b->id <=> $a->id);
    });

    $invTypeLabels = [
        'quotation' => ['label' => 'ใบแจ้งหนี้', 'badge' => 'badge-primary'],
        'bill_placement' => ['label' => 'ใบวางบิล', 'badge' => 'badge-info'],
        'tax_invoice' => ['label' => 'ใบกำกับภาษี', 'badge' => 'badge-success'],
        'receipt' => ['label' => 'ใบเสร็จรับเงิน', 'badge' => 'badge-warning'],
    ];
    ?>

    <div class="card mt-4">
        <div class="card-header d-flex justify-content-between align-items-center">
            <h5 class="card-title mb-0">
                <i class="fas fa-link mr-1"></i> เอกสารที่เชื่อมโยง (ใบงาน / ใบแจ้งหนี้ / ใบกำกับภาษี / ใบวางบิล / ใบเสร็จ)
            </h5>
            <span class="badge badge-secondary"><?= count($allLinkedInvoices) ?> เอกสาร</span>
        </div>
        <div class="card-body">
            <?php if (!empty($linkedJobs)): ?>
                <div class="mb-3">
                    <strong>ใบงาน (Job):</strong>
                    <?php foreach ($linkedJobs as $lj): ?>
                        <?= Html::a(
                            '<i class="fas fa-briefcase mr-1"></i>' . Html::encode($lj->job_no ?: ('Job #' . $lj->id)),
                            ['/job/view', 'id' => $lj->id],
                            ['class' => 'badge badge-dark p-2 mr-1', 'target' => '_blank']
                        ) ?>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>

            <?php if (!empty($allLinkedInvoices)): ?>
                <div class="table-responsive">
                    <table class="table table-bordered table-striped table-sm mb-0">
                        <thead class="thead-light">
                            <tr>
                                <th style="width: 50px; text-align: center;">#</th>
                                <th style="width: 140px; text-align: center;">ประเภทเอกสาร</th>
                                <th>เลขที่เอกสาร</th>
                                <th style="width: 120px; text-align: center;">วันที่</th>
                                <th style="width: 150px; text-align: right;">ยอดรวมทั้งสิ้น</th>
                                <th style="width: 110px; text-align: center;">สถานะ</th>
                                <th style="width: 100px; text-align: center;">เปิดดู</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($allLinkedInvoices as $idx => $inv): ?>
                                <?php
                                $tInfo = $invTypeLabels[$inv->invoice_type] ?? ['label' => $inv->invoice_type, 'badge' => 'badge-secondary'];
                                $isCancelled = ((int)$inv->status === 0);
                                ?>
                                <tr>
                                    <td class="text-center"><?= $idx + 1 ?></td>
                                    <td class="text-center">
                                        <span class="badge <?= $tInfo['badge'] ?>"><?= Html::encode($tInfo['label']) ?></span>
                                    </td>
                                    <td>
                                        <?= Html::a(
                                            '<strong>' . Html::encode($inv->invoice_number) . '</strong>',
                                            ['/invoice/view', 'id' => $inv->id],
                                            ['target' => '_blank', 'title' => 'คลิกเพื่อเปิดดูเอกสาร']
                                        ) ?>
                                    </td>
                                    <td class="text-center">
                                        <?= !empty($inv->invoice_date) ? date('d/m/Y', strtotime($inv->invoice_date)) : '-' ?>
                                    </td>
                                    <td class="text-right"><?= number_format((float)$inv->total_amount, 2) ?></td>
                                    <td class="text-center">
                                        <?php if ($isCancelled): ?>
                                            <span class="badge badge-danger">ยกเลิก</span>
                                        <?php else: ?>
                                            <span class="badge badge-success">ใช้งาน</span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="text-center">
                                        <?= Html::a(
                                            '<i class="fas fa-external-link-alt"></i> เปิดดู',
                                            ['/invoice/view', 'id' => $inv->id],
                                            ['class' => 'btn btn-xs btn-outline-primary', 'target' => '_blank']
                                        ) ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php else: ?>
                <p class="text-muted mb-0">ยังไม่มีเอกสารวางบิล / ใบกำกับภาษี / ใบเสร็จ ที่เชื่อมโยงกับใบเสนอราคานี้</p>
            <?php endif; ?>
        </div>
    </div>

    <div class="card mt-4">
        <div class="card-header">
            <h5 class="card-title mb-0">รายการสินค้า</h5>
        </div>
        <div class="card-body">
            <?php
            $quotationLineDataProvider = new ActiveDataProvider([
                'query' => $model->getQuotationLines(),
                'pagination' => false,
            ]);
            ?>

            <?= GridView::widget([
                'dataProvider' => $quotationLineDataProvider,
                'layout' => '{items}',
                'bordered' => true,
                'striped' => true,
                'condensed' => true,
                'responsive' => true,
                'hover' => true,
                'showPageSummary' => true,
                'pageSummaryRowOptions' => ['class' => 'kv-page-summary warning'],
                'columns' => [
                    [
                        'class' => 'kartik\grid\SerialColumn',
                        'header' => '#',
                        'headerOptions' => ['style' => 'width: 50px; text-align: center;'],
                        'contentOptions' => ['style' => 'text-align: center;'],
                    ],
                    [
                        'attribute' => 'product_name',
                        'label' => 'รายการ/สินค้า',
                        'headerOptions' => ['style' => 'width: 300px;'],
                    ],
                    [
                        'attribute' => 'qty',
                        'label' => 'จำนวน',
                        'headerOptions' => ['style' => 'width: 100px; text-align: center;'],
                        'contentOptions' => ['style' => 'text-align: center;'],
                        'format' => ['decimal', 2],
                        'pageSummary' => true,
                        'pageSummaryFunc' => GridView::F_SUM,
                        'pageSummaryOptions' => ['style' => 'text-align: center;'],
                    ],
                    [
                        'attribute' => 'line_price',
                        'label' => 'ราคา/หน่วย',
                        'headerOptions' => ['style' => 'width: 120px; text-align: right;'],
                        'contentOptions' => ['style' => 'text-align: right;'],
                        'format' => ['currency', $currencyCode],

                    ],
                    [
                        'attribute' => 'discount_amount',
                        'label' => 'ส่วนลด',
                        'headerOptions' => ['style' => 'width: 100px; text-align: right;'],
                        'contentOptions' => ['style' => 'text-align: right;'],
                        'format' => ['currency', $currencyCode],
                        'pageSummary' => true,
                        'pageSummaryFunc' => GridView::F_SUM,
                        'pageSummaryOptions' => ['style' => 'text-align: right;'],
                    ],
                    [
                        'attribute' => 'line_total',
                        'label' => 'รวมเงิน',
                        'headerOptions' => ['style' => 'width: 120px; text-align: right;'],
                        'contentOptions' => ['style' => 'text-align: right;'],
                        'format' => ['currency', $currencyCode],
                        'pageSummary' => true,
                        'pageSummaryFunc' => GridView::F_SUM,
                        'pageSummaryOptions' => ['style' => 'text-align: right;'],
                    ],
                    [
                        'attribute' => 'note',
                        'label' => 'หมายเหตุ',
                        'headerOptions' => ['style' => 'width: 150px;'],
                    ],
                ],
            ]); ?>
        </div>
    </div>



    <!-- Summary Section -->
    <div class="card mt-4">
        <div class="card-header">
            <h5 class="card-title mb-0">สรุปยอดเงิน</h5>
        </div>
        <div class="card-body">
            <div class="row">
                <div class="col-md-6 offset-md-6">
                    <div class="card bg-light">
                        <div class="card-body">
                            <div class="row mb-2">
                                <div class="col-8">ยอดรวม:</div>
                                <div class="col-4 text-end">
                                    <span class="fw-bold"><?= Yii::$app->formatter->asCurrency($sub_total_amount, $currencyCode) ?></span>
                                </div>
                            </div>
                            <div class="row mb-2">
                                <div class="col-8">ส่วนลด:</div>
                                <div class="col-4 text-end">
                                    <span class="fw-bold"><?= Yii::$app->formatter->asCurrency($model->total_discount_amount, $currencyCode) ?></span>
                                </div>
                            </div>
                            <div class="row mb-2">
                                <div class="col-8">VAT (7%):</div>
                                <div class="col-4 text-end">
                                    <span class="fw-bold"><?= Yii::$app->formatter->asCurrency($model->vat_total_amount, $currencyCode) ?></span>
                                </div>
                            </div>
                            <hr>
                            <div class="row">
                                <div class="col-8"><strong>ยอดรวมทั้งสิ้น:</strong></div>
                                <div class="col-4 text-end">
                                    <span class="fw-bold text-primary h5"><?= Yii::$app->formatter->asCurrency($model->total_amount, $currencyCode) ?></span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal สำหรับ ร้องขอ Recall -->
    <?php
    \yii\bootstrap4\Modal::begin([
        'id' => 'recall-modal',
        'title' => '<h4><i class="fas fa-undo-alt text-warning"></i> ร้องขอแก้ไขใบเสนอราคา (Recall)</h4>',
        'size' => \yii\bootstrap4\Modal::SIZE_DEFAULT,
        'options' => ['tabindex' => false],
        'closeButton' => [
            'class' => 'btn-close',
            'data-bs-dismiss' => 'modal',
            'aria-label' => 'Close',
        ],
    ]);
    ?>
    <?php $form = \yii\widgets\ActiveForm::begin([
        'action' => ['request-recall', 'id' => $model->id],
        'method' => 'post',
    ]); ?>
    <div class="modal-body">
        <p class="text-muted">เมื่อส่งคำร้องขอ ระบบจะแจ้งเตือนผู้อนุมัติเพื่อพิจารณาปลดล็อคเอกสารกลับมาให้แก้ไข</p>
        <div class="form-group mb-3">
            <label for="qt-recall-reason" class="form-label fw-bold">ระบุเหตุผลที่ต้องการดึงเอกสารกลับมาแก้ไข <span class="text-danger">*</span></label>
            <textarea name="recall_reason" id="qt-recall-reason" class="form-control" rows="4" required placeholder="ตัวอย่าง: แก้ไขส่วนลด, เปลี่ยนแปลงราคาต่อหน่วย, เพิ่มรายการสินค้า"></textarea>
        </div>
    </div>
    <div class="modal-footer">
        <button type="button" class="btn btn-secondary" data-dismiss="modal" data-bs-dismiss="modal">ยกเลิก</button>
        <button type="submit" class="btn btn-warning"><i class="fas fa-paper-plane"></i> ยืนยันส่งคำร้องขอ Recall</button>
    </div>
    <?php \yii\widgets\ActiveForm::end(); ?>
    <?php \yii\bootstrap4\Modal::end(); ?>

    <!-- Modal สำหรับ ปฏิเสธ Recall -->
    <?php
    \yii\bootstrap4\Modal::begin([
        'id' => 'reject-recall-modal',
        'title' => '<h4><i class="fas fa-times text-danger"></i> ปฏิเสธคำร้องขอ Recall</h4>',
        'size' => \yii\bootstrap4\Modal::SIZE_DEFAULT,
        'options' => ['tabindex' => false],
        'closeButton' => [
            'class' => 'btn-close',
            'data-bs-dismiss' => 'modal',
            'aria-label' => 'Close',
        ],
    ]);
    ?>
    <?php $form = \yii\widgets\ActiveForm::begin([
        'action' => ['reject-recall', 'id' => $model->id],
        'method' => 'post',
    ]); ?>
    <div class="modal-body">
        <div class="form-group mb-3">
            <label for="qt-reject-recall-reason" class="form-label fw-bold">ระบุเหตุผลที่ไม่อนุมัติคำร้องขอ Recall</label>
            <textarea name="reject_reason" id="qt-reject-recall-reason" class="form-control" rows="3" placeholder="ระบุเหตุผลที่ไม่อนุมัติ"></textarea>
        </div>
    </div>
    <div class="modal-footer">
        <button type="button" class="btn btn-secondary" data-dismiss="modal" data-bs-dismiss="modal">ยกเลิก</button>
        <button type="submit" class="btn btn-danger"><i class="fas fa-check"></i> ยืนยันปฏิเสธ Recall</button>
    </div>
    <?php \yii\widgets\ActiveForm::end(); ?>
    <?php \yii\bootstrap4\Modal::end(); ?>

    <?php if (\backend\models\User::isUserAdmin()): ?>
        <?php
        \yii\bootstrap4\Modal::begin([
            'id' => 'change-company-modal',
            'title' => '<i class="fas fa-exchange-alt"></i> ย้ายใบเสนอราคาไปยังบริษัทอื่น (เฉพาะ Admin)',
            'headerOptions' => ['class' => 'bg-warning text-dark'],
            'closeButton' => [
                'class' => 'btn-close',
                'data-bs-dismiss' => 'modal',
                'aria-label' => 'Close',
            ],
        ]);
        ?>
        <?php $form = \yii\widgets\ActiveForm::begin([
            'action' => ['change-company', 'id' => $model->id],
            'method' => 'post',
        ]); ?>
        <div class="modal-body">
            <div class="alert alert-info">
                <i class="fas fa-info-circle"></i> ปัจจุบันใบเสนอราคานี้สังกัด: <strong><?= Html::encode(\backend\models\Company::findName($model->company_id) ?: 'ยังไม่ระบุ') ?></strong>
            </div>
            <div class="form-group mb-3">
                <label class="form-label font-weight-bold">เลือกบริษัทใหม่ที่ต้องการย้ายไป:</label>
                <?= Html::dropDownList('target_company_id', $model->company_id,
                    \yii\helpers\ArrayHelper::map(\backend\models\Company::find()->all(), 'id', 'name'),
                    ['class' => 'form-control', 'required' => true]
                ) ?>
            </div>
            <p class="text-muted small mb-0">
                <i class="fas fa-exclamation-triangle text-warning"></i> เมื่อย้ายบริษัทแล้ว ข้อมูลใบงาน (Job) และใบแจ้งหนี้ (ถ้ามี) ที่เชื่อมโยงกับใบเสนอราคานี้จะถูกปรับให้ตรงกับบริษัทใหม่ด้วย
            </p>
        </div>
        <div class="modal-footer">
            <button type="button" class="btn btn-secondary" data-dismiss="modal" data-bs-dismiss="modal">ยกเลิก</button>
            <button type="submit" class="btn btn-primary" onclick="return confirm('ยืนยันการย้ายใบเสนอราคานี้ไปยังบริษัทที่เลือก?');">
                <i class="fas fa-check"></i> บันทึกการย้ายบริษัท
            </button>
        </div>
        <?php \yii\widgets\ActiveForm::end(); ?>
        <?php \yii\bootstrap4\Modal::end(); ?>
    <?php endif; ?>

</div>

<style>
    .card {
        box-shadow: 0 0.125rem 0.25rem rgba(0, 0, 0, 0.075);
        border: 1px solid rgba(0, 0, 0, 0.125);
    }

    .card-header {
        background-color: #f8f9fa;
        border-bottom: 1px solid rgba(0, 0, 0, 0.125);
    }

    .detail-view th {
        background-color: #f8f9fa;
        width: 30%;
    }

    .badge {
        font-size: 12px;
        padding: 0.4em 0.8em;
    }

    .bg-light {
        background-color: #f8f9fa !important;
    }
</style>


<?php
$this->registerJs("
    setTimeout(function() {
        $('.alert').fadeOut('slow');
    }, 5000);
");
?>