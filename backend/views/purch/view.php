<?php

use yii\bootstrap4\Modal;
use yii\helpers\Html;
use yii\helpers\Url;
use yii\widgets\DetailView;
use kartik\grid\GridView;
use backend\models\Purch;
use yii\data\ActiveDataProvider;

/* @var $this yii\web\View */
/* @var $model backend\models\Purch */

$this->title = 'ใบสั่งซื้อ: ' . $model->purch_no . ($model->rev > 0 ? ' (ครั้งที่แก้ไข: ' . $model->rev . ')' : '');
$this->params['breadcrumbs'][] = ['label' => 'ใบสั่งซื้อ', 'url' => ['index']];
$this->params['breadcrumbs'][] = $this->title;
\yii\web\YiiAsset::register($this);

$model_doc = \common\models\PurchDoc::find()->where(['purch_id' => $model->id])->all();
?>
    <div class="purch-view">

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

        <div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-2">
            <div class="d-flex flex-wrap gap-2">
                <?php if (\Yii::$app->user->can('purch/update') && ($model->approve_status != Purch::APPROVE_STATUS_REJECTED || \backend\models\User::isUserAdmin())): ?>
                    <?= Html::a('แก้ไข', ['update', 'id' => $model->id], ['class' => 'btn btn-primary']) ?>
                <?php endif; ?>
                <button type="button" class="btn btn-outline-primary" data-toggle="modal" data-target="#upload-doc-modal" data-bs-toggle="modal" data-bs-target="#upload-doc-modal">
                    <i class="fas fa-paperclip"></i> แนบไฟล์เพิ่มเติม
                </button>

                <?php if (\Yii::$app->user->can('purch/print')): ?>
                    <?= Html::a('<i class="fas fa-print"></i> พิมพ์', ['print', 'id' => $model->id], [
                        'class' => 'btn btn-info',
                        'target' => '_blank'
                    ]) ?>
                <?php endif; ?>
                <?php if (\Yii::$app->user->can('purch/printforexport')): ?>
                    <?= Html::a('<i class="fas fa-print"></i> พิมพ์ ตปท.', ['print-for-export', 'id' => $model->id], [
                        'class' => 'btn btn-info',
                        'target' => '_blank'
                    ]) ?>
                <?php endif; ?>
                <?php if ($model->approve_status == Purch::APPROVE_STATUS_PENDING || $model->approve_status == Purch::APPROVE_STATUS_RETURNED): ?>
                    <?php if (\Yii::$app->user->can('purch/approve')): ?>
                        <?= Html::a('<i class="fas fa-check"></i> อนุมัติ', ['approve', 'id' => $model->id], [
                            'class' => 'btn btn-success',
                            'data-confirm' => 'คุณแน่ใจหรือไม่ที่จะอนุมัติใบสั่งซื้อนี้?',
                            'data-method' => 'post',
                        ]) ?>
                    <?php endif; ?>
                    <?php if (\Yii::$app->user->can('purch/reject') || \backend\models\User::isUserAdmin()): ?>
                        <button type="button" class="btn btn-warning" data-toggle="modal" data-target="#return-modal" data-bs-toggle="modal" data-bs-target="#return-modal">
                            <i class="fas fa-undo-alt"></i> ส่งกลับแก้ไข
                        </button>
                        <button type="button" class="btn btn-danger" data-toggle="modal" data-target="#reject-modal" data-bs-toggle="modal" data-bs-target="#reject-modal">
                            <i class="fas fa-times-circle"></i> ไม่อนุมัติ
                        </button>
                    <?php endif; ?>
                <?php endif; ?>
                <?php if ($model->status != Purch::STATUS_CANCELLED): ?>
                    <?php if (\Yii::$app->user->can('purch/cancel')): ?>
                        <?= Html::a('ยกเลิกใบสั่งซื้อ', ['cancel', 'id' => $model->id], [
                            'class' => 'btn btn-warning',
                            'data-confirm' => 'คุณแน่ใจหรือไม่ที่จะยกเลิกใบสั่งซื้อนี้?',
                            'data-method' => 'post',
                        ]) ?>
                    <?php endif; ?>
                <?php endif; ?>
                <?php if ($model->approve_status == Purch::APPROVE_STATUS_APPROVED): ?>
                    <?php if (\Yii::$app->user->can('purch/pdf')): ?>
                        <?= Html::a('<i class="fas fa-file-pdf"></i> PDF', ['pdf', 'id' => $model->id], [
                            'class' => 'btn btn-warning',
                            'target' => '_blank'
                        ]) ?>
                    <?php endif; ?>

                    <?php if (\Yii::$app->user->can('purch/printreceipt')): ?>
                        <?= Html::a('<i class="fas fa-list-alt"></i> พิมพ์ใบรับสินค้า', ['printreceipt', 'id' => $model->id], [
                            'class' => 'btn btn-success',
                            'target' => '_blank'
                        ]) ?>
                    <?php endif; ?>

                    <?php $po_remain = \backend\models\Purch::checkPoremain($model->id); ?>
                    <?php if (!empty($po_remain) && \Yii::$app->user->can('purch/receive')): ?>
                        <?= Html::a('<i class="fas fa-download"></i> รับสินค้าเข้าคลัง', ['receive', 'id' => $model->id], [
                            'class' => 'btn btn-success'
                        ]) ?>
                    <?php endif; ?>

                    <?php if ($model->status != Purch::STATUS_COMPLETED && \Yii::$app->user->can('purch/confirmservicereceive')): ?>
                        <?= Html::a('<i class="fas fa-check-circle"></i> ยืนยันรับบริการ/ปิดจบ', ['confirm-service-receive', 'id' => $model->id], [
                            'class' => 'btn btn-primary',
                            'data-confirm' => 'คุณแน่ใจหรือไม่ที่จะยืนยันการรับบริการ/ปิดจบใบสั่งซื้อนี้? สถานะจะถูกปรับเป็น Completed โดยไม่มีการบันทึกสต็อก',
                            'data-method' => 'post',
                        ]) ?>
                    <?php endif; ?>

                    <?php if (\Yii::$app->user->can('purch/receivehistory')): ?>
                        <?= Html::a('<i class="fas fa-history"></i> ประวัติการรับสินค้า', ['receive-history', 'id' => $model->id], [
                            'class' => 'btn btn-info'
                        ]) ?>
                    <?php endif; ?>

                    <?php if ($model->is_recall != 1): ?>
                        <button type="button" class="btn btn-warning" data-toggle="modal" data-target="#recall-modal" data-bs-toggle="modal" data-bs-target="#recall-modal">
                            <i class="fas fa-undo-alt"></i> ร้องขอแก้ไข (Recall)
                        </button>
                    <?php endif; ?>
                <?php endif; ?>

                <?php if ($model->is_recall == 1): ?>
                    <?php if (\Yii::$app->user->can('purch/approve') || \backend\models\User::isUserAdmin()): ?>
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
                <?php
                $hasReceive = \backend\models\JournalTrans::find()
                    ->where(['trans_ref_id' => $model->id, 'trans_type_id' => \backend\models\JournalTrans::TRANS_TYPE_PO_RECEIVE])
                    ->andWhere(['!=', 'status', \backend\models\JournalTrans::STATUS_CANCELLED])
                    ->exists();
                ?>
                <?php /* if (\Yii::$app->user->can('purch/delete') && $model->status != Purch::STATUS_COMPLETED && !$hasReceive): ?>
                    <?= Html::a('ลบ', ['delete', 'id' => $model->id], [
                        'class' => 'btn btn-danger',
                        'data-confirm' => 'คุณแน่ใจหรือไม่ที่จะลบใบสั่งซื้อนี้?',
                        'data-method' => 'post',
                    ]) ?>
                <?php endif; */ ?>
                <?= Html::a('<i class="fas fa-file-invoice-dollar"></i> สร้าง Pre-Advance', ['/pre-advance/create', 'po_id' => $model->id], [
                    'class' => 'btn btn-primary font-weight-bold',
                    'target' => '_blank',
                    'title' => 'สร้างใบขออนุมัติค่าใช้จ่าย/ตั้งเบิก (Pre-Advance) จากใบสั่งซื้อนี้ทันที'
                ]) ?>
                <?= Html::a('กลับ', ['index'], ['class' => 'btn btn-secondary']) ?>
            </div>
        </div>

        <?php if ($model->is_recall == 1): ?>
            <div class="alert alert-warning border border-warning shadow-sm">
                <h5><i class="fas fa-exclamation-triangle"></i> เอกสารนี้มีคำร้องขอ Recall เพื่อแก้ไข</h5>
                <p class="mb-1"><strong>ผู้ร้องขอ:</strong> <?= \backend\models\User::findEmployeeNameByUserId($model->recall_by) ?> (วันที่: <?= $model->recall_at ? date('d/m/Y H:i:s', strtotime($model->recall_at)) : '-' ?>)</p>
                <p class="mb-0"><strong>เหตุผล:</strong> <?= Html::encode($model->recall_reason) ?></p>
            </div>
        <?php endif; ?>

        <?php if ($model->approve_status == Purch::APPROVE_STATUS_RETURNED): ?>
            <div class="alert alert-warning border border-warning shadow-sm">
                <h5><i class="fas fa-undo-alt"></i> ใบสั่งซื้อนี้ถูกส่งกลับเพื่อแก้ไข</h5>
                <?php if (!empty($model->rejected_by)): ?>
                    <p class="mb-1"><strong>ผู้ส่งกลับแก้ไข:</strong> <?= \backend\models\User::findEmployeeNameByUserId($model->rejected_by) ?> (วันที่: <?= $model->rejected_at ? date('d/m/Y H:i:s', strtotime($model->rejected_at)) : '-' ?>)</p>
                <?php endif; ?>
                <?php if (!empty($model->reject_reason)): ?>
                    <p class="mb-0"><strong>รายละเอียดที่ต้องปรับปรุง/แก้ไข:</strong> <?= nl2br(Html::encode($model->reject_reason)) ?></p>
                <?php endif; ?>
            </div>
        <?php endif; ?>

        <?php if ($model->approve_status == Purch::APPROVE_STATUS_REJECTED): ?>
            <div class="alert alert-danger border border-danger shadow-sm">
                <h5><i class="fas fa-times-circle"></i> ใบสั่งซื้อนี้ไม่อนุมัติ (ปิดจบรายการ)</h5>
                <?php if (!empty($model->rejected_by)): ?>
                    <p class="mb-1"><strong>ผู้ไม่อนุมัติ:</strong> <?= \backend\models\User::findEmployeeNameByUserId($model->rejected_by) ?> (วันที่: <?= $model->rejected_at ? date('d/m/Y H:i:s', strtotime($model->rejected_at)) : '-' ?>)</p>
                <?php endif; ?>
                <?php if (!empty($model->reject_reason)): ?>
                    <p class="mb-0"><strong>เหตุผลที่ไม่อนุมัติ:</strong> <?= nl2br(Html::encode($model->reject_reason)) ?></p>
                <?php endif; ?>
            </div>
        <?php endif; ?>

        <div class="row">
            <div class="col-md-6">
                <div class="card">
                    <div class="card-header">
                        <h5 class="card-title mb-0">ข้อมูลทั่วไป</h5>
                    </div>
                    <div class="card-body">
                        <?= DetailView::widget([
                            'model' => $model,
                            'attributes' => [
                                'purch_no:text:เลขที่ใบสั่งซื้อ',
                                'rev:text:ครั้งที่แก้ไข',
                                [
                                    'attribute' => 'purch_date',
                                    'label' => 'วันที่',
                                    'format' => ['date', 'php:m/d/Y'],
                                ],
                                [
                                    'attribute' => 'target_shipment_date',
                                    'label' => 'วันที่คาดว่าจะได้รับสินค้า',
                                    'format' => ['date', 'php:m/d/Y'],
                                ],
                                'vendor_name:text:ชื่อผู้ขาย',
                                [
                                    'attribute' => 'status',
                                    'label' => 'สถานะเอกสาร',
                                    'value' => $model->getStatusLabel(),
                                ],
                                [
                                    'attribute' => 'approve_status',
                                    'label' => 'สถานะอนุมัติ',
                                    'format' => 'raw',
                                    'value' => $model->getApproveStatusBadge(),
                                ],
                                [
                                    'attribute' => 'status',
                                    'label' => 'สถานะใบสั่งซื้อ',
                                    'format' => 'raw',
                                    'value' => function ($model) {
                                        if ($model->status == Purch::STATUS_COMPLETED) {
                                            return '<span class="badge bg-success">สำเร็จ</span>';
                                        }
                                        $po_remain = \backend\models\Purch::checkPoremain($model->id);
                                        if ($model->approve_status == Purch::APPROVE_STATUS_APPROVED && !empty($po_remain)) {
                                            return '<span class="badge bg-info">อนุมัติ</span>';
                                        } elseif ($model->approve_status == Purch::APPROVE_STATUS_PENDING && !empty($po_remain)) {
                                            return '<span class="badge bg-warning">รอพิจารณา</span>';
                                        } elseif (empty($po_remain)) {
                                            return '<span class="badge bg-success">สำเร็จ</span>';
                                        }
                                    }
                                ],
                                'note:ntext:หมายเหตุ',
                                'ref_text:text:อ้างอิง',
                                [
                                    'attribute' => 'created_at',
                                    'label' => 'วันที่สร้าง',
                                    'format' => ['datetime', 'php:m/d/Y H:i'],
                                ],
                                [
                                    'attribute' => 'created_by',
                                    'label' => 'สร้างโดย',
                                    'value' => function ($model) {
                                        return \backend\models\User::findEmployeeNameByUserId($model->created_by);
                                    }
                                ],
                                [
                                    'attribute' => 'updated_at',
                                    'label' => 'วันที่แก้ไข',
                                    'format' => ['datetime', 'php:m/d/Y H:i'],
                                ],
                                [
                                    'attribute' => 'updated_by',
                                    'label' => 'แก้ไขโดย',
                                    'value' => function ($model) {
                                        return \backend\models\User::findEmployeeNameByUserId($model->updated_by);
                                    }
                                ],
                                [
                                    'attribute' => 'approve_date',
                                    'label' => 'วันที่อนุมัติ',
                                    'format' => ['datetime', 'php:m/d/Y H:i'],
                                    'visible' => $model->approve_status == \backend\models\Purch::APPROVE_STATUS_APPROVED,
                                ],
                                [
                                    'attribute' => 'approve_by',
                                    'label' => 'ผู้อนุมัติ',
                                    'value' => function ($model) {
                                        return \backend\models\User::findEmployeeNameByUserId($model->approve_by);
                                    },
                                    'visible' => $model->approve_status == \backend\models\Purch::APPROVE_STATUS_APPROVED,
                                ],
                                [
                                    'attribute' => 'recall_reason',
                                    'label' => 'เหตุผลการขอ Recall',
                                    'format' => 'ntext',
                                    'visible' => $model->is_recall == 1 || !empty($model->recall_reason),
                                ],
                                [
                                    'attribute' => 'recall_by',
                                    'label' => 'ผู้ขอ Recall',
                                    'value' => function ($model) {
                                        return \backend\models\User::findEmployeeNameByUserId($model->recall_by);
                                    },
                                    'visible' => $model->is_recall == 1 || !empty($model->recall_by),
                                ],
                                [
                                    'attribute' => 'recall_at',
                                    'label' => 'เวลาที่ขอ Recall',
                                    'format' => ['datetime', 'php:m/d/Y H:i'],
                                    'visible' => $model->is_recall == 1 || !empty($model->recall_at),
                                ],
                            ],
                        ]) ?>
                    </div>
                </div>
            </div>
            <div class="col-md-6">
                <div class="card">
                    <div class="card-header">
                        <h5 class="card-title mb-0">ข้อมูลจำนวนเงิน</h5>
                    </div>
                    <div class="card-body">
                        <?= DetailView::widget([
                            'model' => $model,
                            'attributes' => [
                                [
                                    'attribute' => 'currency_id',
                                    'label' => 'สกุลเงิน',
                                    'value' => function ($data) {
                                        $currency = \backend\models\Currency::findCode($data->currency_id);
                                        return $currency ? $currency : 'THB';
                                    }
                                ],
                                [
                                    'attribute' => 'exchange_rate',
                                    'label' => 'อัตราแลกเปลี่ยน',
                                    'value' => function ($data) {
                                        $rate = \backend\models\StockSum::getEffectiveExchangeRate($data->currency_id, $data->exchange_rate, $data->currency_rate);
                                        return number_format($rate, 4);
                                    }
                                ],
                                [
                                    'attribute' => 'total_amount',
                                    'label' => 'ยอดรวม',
                                    'value' => function ($data) {
                                        return number_format($data->total_amount, 2);
                                    }
                                ],
                                [
                                    'attribute' => 'discount_per',
                                    'value' => function ($model) {
                                        return $model->discount_per . '%';
                                    }
                                ],
                                [
                                    'attribute' => 'discount_amount',
                                    'label' => 'ส่วนลด (จำนวนเงิน)',
                                    'value' => function ($model) {
                                        return number_format($model->discount_amount, 2);
                                    }
                                ],
                                [
                                    'attribute' => 'vat_amount',
                                    'label' => 'VAT (จำนวนเงิน)',
                                    'value' => function ($model) {
                                        return number_format($model->vat_amount, 2);
                                    }
                                ],
                                [
                                    'attribute' => 'whd_tax_amount',
                                    'value' => function ($model) {
                                        return number_format($model->whd_tax_amount, 2);
                                    }
                                ],
                                [
                                    'attribute' => 'net_amount',
                                    'label' => 'ยอดรวมทั้งสิ้น',
                                    'value' => function ($data) {
                                        return number_format($data->net_amount, 2);
                                    }
                                ],
                                [
                                    'label' => 'ยอดรวมทั้งสิ้น (THB)',
                                    'value' => function ($data) {
                                        $rate = \backend\models\StockSum::getEffectiveExchangeRate($data->currency_id, $data->exchange_rate, $data->currency_rate);
                                        return number_format($data->net_amount * $rate, 2);
                                    }
                                ],
                                [
                                    'attribute' => 'total_text',
                                    'label' => 'ยอดรวมตัวอักษร',
                                ],
                            ],
                        ]) ?>
                    </div>
                </div>
            </div>
        </div>

        <div class="card mt-4">
            <div class="card-header">
                <h5 class="card-title mb-0">รายการสินค้า</h5>
            </div>
            <div class="card-body">
                <?php
                $purchLineDataProvider = new ActiveDataProvider([
                    'query' => $model->getPurchLines(),
                    'pagination' => false,
                ]);
                $poCurrencyCode = \backend\models\StockSum::getCurrencyCode($model->currency_id);
                $poExchangeRate = \backend\models\StockSum::getEffectiveExchangeRate($model->currency_id, $model->exchange_rate, $model->currency_rate);
                ?>

                <?= GridView::widget([
                    'dataProvider' => $purchLineDataProvider,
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
                            'label' => 'รหัสสินค้า',
                            'headerOptions' => ['style' => 'width: 120px;'],
                            'contentOptions' => ['style' => 'text-align: left;'],
                            'value' => function ($data) {
                                return $data->getProductCode();
                            },
                        ],
                        [
                            'attribute' => 'product_name',
                            'label' => 'ชื่อสินค้า',
                            'headerOptions' => ['style' => 'width: 250px;'],
                            'contentOptions' => ['style' => 'text-align: left;'],
                            'value' => function ($data) {
                                //  return \backend\models\Product::findName($data->product_id);
                                return $data->product_name;
                            },
                        ],
                        'product_description',
                        [
                            'attribute' => 'doc_ref_no',
                            'label' => 'อ้างอิง',
                            'headerOptions' => ['style' => 'width: 100px;'],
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
                            'format' => ['decimal', 2],
                        ],
                        [
                            'attribute' => 'unit_id',
                            'value' => function ($model) {
                                return \backend\models\Unit::findName($model->unit_id);
                            }
                        ],
                        [
                            'attribute' => 'line_total',
                            'label' => $poCurrencyCode !== 'THB' ? ('ราคารวม (' . $poCurrencyCode . ')') : 'ราคารวม',
                            'headerOptions' => ['style' => 'width: 120px; text-align: right;'],
                            'contentOptions' => ['style' => 'text-align: right;'],
                            'format' => ['decimal', 2],
                            'pageSummary' => true,
                            'pageSummaryFunc' => GridView::F_SUM,
                            'pageSummaryOptions' => ['style' => 'text-align: right;'],
                        ],
                        [
                            'label' => 'รวมยอดเงิน (บาท)',
                            'headerOptions' => ['style' => 'width: 140px; text-align: right;'],
                            'contentOptions' => ['style' => 'text-align: right; font-weight: bold; color: #0d6efd;'],
                            'format' => ['decimal', 2],
                            'value' => function ($data) use ($poExchangeRate) {
                                $lineTotal = ($data->line_total !== null && (float)$data->line_total > 0)
                                    ? (float)$data->line_total
                                    : ((float)$data->qty * (float)$data->line_price);
                                return $lineTotal * $poExchangeRate;
                            },
                            'pageSummary' => true,
                            'pageSummaryFunc' => GridView::F_SUM,
                            'pageSummaryOptions' => ['style' => 'text-align: right; font-weight: bold; color: #0d6efd;'],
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

        <?php
        // ดึง Payment Vouchers ที่เกี่ยวข้อง
        $pvRefs = \backend\models\PaymentVoucherRef::find()
            ->where(['ref_type' => \backend\models\PaymentVoucherRef::REF_TYPE_PO, 'ref_id' => $model->id])
            ->all();

        if (!empty($pvRefs)):
        ?>
        <div class="card mt-4">
            <div class="card-header bg-success text-white">
                <h5 class="card-title mb-0"><i class="fas fa-money-check-alt"></i> Payment Vouchers ที่เกี่ยวข้อง</h5>
            </div>
            <div class="card-body">
                <table class="table table-bordered table-hover">
                    <thead class="table-light">
                        <tr>
                            <th style="width: 5%; text-align: center;">#</th>
                            <th style="width: 20%;">PV No.</th>
                            <th style="width: 15%;">วันที่</th>
                            <th style="width: 20%; text-align: right;">จำนวนเงิน</th>
                            <th style="width: 20%;">ผู้รับเงิน</th>
                            <th style="width: 20%; text-align: center;">การดำเนินการ</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php 
                        $totalPaid = 0;
                        foreach ($pvRefs as $i => $ref): 
                            $totalPaid += $ref->amount;
                        ?>
                            <tr>
                                <td style="text-align: center;"><?= $i + 1 ?></td>
                                <td>
                                    <?= Html::a($ref->paymentVoucher->voucher_no, ['/paymentvoucher/view', 'id' => $ref->payment_voucher_id], [
                                        'class' => 'text-primary fw-bold',
                                        'target' => '_blank'
                                    ]) ?>
                                </td>
                                <td><?= Yii::$app->formatter->asDate($ref->paymentVoucher->trans_date, 'php:d/m/Y') ?></td>
                                <td style="text-align: right;"><?= Yii::$app->formatter->asCurrency($ref->amount, 'THB') ?></td>
                                <td><?= Html::encode($ref->paymentVoucher->recipient_name) ?></td>
                                <td style="text-align: center;">
                                    <?= Html::a('<i class="fas fa-eye"></i> ดูรายละเอียด', ['/paymentvoucher/view', 'id' => $ref->payment_voucher_id], [
                                        'class' => 'btn btn-sm btn-info',
                                        'target' => '_blank'
                                    ]) ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                    <tfoot class="table-light">
                        <tr>
                            <th colspan="3" style="text-align: right;">รวมจำนวนเงินที่จ่ายแล้ว:</th>
                            <th style="text-align: right;"><?= Yii::$app->formatter->asCurrency($totalPaid, 'THB') ?></th>
                            <th colspan="2"></th>
                        </tr>
                        <tr>
                            <th colspan="3" style="text-align: right;">ยอดคงเหลือ:</th>
                            <th style="text-align: right;" class="<?= ($model->net_amount - $totalPaid) > 0 ? 'text-danger' : 'text-success' ?>">
                                <?= Yii::$app->formatter->asCurrency($model->net_amount - $totalPaid, 'THB') ?>
                            </th>
                            <th colspan="2"></th>
                        </tr>
                    </tfoot>
                </table>
            </div>
        </div>
        <?php endif; ?>

    </div>
    <br/>

    <div class="row">
        <div class="col-lg-6">
            <div class="d-flex justify-content-between align-items-center mb-2">
                <h4 class="mb-0">เอกสารแนบ</h4>
                <button type="button" class="btn btn-sm btn-primary" data-toggle="modal" data-target="#upload-doc-modal" data-bs-toggle="modal" data-bs-target="#upload-doc-modal">
                    <i class="fas fa-paperclip"></i> แนบไฟล์เพิ่มเติม
                </button>
            </div>
            <table class="table table-bordered table-striped" style="width: 100%">
                <thead>
                <tr>
                    <th style="width: 5%;text-align: center">#</th>
                    <th style="width: 45%;text-align: center">ชื่อไฟล์</th>
                    <th style="width: 25%;text-align: center">ประเภท</th>
                    <th style="width: 15%;text-align: center">ดูเอกสาร</th>
                    <th style="width: 10%;text-align: center">ลบ</th>
                </tr>
                </thead>
                <tbody>
                <?php if ($model_doc != null): ?>

                    <?php foreach ($model_doc as $key => $value): ?>
                        <tr>
                            <td style="width: 10px;text-align: center"><?= $key + 1 ?></td>
                            <td><?= $value->doc_name ?></td>
                            <td><?= \backend\helpers\PurchDocType::getTypeById($value->doc_type_id) ?></td>
                            <td style="text-align: center">
                                <a href="<?= Yii::$app->request->baseUrl . '/uploads/purch_doc/' . $value->doc_name ?>"
                                   target="_blank" class="btn btn-outline-info btn-sm">
                                    <i class="fas fa-search"></i> ดู
                                </a>
                            </td>
                            <td style="text-align: center">
                                <button type="button" class="btn btn-outline-danger btn-sm" data-value="<?= $model->id ?>"
                                     data-var="<?= trim($value->doc_name) ?>"
                                     onclick="delete_doc_view($(this))">
                                    <i class="fas fa-trash"></i>
                                </button>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="5" class="text-center text-muted">ไม่มีเอกสารแนบ</td>
                    </tr>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
        <div class="col-lg-6">
            <div class="label mb-2">
                <h4 class="mb-0">เอกสารแนบใบรับสินค้า</h4>
            </div>
            <table class="table table-bordered table-striped" style="width: 100%">
                <thead>
                <tr>
                    <th style="width: 5%;text-align: center">#</th>
                    <th style="width: 50%;text-align: center">ชื่อไฟล์</th>
                    <th style="width: 20%;text-align: center">ดูเอกสาร</th>
                    <th style="width: 5%;text-align: center">-</th>
                </tr>
                </thead>
                <tbody>
                <?php $model_rec_doc = findDoc($model->id); ?>
                <?php if ($model_rec_doc != null): ?>

                    <?php for ($i = 0; $i <= count($model_rec_doc) - 1; $i++): ?>
                        <tr>
                            <td style="width: 10px;text-align: center"><?= $i + 1 ?></td>
                            <td><?= $model_rec_doc[$i] ?></td>
                            <td style="text-align: center">
                                <a href="<?= Yii::$app->request->baseUrl . '/uploads/purch_receive_doc/' . $model_rec_doc[$i] ?>"
                                   target="_blank" class="btn btn-outline-info btn-sm">
                                    <i class="fas fa-search"></i> ดูเอกสาร
                                </a>
                            </td>
                            <td style="text-align: center">
                                <!--                                <div class="btn btn-danger" data-var="-->
                                <?php //= trim($value->doc_name) ?><!--" onclick="delete_doc($(this))">ลบ</div>-->
                            </td>
                        </tr>
                    <?php endfor; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="4" class="text-center text-muted">ไม่มีเอกสารแนบใบรับสินค้า</td>
                    </tr>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
    <br/>

    <?php
    $preAdvanceRefs = \backend\models\PreAdvanceRef::find()
        ->where(['ref_type' => \backend\models\PreAdvanceRef::REF_TYPE_PO, 'ref_id' => $model->id])
        ->all();
    ?>
    <div class="pre-advance-history-section mb-4">
        <h3 class="mb-3">
            <i class="fas fa-file-invoice-dollar text-primary"></i> ข้อมูล Pre-Advance / Pay Advance ที่นำไปใช้งาน
        </h3>
        <?php if (empty($preAdvanceRefs)): ?>
            <div class="alert alert-info">
                <i class="fas fa-info-circle me-2"></i> ยังไม่มีการนำใบสั่งซื้อนี้ไปทำ Pre-Advance / Pay Advance
            </div>
        <?php else: ?>
            <div class="table-responsive">
                <table class="table table-bordered table-hover">
                    <thead class="thead-light">
                    <tr>
                        <th style="width: 5%;" class="text-center">#</th>
                        <th style="width: 20%;">เลขที่ Pre-Advance</th>
                        <th style="width: 15%;">วันที่</th>
                        <th style="width: 20%;">ผู้รับเงิน</th>
                        <th style="width: 15%;" class="text-right">จำนวนเงิน</th>
                        <th style="width: 25%;" class="text-center">เอกสารแนบจาก Pre-Advance</th>
                    </tr>
                    </thead>
                    <tbody>
                    <?php foreach ($preAdvanceRefs as $index => $paRef): 
                        $pa = $paRef->preAdvance;
                        if (!$pa) continue;
                    ?>
                        <tr>
                            <td class="text-center"><?= $index + 1 ?></td>
                            <td>
                                <?= Html::a('<i class="fas fa-external-link-alt"></i> ' . Html::encode($pa->pre_advance_no), ['/pre-advance/view', 'id' => $pa->id], ['target' => '_blank', 'class' => 'fw-bold text-primary']) ?>
                            </td>
                            <td><?= $pa->trans_date ? date('d/m/Y', strtotime($pa->trans_date)) : '-' ?></td>
                            <td><?= Html::encode($pa->recipient_name) ?></td>
                            <td class="text-right"><?= number_format($pa->amount, 2) ?> บาท</td>
                            <td>
                                <?php if (!empty($pa->preAdvanceDocs)): ?>
                                    <div class="d-flex flex-column gap-1">
                                        <?php foreach ($pa->preAdvanceDocs as $doc): ?>
                                            <div>
                                                <a href="<?= Yii::getAlias('@web/uploads/pre_advance/') . $doc->file_path ?>" target="_blank" class="btn btn-outline-info btn-xs btn-sm me-1 mb-1">
                                                    <i class="fas fa-paperclip"></i> <?= Html::encode($doc->file_name) ?>
                                                </a>
                                            </div>
                                        <?php endforeach; ?>
                                    </div>
                                <?php else: ?>
                                    <span class="text-muted">ไม่มีเอกสารแนบ</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
    <br/>

    <div class="payment-history-section">
        <h3 class="mb-3">
            <i class="fas fa-history"></i> ประวัติการโอนเงิน
        </h3>

        <?php if (empty($paymentLines)): ?>
            <div class="alert alert-info">
                <i class="fas fa-info-circle"></i> ยังไม่มีประวัติการโอนเงินสำหรับคำสั่งซื้อนี้
            </div>
        <?php else: ?>
            <div class="table-responsive">
                <table class="table table-bordered table-hover">
                    <thead class="thead-light">
                    <tr>
                        <th style="width: 5%;">#</th>
                        <th style="width: 15%;">วันที่โอน</th>
                        <th style="width: 15%;">ธนาคาร</th>
                        <th style="width: 20%;">ชื่อบัญชี</th>
                        <th style="width: 15%;">วิธีการชำระ</th>
                        <th style="width: 15%;" class="text-right">จำนวนเงิน</th>
                        <th style="width: 10%;" class="text-center">Slip</th>
                        <th style="width: 5%;" class="text-center">หมายเหตุ</th>
                    </tr>
                    </thead>
                    <tbody>
                    <?php $totalAmount = 0; ?>
                    <?php foreach ($paymentLines as $index => $line): ?>
                        <?php $totalAmount += $line->pay_amount; ?>
                        <tr>
                            <td><?= $index + 1 ?></td>
                            <td>
                                <?php
                                $showDate = $payment_date;
                                if(!empty($line->trans_date)){
                                    $showDate = $line->trans_date;
                                }
                                echo date('d-m-Y',strtotime($showDate));
                                ?>
                            </td>
                            <td>
                                <strong><?= Html::encode($line->bank_id) ?></strong>
                            </td>
                            <td><?= Html::encode($line->bank_name) ?></td>
                            <td>
                                    <span class="badge badge-primary">
                                        <?= Html::encode($line->payment_method_id) ?>
                                    </span>
                            </td>
                            <td class="text-right">
                                <strong class="text-success">
                                    <?= Yii::$app->formatter->asDecimal($line->pay_amount, 2) ?>
                                </strong> บาท
                            </td>
                            <td class="text-center">
                                <?php if (!empty($line->doc)): ?>
                                    <button type="button"
                                            class="btn btn-sm btn-info btn-view-slip"
                                            data-id="<?= $line->id ?>"
                                            data-toggle="tooltip"
                                            title="คลิกเพื่อดู Slip">
                                        <i class="fas fa-receipt"></i> ดู Slip
                                    </button>
                                <?php else: ?>
                                    <span class="text-muted">-</span>
                                <?php endif; ?>
                            </td>
                            <td class="text-center">
                                <?php if (!empty($line->note)): ?>
                                    <button type="button"
                                            class="btn btn-sm btn-outline-secondary"
                                            data-toggle="popover"
                                            data-trigger="focus"
                                            data-content="<?= Html::encode($line->note) ?>"
                                            title="หมายเหตุ">
                                        <i class="fas fa-sticky-note"></i>
                                    </button>
                                <?php else: ?>
                                    <span class="text-muted">-</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                    <tfoot class="thead-light">
                    <tr>
                        <th colspan="5" class="text-right">รวมยอดโอนทั้งหมด:</th>
                        <th class="text-right">
                            <strong class="text-success" style="font-size: 1.1em;">
                                <?= Yii::$app->formatter->asDecimal($totalAmount, 2) ?>
                            </strong> บาท
                        </th>
                        <th colspan="2"></th>
                    </tr>
                    </tfoot>
                </table>
            </div>
        <?php endif; ?>
    </div>
    <br/>
    <div class="row">
        <?php if ($model->approve_status == 1): ?>
            <div class="col-lg-3">
                <form action="<?= \yii\helpers\Url::to(['purch/print-tags'], true) ?>" method="post" target="_blank">
                    <input type="hidden" name="purch_id" value="<?= $model->id ?>">
                    <button type="submit" class="btn btn-primary" style="width: 100%">
                        <i class="fa fa-print"></i> พิมพ์บาร์โค้ด
                    </button>
                </form>
            </div>
        <?php endif; ?>
    </div>
    
    <!-- Action Log History Section -->
    <?php 
    $userId = \Yii::$app->user->id;
    $isAdmin = \backend\models\User::isUserAdmin();
    $isMcoAdmin = \backend\models\User::checkhasrole($userId, 'mcoadmin');
    $isExactAdmin = \backend\models\User::checkhasrole($userId, 'admin');
    if ($isAdmin || $isMcoAdmin || $isExactAdmin): 
    ?>
    <div class="card mt-4">
        <div class="card-header bg-secondary text-white d-flex justify-content-between align-items-center flex-wrap">
            <h5 class="card-title mb-0"><i class="fas fa-history"></i> ประวัติการทำรายการใบสั่งซื้อ</h5>
            <div class="card-tools d-flex align-items-center gap-2">
                <a href="<?= \yii\helpers\Url::to(['action-log/index', 'ActionLogSearchModel[model_class]' => get_class($model), 'ActionLogSearchModel[model_id]' => $model->id]) ?>" class="btn btn-xs btn-outline-light btn-sm text-white" target="_blank" title="ดูบันทึกเหตุการณ์ทั้งหมดของระบบ">
                    <i class="fas fa-external-link-alt"></i> เปิดหน้า Action Log กลาง
                </a>
            </div>
        </div>
        <div class="card-body">
            <?php
            $rawLogs = \backend\models\ActionLogModel::find()
                ->where(['model_class' => get_class($model), 'model_id' => $model->id])
                ->orderBy(['created_at' => SORT_DESC])
                ->all();

            // รายการที่มีการเปลี่ยนแปลงข้อมูลเนื้อหาจริงๆ
            $filteredLogs = array_filter($rawLogs, function($log) {
                if ($log->action === 'CONTROLLER_ACTION') {
                    $actionId = $log->action_method ?? '';
                    if (empty($actionId) && !empty($log->data)) {
                        $data = $log->getFormattedData();
                        $actionId = $data['action_id'] ?? '';
                    }
                    if (in_array($actionId, ['view', 'print', 'showdoc', 'update'])) {
                        return false;
                    }
                }

                if ($log->action === 'MODEL_UPDATE') {
                    $data = $log->getFormattedData();
                    $changes = $data['changed_attributes'] ?? [];
                    $meaningfulChanges = array_filter($changes, function($val, $key) {
                        return !in_array($key, ['updated_at', 'updated_by']);
                    }, ARRAY_FILTER_USE_BOTH);

                    if (empty($meaningfulChanges)) {
                        return false;
                    }
                }

                return true;
            });
            ?>

            <!-- แท็บสลับการดู: เฉพาะที่มีการเปลี่ยนค่า (Default) vs ดูประวัติทั้งหมดอย่างละเอียด -->
            <ul class="nav nav-pills mb-3" id="logTab" role="tablist">
                <li class="nav-item">
                    <button class="nav-link active btn-sm" id="filtered-tab" data-bs-toggle="pill" data-bs-target="#filtered-log-pane" data-toggle="pill" href="#filtered-log-pane" role="tab" type="button">
                        <i class="fas fa-edit"></i> รายการที่มีการเปลี่ยนแปลงค่า (<?= count($filteredLogs) ?>)
                    </button>
                </li>
                <li class="nav-item ms-1">
                    <button class="nav-link btn-sm" id="all-tab" data-bs-toggle="pill" data-bs-target="#all-log-pane" data-toggle="pill" href="#all-log-pane" role="tab" type="button">
                        <i class="fas fa-list-ul"></i> ประวัติทั้งหมดอย่างละเอียดสำหรับ Admin (<?= count($rawLogs) ?>)
                    </button>
                </li>
            </ul>

            <div class="tab-content" id="logTabContent">
                <!-- Tab 1: รายการที่มีการเปลี่ยนค่าจริงๆ -->
                <div class="tab-pane fade show active" id="filtered-log-pane" role="tabpanel">
                    <?php if (!empty($filteredLogs)): ?>
                        <div class="table-responsive">
                            <table class="table table-bordered table-striped table-sm" style="font-size: 13px; white-space: nowrap;">
                                <thead>
                                    <tr>
                                        <th>เวลา</th>
                                        <th>ผู้ดำเนินการ</th>
                                        <th>การกระทำ</th>
                                        <th>รายละเอียดเพิ่มเติม</th>
                                        <th>Diff (เปรียบเทียบ)</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($filteredLogs as $log): ?>
                                        <tr>
                                            <td><?= date('d/m/Y H:i:s', strtotime($log->created_at)) ?></td>
                                            <td>
                                                <?php 
                                                $emp = $log->getEmployeeName();
                                                if ($emp): ?>
                                                    <strong><?= Html::encode($emp) ?></strong><br>
                                                    <small class="text-muted"><?= Html::encode($log->username) ?></small>
                                                <?php else: ?>
                                                    <?= Html::encode($log->username ?: 'Guest') ?>
                                                <?php endif; ?>
                                            </td>
                                            <td>
                                                <?php
                                                    if ($log->action == 'MODEL_CREATE') echo '<span class="badge bg-success">สร้าง</span>';
                                                    elseif ($log->action == 'MODEL_UPDATE') echo '<span class="badge bg-warning">แก้ไข</span>';
                                                    elseif ($log->action == 'MODEL_DELETE') echo '<span class="badge bg-danger">ลบ</span>';
                                                    elseif ($log->action == 'REQUEST_RECALL') echo '<span class="badge bg-warning text-dark"><i class="fas fa-undo-alt"></i> ร้องขอ Recall</span>';
                                                    elseif ($log->action == 'APPROVE_RECALL') echo '<span class="badge bg-success"><i class="fas fa-check"></i> อนุมัติ Recall</span>';
                                                    elseif ($log->action == 'REJECT_RECALL') echo '<span class="badge bg-danger"><i class="fas fa-times"></i> ปฏิเสธ Recall</span>';
                                                    elseif ($log->action == 'REJECT') echo '<span class="badge bg-danger"><i class="fas fa-times-circle"></i> ไม่อนุมัติ</span>';
                                                    elseif ($log->action == 'RETURN_FOR_EDIT') echo '<span class="badge bg-warning text-dark"><i class="fas fa-undo-alt"></i> ส่งกลับแก้ไข</span>';
                                                    elseif ($log->action == 'APPROVE') echo '<span class="badge bg-success"><i class="fas fa-check"></i> อนุมัติ</span>';
                                                    else echo '<span class="badge bg-info">'.Html::encode($log->action).'</span>';
                                                ?>
                                            </td>
                                            <td><?= Html::encode($log->message) ?></td>
                                            <td>
                                                <?php if ($log->action == 'MODEL_UPDATE'): ?>
                                                    <button type="button" class="btn btn-sm btn-info btn-view-diff" data-id="<?= $log->id ?>">
                                                        <i class="fas fa-exchange-alt"></i> ดูส่วนที่ถูกแก้
                                                    </button>
                                                <?php endif; ?>
                                                <a href="<?= \yii\helpers\Url::to(['action-log/view', 'id' => $log->id]) ?>" class="btn btn-sm btn-secondary" target="_blank">
                                                    <i class="fas fa-eye"></i> รายละเอียดแบบเต็ม
                                                </a>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php else: ?>
                        <div class="alert alert-info mb-0">ยังไม่มีประวัติการแก้ไขเนื้อหา</div>
                    <?php endif; ?>
                </div>

                <!-- Tab 2: ประวัติทั้งหมดอย่างละเอียด (รวมเข้าดู, กดพิมพ์, controller action) -->
                <div class="tab-pane fade" id="all-log-pane" role="tabpanel">
                    <?php if (!empty($rawLogs)): ?>
                        <div class="table-responsive">
                            <table class="table table-bordered table-striped table-sm" style="font-size: 13px; white-space: nowrap;">
                                <thead>
                                    <tr>
                                        <th>เวลา</th>
                                        <th>ผู้ดำเนินการ</th>
                                        <th>Action Type</th>
                                        <th>รายละเอียด / ข้อความ</th>
                                        <th>IP Address</th>
                                        <th>Diff / รายละเอียด</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($rawLogs as $log): ?>
                                        <tr>
                                            <td><?= date('d/m/Y H:i:s', strtotime($log->created_at)) ?></td>
                                            <td>
                                                <?php 
                                                $emp = $log->getEmployeeName();
                                                if ($emp): ?>
                                                    <strong><?= Html::encode($emp) ?></strong><br>
                                                    <small class="text-muted"><?= Html::encode($log->username) ?></small>
                                                <?php else: ?>
                                                    <?= Html::encode($log->username ?: 'Guest') ?>
                                                <?php endif; ?>
                                            </td>
                                            <td>
                                                <?php
                                                    if ($log->action == 'MODEL_CREATE') echo '<span class="badge bg-success">สร้าง (Model)</span>';
                                                    elseif ($log->action == 'MODEL_UPDATE') echo '<span class="badge bg-warning">แก้ไข (Model)</span>';
                                                    elseif ($log->action == 'MODEL_DELETE') echo '<span class="badge bg-danger">ลบ (Model)</span>';
                                                    elseif ($log->action == 'REQUEST_RECALL') echo '<span class="badge bg-warning text-dark"><i class="fas fa-undo-alt"></i> ร้องขอ Recall</span>';
                                                    elseif ($log->action == 'APPROVE_RECALL') echo '<span class="badge bg-success"><i class="fas fa-check"></i> อนุมัติ Recall</span>';
                                                    elseif ($log->action == 'REJECT_RECALL') echo '<span class="badge bg-danger"><i class="fas fa-times"></i> ปฏิเสธ Recall</span>';
                                                    elseif ($log->action == 'REJECT') echo '<span class="badge bg-danger"><i class="fas fa-times-circle"></i> ไม่อนุมัติ</span>';
                                                    elseif ($log->action == 'RETURN_FOR_EDIT') echo '<span class="badge bg-warning text-dark"><i class="fas fa-undo-alt"></i> ส่งกลับแก้ไข</span>';
                                                    elseif ($log->action == 'APPROVE') echo '<span class="badge bg-success"><i class="fas fa-check"></i> อนุมัติ</span>';
                                                    elseif ($log->action == 'CONTROLLER_ACTION') echo '<span class="badge bg-primary">เข้าใช้งาน (' . Html::encode($log->action_method) . ')</span>';
                                                    else echo '<span class="badge bg-secondary">'.Html::encode($log->action).'</span>';
                                                ?>
                                            </td>
                                            <td><?= Html::encode($log->message) ?></td>
                                            <td><code><?= Html::encode($log->ip_address) ?></code></td>
                                            <td>
                                                <?php if ($log->action == 'MODEL_UPDATE'): ?>
                                                    <button type="button" class="btn btn-sm btn-info btn-view-diff" data-id="<?= $log->id ?>">
                                                        <i class="fas fa-exchange-alt"></i> ดูส่วนที่ถูกแก้
                                                    </button>
                                                <?php endif; ?>
                                                <a href="<?= \yii\helpers\Url::to(['action-log/view', 'id' => $log->id]) ?>" class="btn btn-sm btn-secondary" target="_blank">
                                                    <i class="fas fa-eye"></i> รายละเอียดแบบเต็ม
                                                </a>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php else: ?>
                        <div class="alert alert-info mb-0">ไม่มีประวัติในระบบ</div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
    <?php endif; ?>

    <!-- Modal สำหรับแสดง Slip -->
<?php
    Modal::begin([
        'id' => 'slip-modal',
        'title' => '<h4><i class="fas fa-receipt"></i> รายละเอียด Slip การโอนเงิน</h4>',
        'size' => Modal::SIZE_LARGE,
        'options' => ['tabindex' => false],
        'closeButton' => [
            'class' => 'btn-close',
            'data-bs-dismiss' => 'modal',
            'aria-label' => 'Close',
        ],
    ]);

    echo '<div id="slip-modal-content"></div>';

    Modal::end();
?>
    <!-- Modal สำหรับแสดง Diff -->
<?php
    Modal::begin([
        'id' => 'diff-modal',
        'title' => '<h4><i class="fas fa-exchange-alt"></i> รายละเอียดการเปลี่ยนแปลง</h4>',
        'size' => Modal::SIZE_LARGE,
        'options' => ['tabindex' => false],
        'closeButton' => [
            'class' => 'btn-close',
            'data-bs-dismiss' => 'modal',
            'aria-label' => 'Close',
        ],
    ]);

    echo '<div id="diff-modal-content"></div>';

    Modal::end();
?>

    <!-- Modal สำหรับ ร้องขอ Recall -->
<?php
    Modal::begin([
        'id' => 'recall-modal',
        'title' => '<h4><i class="fas fa-undo-alt text-warning"></i> ร้องขอแก้ไขเอกสารใบสั่งซื้อ (Recall)</h4>',
        'size' => Modal::SIZE_DEFAULT,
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
            <label for="purch-recall-reason" class="form-label fw-bold">ระบุเหตุผลที่ต้องการดึงเอกสารกลับมาแก้ไข <span class="text-danger">*</span></label>
            <textarea name="recall_reason" id="purch-recall-reason" class="form-control" rows="4" required placeholder="ตัวอย่าง: แก้ไขจำนวนสินค้า, เปลี่ยนแปลงราคา, แก้ไขเงื่อนไขการส่งมอบ"></textarea>
        </div>
    </div>
    <div class="modal-footer">
        <button type="button" class="btn btn-secondary" data-dismiss="modal" data-bs-dismiss="modal">ยกเลิก</button>
        <button type="submit" class="btn btn-warning"><i class="fas fa-paper-plane"></i> ยืนยันส่งคำร้องขอ Recall</button>
    </div>
    <?php \yii\widgets\ActiveForm::end(); ?>
<?php
    Modal::end();
?>

    <!-- Modal สำหรับ ส่งกลับแก้ไข -->
<?php
    Modal::begin([
        'id' => 'return-modal',
        'title' => '<h4><i class="fas fa-undo-alt text-warning"></i> ส่งกลับแก้ไข ใบสั่งซื้อ</h4>',
        'size' => Modal::SIZE_DEFAULT,
        'options' => ['tabindex' => false],
        'closeButton' => [
            'class' => 'btn-close',
            'data-bs-dismiss' => 'modal',
            'aria-label' => 'Close',
        ],
    ]);
?>
    <?php $form = \yii\widgets\ActiveForm::begin([
        'action' => ['return', 'id' => $model->id],
        'method' => 'post',
    ]); ?>
    <div class="modal-body">
        <div class="form-group mb-3">
            <label for="purch-return-reason" class="form-label fw-bold">ระบุรายละเอียดที่ต้องการให้ปรับหรือแก้ไข <span class="text-danger">*</span></label>
            <textarea name="reject_reason" id="purch-return-reason" class="form-control" rows="4" required placeholder="ระบุสิ่งที่ต้องการให้ปรับปรุงหรือแก้ไข เพื่อแจ้งให้ผู้จัดทำทราบ"></textarea>
        </div>
    </div>
    <div class="modal-footer">
        <button type="button" class="btn btn-secondary" data-dismiss="modal" data-bs-dismiss="modal">ยกเลิก</button>
        <button type="submit" class="btn btn-warning"><i class="fas fa-paper-plane"></i> ยืนยันส่งกลับแก้ไข</button>
    </div>
    <?php \yii\widgets\ActiveForm::end(); ?>
<?php
    Modal::end();
?>

    <!-- Modal สำหรับ ไม่อนุมัติ -->
<?php
    Modal::begin([
        'id' => 'reject-modal',
        'title' => '<h4><i class="fas fa-times-circle text-danger"></i> ไม่อนุมัติ ใบสั่งซื้อ</h4>',
        'size' => Modal::SIZE_DEFAULT,
        'options' => ['tabindex' => false],
        'closeButton' => [
            'class' => 'btn-close',
            'data-bs-dismiss' => 'modal',
            'aria-label' => 'Close',
        ],
    ]);
?>
    <?php $form = \yii\widgets\ActiveForm::begin([
        'action' => ['reject', 'id' => $model->id],
        'method' => 'post',
    ]); ?>
    <div class="modal-body">
        <div class="form-group mb-3">
            <label for="purch-reject-reason" class="form-label fw-bold">ระบุเหตุผลที่ไม่อนุมัติ <span class="text-danger">*</span></label>
            <textarea name="reject_reason" id="purch-reject-reason" class="form-control" rows="4" required placeholder="ระบุเหตุผลที่ไม่อนุมัติใบสั่งซื้อนี้ (รายการจะถูกยกเลิก/ปิดจบ)"></textarea>
        </div>
    </div>
    <div class="modal-footer">
        <button type="button" class="btn btn-secondary" data-dismiss="modal" data-bs-dismiss="modal">ยกเลิก</button>
        <button type="submit" class="btn btn-danger"><i class="fas fa-times-circle"></i> ยืนยันไม่อนุมัติ</button>
    </div>
    <?php \yii\widgets\ActiveForm::end(); ?>
<?php
    Modal::end();
?>

    <!-- Modal สำหรับ ปฏิเสธ Recall -->
<?php
    Modal::begin([
        'id' => 'reject-recall-modal',
        'title' => '<h4><i class="fas fa-times text-danger"></i> ปฏิเสธคำร้องขอ Recall</h4>',
        'size' => Modal::SIZE_DEFAULT,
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
            <label for="purch-reject-recall-reason" class="form-label fw-bold">ระบุเหตุผลที่ไม่อนุมัติคำร้องขอ Recall</label>
            <textarea name="reject_reason" id="purch-reject-recall-reason" class="form-control" rows="3" placeholder="ระบุเหตุผลที่ไม่อนุมัติ"></textarea>
        </div>
    </div>
    <div class="modal-footer">
        <button type="button" class="btn btn-secondary" data-dismiss="modal" data-bs-dismiss="modal">ยกเลิก</button>
        <button type="submit" class="btn btn-danger"><i class="fas fa-times"></i> ยืนยันปฏิเสธ Recall</button>
    </div>
    <?php \yii\widgets\ActiveForm::end(); ?>
<?php
    Modal::end();
?>

    <!-- Modal สำหรับ แนบไฟล์เพิ่มเติม -->
<?php
    Modal::begin([
        'id' => 'upload-doc-modal',
        'title' => '<h4><i class="fas fa-paperclip text-primary"></i> แนบเอกสารเพิ่มเติม</h4>',
        'size' => Modal::SIZE_DEFAULT,
        'options' => ['tabindex' => false],
        'closeButton' => [
            'class' => 'btn-close',
            'data-bs-dismiss' => 'modal',
            'aria-label' => 'Close',
        ],
    ]);
?>
    <form action="<?= Url::to(['purch/add-doc-file-new'], true) ?>" method="post" enctype="multipart/form-data">
        <input type="hidden" name="<?= Yii::$app->request->csrfParam; ?>" value="<?= Yii::$app->request->csrfToken; ?>" />
        <input type="hidden" name="id" value="<?= $model->id ?>">
        <input type="hidden" name="redirect_to" value="view">
        <div class="modal-body">
            <div class="form-group mb-3">
                <label class="form-label fw-bold">ประเภทเอกสารแนบ <span class="text-danger">*</span></label>
                <select name="doc_type_id" class="form-control" required>
                    <option value="1">Po Acknowledge (ใบตอบรับ)</option>
                    <option value="4">ใบแจ้งหนี้ / ใบวางบิล</option>
                    <option value="2">ใบกำกับภาษี</option>
                    <option value="5">ใบเสร็จรับเงิน</option>
                    <option value="3">เอกสารจ่ายเงิน</option>
                </select>
            </div>
            <div class="form-group mb-3">
                <label class="form-label fw-bold">เลือกไฟล์เอกสาร <span class="text-danger">*</span></label>
                <input type="file" name="file_doc[]" class="form-control" multiple required>
                <small class="text-muted">สามารถเลือกได้หลายไฟล์พร้อมกัน (PDF, รูปภาพ, เอกสารอื่นๆ)</small>
            </div>
        </div>
        <div class="modal-footer">
            <button type="button" class="btn btn-secondary" data-dismiss="modal" data-bs-dismiss="modal">ยกเลิก</button>
            <button type="submit" class="btn btn-primary"><i class="fas fa-upload"></i> อัพโหลดไฟล์</button>
        </div>
    </form>
<?php
    Modal::end();
?>

    <form id="form-delete-doc-view" action="<?= Url::to(['purch/delete-doc-file'], true) ?>" method="post">
        <input type="hidden" name="<?= Yii::$app->request->csrfParam; ?>" value="<?= Yii::$app->request->csrfToken; ?>" />
        <input type="hidden" name="id" value="<?= $model->id ?>">
        <input type="hidden" name="redirect_to" value="view">
        <input type="hidden" class="delete-doc-list" name="doc_delete_list" value="">
    </form>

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
            width: 50%;
        }

        .badge {
            font-size: 12px;
            padding: 0.4em 0.8em;
        }

        .payment-history-section {
            background-color: #f8f9fa;
            padding: 20px;
            border-radius: 8px;
            margin-top: 20px;
        }

        .payment-history-section h3 {
            color: #495057;
            border-bottom: 2px solid #dee2e6;
            padding-bottom: 10px;
        }

        .table thead th {
            vertical-align: middle;
        }

        .btn-view-slip {
            transition: all 0.3s ease;
        }

        .btn-view-slip:hover {
            transform: scale(1.05);
        }
    </style>

<?php
function findDoc($id)
{
    $data = [];
    if ($id) {
        $model = \backend\models\PurchReceiveDoc::find()->where(['purch_id' => $id])->all();
        if ($model) {
            foreach ($model as $value) {
                array_push($data, $value->doc_name);
            }
        }
    }
    return $data;
}

$this->registerJs("
    setTimeout(function() {
        $('.alert').fadeOut('slow');
    }, 5000);
        ");
?>

<?php
// JavaScript สำหรับจัดการ Modal และ Tooltip
$url_to_showslip = \yii\helpers\Url::to(['purch/view-slip'], true);
$url_to_showdiff = \yii\helpers\Url::to(['purch/view-diff'], true);
$this->registerJs(<<<JS
    // เปิด Modal แสดง Slip
    $(document).on('click', '.btn-view-slip', function() {
        var id = $(this).data('id');
        var modal = $('#slip-modal');
        
        modal.find('#slip-modal-content').html('<div class="text-center"><i class="fas fa-spinner fa-spin fa-3x"></i><p class="mt-2">กำลังโหลด...</p></div>');
        modal.modal('show');
        
        $.ajax({
            url: '$url_to_showslip',
            type: 'GET',
            data: {id: id},
            success: function(response) {
                modal.find('#slip-modal-content').html(response);
            },
            error: function() {
                modal.find('#slip-modal-content').html('<div class="alert alert-danger">เกิดข้อผิดพลาดในการโหลดข้อมูล</div>');
            }
        });
    });
    
    // เปิด Modal แสดง Diff
    $(document).on('click', '.btn-view-diff', function() {
        var id = $(this).data('id');
        var modal = $('#diff-modal');
        
        modal.find('#diff-modal-content').html('<div class="text-center"><i class="fas fa-spinner fa-spin fa-3x"></i><p class="mt-2">กำลังโหลด...</p></div>');
        modal.modal('show');
        
        $.ajax({
            url: '$url_to_showdiff',
            type: 'GET',
            data: {id: id},
            success: function(response) {
                modal.find('#diff-modal-content').html(response);
            },
            error: function() {
                modal.find('#diff-modal-content').html('<div class="alert alert-danger">เกิดข้อผิดพลาดในการโหลดข้อมูล</div>');
            }
        });
    });
    
    // เปิดใช้งาน Tooltip
    $('[data-toggle="tooltip"]').tooltip();
    
    // เปิดใช้งาน Popover
    $('[data-toggle="popover"]').popover();
JS
);
?>

<script>
function delete_doc_view(e) {
    var fileName = e.attr('data-var');
    var id = e.attr('data-value');
    if (id > 0 && fileName && confirm('ต้องการลบไฟล์แนบ "' + fileName + '" ใช่หรือไม่?')) {
        var form = $('#form-delete-doc-view');
        form.find('.delete-doc-list').val(fileName);
        form.submit();
    }
}
</script>

