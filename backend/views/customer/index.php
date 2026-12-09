<?php

use backend\models\Customer;
use yii\helpers\Html;
use yii\helpers\Url;
use yii\grid\ActionColumn;
use yii\grid\GridView;
//use yii\bootstrap4\LinkPager;
use yii\widgets\Pjax;
use yii\bootstrap4\LinkPager;
/** @var yii\web\View $this */
/** @var backend\models\CustomerSearch $searchModel */
/** @var yii\data\ActiveDataProvider $dataProvider */

$this->title = 'ลูกค้า';
$this->params['breadcrumbs'][] = $this->title;
?>
<div class="customer-index">

    <div class="row">
        <div class="col-lg-10">
            <div class="btn-group">
                <?= Html::a(Yii::t('app', '<i class="fa fa-plus"></i> สร้างใหม่'), ['create'], ['class' => 'btn btn-success']) ?>
                 <form action="<?= Url::to(['customer/export-customers'], true) ?>" method="post" data-pjax="0"
                       style="margin-left: 10px">
                     <button class="btn btn-info"><i class="fa fa-download"></i> Export vendors</button>
                 </form>
                 <form action="<?= Url::to(['customer/export-express'], true) ?>" method="post" data-pjax="0"
                       style="margin-left: 10px; display: inline-flex;">
                     <input type="text" name="from_code" class="form-control" placeholder="จากรหัส" style="width: 120px; margin-right: 5px;">
                     <input type="text" name="to_code" class="form-control" placeholder="ถึงรหัส" style="width: 120px; margin-right: 5px;">
                     <button class="btn btn-warning"><i class="fa fa-download"></i> Export Express</button>
                 </form>
            </div>
        </div>
        <div class="col-lg-2" style="text-align: right">
            <form id="form-perpage" class="form-inline" action="<?= Url::to(['position/index'], true) ?>"
                  method="post">
                <div class="form-group">
                    <label>แสดง </label>
                    <select class="form-control" name="perpage" id="perpage">
                        <option value="20" <?= $perpage == '20' ? 'selected' : '' ?>>20</option>
                        <option value="50" <?= $perpage == '50' ? 'selected' : '' ?> >50</option>
                        <option value="100" <?= $perpage == '100' ? 'selected' : '' ?>>100</option>
                    </select>
                    <label> รายการ</label>
                </div>
            </form>
        </div>
    </div>
    <br />
    <?php Pjax::begin(['id' => 'customer-pjax']); ?>
    <?php echo $this->render('_search', ['model' => $searchModel,'viewstatus'=>null]); ?>
    <div id="div-customer-bulk-btn" style="padding: 10px 0; display: none;">
        <?= Html::button('<i class="fa fa-globe"></i> เปิดใช้งานได้ทุกบริษัท', [
            'class' => 'btn btn-success',
            'id' => 'bulk-customer-common-btn',
            'data-url' => Url::to(['bulk-set-common']),
            'data-mode' => 1,
        ]) ?>
        <?= Html::button('<i class="fa fa-building"></i> ปิดใช้งานทุกบริษัท (เฉพาะบริษัทนี้)', [
            'class' => 'btn btn-warning',
            'id' => 'bulk-customer-uncommon-btn',
            'style' => 'margin-left: 6px;',
            'data-url' => Url::to(['bulk-set-common']),
            'data-mode' => 0,
        ]) ?>
    </div>
    <?= GridView::widget([
        'dataProvider' => $dataProvider,
        // 'filterModel' => $searchModel,
        'emptyCell' => '-',
        'layout' => "{items}\n{summary}\n<div class='text-center'>{pager}</div>",
        'summary' => "แสดง {begin} - {end} ของทั้งหมด {totalCount} รายการ",
        'showOnEmpty' => false,
        //    'bordered' => true,
        //     'striped' => false,
        //    'hover' => true,
        'id' => 'customer-grid',
        //'tableOptions' => ['class' => 'table table-hover'],
        'emptyText' => '<div style="color: red;text-align: center;"> <b>ไม่พบรายการไดๆ</b> <span> เพิ่มรายการโดยการคลิกที่ปุ่ม </span><span class="text-success">"สร้างใหม่"</span></div>',
        'columns' => [
            [
                'class' => 'yii\grid\CheckboxColumn',
                'headerOptions' => ['style' => 'width: 40px; text-align: center;'],
                'contentOptions' => ['style' => 'text-align: center;'],
            ],
            [
                'class' => 'yii\grid\SerialColumn',
                'headerOptions' => ['style' => 'text-align: center'],
                'contentOptions' => ['style' => 'text-align: center'],
            ],
            'code',
            'name',
            'description',
            'home_number',
            'street',
            'aisle',
            'district_name',
            'city_name',
            'province_name',
            'contact_name',
            'phone',
            'branch_name',
            'email',
            [
                'attribute' => 'status',
                'format' => 'raw',
                'headerOptions' => ['style' => 'text-align: center'],
                'contentOptions' => ['style' => 'text-align: center'],
                'value' => function ($data) {
                    if ($data->status == 1) {
                        return '<div class="badge badge-success">Active</div>';
                    } else {
                        return '<div class="badge badge-secondary">Inactive</div>';
                    }
                }
            ],
            [
                'attribute' => 'is_common',
                'label' => 'สิทธิ์บริษัท',
                'format' => 'raw',
                'headerOptions' => ['style' => 'text-align: center'],
                'contentOptions' => ['style' => 'text-align: center'],
                'value' => function ($data) {
                    if ($data->is_common == 1) {
                        return '<span class="badge badge-success">ทุกบริษัท</span>';
                    } else {
                        $companies = $data->companies;
                        if (!empty($companies)) {
                            $badges = [];
                            foreach ($companies as $comp) {
                                $badges[] = '<span class="badge badge-info" style="margin: 2px;">' . Html::encode($comp->name) . '</span>';
                            }
                            return implode(' ', $badges);
                        } elseif (!empty($data->company_id)) {
                            $compName = \backend\models\Company::findName($data->company_id);
                            return '<span class="badge badge-secondary">' . Html::encode($compName) . '</span>';
                        } else {
                            return '<span class="badge badge-light">-</span>';
                        }
                    }
                }
            ],
            //'created_at',
            //'created_by',
            //'updated_at',
            //'updated_by',
            [

                'header' => 'ตัวเลือก',
                'headerOptions' => ['style' => 'text-align:center;', 'class' => 'activity-view-link',],
                'class' => 'yii\grid\ActionColumn',
                'contentOptions' => ['style' => 'text-align: center'],
                'template' => '{view} {update}{delete}',
                'buttons' => [
                    'view' => function ($url, $data, $index) {
                        $options = [
                            'title' => Yii::t('yii', 'View'),
                            'aria-label' => Yii::t('yii', 'View'),
                            'data-pjax' => '0',
                        ];
                        return Html::a(
                            '<span class="fas fa-eye btn btn-xs btn-default"></span>', $url, $options);
                    },
                    'update' => function ($url, $data, $index) {
                        $options = array_merge([
                            'title' => Yii::t('yii', 'Update'),
                            'aria-label' => Yii::t('yii', 'Update'),
                            'data-pjax' => '0',
                            'id' => 'modaledit',
                        ]);
                        return Html::a(
                            '<span class="fas fa-edit btn btn-xs btn-default"></span>', $url, [
                            'id' => 'activity-view-link',
                            //'data-toggle' => 'modal',
                            // 'data-target' => '#modal',
                            'data-id' => $index,
                            'data-pjax' => '0',
                            // 'style'=>['float'=>'rigth'],
                        ]);
                    },
                    'delete' => function ($url, $data, $index) {
                        $options = array_merge([
                            'title' => Yii::t('yii', 'Delete'),
                            'aria-label' => Yii::t('yii', 'Delete'),
                            //'data-confirm' => Yii::t('yii', 'Are you sure you want to delete this item?'),
                            //'data-method' => 'post',
                            //'data-pjax' => '0',
                            'data-url' => $url,
                            'data-var' => $data->id,
                            'onclick' => 'recDelete($(this));'
                        ]);
                        return Html::a('<span class="fas fa-trash-alt btn btn-xs btn-default"></span>', 'javascript:void(0)', $options);
                    }
                ]
            ],
        ],
        'pager' => ['class' => LinkPager::className()],
    ]); ?>

    <?php Pjax::end(); ?>

</div>
<br/>
<div class="row" style="display: nonex;">
    <form action="<?= \yii\helpers\Url::to(['customer/importcustomer'], true) ?>" method="post"
          enctype="multipart/form-data">

        <input type="file" name="file_product" class="form-control">
        <br/>
        <button class="btn btn-success">Import</button>
    </form>
</div>
<?php
$this->registerJs(<<<JS
function toggleCustomerBulkBtn() {
    var selected = $('#customer-grid').yiiGridView('getSelectedRows');
    if (selected.length > 0) {
        $('#div-customer-bulk-btn').show();
        $('#bulk-customer-common-btn').html('<i class="fa fa-globe"></i> บันทึกให้ใช้งานได้ทุกบริษัท (' + selected.length + ' รายการ)');
    } else {
        $('#div-customer-bulk-btn').hide();
        $('#bulk-customer-common-btn').html('<i class="fa fa-globe"></i> บันทึกให้ใช้งานได้ทุกบริษัท');
    }
}

function bindCustomerCheckboxEvent() {
    $('#customer-grid').off('change', 'input[name="selection[]"]').on('change', 'input[name="selection[]"]', function () {
        toggleCustomerBulkBtn();
    });
    $('#customer-grid').off('change', 'input[name="selection_all"]').on('change', 'input[name="selection_all"]', function () {
        setTimeout(toggleCustomerBulkBtn, 50);
    });
}

$(document).ready(function () {
    bindCustomerCheckboxEvent();
    toggleCustomerBulkBtn();
});

$(document).on('pjax:end', function () {
    bindCustomerCheckboxEvent();
    toggleCustomerBulkBtn();
});

$(document).on('click', '#bulk-customer-common-btn, #bulk-customer-uncommon-btn', function () {
    var keys = $('#customer-grid').yiiGridView('getSelectedRows');
    if (keys.length === 0) {
        alert('กรุณาเลือกรายการอย่างน้อย 1 รายการ');
        return;
    }
    var btn = $(this);
    var mode = parseInt(btn.data('mode'), 10);
    var msg = mode === 1
        ? 'ยืนยันเปิดใช้งานให้ลูกค้าที่เลือกจำนวน ' + keys.length + ' รายการ สามารถใช้งานได้ทุกบริษัท?'
        : 'ยืนยันปิดใช้งานทุกบริษัทสำหรับลูกค้าที่เลือกจำนวน ' + keys.length + ' รายการ (ให้ใช้เฉพาะบริษัทปัจจุบัน)?';
    if (confirm(msg)) {
        btn.prop('disabled', true);
        $.post(btn.data('url'), {ids: keys, mode: mode}, function (res) {
            btn.prop('disabled', false);
            if (res && res.success) {
                alert(res.message || 'บันทึกสำเร็จ');
                $.pjax.reload({container: '#customer-pjax'});
            } else {
                alert((res && res.message) ? res.message : 'เกิดข้อผิดพลาดในการบันทึก');
            }
        }).fail(function () {
            btn.prop('disabled', false);
            alert('เกิดข้อผิดพลาดในการเชื่อมต่อเซิร์ฟเวอร์');
        });
    }
});
JS
);
?>
