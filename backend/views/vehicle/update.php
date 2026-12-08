<?php

use yii\helpers\Html;

/** @var yii\web\View $this */
/** @var backend\models\Vehicle $model */

$this->title = 'แก้ไขข้อมูลรถยนต์: ' . $model->license_plate;
$this->params['breadcrumbs'][] = ['label' => 'ข้อมูลรถยนต์', 'url' => ['index']];
$this->params['breadcrumbs'][] = $model->license_plate;
?>
<div class="vehicle-update">
    <?= $this->render('_form', ['model' => $model]) ?>
</div>
