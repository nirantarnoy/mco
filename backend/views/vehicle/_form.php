<?php

use backend\models\Vehicle;
use yii\helpers\Html;
use yii\widgets\ActiveForm;

/** @var yii\web\View $this */
/** @var backend\models\Vehicle $model */
?>
<div class="vehicle-form">
    <div class="card shadow-sm">
        <div class="card-body">
            <?php $form = ActiveForm::begin(); ?>

            <div class="row">
                <div class="col-md-4">
                    <?= $form->field($model, 'license_plate')->textInput(['maxlength' => true, 'placeholder' => 'เช่น กข 1234 ระยอง']) ?>
                </div>
                <div class="col-md-4">
                    <?= $form->field($model, 'brand')->textInput(['maxlength' => true, 'placeholder' => 'เช่น Toyota, Isuzu, Honda']) ?>
                </div>
                <div class="col-md-4">
                    <?= $form->field($model, 'model')->textInput(['maxlength' => true, 'placeholder' => 'เช่น Hilux Revo, D-Max, City']) ?>
                </div>
            </div>

            <div class="row">
                <div class="col-md-4">
                    <?= $form->field($model, 'fuel_rate')->textInput(['type' => 'number', 'step' => '0.01', 'min' => '0', 'placeholder' => 'เช่น 3.50']) ?>
                </div>
                <div class="col-md-4">
                    <?= $form->field($model, 'status')->dropDownList(Vehicle::getStatusList()) ?>
                </div>
            </div>

            <div class="row">
                <div class="col-md-12">
                    <?= $form->field($model, 'note')->textarea(['rows' => 2, 'placeholder' => 'หมายเหตุเพิ่มเติม (ถ้ามี)']) ?>
                </div>
            </div>

            <div class="form-group mt-3">
                <?= Html::submitButton('<i class="fas fa-save"></i> บันทึก', ['class' => 'btn btn-success']) ?>
                <?= Html::a('<i class="fas fa-arrow-left"></i> กลับ', ['index'], ['class' => 'btn btn-secondary']) ?>
            </div>

            <?php ActiveForm::end(); ?>
        </div>
    </div>
</div>
