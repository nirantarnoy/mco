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

    <div class="row">
        <div class="col-lg-4">
            <?= $form->field($model, 'globalSearch')->textInput(['placeholder' => 'ค้นหาเลขที่เอกสาร, ชื่อลูกค้า, PO, RY-QT...'])->label(false) ?>
        </div>
        <div class="col-lg-2">
            <div class="form-group">
                <?= Html::submitButton('<i class="fas fa-search"></i> ค้นหา', ['class' => 'btn btn-primary']) ?>
                <?php
                $resetUrl = !empty($model->invoice_type)
                    ? ['index', 'InvoiceSearch' => ['invoice_type' => $model->invoice_type]]
                    : ['index'];
                ?>
                <?= Html::a('ล้าง', $resetUrl, ['class' => 'btn btn-outline-secondary']) ?>
            </div>
        </div>
    </div>

    <?php ActiveForm::end(); ?>

</div>
