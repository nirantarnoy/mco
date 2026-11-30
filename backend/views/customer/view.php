<?php

use yii\helpers\Html;
use yii\widgets\DetailView;

/** @var yii\web\View $this */
/** @var backend\models\Customer $model */

$this->title = $model->name;
$this->params['breadcrumbs'][] = ['label' => 'ลูกค้า', 'url' => ['index']];
$this->params['breadcrumbs'][] = $this->title;
\yii\web\YiiAsset::register($this);
?>
<div class="customer-view">

    <p>
        <?= Html::a('Update', ['update', 'id' => $model->id], ['class' => 'btn btn-primary']) ?>
        <?= Html::a('Delete', ['delete', 'id' => $model->id], [
            'class' => 'btn btn-danger',
            'data' => [
                'confirm' => 'Are you sure you want to delete this item?',
                'method' => 'post',
            ],
        ]) ?>
    </p>

    <?= DetailView::widget([
        'model' => $model,
        'attributes' => [
            'id',
            'code',
            'name',
            'description',
            'taxid',
            [
                'label' => 'ที่อยู่',
                'value' => function ($model) {
                    $addr = \backend\helpers\AddressHelper::formatFullAddress([
                        'home_number' => $model->home_number,
                        'street' => $model->street,
                        'aisle' => $model->aisle,
                        'district_name' => $model->district_name,
                        'city_name' => $model->city_name,
                        'province_name' => $model->province_name,
                        'zipcode' => $model->zipcode,
                    ]);
                    return !empty($addr) ? $addr : '-';
                }
            ],
            'customer_group_id',
            'status',
            'created_at',
            'created_by',
            'updated_at',
            'updated_by',
        ],
    ]) ?>

    <?php
    $model_doc = \common\models\CustomerDoc::find()->where(['customer_id' => $model->id])->all();
    ?>
    <div class="card mt-4">
        <div class="card-header bg-light">
            <h5 class="mb-0"><i class="fas fa-paperclip text-primary"></i> เอกสารแนบ</h5>
        </div>
        <div class="card-body p-0">
            <table class="table table-bordered table-striped mb-0">
                <thead>
                <tr>
                    <th style="width: 5%; text-align: center">#</th>
                    <th>ชื่อไฟล์</th>
                    <th style="width: 15%; text-align: center">ดูเอกสาร</th>
                </tr>
                </thead>
                <tbody>
                <?php if ($model_doc != null): ?>
                    <?php foreach ($model_doc as $key => $value): ?>
                        <tr>
                            <td class="text-center"><?= $key + 1 ?></td>
                            <td><?= Html::encode($value->doc_name) ?></td>
                            <td class="text-center">
                                <a href="<?= Yii::$app->request->baseUrl . '/uploads/customer_doc/' . $value->doc_name ?>"
                                   target="_blank" class="btn btn-outline-info btn-sm">
                                    <i class="fas fa-search"></i> ดูเอกสาร
                                </a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="3" class="text-center text-muted py-3">ไม่มีเอกสารแนบ</td>
                    </tr>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

</div>
