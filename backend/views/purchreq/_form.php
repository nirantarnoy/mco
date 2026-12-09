<?php

use yii\helpers\Html;
use yii\widgets\ActiveForm;
use kartik\date\DatePicker;
use kartik\select2\Select2;
use wbraganca\dynamicform\DynamicFormWidget;
use yii\helpers\ArrayHelper;
use backend\models\PurchReq;
use backend\models\Product;
use yii\helpers\Url;

/* @var $this yii\web\View */
/* @var $model backend\models\PurchReq */
/* @var $form yii\widgets\ActiveForm */

$model_doc = \common\models\PurchReqDoc::find()->where(['purch_req_id' => $model->id])->all();
$yesNo = [['id' => 1, 'name' => 'ใช่'], ['id' => 2, 'name' => 'ไม่ใช่']];
$isVat = [['id' => 1, 'name' => 'VAT'], ['id' => 2, 'name' => 'NO VAT']];
$model_footer = \common\models\PurchReqFootTitle::find()->orderBy(['id' => SORT_ASC])->all();
$model_footer_data = \common\models\PurchReqFoot::find()->where(['purch_req_id' => $model->id])->all();

//$answers = null;
//if($model_footer_data) {
//    foreach ($model_footer_data as $key => $value) {
//        $answers[$value->footer_id] = $value->is_enable;
//    }
//}

//print_r($answers);return;

// CSS สำหรับ autocomplete
$autocompleteCSS = <<<CSS
.autocomplete-dropdown {
    border-radius: 4px;
    box-shadow: 0 2px 8px rgba(0,0,0,0.1);
}

.autocomplete-item {
    padding: 8px 12px;
    cursor: pointer;
    border-bottom: 1px solid #eee;
    font-size: 14px;
}

.autocomplete-item:hover {
    background-color: #f5f5f5;
}

.autocomplete-item:last-child {
    border-bottom: none;
}

.autocomplete-item.highlighted {
    background-color: #007bff;
    color: white;
}

.product-code {
    color: #666;
    font-size: 12px;
}

.product-field-container {
    position: relative;
}

.autocomplete-dropdown {
    position: absolute;
    top: 100%;
    left: 0;
    right: 0;
    z-index: 1050;
    background: white;
    border: 1px solid #ccc;
    max-height: 200px;
    overflow-y: auto;
    width: 100%;
    display: none;
}

.card {
    box-shadow: 0 0.125rem 0.25rem rgba(0, 0, 0, 0.075);
    border: 1px solid rgba(0, 0, 0, 0.125);
}

.card-header {
    background-color: #f8f9fa;
    border-bottom: 1px solid rgba(0, 0, 0, 0.125);
}

.form-group {
    margin-bottom: 1rem;
}

.table th {
    background-color: #f8f9fa;
    font-weight: 600;
    white-space: nowrap;
    padding: 12px 10px !important;
    vertical-align: middle;
}

.table td {
    white-space: nowrap;
    padding: 0 !important;
    vertical-align: middle;
}

.table td .btn {
    margin: 2px;
}

.table td input.form-control, .table td select.form-control, .table td textarea.form-control {
    width: 100%;
    border: none !important;
    border-radius: 0 !important;
    margin: 0 !important;
    box-shadow: none !important;
    background-color: transparent;
}

.table td input.form-control, .table td select.form-control {
    height: 38px;
}

.table td textarea.form-control {
    min-height: 38px;
    height: 100%;
}

.table td input.form-control:focus, .table td select.form-control:focus, .table td textarea.form-control:focus {
    outline: none;
    background-color: #fff;
    box-shadow: inset 0 0 0 1px #007bff !important;
}

.item-number {
    font-weight: bold;
    color: #6c757d;
}

.dynamicform_wrapper .btn-success {
    margin-right: 5px;
}

.table-responsive {
    overflow: visible !important; /* แทน auto */
    border: 1px solid #dee2e6;
    border-radius: 0.375rem;
}

.table-responsive .table {
    overflow: visible !important;
}

.bg-light {
    background-color: #f8f9fa !important;
}
CSS;

$this->registerCss($autocompleteCSS);

// Register Font Awesome
$this->registerCssFile('https://cdnjs.cloudflare.com/ajax/libs/font-awesome/4.7.0/css/font-awesome.min.css');


// URL สำหรับ AJAX
$ajax_url = Url::to(['get-product-info']);
// JavaScript สำหรับ autocomplete
$autocompleteJs = <<<JS
// ตัวแปรเก็บข้อมูลสินค้า
var productsData = [];
var isProductsLoaded = false;

// ฟังก์ชันโหลดข้อมูลสินค้า
function loadProductsData() {
    if (isProductsLoaded) return;
    
    $.ajax({
        url: '$ajax_url',
        type: 'GET',
        data: { action: 'get-all-products' },
        dataType: 'json',
        success: function(data) {
            productsData = data;
            isProductsLoaded = true;
        },
        error: function() {
            console.log('Error loading products data');
            productsData = [];
        }
    });
}

// ฟังก์ชันค้นหาสินค้า
function searchProducts(query) {
    if (!query || query.length < 1) return [];
    
    query = query.toLowerCase();
    return productsData.filter(function(product) {
        return product.name.toLowerCase().includes(query) || 
               product.code.toLowerCase().includes(query) ||
               product.display.toLowerCase().includes(query);
    }).slice(0, 10);
}

// ฟังก์ชันแสดงผลลัพธ์
function showAutocompleteResults(input, results) {
    var index = input.attr('data-index');
    var dropdown = $('.autocomplete-dropdown[data-index="' + index + '"]');
    
    dropdown.empty();
    
    if (results.length === 0) {
        dropdown.hide();
        return;
    }
    
    results.forEach(function(product) {
        var item = $('<div class="autocomplete-item">')
            .html('<div>' + product.name + '</div><div class="product-code">' + product.code + '</div>')
            .data('product', product);
        dropdown.append(item);
    });
    
    dropdown.show();
}

// ฟังก์ชันซ่อน dropdown
function hideAutocomplete(index) {
    setTimeout(function() {
        $('.autocomplete-dropdown[data-index="' + index + '"]').hide();
    }, 200);
}

// ฟังก์ชันเลือกสินค้า
function selectProduct(input, product) {
    var index = input.attr('data-index');
    
    // อัพเดตค่า
    input.val(product.display);
    $('.product-id-hidden[data-index="' + index + '"]').val(product.id);
   // alert();
    $('.line-product-description[data-index="'+ index + '"]').val(product.description);
    
    // อัพเดตราคา
    $('.price-input[data-index="' + index + '"]').val(product.price);
    
    // ซ่อน dropdown
    $('.autocomplete-dropdown[data-index="' + index + '"]').hide();
    
    // คำนวณยอดรวม
   // calculateLineTotal(index);
}

$(document).ready(function() {
    // โหลดข้อมูลสินค้าตอนเริ่มต้น
    loadProductsData();
    
    // Event สำหรับ autocomplete
    $(document).on('input', '.product-autocomplete', function() {
        var input = $(this);
        var query = input.val();
        
        if (!isProductsLoaded) {
            loadProductsData();
            return;
        }
        
        var results = searchProducts(query);
        showAutocompleteResults(input, results);
    });
    
    $(document).on('focus', '.product-autocomplete', function() {
        var input = $(this);
        var query = input.val();
        
        if (!isProductsLoaded) {
            loadProductsData();
            return;
        }
        
        if (query) {
            var results = searchProducts(query);
            showAutocompleteResults(input, results);
        }
    });
    
    $(document).on('blur', '.product-autocomplete', function() {
        var index = $(this).attr('data-index');
        hideAutocomplete(index);
    });
    
    $(document).on('click', '.autocomplete-item', function() {
        var product = $(this).data('product');
        var dropdown = $(this).closest('.autocomplete-dropdown');
        var index = dropdown.attr('data-index');
        var input = $('.product-autocomplete[data-index="' + index + '"]');
        selectProduct(input, product);
    });
    
    // Event navigation ด้วย keyboard
    $(document).on('keydown', '.product-autocomplete', function(e) {
        var index = $(this).attr('data-index');
        var dropdown = $('.autocomplete-dropdown[data-index="' + index + '"]');
        var items = dropdown.find('.autocomplete-item');
        var highlighted = items.filter('.highlighted');
        
        if (e.keyCode === 40) { // Arrow Down
            e.preventDefault();
            if (highlighted.length === 0) {
                items.first().addClass('highlighted');
            } else {
                highlighted.removeClass('highlighted');
                var next = highlighted.next('.autocomplete-item');
                if (next.length) {
                    next.addClass('highlighted');
                } else {
                    items.first().addClass('highlighted');
                }
            }
        } else if (e.keyCode === 38) { // Arrow Up
            e.preventDefault();
            if (highlighted.length === 0) {
                items.last().addClass('highlighted');
            } else {
                highlighted.removeClass('highlighted');
                var prev = highlighted.prev('.autocomplete-item');
                if (prev.length) {
                    prev.addClass('highlighted');
                } else {
                    items.last().addClass('highlighted');
                }
            }
        } else if (e.keyCode === 13) { // Enter
            e.preventDefault();
            if (highlighted.length) {
                var product = highlighted.data('product');
                selectProduct($(this), product);
            }
        } else if (e.keyCode === 27) { // Escape
            dropdown.hide();
        }
    });
});
JS;


$this->registerJs($autocompleteJs, \yii\web\View::POS_READY);

// JavaScript สำหรับการคำนวณ
$calculationJs = <<<JS
function calculateLineTotal(index) {
    var qty = parseFloat($('.qty-input[data-index="' + index + '"]').val()) || 0;
    var price = parseFloat($('.price-input[data-index="' + index + '"]').val()) || 0;
    var total = qty * price;
    $('.line-total[data-index="' + index + '"]').val(total.toFixed(2));
    calculateGrandTotal();
}

function calculateGrandTotal() {
    var subtotal = 0;
    $('.line-total').each(function() {
        subtotal += parseFloat($(this).val()) || 0;
    });
    
    var purch_req_is_vat =  $("#purch-req-is-vat").val();
    
     var discount = 0;
    var discount_per = parseFloat($('#purch-discount_per').val()) || 0;
    var discount_amount = parseFloat($('#purch-discount_amount').val()) || 0;
    
      if(discount_per > 0){
        discount = subtotal * (discount_per / 100);
    }
    discount = discount + discount_amount;
    var afterDiscount = subtotal - discount;
    var vat = 0;
    if(purch_req_is_vat === 1 || purch_req_is_vat =='1'){
        vat = afterDiscount * 0.07; // 7% VAT
    }
    
    var netAmount = afterDiscount + vat;
    
    $('#purchreq-total_amount').val(subtotal.toFixed(2));
    $('#purchreq-vat_amount').val(vat.toFixed(2));
    $('#purchreq-net_amount').val(netAmount.toFixed(2));
    
    // Update summary display
    $('#summary-subtotal').text(subtotal.toFixed(2));
    $('#summary-discount').text(discount.toFixed(2));
    $('#summary-vat').text(vat.toFixed(2));
    $('#summary-net').text(netAmount.toFixed(2));
}

$(document).on('change keyup input', '.qty-input, .price-input', function() {
    var index = $(this).attr('data-index');
    if (index !== undefined) {
        calculateLineTotal(index);
    }
});

$(document).on('blur', '.qty-input', function() {
    var val = parseFloat($(this).val()) || 0;
    $(this).val(val.toFixed(3));
});

$(document).on('blur', '.price-input', function() {
    var val = parseFloat($(this).val()) || 0;
    $(this).val(val.toFixed(2));
});

$(document).on('change keyup', '#purch-discount_amount', function() {
    calculateGrandTotal();
});

$(document).ready(function() {
  //  calculateGrandTotal();
});
JS;

$this->registerJs($calculationJs, \yii\web\View::POS_READY);

$url_to_get_job_no = Url::to(['job/get-job-no'], true);
// Dynamic Form JavaScript
$dynamicFormJs = <<<JS
$(document).ready(function() {
    
    // จัดการเมื่อเพิ่มรายการใหม่
    $('.dynamicform_wrapper').on('afterInsert', function(e, item) {
        setTimeout(function() {
            updateAllDataIndexes();
            updateItemNumbers();
            
            var \$item = $(item);
            \$item.find('.product-autocomplete').val('');
            \$item.find('.product-id-hidden').val('');
            \$item.find('.line-product-description').val('');
            \$item.find('input[type="number"]').val('');
            
            calculateGrandTotal();
        }, 100);
    });
    
    $('.dynamicform_wrapper').on('afterDelete', function(e) {
        setTimeout(function() {
            updateAllDataIndexes();
            updateItemNumbers();
            calculateGrandTotal();
        }, 100);
    });
    
    function updateAllDataIndexes() {
        $('.dynamicform_wrapper .item').each(function(index) {
            var \$item = $(this);
            
            \$item.find('.product-autocomplete').attr('data-index', index);
            \$item.find('.product-id-hidden').attr('data-index', index);
            \$item.find('.line-product-description').attr('data-index', index);
            \$item.find('.autocomplete-dropdown').attr('data-index', index);
            \$item.find('.qty-input').attr('data-index', index);
            \$item.find('.price-input').attr('data-index', index);
            \$item.find('.line-total').attr('data-index', index);
        });
    }
    
    function updateItemNumbers() {
        $('.dynamicform_wrapper .item').each(function(index) {
            $(this).find('.item-number').text(index + 1);
        });
    }
    
    updateAllDataIndexes();
    updateItemNumbers();
    calculateGrandTotal();
    
    $("#job-id").on("change", function() {
        var jobId = $(this).val();
        $.ajax({
            url: "$url_to_get_job_no",
            type: "POST",
            data: { id: jobId },
            dataType: "html",
            success: function(data) {
                if (data != null) {
                   console.log(data);
                   $("#purchreq-job-no").val(data);
                }
            }
        });
    });
});

JS;

$this->registerJs($dynamicFormJs, \yii\web\View::POS_READY);
?>

    <div class="purch-req-form">
        <input type="hidden" id="purch-req-is-vat" value="<?=$model->is_vat?>">
        <?php $form = ActiveForm::begin([
            'id' => 'purch-req-form',
            'options' => ['class' => 'form-horizontal', 'enctype' => 'multipart/form-data'],
        ]); ?>

        <div class="card">
            <div class="card-header">
                <h5 class="card-title mb-0">ข้อมูลใบขอซื้อ</h5>
            </div>
            <div class="card-body">
                <div class="row">
                    <div class="col-md-4">
                        <?= $form->field($model, 'purch_req_no')->textInput([
                            'maxlength' => true,
                            'placeholder' => 'ระบบจะสร้างอัตโนมัติหากไม่ระบุ',
                            'id' => 'purchreq-job-no',
                        ]) ?>

                        <?php $model->purch_req_date = $model->purch_req_date ? date('m-d-Y', strtotime($model->purch_req_date)) : date('m-d-Y'); ?>
                        <?= $form->field($model, 'purch_req_date')->widget(DatePicker::class, [
                            'options' => ['placeholder' => 'เลือกวันที่'],
                            'pluginOptions' => [
                                'autoclose' => true,
                                'format' => 'mm-dd-yyyy',
                                'todayHighlight' => true,
                            ]
                        ]) ?>
                        <?= $form->field($model, 'reason_title_id')->widget(Select2::class, [
                            'data' => \yii\helpers\ArrayHelper::map(\common\models\PurchReqReasonTitle::find()->all(), 'id', 'name'),
                            'language' => 'th',
                            'options' => ['placeholder' => 'เลือกเหตุผลขอซ์้อ', 'id' => 'reason-title-id', 'onchange' => 'enableReason($(this))'],
                        ])->label() ?>

                        <?= $form->field($model, 'reason')->textarea([
                            'rows' => 4,
                            'placeholder' => 'ระบุเหตุผลขอซื้อ',
                            'id' => 'reason-id',
                            'readonly' => true
                        ]) ?>

                    </div>
                    <div class="col-md-4">
                        <?= $form->field($model, 'job_id')->widget(Select2::className(), [
                            'data' => \yii\helpers\ArrayHelper::map(\backend\models\Job::find()->all(), 'id', function($model) {
                                $customerName = '';
                                if ($model->quotation_id) {
                                    $quotation = \backend\models\Quotation::find()->where(['id' => $model->quotation_id])->one();
                                    if ($quotation) {
                                        $customerName = $quotation->customer ? $quotation->customer->name : $quotation->customer_name;
                                    }
                                }
                                return $model->job_no . ($customerName ? ' ' . $customerName : '');
                            }),
                            'language' => 'th',
                            'options' => ['placeholder' => 'เลือกงาน', 'id' => 'job-id'],
                        ])->label('ใบงาน') ?>

                        <?php $model->required_date = $model->required_date ? date('m-d-Y', strtotime($model->required_date)) : date('m-d-Y'); ?>
                        <?= $form->field($model, 'required_date')->widget(DatePicker::class, [
                            'options' => ['placeholder' => 'เลือกวันที่'],
                            'pluginOptions' => [
                                'autoclose' => true,
                                'format' => 'mm-dd-yyyy',
                                'todayHighlight' => true,
                            ]
                        ]) ?>

                        <?= $form->field($model, 'note')->textarea([
                            'rows' => 4,
                            'placeholder' => 'หมายเหตุ',
                            'id' => 'purchreq-note'
                        ]) ?>
                        <div class="mb-3" style="margin-top:-10px; margin-bottom:15px;">
                            <button type="button" class="btn btn-sm btn-info" onclick="addServiceRemark()">
                                <i class="fas fa-file-signature"></i> เพิ่มเงื่อนไขงานบริการ (Service)
                            </button>
                        </div>

                        <?= $form->field($model, 'is_vat')->dropDownList([
                            '1' => 'VAT (7%)',
                            '2' => 'NO VAT',
                        ],
                            [
                                'id' => 'purchreq-is_vat',
                                'onchange' => 'enableVat($(this))',
                            ],) ?>
                    </div>
                    <div class="col-md-4">
                        <?= $form->field($model, 'approve_status')->dropDownList([
                            PurchReq::APPROVE_STATUS_PENDING => 'รอพิจารณา',
                            PurchReq::APPROVE_STATUS_APPROVED => 'อนุมัติ',
                            PurchReq::APPROVE_STATUS_REJECTED => 'ไม่อนุมัติ',
                        ], ['prompt' => 'เลือกสถานะอนุมัติ']) ?>
                        <?= $form->field($model, 'vendor_id')->widget(Select2::className(), [
                            'data' => ArrayHelper::map(\backend\models\Vendor::getAllowedVendors($model->company_id)->all(), 'id', function($v) {
                                return trim((!empty($v->code) ? $v->code . ' ' : '') . $v->name);
                            }),
                            'options' => ['placeholder' => 'เลือกผู้จําหน่าย', 'id' => 'purchreq-vendor_id'],
                            'pluginOptions' => [
                                'allowClear' => true
                            ],
                            'pluginEvents' => [
                                "change" => "function() { fetchVendorVat($(this).val()); }",
                            ]
                        ]) ?>
                        <?= $form->field($model, 'status')->dropDownList([
                            PurchReq::STATUS_DRAFT => 'ร่าง',
                            PurchReq::STATUS_ACTIVE => 'ใช้งาน',
                            PurchReq::STATUS_CANCELLED => 'ยกเลิก',
                        ], ['prompt' => 'เลือกสถานะ']) ?>

                        <?= $form->field($model, 'req_for_dep_id')->widget(Select2::class, [
                            'data' => \yii\helpers\ArrayHelper::map(\common\models\Department::find()->all(), 'id', 'name'),
                            'language' => 'th',
                            'options' => ['placeholder' => 'เลือกแผนก', 'id' => 'department-id'],
                        ])->label() ?>
                        <?= $form->field($model, 'discount_percent')->textInput([
                            'type' => 'number',
                            'min' => 0,
                            'id' => 'purch-discount_per',
                            'onchange' => 'calculateGrandTotal2();',

                        ]) ?>
                        <?= $form->field($model, 'discount_amount')->textInput([
                            'type' => 'number',
                            'min' => 0,
                            'id' => 'purch-discount_amount',
                            'onchange' => 'calculateGrandTotal2();'

                        ]) ?>
                    </div>
                </div>
                <div class="row">
                    <div class="col-lg-12">
                        <?= $form->field($model, 'special_note')->textarea([
                            'rows' => 3,
                            'placeholder' => 'บันทึกอื่นๆ'
                        ]) ?>
                    </div>
                </div>
            </div>
        </div>

        <div class="card mt-4">
            <div class="card-header">
                <h5 class="card-title mb-0">รายละเอียดสินค้า</h5>
            </div>
            <div class="card-body">
                <?php DynamicFormWidget::begin([
                    'widgetContainer' => 'dynamicform_wrapper',
                    'widgetBody' => '.container-items',
                    'widgetItem' => '.item',
                    'limit' => 999,
                    'min' => 1,
                    'insertButton' => '.add-item',
                    'deleteButton' => '.remove-item',
                    'model' => $model->purchReqLines[0] ?? new \backend\models\PurchReqLine(),
                    'formId' => 'purch-req-form',
                    'formFields' => [
                        'product_id',
                        'product_name',
                        'product_description',
                        'doc_ref_no',
                        'qty',
                        'line_price',
                        'line_total',
                    ],
                ]); ?>

                <div class="table-responsive">
                    <table class="table table-bordered">
                        <thead class="table-light">
                        <tr>
                            <th style="width: 50px;">ลำดับ</th>
                            <th style="width: 200px;">ชื่อสินค้า</th>
                            <th style="width: 200px;">รายละเอียด</th>
                            <th style="width: 100px;">เลขอ้างอิง</th>
                            <th style="width: 100px;">จำนวน</th>
                            <th style="width: 100px;">หน่วยนับ</th>
                            <th style="width: 120px;">ราคาต่อหน่วย</th>
                            <th style="width: 120px;">ราคารวม</th>
                            <th style="width: 50px;">
                                <button type="button" class="btn btn-success btn-sm add-item">
                                    <i class="fas fa-plus"></i>
                                </button>
                            </th>
                        </tr>
                        </thead>
                        <tbody class="container-items">
                        <?php if (empty($model->purchReqLines)): ?>
                            <?php $model->purchReqLines = [new \backend\models\PurchReqLine()]; ?>
                        <?php endif; ?>
                        <?php foreach ($model->purchReqLines as $index => $purchReqLine): ?>
                            <tr class="item">
                                <td class="text-center align-middle">
                                    <span class="item-number"><?= $index + 1 ?></span>
                                </td>
                                <td>
                                    <?php if (!$purchReqLine->isNewRecord): ?>
                                        <?= Html::activeHiddenInput($purchReqLine, "[{$index}]id") ?>
                                    <?php endif; ?>

                                    <div class="product-field-container">
                                        <?= Html::activeHiddenInput($purchReqLine, "[{$index}]product_id", [
                                            'class' => 'product-id-hidden',
                                            'data-index' => $index,
                                        ]) ?>

                                        <?= $form->field($purchReqLine, "[{$index}]product_name")->textInput([
                                            'class' => 'form-control product-autocomplete',
                                            'placeholder' => 'พิมพ์ชื่อสินค้าหรือรหัสสินค้า...',
                                            'data-index' => $index,
                                            'autocomplete' => 'off'
                                        ])->label(false) ?>

                                        <div class="autocomplete-dropdown" data-index="<?= $index ?>"></div>
                                    </div>
                                </td>
                                <td>
                                    <?=$form->field($purchReqLine,"[{$index}]product_description")->textarea(['class'=>'form-control line-product-description'])->label(false);?>
                                </td>
                                <td>
                                    <?=$form->field($purchReqLine,"[{$index}]doc_ref_no")->label(false);?>
                                </td>
                                <td>
                                    <?= $form->field($purchReqLine, "[{$index}]qty")->textInput([
                                        'type' => 'number',
                                        'step' => '0.001',
                                        'min' => '0',
                                        'placeholder' => '0',
                                        'class' => 'form-control qty-input',
                                        'data-index' => $index,
                                        'value' => $purchReqLine->qty !== null ? number_format($purchReqLine->qty, 3, '.', '') : '',
                                    ])->label(false) ?>
                                </td>
                                <td>
                                    <?= $form->field($purchReqLine, "[{$index}]unit_id")->dropDownList(ArrayHelper::map(\common\models\Unit::find()->all(), 'id', 'name'), ['class' => 'form-control', 'data-index' => $index])->label(false) ?>
                                </td>
                                <td>
                                    <?= $form->field($purchReqLine, "[{$index}]line_price")->textInput([
                                        'type' => 'number',
                                        'step' => '0.01',
                                        'min' => '0',
                                        'placeholder' => '0.00',
                                        'class' => 'form-control price-input',
                                        'data-index' => $index,
                                        'value' => $purchReqLine->line_price !== null ? number_format($purchReqLine->line_price, 2, '.', '') : '',
                                    ])->label(false) ?>
                                </td>
                                <td>
                                    <?= $form->field($purchReqLine, "[{$index}]line_total")->textInput([
                                        'type' => 'number',
                                        'step' => '0.01',
                                        'readonly' => true,
                                        'class' => 'form-control line-total',
                                        'style' => 'background-color: #f8f9fa;',
                                        'data-index' => $index,
                                        'value' => $purchReqLine->line_total !== null ? number_format($purchReqLine->line_total, 2, '.', '') : '',
                                    ])->label(false) ?>
                                </td>
                                <td class="text-center align-middle">
                                    <button type="button" class="btn btn-danger btn-sm remove-item">
                                        <i class="fas fa-trash"></i>
                                    </button>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>

                <?php DynamicFormWidget::end(); ?>
            </div>
        </div>

        <!-- Summary Section -->
        <div class="card mt-4">
            <div class="card-header">
                <h5 class="card-title mb-0">สรุปยอดเงิน</h5>
            </div>
            <div class="card-body">
                <div class="row">
                    <div class="col-md-6">
                        <?php foreach ($model_footer as $key => $item): ?>
                            <div class="form-group mb-2">
                                <label><?= htmlspecialchars($item->name) ?></label><br>
                                <input type="checkbox"
                                       name="answers[<?= $key ?>]"
                                       value="1"
                                    <?php echo isChecked($model->id, $item->id, '1') ?>
                                       onclick="handleExclusiveCheck(this)">
                                ใช่
                                <input type="checkbox"
                                       name="answers[<?= $key ?>]"
                                       value="0"
                                    <?php echo isChecked($model->id, $item->id, '0') ?>
                                       onclick="handleExclusiveCheck(this)">
                                ไม่ใช่
                            </div>
                        <?php endforeach; ?>
                    </div>
                    <div class="col-md-6">
                        <!-- Right side for summary display -->
                        <div class="card bg-light">
                            <div class="card-body">
                                <h6 class="card-title">สรุปยอดเงิน</h6>
                                <div class="row mb-2">
                                    <div class="col-8">ยอดรวม:</div>
                                    <div class="col-4 text-end">
                                        <span id="summary-subtotal" class="fw-bold"><?= $model->total_amount ?></span> บาท
                                    </div>
                                </div>
                                <div class="row mb-2">
                                    <div class="col-8">ส่วนลด:</div>
                                    <div class="col-4 text-end">
                                        <span id="summary-discount" class="fw-bold"><?= $model->discount_amount ?></span> บาท
                                    </div>
                                </div>
                                <div class="row mb-2">
                                    <div class="col-8">VAT (7%):</div>
                                    <div class="col-4 text-end">
                                        <span id="summary-vat" class="fw-bold"><?= $model->vat_amount ?></span> บาท
                                    </div>
                                </div>
                                <hr>
                                <div class="row">
                                    <div class="col-8"><strong>ยอดรวมสุทธิ:</strong></div>
                                    <div class="col-4 text-end">
                                        <span id="summary-net" class="fw-bold text-primary h5"><?= $model->net_amount ?></span> บาท
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>


        <div class="card mt-3">
            <div class="card-header bg-light">
                <h6 class="card-title mb-0 font-weight-bold"><i class="fas fa-paperclip text-primary"></i> แนบไฟล์เอกสาร (เลือกได้หลายไฟล์)</h6>
            </div>
            <div class="card-body">
                <input type="file" name="file_doc[]" class="form-control" multiple>
                <small class="text-muted mt-1 d-block"><i class="fas fa-info-circle"></i> สามารถเลือกไฟล์แนบได้ตั้งแต่ตอนเริ่มสร้างใบขอซื้อใหม่ หรือตอนแก้ไข และกดบันทึก</small>
            </div>
        </div>

        <div class="form-group mt-3">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <?php 
                    $currentUser = !Yii::$app->user->isGuest ? Yii::$app->user->identity->username : '';
                    $isApprovedPR = ($model->approve_status == \backend\models\PurchReq::APPROVE_STATUS_APPROVED && !$model->isNewRecord && $currentUser !== 'mcoadmin');
                    ?>
                    <?php if ($isApprovedPR): ?>
                        <div class="alert alert-warning mb-0 py-2 px-3 d-inline-block">
                            <i class="fas fa-lock me-1"></i> <strong>ใบขอซื้อนี้ได้รับการอนุมัติแล้ว:</strong> ไม่สามารถแก้ไขรายละเอียดได้ แต่สามารถแนบไฟล์เอกสารเพิ่มเติมได้ที่ส่วนด้านล่าง
                        </div>
                    <?php elseif (($model->approve_status != 1 && $model->status != 3) || $model->isNewRecord || \Yii::$app->user->can('purchreq/approve')): ?>
                        <?= Html::submitButton($model->isNewRecord ? 'สร้างใบขอซื้อ' : 'บันทึกการแก้ไข', [
                            'class' => $model->isNewRecord ? 'btn btn-success' : 'btn btn-primary'
                        ]) ?>
                    <?php endif; ?>
                </div>
                <?= Html::a('ยกเลิก', ['index'], ['class' => 'btn btn-secondary']) ?>
            </div>
        </div>

        <?php ActiveForm::end(); ?>
        <hr>
        <br/>
        <div class="label">
            <h4>เอกสารแนบ</h4>
        </div>
        <div class="row">
            <div class="col-lg-12">
                <table class="table table-bordered table-striped" style="width: 100%">
                    <thead>
                    <tr>
                        <th style="width: 5%;text-align: center">#</th>
                        <th style="width: 50%;text-align: center">ชื่อไฟล์</th>
                        <th style="width: 10%;text-align: center">ดูเอกสาร</th>
                        <th style="width: 5%;text-align: center">-</th>
                    </tr>
                    </thead>
                    <tbody>
                    <?php if ($model_doc != null): ?>

                        <?php foreach ($model_doc as $key => $value): ?>
                            <tr>
                                <td style="width: 10px;text-align: center"><?= $key + 1 ?></td>
                                <td><?= $value->doc_name ?></td>
                                <td style="text-align: center">
                                    <a href="<?= Yii::$app->request->BaseUrl . '/uploads/purch_req_doc/' . $value->doc_name ?>"
                                       target="_blank" class="btn btn-outline-info btn-sm">
                                        <i class="fas fa-search"></i> ดูเอกสาร
                                    </a>
                                </td>
                                <td style="text-align: center">
                                    <div class="btn btn-danger" data-var="<?= trim($value->doc_name) ?>"
                                         onclick="delete_doc($(this))">ลบ
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
        <br/>
        <?php if (!$model->isNewRecord): ?>
            <form action="<?= Url::to(['purchreq/add-doc-file'], true) ?>" method="post" enctype="multipart/form-data">
                <input type="hidden" name="<?= Yii::$app->request->csrfParam; ?>" value="<?= Yii::$app->request->csrfToken; ?>" />
                <input type="hidden" name="id" value="<?= $model->id ?>">
                <div style="padding: 10px;background-color: lightgrey;border-radius: 5px">
                    <div class="row">
                        <div class="col-lg-12">
                            <label for="">เอกสารแนบ</label>
                            <input type="file" name="file_doc[]" multiple>
                        </div>
                    </div>
                    <br/>
                    <div class="row">
                        <div class="col-lg-12">
                            <button class="btn btn-info">
                                <i class="fas fa-upload"></i> อัพโหลดเอกสารแนบ
                            </button>
                        </div>
                    </div>
                </div>
            </form>
        <?php endif; ?>
        <form id="form-delete-doc-file" action="<?= Url::to(['purchreq/delete-doc-file'], true) ?>" method="post">
            <input type="hidden" name="id" value="<?= $model->id ?>">
            <input type="hidden" class="delete-doc-list" name="doc_delete_list" value="">
        </form>

    </div>

<?php
function isChecked($purch_req_id, $key, $value)
{
    $model = \common\models\PurchReqFoot::find()->where(['purch_req_id' => $purch_req_id, 'footer_id' => $key])->one();
    if ($model) {
        return $model->is_enable == $value ? 'checked' : '';
    } else {
        return '';
    }
}


$script = <<< JS
function delete_doc(e){
    var file_name = e.attr('data-var');
    if(file_name != null){
        if(confirm('คุณต้องการลบไฟล์นี้ใช่หรือไม่?')){
            $(".delete-doc-list").val(file_name);
            $("#form-delete-doc-file").submit();
        }
    }
}
function enableReason(e) {
    var id = $(e).val();
    if(id === 5 || id ==='5'){
        $('#reason-id').prop('readonly', false);
    }else{
        $('#reason-id').prop('readonly', true);
    }
}

function handleExclusiveCheck(checkbox) {
    const name = checkbox.name;
    const checkboxes = document.querySelectorAll('input[name="' + name + '"]');
    checkboxes.forEach(cb => {
        if (cb !== checkbox) cb.checked = false;
    });
}

function fetchVendorVat(vendorId) {
    if (!vendorId) return;
    $.ajax({
        url: 'index.php?r=vendor/get-vat-status',
        type: 'GET',
        data: {id: vendorId},
        success: function(res) {
            if (res && res.is_vat) {
                var currentVat = $('#purchreq-is_vat').val();
                if (!currentVat || currentVat === '') {
                    $('#purchreq-is_vat').val(res.is_vat);
                    $('#purch-req-is-vat').val(res.is_vat);
                    calculateGrandTotal2();
                }
            }
        }
    });
}

function enableVat(e){
    var id = $(e).val();
    if(id != null && id !== ''){
        $("#purch-req-is-vat").val(id);
    }else{
        $("#purch-req-is-vat").val('');
    }
    
    calculateGrandTotal2();
}
function calculateGrandTotal2() {
    var subtotal = 0;
    $('.line-total').each(function() {
        subtotal += parseFloat($(this).val()) || 0;
    });
    
    var purch_req_is_vat =  $("#purch-req-is-vat").val();
    
    var discount = 0;
    var discount_per = parseFloat($('#purch-discount_per').val()) || 0;
    var discount_amount = parseFloat($('#purch-discount_amount').val()) || 0;
    
      if(discount_per > 0){
        discount = subtotal * (discount_per / 100);
    }
    discount = discount + discount_amount;
    
    var afterDiscount = subtotal - discount;
    var vat = 0;
    if(purch_req_is_vat === 1 || purch_req_is_vat =='1'){
        vat = afterDiscount * 0.07; // 7% VAT
    }
    
    var netAmount = afterDiscount + vat;
    
    $('#purchreq-total_amount').val(subtotal.toFixed(2));
    $('#purchreq-vat_amount').val(vat.toFixed(2));
    $('#purchreq-net_amount').val(netAmount.toFixed(2));
    
    // Update summary display
    $('#summary-subtotal').text(subtotal.toFixed(2));
    $('#summary-discount').text(discount.toFixed(2));
    $('#summary-vat').text(vat.toFixed(2));
    $('#summary-net').text(netAmount.toFixed(2));
}
JS;
$this->registerJs($script, static::POS_END);
?>
<script>
function addServiceRemark() {
    var remarkText = "PO Remark:\n" +
        "- Invoice จะต้องออกหลังจากใบสั่งซื้อเท่านั้น\n" +
        "***ขั้นตอนหลังจากได้รับ PO***\n" +
        "1. คู่ดำเนินการเซ็นต์ตอบรับบน PO พร้อมประทับตรายางบริษัท และส่ง email ถึงเจ้าหน้าที่จัดซื้อ ภายใน 3 วันนับจากได้รับ PO\n" +
        "2. กรณีงานจ้างทำของ (Service) กรุณาติดอากรแสตมป์ มูลค่า 1 บาท ต่อ ยอด PO (ก่อน vat) มูลค่า 1,000 บาท หากคำนวณแล้วมีเศษทศนิยม ให้ติดอากรเพิ่มอีก 1 บาท\n" +
        "3. กรณีเลื่อนการส่งมอบสินค้า/บริการ กรุณาแจ้งล่วงหน้า 7 วันก่อนวันกำหนดส่งมอบ (ระบุใน PO) หากแจ้งล่าช้า หลังวันกำหนดส่งมอบบริษัทขอสงวนสิทธิปรับส่งมอบล่าช้า ตามอัตราปรับที่กำหนด\n" +
        "4. กรุณาดำเนินการเอกสารใบส่งมอบงวดงานให้เรียบร้อยก่อนวางบิล\n" +
        "- สำหรับงานไฟฟ้า คู่ค้าจะต้องจัดเตรียม Earth leakage Circuit Breaker (ELCB) portable Panel และส่งรายการอุปกรณ์ให้หน่วยงานซ่อมบำรุงของกลุ่มบริษัท GPSC ตรวจสอบและอนุมัติก่อนเริ่มงาน\n" +
        "- ผู้รับเหมาทุกคนที่เข้าปฏิบัติงานต้องผ่านการอบรมความปลอดภัยของกลุ่มบริษัท GPSC ก่อนเริ่มปฏิบัติงานและต้องมีความตระหนัก โดยให้ความสำคัญในการปฏิบัติงานเพื่อมิให้เกิดอุบัติเหตุร้ายแรง (Major Accident) ที่จะส่งผลกระทบให้เกิดการหยุดชะงักของกระบวนการผลิต (Unplanned Shutdown)\n" +
        "- กลุ่มบริษัท GPSC มีนโยบายในการตรวจวัดแอลกอฮอล์ในร่างกายก่อนเข้าทำงาน ผู้รับเหมาต้องให้ความร่วมมือ";
        
    var noteField = $('#purchreq-note');
    if (noteField.length) {
        var currentVal = noteField.val();
        if (currentVal.trim() !== '') {
            noteField.val(currentVal + '\n\n' + remarkText);
        } else {
            noteField.val(remarkText);
        }
    }
}
</script>

<?php
$currentUser = !Yii::$app->user->isGuest ? Yii::$app->user->identity->username : '';
$isApproved = ($model->approve_status == \backend\models\PurchReq::APPROVE_STATUS_APPROVED && !$model->isNewRecord && $currentUser !== 'mcoadmin') ? 'true' : 'false';
$script_disable = <<< JS
$(document).ready(function() {
    var isApproved = {$isApproved};
    if (isApproved) {
        // Make inputs readonly (not disabled, so they don't break look)
        $('#purch-req-form input:not([type="file"]):not([type="hidden"]), #purch-req-form textarea').prop('readonly', true).css('background-color', '#e9ecef');
        
        // Prevent interacting with selects
        $('#purch-req-form select').css({
            'pointer-events': 'none',
            'background-color': '#e9ecef',
            'touch-action': 'none'
        }).attr('tabindex', '-1').on('mousedown', function(e) { e.preventDefault(); });
        
        $('.select2-container').css('pointer-events', 'none');
        
        // Prevent clicking on checkboxes and radio buttons
        $('#purch-req-form input[type="checkbox"], #purch-req-form input[type="radio"]').on('click', function(e) {
            e.preventDefault();
            return false;
        });
        
        // Hide UI elements that modify the rows
        $('.add-item, .remove-item').hide();
        $('button[onclick="addServiceRemark()"]').hide();
    }
});
JS;
$this->registerJs($script_disable, static::POS_END);
?>