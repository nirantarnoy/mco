<?php

use yii\helpers\Html;

/** @var yii\web\View $this */
/** @var backend\models\Vehicle $model */

$this->title = 'เพิ่มข้อมูลรถยนต์';
$this->params['breadcrumbs'][] = ['label' => 'ข้อมูลรถยนต์', 'url' => ['index']];
$this->params['breadcrumbs'][] = $this->title;
?>
<div class="vehicle-create">
    <?= $this->render('_form', ['model' => $model]) ?>
</div>
