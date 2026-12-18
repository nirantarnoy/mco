<?php

use yii\helpers\Html;
use yii\widgets\ActiveForm;

/* @var $this yii\web\View */
/* @var $model backend\models\InvoiceSearch */
/* @var $form yii\widgets\ActiveForm */
?>

<div class="invoice-search">

    <?php $form = ActiveForm::begin([
        'action' => ['index'],
        'method' => 'get',
        'options' => [
            'data-pjax' => 1
        ],
    ]); ?>

    <?php if (!empty($model->invoice_type)): ?>
        <?= Html::activeHiddenInput($model, 'invoice_type') ?>
    <?php endif; ?>

    <?php
    $exportParams = array_merge(['export-excel'], Yii::$app->request->queryParams);
    unset($exportParams['r'], $exportParams['page'], $exportParams['per-page']);
    $resetUrl = !empty($model->invoice_type)
        ? ['index', 'InvoiceSearch' => ['invoice_type' => $model->invoice_type]]
        : ['index'];
    ?>

    <div class="row">
        <div class="col-md-2 col-sm-6">
            <?= $form->field($model, 'date_from')->input('date', ['class' => 'form-control form-control-sm'])->label('ตั้งแต่วันที่', ['class' => 'small mb-1']) ?>
        </div>
        <div class="col-md-2 col-sm-6">
            <?= $form->field($model, 'date_to')->input('date', ['class' => 'form-control form-control-sm'])->label('ถึงวันที่', ['class' => 'small mb-1']) ?>
        </div>
        <div class="col-md-2 col-sm-6">
            <?= $form->field($model, 'invoice_number')->textInput(['class' => 'form-control form-control-sm', 'placeholder' => 'เลขที่เอกสาร...'])->label('เลขที่เอกสาร', ['class' => 'small mb-1']) ?>
        </div>
        <div class="col-md-2 col-sm-6">
            <?= $form->field($model, 'ref_search')->textInput(['class' => 'form-control form-control-sm', 'placeholder' => 'INV / PO / RY-QT...'])->label('เอกสารอ้างอิง', ['class' => 'small mb-1']) ?>
        </div>
        <div class="col-md-2 col-sm-6">
            <?= $form->field($model, 'customer_name')->textInput(['class' => 'form-control form-control-sm', 'placeholder' => 'ชื่อลูกค้า...'])->label('ชื่อลูกค้า', ['class' => 'small mb-1']) ?>
        </div>
        <div class="col-md-2 col-sm-6">
            <?= $form->field($model, 'payment_status')->dropDownList([
                '' => '-- สถานะรับเงินทั้งหมด --',
                'paid' => 'ชำระครบ',
                'unpaid' => 'ค้างชำระ',
                'cancelled' => 'ยกเลิก',
            ], ['class' => 'form-control form-control-sm'])->label('สถานะการรับเงิน', ['class' => 'small mb-1']) ?>
        </div>
    </div>
    <div class="row">
        <div class="col-12 mb-2">
            <?= Html::submitButton('<i class="fas fa-search"></i> ค้นหา', ['class' => 'btn btn-primary btn-sm']) ?>
            <?= Html::a('ล้าง', $resetUrl, ['class' => 'btn btn-outline-secondary btn-sm ml-1']) ?>
            <?= Html::a('<i class="fas fa-file-excel"></i> Export Excel', $exportParams, [
                'class' => 'btn btn-success btn-sm ml-1',
                'data-pjax' => '0',
                'target' => '_blank',
                'title' => 'ส่งออก Excel ตามเงื่อนไขที่กรอง',
            ]) ?>
        </div>
    </div>

    <?php ActiveForm::end(); ?>

</div>
