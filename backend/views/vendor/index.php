<?php

use backend\models\Vendor;
use yii\helpers\Html;
use yii\helpers\Url;
use yii\grid\ActionColumn;
use yii\grid\GridView;
//use yii\bootstrap4\LinkPager;
use yii\widgets\Pjax;
use yii\bootstrap4\LinkPager;
/** @var yii\web\View $this */
/** @var backend\models\VendorSearch $searchModel */
/** @var yii\data\ActiveDataProvider $dataProvider */

$this->title = 'ผู้ขาย';
$this->params['breadcrumbs'][] = $this->title;
?>
<div class="vendor-index">

    <div class="row">
        <div class="col-lg-12">
            <div class="card">
                <div class="card-body">
                    <div class="row">
                        <div class="col-lg-6">
                            <div class="btn-group">
                                <?= Html::a(Yii::t('app', '<i class="fa fa-plus"></i> สร้างใหม่'), ['create'], ['class' => 'btn btn-success']) ?>
                                <button class="btn btn-primary" type="button" data-toggle="collapse" data-target="#collapseImport" aria-expanded="false" aria-controls="collapseImport">
                                    <i class="fa fa-upload"></i> นำเข้าข้อมูล
                                </button>
                                <?= Html::a(Yii::t('app', '<i class="fa fa-download"></i> Export vendors'), ['export-vendors'], ['class' => 'btn btn-info', 'data-pjax' => '0']) ?>
                                <form action="<?= Url::to(['vendor/export-express'], true) ?>" method="post" data-pjax="0" style="display: inline-flex; margin-left: 5px;">
                                    <input type="text" name="from_code" class="form-control" placeholder="จากรหัส" style="width: 120px; margin-right: 5px;">
                                    <input type="text" name="to_code" class="form-control" placeholder="ถึงรหัส" style="width: 120px; margin-right: 5px;">
                                    <button class="btn btn-warning"><i class="fa fa-download"></i> Export Express</button>
                                </form>
                            </div>
                        </div>
                    </div>
                    <div class="collapse" id="collapseImport">
                        <div class="card card-body mt-3">
                            <form action="<?= \yii\helpers\Url::to(['vendor/importvendor'], true) ?>" method="post" enctype="multipart/form-data">
                                <div class="row">
                                    <div class="col-lg-4">
                                        <input type="file" name="file_vendor" class="form-control" accept=".csv, .xlsx" required>
                                    </div>
                                    <div class="col-lg-2">
                                        <button class="btn btn-success"><i class="fa fa-check"></i> ยืนยันนำเข้า</button>
                                    </div>
                                    <div class="col-lg-6">
                                        <small class="text-muted">รูปแบบไฟล์: NAMELIST, ADDRESS, TAXID (ข้ามแถวแรก, รองรับ .csv และ .xlsx)</small>
                                    </div>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <br />
    <?php Pjax::begin(['id' => 'vendor-pjax']); ?>
    <?php echo $this->render('_search', ['model' => $searchModel,'viewstatus'=>null]); ?>
    <div id="div-vendor-bulk-btn" style="padding: 10px 0; display: none;">
        <?= Html::button('<i class="fa fa-globe"></i> เปิดใช้งานได้ทุกบริษัท', [
            'class' => 'btn btn-success',
            'id' => 'bulk-vendor-common-btn',
            'data-url' => Url::to(['bulk-set-common']),
            'data-mode' => 1,
        ]) ?>
        <?= Html::button('<i class="fa fa-building"></i> ปิดใช้งานทุกบริษัท (เฉพาะบริษัทนี้)', [
            'class' => 'btn btn-warning',
            'id' => 'bulk-vendor-uncommon-btn',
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
        'id' => 'vendor-grid',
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
            [
                'attribute' => 'full_address',
                'value' => function ($model) {
                    if (!empty($model->full_address)) {
                        return $model->full_address;
                    }
                    $addr = \backend\helpers\AddressHelper::formatVendorAddress($model);
                    return !empty($addr) ? $addr : '-';
                },
            ],
            'contact_name',
            [
                'label' => 'ข้อมูลบัญชีธนาคาร',
                'format' => 'raw',
                'value' => function ($model) {
                    $bank_info = [];
                    if (!empty($model->account_name)) {
                        $bank_info[] = $model->account_name;
                    }
                    if (!empty($model->bank_name)) {
                        $bank_info[] = $model->bank_name;
                    }
                    return implode('<br>', $bank_info);
                },
            ],
            'phone',
            'email',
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
            //'status',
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
<?php
$this->registerJs(<<<JS
function toggleVendorBulkBtn() {
    var selected = $('#vendor-grid').yiiGridView('getSelectedRows');
    if (selected.length > 0) {
        $('#div-vendor-bulk-btn').show();
        $('#bulk-vendor-common-btn').html('<i class="fa fa-globe"></i> บันทึกให้ใช้งานได้ทุกบริษัท (' + selected.length + ' รายการ)');
    } else {
        $('#div-vendor-bulk-btn').hide();
        $('#bulk-vendor-common-btn').html('<i class="fa fa-globe"></i> บันทึกให้ใช้งานได้ทุกบริษัท');
    }
}

function bindVendorCheckboxEvent() {
    $('#vendor-grid').off('change', 'input[name="selection[]"]').on('change', 'input[name="selection[]"]', function () {
        toggleVendorBulkBtn();
    });
    $('#vendor-grid').off('change', 'input[name="selection_all"]').on('change', 'input[name="selection_all"]', function () {
        setTimeout(toggleVendorBulkBtn, 50);
    });
}

$(document).ready(function () {
    bindVendorCheckboxEvent();
    toggleVendorBulkBtn();
});

$(document).on('pjax:end', function () {
    bindVendorCheckboxEvent();
    toggleVendorBulkBtn();
});

$(document).on('click', '#bulk-vendor-common-btn, #bulk-vendor-uncommon-btn', function () {
    var keys = $('#vendor-grid').yiiGridView('getSelectedRows');
    if (keys.length === 0) {
        alert('กรุณาเลือกรายการอย่างน้อย 1 รายการ');
        return;
    }
    var btn = $(this);
    var mode = parseInt(btn.data('mode'), 10);
    var msg = mode === 1
        ? 'ยืนยันเปิดใช้งานให้ผู้ขายที่เลือกจำนวน ' + keys.length + ' รายการ สามารถใช้งานได้ทุกบริษัท?'
        : 'ยืนยันปิดใช้งานทุกบริษัทสำหรับผู้ขายที่เลือกจำนวน ' + keys.length + ' รายการ (ให้ใช้เฉพาะบริษัทปัจจุบัน)?';
    if (confirm(msg)) {
        btn.prop('disabled', true);
        $.post(btn.data('url'), {ids: keys, mode: mode}, function (res) {
            btn.prop('disabled', false);
            if (res && res.success) {
                alert(res.message || 'บันทึกสำเร็จ');
                $.pjax.reload({container: '#vendor-pjax'});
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
