<?php


use yii\helpers\Html;
use yii\widgets\ActiveForm;
use kartik\date\DatePicker;
use kartik\select2\Select2;
use wbraganca\dynamicform\DynamicFormWidget;
use yii\helpers\ArrayHelper;
use backend\models\Purch;
use backend\models\Product;
use yii\helpers\Url;


/* @var $this yii\web\View */
/* @var $model backend\models\Purch */
/* @var $form yii\widgets\ActiveForm */

$model_doc = \common\models\PurchDoc::find()->where(['purch_id' => $model->id])->all();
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
    
    $('.line-product-description[data-index="'+ index + '"]').val(product.description);
    // อัพเดตราคา
    $('.price-input[data-index="' + index + '"]').val(product.price);
    
    // ซ่อน dropdown
    $('.autocomplete-dropdown[data-index="' + index + '"]').hide();
    
    // คำนวณยอดรวม
    calculateLineTotal(index);
}

$(document).on('blur', '.qty-input', function() {
    var val = parseFloat($(this).val()) || 0;
    $(this).val(val.toFixed(3));
});

$(document).on('blur', '.price-input', function() {
    var val = parseFloat($(this).val()) || 0;
    $(this).val(val.toFixed(2));
});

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
$this->registerJs($autocompleteJs);
?>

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
<?php \yii\widgets\Pjax::begin(); ?>
    <div class="purch-form">
        <input type="hidden" id="purch-req-is-vat" value="<?= $model->is_vat ?>">
        <input type="hidden" id="after-save-vat-amount" value="<?= $model->vat_amount ?>">
        <?php $form = ActiveForm::begin([
            'id' => 'purch-form',
            'options' => ['class' => 'form-horizontal', 'enctype' => 'multipart/form-data'],
        ]); ?>

        <?= $form->field($model, 'total_amount')->hiddenInput(['id' => 'purch-total_amount'])->label(false) ?>
        <?= $form->field($model, 'vat_amount')->hiddenInput(['id' => 'purch-vat_amount'])->label(false) ?>
        <?= $form->field($model, 'net_amount')->hiddenInput(['id' => 'purch-net_amount'])->label(false) ?>
        <?= $form->field($model, 'discount_total_amount')->hiddenInput(['id' => 'purch-discount_total_amount'])->label(false) ?>

        <div class="card">
            <div class="card-header">
                <h5 class="card-title mb-0">ข้อมูลใบสั่งซื้อ</h5>
            </div>
            <div class="card-body">
                <div class="row">
                    <div class="col-md-4">
                        <?= $form->field($model, 'purch_no')->textInput([
                            'maxlength' => true,
                            'placeholder' => 'ระบบจะสร้างอัตโนมัติหากไม่ระบุ'
                        ]) ?>
                        <?= $form->field($model, 'rev')->textInput() ?>



                        <?php
                        $allowedVendorData = ArrayHelper::map(\backend\models\Vendor::getAllowedVendors($model->company_id)->all(), 'id', function($v) {
                            return trim((!empty($v->code) ? $v->code . ' ' : '') . $v->name);
                        });
                        if (!empty($model->vendor_id) && !isset($allowedVendorData[$model->vendor_id])) {
                            $currentVendor = \backend\models\Vendor::findOne($model->vendor_id);
                            if ($currentVendor) {
                                $allowedVendorData[$currentVendor->id] = trim((!empty($currentVendor->code) ? $currentVendor->code . ' ' : '') . $currentVendor->name);
                            }
                        }
                        ?>
                        <?= $form->field($model, 'vendor_id')->widget(Select2::className(), [
                            'data' => $allowedVendorData,
                            'options' => ['placeholder' => 'เลือกผู้จําหน่าย', 'id' => 'purch-vendor_id'],
                            'pluginOptions' => [
                                'allowClear' => true
                            ],
                            'pluginEvents' => [
                                "change" => "function() { fetchVendorVat($(this).val()); }",
                            ]
                        ]) ?>
                        <?= $form->field($model, 'currency_id')->widget(Select2::className(), [
                            'data' => ArrayHelper::map(\backend\models\Currency::find()->all(), 'id', 'code'),
                            'options' => ['placeholder' => 'เลือกสกุลเงิน', 'id' => 'purch-currency_id'],
                            'pluginOptions' => [
                                'allowClear' => true
                            ],
                            'pluginEvents' => [
                                'change' => 'function() { updateThbCalculations(); }',
                            ],
                        ]) ?>
                        <?= $form->field($model, 'whd_tax_per')->textInput([
                            'type' => 'number',
                            'min' => 0,
                            'id' => 'purch-tax_per',
                            'value' => $model->isNewRecord ? 0 : $model->whd_tax_per ?? 0,
                            'onChange' => 'calculateGrandTotal2();',
                        ])->label() ?>
                        <?= $form->field($model, 'discount_per')->textInput([
                            'type' => 'number',
                            'min' => 0,
                            'id' => 'purch-discount_per',
                            'onchange' => 'calculateGrandTotal2();',
                            'onkeyup' => 'calculateGrandTotal2();',
                            'oninput' => 'calculateGrandTotal2();',
                        ]) ?>

                        <?= $form->field($model, 'status')->dropDownList([
                            Purch::STATUS_DRAFT => 'ร่าง',
                            Purch::STATUS_ACTIVE => 'ใช้งาน',
                            Purch::STATUS_CANCELLED => 'ยกเลิก',
                        ], ['prompt' => 'เลือกสถานะ']) ?>
                    </div>
                    <div class="col-md-4">
                        <?= $form->field($model, 'purch_date')->widget(DatePicker::class, [
                            'options' => ['placeholder' => 'เลือกวันที่'],
                            'pluginOptions' => [
                                'autoclose' => true,
                                'format' => 'yyyy-mm-dd',
                                'todayHighlight' => true,
                            ]
                        ]) ?>
                        <?php 
                        if ($model->isNewRecord && empty($model->target_shipment_date)) {
                            $model->target_shipment_date = date('Y-m-d');
                        }
                        ?>
                        <?= $form->field($model, 'target_shipment_date')->widget(DatePicker::class, [
                            'options' => ['placeholder' => 'เลือกวันที่คาดว่าจะได้รับสินค้า'],
                            'pluginOptions' => [
                                'autoclose' => true,
                                'format' => 'yyyy-mm-dd',
                                'todayHighlight' => true,
                            ]
                        ]) ?>
                        <?= $form->field($model, 'ref_no')->textInput([
                            'maxlength' => true,
                            'placeholder' => 'REF NO'
                        ]) ?>

                        <!-- ส่วนจัดการชำระเงินมัดจำล่วงหน้า (Advance Payment) -->
                        <div class="card card-outline card-warning p-2 mb-3 bg-light border-warning">
                            <div class="mb-1">
                                <?= $form->field($model, 'is_advance')->checkbox([
                                    'id' => 'purch-is_advance',
                                    'onchange' => 'jQuery("#advance-fields-wrapper").toggle(this.checked);'
                                ])->label('โอนเงินมัดจำ/จ่ายล่วงหน้าก่อนรับสินค้า (Advance Payment)', ['class' => 'font-weight-bold text-dark']) ?>
                            </div>
                            <div id="advance-fields-wrapper" style="<?= $model->is_advance ? '' : 'display: none;' ?>">
                                <?= $form->field($model, 'invoice_no')->textInput([
                                    'placeholder' => 'ระบุเลขที่ใบแจ้งหนี้ / ใบวางบิล / Quotation',
                                    'id' => 'purch-invoice_no'
                                ])->label('เลขที่ใบแจ้งหนี้/ใบวางบิล') ?>
                                <?= $form->field($model, 'payment_due_date')->widget(DatePicker::class, [
                                    'options' => [
                                        'placeholder' => 'เลือกวันที่นัดโอนเงินมัดจำ',
                                        'id' => 'purch-payment_due_date'
                                    ],
                                    'pluginOptions' => [
                                        'autoclose' => true,
                                        'format' => 'yyyy-mm-dd',
                                        'todayHighlight' => true,
                                    ]
                                ])->label('วันที่นัดจ่ายเงิน/โอนมัดจำ') ?>
                                <small class="text-muted d-block mt-n2 mb-2">
                                    <i class="fas fa-info-circle text-warning"></i> ระบบจะแจ้งเตือนไปยังหน้า <strong>ใบสำคัญจ่าย (PV)</strong> เมื่อถึงกำหนดวันนัดโอน
                                </small>
                            </div>
                        </div>
                        <?= $form->field($model, 'exchange_rate')->textInput([
                            'maxlength' => true,
                            'type' => 'number',
                            'min' => 0,
                            'step' => '0.0001',
                            'id' => 'purch-exchange_rate',
                            'onchange' => 'updateThbCalculations();',
                            'onkeyup' => 'updateThbCalculations();',
                            'oninput' => 'updateThbCalculations();',
                        ])->label('อัตราแลกเปลี่ยน') ?>
                        <?= $form->field($model, 'discount_amount')->textInput([
                            'type' => 'number',
                            'min' => 0,
                            'step' => '0.01',
                            'id' => 'purch-discount_amount',
                            'onchange' => 'calculateGrandTotal2();',
                            'onkeyup' => 'calculateGrandTotal2();',
                            'oninput' => 'calculateGrandTotal2();',
                        ]) ?>
                        <?= $form->field($model, 'note')->textarea([
                            'rows' => 4,
                            'placeholder' => 'หมายเหตุ',
                            'id' => 'purch-note'
                        ]) ?>
                        <div class="mb-3" style="margin-top:-10px; margin-bottom:15px;">
                            <button type="button" class="btn btn-sm btn-info" onclick="addServiceRemark()">
                                <i class="fas fa-file-signature"></i> เพิ่มเงื่อนไขงานบริการ (Service)
                            </button>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <?= $form->field($model, 'approve_status')->dropDownList([
                            Purch::APPROVE_STATUS_PENDING => 'รอพิจารณา',
                            Purch::APPROVE_STATUS_APPROVED => 'อนุมัติ',
                            Purch::APPROVE_STATUS_REJECTED => 'ไม่อนุมัติ',
                        ], ['prompt' => 'เลือกสถานะอนุมัติ']) ?>


                        <?= $form->field($model, 'is_vat')->dropDownList([
                            '1' => 'VAT (7%)',
                            '2' => 'NO VAT',
                        ],
                            [
                                'id' => 'purch-is_vat',
                                'onchange' => 'enableVat($(this))',
                            ],) ?>
                        <?= $form->field($model, 'fee_amount')->textInput([
                            'type' => 'number',
                            'min' => 0,
                            'step' => '0.01',

                        ])->label('ค่าธรรมเนียม') ?>
                        <?= $form->field($model, 'whd_tax_amount')->textInput([
                            'readOnly' => true,
                            'id' => 'purch-tax_amount',
                        ])->label() ?>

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
                    'model' => $model->purchLines[0] ?? new \backend\models\PurchLine(),
                    'formId' => 'purch-form',
                    'formFields' => [
                        'product_id',
                        'product_name',
                        'product_description',
                        'doc_ref_no',
//                    'product_description',
                        'qty',
                        'line_price',
                        //'unit',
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
                            <th style="width: 100px;">เลขที่อ้างอิง</th>
                            <th style="width: 100px;">จำนวน</th>
                            <th style="width: 120px;">ราคาต่อหน่วย</th>
                            <th style="width: 120px;">ราคารวม</th>
                            <th style="width: 130px;">รวมยอดเงิน (บาท)</th>
                            <th style="width: 50px;">
                                <button type="button" class="btn btn-success btn-sm add-item">
                                    <i class="fas fa-plus"></i>
                                </button>
                            </th>
                        </tr>
                        </thead>
                        <tbody class="container-items">
                        <?php if (empty($model->purchLines)): ?>
                            <?php $model->purchLines = [new \backend\models\PurchLine()]; ?>
                        <?php endif; ?>
                        <?php foreach ($model->purchLines as $index => $purchLine): ?>
                            <tr class="item">
                                <td class="text-center align-middle">
                                    <span class="item-number"><?= $index + 1 ?></span>
                                </td>
                                <td>
                                    <?php if (!$purchLine->isNewRecord): ?>
                                        <?= Html::activeHiddenInput($purchLine, "[{$index}]id") ?>
                                    <?php endif; ?>

                                    <div class="product-field-container">
                                        <?= Html::activeHiddenInput($purchLine, "[{$index}]product_id", [
                                            'class' => 'product-id-hidden',
                                            'data-index' => $index,
                                        ]) ?>

                                        <?= $form->field($purchLine, "[{$index}]product_name")->textInput([
                                            'class' => 'form-control product-autocomplete',
                                            'placeholder' => 'พิมพ์ชื่อสินค้าหรือรหัสสินค้า...',
                                            'data-index' => $index,
                                            'autocomplete' => 'off'
                                        ])->label(false) ?>

                                        <div class="autocomplete-dropdown" data-index="<?= $index ?>"></div>
                                    </div>
                                </td>
                                <td>
                                    <?= $form->field($purchLine, "[{$index}]product_description")->textarea([
                                        'class' => 'form-control line-product-description',
                                        'data-index' => $index
                                    ])->label(false); ?>
                                </td>
                                <td>
                                    <?= $form->field($purchLine, "[{$index}]doc_ref_no")->label(false); ?>
                                </td>
                                <td>
                                    <?= $form->field($purchLine, "[{$index}]qty")->textInput([
                                        'type' => 'number',
                                        'step' => '0.001',
                                        'min' => '0',
                                        'placeholder' => '0',
                                        'class' => 'form-control qty-input',
                                        'data-index' => $index,
                                        'value' => $purchLine->qty !== null ? number_format($purchLine->qty, 3, '.', '') : '',
                                    ])->label(false) ?>
                                </td>
                                <td>
                                    <?= $form->field($purchLine, "[{$index}]line_price")->textInput([
                                        'type' => 'number',
                                        'step' => '0.01',
                                        'min' => '0',
                                        'placeholder' => '0.00',
                                        'class' => 'form-control price-input',
                                        'data-index' => $index,
                                        'value' => $purchLine->line_price !== null ? number_format($purchLine->line_price, 2, '.', '') : '',
                                    ])->label(false) ?>
                                </td>
                                <td>
                                    <?= $form->field($purchLine, "[{$index}]line_total")->textInput([
                                        'type' => 'number',
                                        'step' => '0.01',
                                        'readonly' => true,
                                        'class' => 'form-control line-total',
                                        'style' => 'background-color: #f8f9fa;',
                                        'data-index' => $index,
                                        'value' => $purchLine->line_total !== null ? number_format($purchLine->line_total, 2, '.', '') : '',
                                    ])->label(false) ?>
                                </td>
                                <td>
                                    <?php
                                    $initRate = \backend\models\StockSum::getEffectiveExchangeRate($model->currency_id, $model->exchange_rate, $model->currency_rate);
                                    $initLineTotal = ($purchLine->line_total !== null && (float)$purchLine->line_total > 0)
                                        ? (float)$purchLine->line_total
                                        : ((float)$purchLine->qty * (float)$purchLine->line_price);
                                    $initLineThb = $initLineTotal * $initRate;
                                    ?>
                                    <input type="text"
                                           readonly
                                           class="form-control line-total-thb text-right"
                                           style="background-color: #eef6ff; text-align: right; font-weight: bold; color: #0d6efd;"
                                           data-index="<?= $index ?>"
                                           value="<?= number_format($initLineThb, 2, '.', ',') ?>">
                                </td>
                                <td class="text-center align-middle" style="text-align: center">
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
                        <div class="row">
                            <div class="col-lg-12">
                                <?= $form->field($model, 'delivery_note')->textInput(['placeholder' => 'Delivery Note']) ?>
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-lg-12">
                                <?= $form->field($model, 'payment_note')->textInput(['placeholder' => 'Payment Note']) ?>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <!-- Right side for summary display -->
                        <div class="card bg-light">
                            <div class="card-body">
                                <?php
                                $initCurrCode = \backend\models\StockSum::getCurrencyCode($model->currency_id);
                                $initUnitLabel = ($initCurrCode === 'THB' || empty($initCurrCode)) ? 'บาท' : $initCurrCode;
                                $initSummaryRate = \backend\models\StockSum::getEffectiveExchangeRate($model->currency_id, $model->exchange_rate, $model->currency_rate);
                                $initNetThb = (float)$model->net_amount * $initSummaryRate;
                                ?>
                                <h6 class="card-title">สรุปยอดเงิน</h6>
                                <div class="row mb-2">
                                    <div class="col-8">ยอดรวม:</div>
                                    <div class="col-4 text-end">
                                        <span id="summary-subtotal" class="fw-bold"><?= $model->total_amount ?></span>
                                        <span class="currency-unit-label"><?= Html::encode($initUnitLabel) ?></span>
                                    </div>
                                </div>
                                <div class="row mb-2">
                                    <div class="col-8">ส่วนลด:</div>
                                    <div class="col-4 text-end">
                                        <span id="summary-discount"
                                              class="fw-bold"><?= number_format($model->discount_total_amount, 2) ?></span> <span class="currency-unit-label"><?= Html::encode($initUnitLabel) ?></span>
                                    </div>
                                </div>
                                <div class="row mb-2">
                                    <div class="col-8">VAT (7%):</div>
                                    <div class="col-4 text-end">
                                        <!--                                        <span id="summary-vat" class="fw-bold">-->
                                        <span>
                                            <input type="number" min="0" step="any" id="summary-vat-amount"
                                                   style="text-align: right; background-color: #e9ecef;" class="form-control"
                                                   name="purch_vat_amount" readonly
                                                   value="<?= $model->vat_amount ?>">
                                            </span>
                                        <!--                                        </span> บาท-->
                                        <!--                                        <span> บาท</span>-->
                                    </div>
                                </div>
                                <div class="row mb-2">
                                    <div class="col-8">TAX <span class="tax-text"></span>:</div>
                                    <div class="col-4 text-end">
                                        <!--                                        <span id="summary-tax" class="fw-bold">0.00</span> บาท-->
                                        <span>
                                            <input type="number" min="0" step="any" id="summary-tax"
                                                   style="text-align: right; background-color: #e9ecef;" class="form-control"
                                                   name="purch_tax_amount" readonly
                                                   value="<?= $model->whd_tax_amount ?>">
                                        </span>
                                    </div>
                                </div>
                                <hr>
                                <div class="row">
                                    <div class="col-8"><strong>ยอดรวมสุทธิ:</strong></div>
                                    <div class="col-4 text-end">
                                        <span id="summary-net"
                                              class="fw-bold text-primary h5"><?= $model->net_amount ?></span> <span class="currency-unit-label"><?= Html::encode($initUnitLabel) ?></span>
                                    </div>
                                </div>
                                <div class="row mt-2 pt-2 border-top" id="summary-thb-row">
                                    <div class="col-8"><strong class="text-success">รวมยอดเงิน (บาท):</strong></div>
                                    <div class="col-4 text-end">
                                        <span id="summary-net-thb"
                                              class="fw-bold text-success h5"><?= number_format($initNetThb, 2) ?></span> บาท
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="row">
            <div class="col-lg-12">
                <div class="card bg-light">
                    <div class="card-body">
                        <h6 class="card-title">ค่ามัดจำ</h6>
                        <div class="row">
                            <div class="col-lg-3">
                                <?php echo $form->field($model, 'is_deposit')->widget(\toxor88\switchery\Switchery::className(), ['options' => ['label' => '', 'class' => 'form-control']])->label(false) ?>
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-lg-3">
                                <label for="">วันที่</label>
                                <?php
                                echo DatePicker::widget([
                                    'name' => 'deposit_date',
                                    'value' => $model_deposit_all != null ? date('Y-m-d', strtotime($model_deposit_all->trans_date)) : date('Y-m-d'),
                                    'type' => DatePicker::TYPE_COMPONENT_PREPEND,
                                    'options' => [''],
                                    'pluginOptions' => [
                                        'autoclose' => true,
                                        'format' => 'yyyy-mm-dd',
                                    ]
                                ]);
                                ?>
                            </div>
                            <div class="col-lg-3">
                                <label for="">จำนวนเงินมัดจำ</label>
                                <input type="number" class="form-control" name="deposit_amount" min="0"
                                       value="<?= $model_deposit_line_all != null ? $model_deposit_line_all->deposit_amount : 0 ?>">
                            </div>
                            <div class="col-lg-3">
                                <label for="">เอกสารแนบ</label>
                                <input type="file" class="form-control" name="deposit_doc">
                            </div>
                            <div class="col-lg-3">
                                <label for="">เอกสารที่แนบแล้ว</label><br/>
                                <?php
                                $deposit_doc_show = '';
                                if ($model_deposit_line_all != null) {
                                    $deposit_doc_show = $model_deposit_line_all->deposit_doc;
                                }
                                ?>
                                <?php if ($deposit_doc_show != ''): ?>
                                    <?php echo Html::a(
                                        'ดูเอกสาร',
                                        Yii::$app->request->baseUrl . '/uploads/purch_doc/' . $deposit_doc_show,
                                        [
                                            'target' => '_blank',
                                            'data-pjax' => '0',
                                        ]
                                    );
                                    ?>
                                <?php endif; ?>
                            </div>
                        </div>
                        <hr>
                        <div class="row">
                            <div class="col-lg-3">
                                <label for="">วันที่รับมัดจำคืน</label>
                                <?php
                                echo DatePicker::widget([
                                    'name' => 'deposit_receive_date',
                                    'value' => $model_deposit_line_all != null ? date('Y-m-d', strtotime($model_deposit_line_all->receive_date)) : date('Y-m-d'),
                                    'type' => DatePicker::TYPE_COMPONENT_PREPEND,
                                    'options' => [''],
                                    'pluginOptions' => [
                                        'autoclose' => true,
                                        'format' => 'yyyy-mm-dd',
                                    ]
                                ]);
                                ?>
                            </div>
                            <div class="col-lg-3">
                                <label for="">จำนวนเงินมัดจำ</label>
                                <?php
                                $rec_amount = 0;
                                if ($model_deposit_line_all != null) {
                                    if ($model_deposit_line_all->receive_doc != null) {
                                        $rec_amount = $model_deposit_line_all->deposit_amount;
                                    }
                                }
                                ?>
                                <input type="number" class="form-control" name="deposit_receive_amount" min="0"
                                       value="<?= $rec_amount ?>">
                            </div>
                            <div class="col-lg-3">
                                <label for="">เอกสารแนบ</label>
                                <input type="file" class="form-control" name="deposit_receive_doc">
                            </div>
                            <div class="col-lg-3">
                                <label for="">เอกสารที่แนบแล้ว</label><br/>
                                <?php
                                $receive_doc_show = '';
                                if ($model_deposit_line_all != null) {
                                    $receive_doc_show = $model_deposit_line_all->receive_doc;
                                }
                                ?>
                                <?php if ($receive_doc_show != ''): ?>
                                    <?php echo Html::a(
                                        'ดูเอกสาร',
                                        Yii::$app->request->baseUrl . '/uploads/purch_doc/' . $receive_doc_show,
                                        [
                                            'target' => '_blank',
                                            'data-pjax' => '0',
                                        ]
                                    );
                                    ?>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>
                            
            
                        <hr>
                        
                    </div>
                </div>
            </div>
        </div>
        <div class="row">
            <div class="col-lg-12">
                <div class="card bg-light">
                    <div class="card-body">
                        <h6 class="card-title">วางบิล Vendor</h6>
                        <br/>
                        <div class="row">
                            <div class="col-lg-3">
                                <label for="">วันที่วางบิล</label>
                                <?php
                                echo DatePicker::widget([
                                    'name' => 'purch_bill_date',
                                    'value' => ($model_purch_vendor_bill != null && !empty($model_purch_vendor_bill->bill_date)) ? date('Y-m-d', strtotime($model_purch_vendor_bill->bill_date)) : date('Y-m-d'),
                                    'type' => DatePicker::TYPE_COMPONENT_PREPEND,
                                    'options' => ['class' => 'vendor-bill-allow-edit'],
                                    'pluginOptions' => [
                                        'autoclose' => true,
                                        'format' => 'yyyy-mm-dd',
                                    ]
                                ]);
                                ?>
                            </div>
                            <div class="col-lg-3">
                                <label for="">วันนัดรับเช็ค</label>
                                <?php
                                echo DatePicker::widget([
                                    'name' => 'purch_vendor_bill_date',
                                    'value' => ($model_purch_vendor_bill != null && !empty($model_purch_vendor_bill->appoinment_date)) ? date('Y-m-d', strtotime($model_purch_vendor_bill->appoinment_date)) : date('Y-m-d'),
                                    'type' => DatePicker::TYPE_COMPONENT_PREPEND,
                                    'options' => ['class' => 'vendor-bill-allow-edit'],
                                    'pluginOptions' => [
                                        'autoclose' => true,
                                        'format' => 'yyyy-mm-dd',
                                    ]
                                ]);
                                ?>
                            </div>
                            <div class="col-lg-3">
                                <label for="">แนบเอกสารใบวางบิล</label>
                                <input type="file" class="form-control" name="purch_vendor_bill_doc">
                            </div>
                            <div class="col-lg-3">
                                <?php if ($model_purch_vendor_bill != null): ?>
                                    <label for="">เอกสารที่แนบแล้ว</label><br/>
                                    <?php
                                   // $url = Yii::$app->request->hostInfo . Yii::$app->request->baseUrl . '/uploads/purch_doc/' . $model_purch_vendor_bill->bill_doc;
                                    echo Html::a(
                                        'ดูเอกสาร',
                                        Yii::$app->request->baseUrl . '/uploads/purch_doc/' . $model_purch_vendor_bill->bill_doc,
                                        [
                                            'target' => '_blank',
                                            'data-pjax' => '0',
                                        ]
                                    );
                                    ?>
                                <?php endif; ?>
                            </div>
                        </div>

                    </div>
                </div>
            </div>
        </div>


        <div class="card mt-3">
            <div class="card-header bg-light">
                <h6 class="card-title mb-0 font-weight-bold"><i class="fas fa-paperclip text-primary"></i> แนบไฟล์เอกสารใบสั่งซื้อ (เลือกได้หลายไฟล์)</h6>
            </div>
            <div class="card-body">
                <div class="row">
                    <div class="col-md-4 mb-2">
                        <label class="font-weight-bold small">PO Acknowledge:</label>
                        <input type="file" name="file_acknowledge_doc[]" class="form-control form-control-sm" multiple>
                    </div>
                    <div class="col-md-4 mb-2">
                        <label class="font-weight-bold small">ใบแจ้งหนี้ / ใบกำกับภาษี / ใบเสร็จ:</label>
                        <input type="file" name="file_invoice_doc[]" class="form-control form-control-sm" multiple>
                    </div>
                    <div class="col-md-4 mb-2">
                        <label class="font-weight-bold small">เอกสารจ่ายเงิน / เอกสารแนบอื่นๆ:</label>
                        <input type="file" name="file_slip_doc[]" class="form-control form-control-sm" multiple>
                    </div>
                </div>
                <small class="text-muted"><i class="fas fa-info-circle"></i> สามารถเลือกไฟล์แนบได้ตั้งแต่ตอนเริ่มสร้างใบสั่งซื้อใหม่ หรือตอนแก้ไข และกดบันทึก</small>
            </div>
        </div>

        <div class="d-flex justify-content-between align-items-center">
            <div>
                <?php 
                $currentUser = !Yii::$app->user->isGuest ? Yii::$app->user->identity->username : '';
                $isApprovedPO = ($model->approve_status == \backend\models\Purch::APPROVE_STATUS_APPROVED && !$model->isNewRecord && $currentUser !== 'mcoadmin');
                ?>
                <?php if ($isApprovedPO): ?>
                    <div class="alert alert-warning mb-2 py-2 px-3 d-inline-block">
                        <i class="fas fa-lock me-1"></i> <strong>ใบสั่งซื้อนี้ได้รับการอนุมัติแล้ว:</strong> รายการสินค้าและยอดเงินถูกล็อค แต่สามารถบันทึกข้อมูลวางบิล Vendor และแนบเอกสารเพิ่มเติมได้
                    </div>
                    <div class="mt-1">
                        <?= Html::submitButton('<i class="fas fa-save me-1"></i> บันทึกข้อมูลวางบิล / เอกสาร', [
                            'class' => 'btn btn-primary'
                        ]) ?>
                    </div>
                <?php elseif ($model->status != 3 || $model->isNewRecord || \Yii::$app->user->can('purch/approve')): ?>
                    <?= Html::submitButton($model->isNewRecord ? 'สร้างใบขอซื้อ' : 'บันทึกการแก้ไข', [
                        'class' => $model->isNewRecord ? 'btn btn-success' : 'btn btn-primary'
                    ]) ?>
                <?php endif; ?>
                <?php if (!$model->isNewRecord && !$isApprovedPO): ?>
                    <label class="ml-3" style="margin-left: 20px; cursor: pointer;">
                        <input type="checkbox" name="save_revise" value="1" style="transform: scale(1.5); margin-right: 5px;">
                        <b>บันทึกเป็น Revise เพื่อเก็บประวัติ (เพิ่มครั้งที่แก้ไข)</b>
                    </label>
                <?php endif; ?>
            </div>
            <?= Html::a('ยกเลิก', ['index'], ['class' => 'btn btn-secondary']) ?>
        </div>
        <br/>

        <?php ActiveForm::end(); ?>

        <hr>
        <br/>
        <div class="form-group mt-3">
            <div class="row">
                <div class="col-lg-4">
                    <div style="padding: 10px;background-color: lightgrey;border-radius: 5px">
                        <div class="row">
                            <div class="col-lg-12">
                                <form action="<?= Url::to(['purch/add-doc-file-new'], true) ?>" method="post"
                                      enctype="multipart/form-data">
                                    <input type="hidden" name="<?= Yii::$app->request->csrfParam; ?>" value="<?= Yii::$app->request->csrfToken; ?>" />
                                    <input type="hidden" name="id" value="<?= $model->id ?>">
                                    <input type="hidden" name="doc_type_id" value="1">
                                    <label for="">เอกสารแนบ PO Acknowledge</label>
                                    <input type="file" name="file_doc[]" multiple>
                                    <div style="height: 10px;"></div>
                                    <div class="row">
                                        <div class="col-lg-12">
                                            <button class="btn btn-info">
                                                <i class="fas fa-upload"></i> อัพโหลดเอกสารแนบ
                                            </button>
                                        </div>
                                    </div>
                                </form>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-lg-4">
                    <div style="padding: 10px;background-color: lightgrey;border-radius: 5px">
                        <div class="row">
                            <div class="col-lg-12">
                                <form action="<?= Url::to(['purch/add-doc-file-new'], true) ?>" method="post"
                                      enctype="multipart/form-data">
                                    <input type="hidden" name="<?= Yii::$app->request->csrfParam; ?>" value="<?= Yii::$app->request->csrfToken; ?>" />
                                    <input type="hidden" name="id" value="<?= $model->id ?>">
                                    <label for="">ประเภทเอกสารแนบ</label>
                                    <select name="doc_type_id" class="form-control" style="margin-bottom: 10px;" onchange="var inp = document.getElementById('po-other-doc-name'); if (this.value === '6') { inp.style.display = 'block'; inp.required = true; inp.focus(); } else { inp.style.display = 'none'; inp.required = false; inp.value = ''; }">
                                        <option value="4">ใบแจ้งหนี้ / ใบวางบิล</option>
                                        <option value="2">ใบกำกับภาษี</option>
                                        <option value="5">ใบเสร็จรับเงิน</option>
                                        <option value="6">อื่นๆ (ระบุ)</option>
                                    </select>
                                    <input type="text" name="other_doc_name" id="po-other-doc-name" class="form-control" placeholder="ระบุชื่อเอกสารที่แนบ..." style="margin-bottom: 10px; display: none;">
                                    <input type="file" name="file_doc[]" multiple>
                                    <div style="height: 10px;"></div>
                                    <div class="row">
                                        <div class="col-lg-12">
                                            <button class="btn btn-info">
                                                <i class="fas fa-upload"></i> อัพโหลดเอกสารแนบ
                                            </button>
                                        </div>
                                    </div>
                                </form>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-lg-4">
                    <div style="padding: 10px;background-color: lightgrey;border-radius: 5px">
                        <div class="row">
                            <div class="col-lg-12">
                                <form action="<?= Url::to(['purch/add-doc-file-new'], true) ?>" method="post"
                                      enctype="multipart/form-data">
                                    <input type="hidden" name="<?= Yii::$app->request->csrfParam; ?>" value="<?= Yii::$app->request->csrfToken; ?>" />
                                    <input type="hidden" name="id" value="<?= $model->id ?>">
                                    <input type="hidden" name="doc_type_id" value="3">
                                    <label for="">เอกสารแนบ เอกสารจ่ายเงิน</label>
                                    <input type="file" name="file_doc[]" multiple>
                                    <div style="height: 10px;"></div>
                                    <div class="row">
                                        <div class="col-lg-12">
                                            <button class="btn btn-info">
                                                <i class="fas fa-upload"></i> อัพโหลดเอกสารแนบ
                                            </button>
                                        </div>
                                    </div>
                                </form>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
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
                        <th style="width: 50%;text-align: center">ประเภทเอกสาร</th>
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
                                <td>
                                    <?php
                                    $docTypeLabel = \backend\helpers\PurchDocType::getTypeById($value->doc_type_id);
                                    if ($value->hasAttribute('description') && !empty($value->description)) {
                                        echo Html::encode($docTypeLabel . ' : ' . $value->description);
                                    } else {
                                        echo Html::encode($docTypeLabel);
                                    }
                                    ?>
                                </td>
                                <td style="text-align: center">
                                    <?php
                                    echo Html::a(
                                        'ดูเอกสาร',
                                        Yii::$app->request->baseUrl . '/uploads/purch_doc/' . $value->doc_name,
                                        [
                                            'target' => '_blank',
                                            'data-pjax' => '0',
                                        ]
                                    );
                                    ?>
                                </td>
                                <td style="text-align: center">
                                    <div class="btn btn-danger" data-value="<?= $model->id ?>"
                                         data-var="<?= trim($value->doc_name) ?>"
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
    </div>
    <form id="form-delete-doc-file" action="<?= Url::to(['purch/delete-doc-file'], true) ?>" method="post">
        <input type="hidden" name="id" value="<?= $model->id ?>">
        <input type="hidden" class="delete-doc-list" name="doc_delete_list" value="">
    </form>
<?php \yii\widgets\Pjax::end(); ?>
<?php
$url_to_delele_file = Url::to(['purch/delete-doc-file'], true);
$script = <<< JS
function delete_doc(e){
    var file_name = e.attr('data-var');
    var id = e.attr('data-value');
    if(id > 0 && file_name != null && confirm('ต้องการลบไฟล์แนบใช่หรือไม่?')){
       $.ajax({
         type: "POST",
         dataType: "html",
         url: "$url_to_delele_file",
         data: {id: id, doc_delete_list: file_name},
         success: function (data) {
             console.log(data);
             location.reload();
         },
         error: function (data) {
             console.log(data);
         }
       })
    }
}

function enableVat(e){
    var id = $(e).val();
    if(id != null && id !== ''){
        $("#purch-req-is-vat").val(id);
    }else{
        $("#purch-req-is-vat").val('');
    }
    calculateGrandTotal();
}

function calculateGrandTotal() {
    var subtotal = 0;
    $('.line-total').each(function() {
        subtotal += parseFloat($(this).val()) || 0;
    });
    
    var discount_per = parseFloat($('#purch-discount_per').val()) || 0;
    var discount_amount_input = parseFloat($('#purch-discount_amount').val()) || 0;
    
    var discount = 0;
    if(discount_per > 0){
        discount = subtotal * (discount_per / 100);
    }
    discount += discount_amount_input;
    
    var afterDiscount = subtotal - discount;
    if(afterDiscount < 0) afterDiscount = 0;
    
    var tax_per = parseFloat($('#purch-tax_per').val()) || 0;
    $(".tax-text").text(tax_per + '%');
    
    var tax_amount = 0;
    if(tax_per > 0){
       tax_amount = afterDiscount * (tax_per / 100);
    }
    
    var isVatVal = $("#purch-is_vat").val() || $("#purch-req-is-vat").val();
    var vat = 0;
    if(isVatVal == 1 || isVatVal == '1'){
        vat = afterDiscount * 0.07;
    }
    
    var netAmount = afterDiscount + vat - tax_amount;
    
    // Update Hidden Fields
    $('#purch-total_amount').val(subtotal.toFixed(2));
    $('#purch-vat_amount').val(vat.toFixed(2));
    $('#purch-net_amount').val(netAmount.toFixed(2));
    $('#purch-discount_total_amount').val(discount.toFixed(2));
    
    // Update Display Fields
    $('#summary-subtotal').text(subtotal.toFixed(2));
    $('#summary-discount').text(discount.toFixed(2));
    
    // Update Inputs in Summary
    $('#summary-vat-amount').val(vat.toFixed(2));
    $('#summary-tax').val(tax_amount.toFixed(2));
    
    $('#summary-net').text(netAmount.toFixed(2));
    
    // Update readonly tax amount field
    $('#purch-tax_amount').val(tax_amount.toFixed(2));

    updateThbCalculations();
}

function getEffectiveExchangeRateJs() {
    var currCode = '';
    var selOption = $('#purch-currency_id option:selected');
    if (selOption.length) {
        currCode = (selOption.text() || '').trim().toUpperCase();
    }
    var isThb = (!currCode || currCode === 'THB' || currCode.indexOf('เลือกสกุลเงิน') !== -1);
    var rate = 1;
    if (!isThb) {
        var inputRate = parseFloat($('#purch-exchange_rate').val());
        if (!isNaN(inputRate) && inputRate > 0) {
            rate = inputRate;
        }
    }
    return {
        code: isThb ? 'THB' : currCode,
        unitLabel: isThb ? 'บาท' : currCode,
        rate: rate
    };
}

function updateThbCalculations() {
    var info = getEffectiveExchangeRateJs();
    $('.currency-unit-label').text(info.unitLabel);

    $('tr.item').each(function() {
        var row = $(this);
        var lineTotal = parseFloat(row.find('.line-total').val()) || 0;
        var lineThb = lineTotal * info.rate;
        row.find('.line-total-thb').val(addCommas(lineThb.toFixed(2)));
    });

    var netAmount = parseFloat($('#purch-net_amount').val());
    if (isNaN(netAmount)) {
        netAmount = parseFloat(($('#summary-net').text() || '').replace(/,/g, '')) || 0;
    }
    var netThb = netAmount * info.rate;
    $('#summary-net-thb').text(addCommas(netThb.toFixed(2)));
}

function calculateGrandTotalManual() {
    var subtotal = 0;
    $('.line-total').each(function() {
        subtotal += parseFloat($(this).val()) || 0;
    });
    
    var discount_per = parseFloat($('#purch-discount_per').val()) || 0;
    var discount_amount_input = parseFloat($('#purch-discount_amount').val()) || 0;
    
    var discount = 0;
    if(discount_per > 0){
        discount = subtotal * (discount_per / 100);
    }
    discount += discount_amount_input;
    
    var afterDiscount = subtotal - discount;
    if(afterDiscount < 0) afterDiscount = 0;
    
    var tax_per = parseFloat($('#purch-tax_per').val()) || 0;
    $(".tax-text").text(tax_per + '%');
    
    // Read manual values or calculate if needed
    var tax_amount = parseFloat($('#summary-tax').val()) || 0;
    if (tax_amount === 0 && tax_per > 0) {
        tax_amount = afterDiscount * (tax_per / 100);
        $('#summary-tax').val(tax_amount.toFixed(2));
    }
    
    var isVatVal = $("#purch-is_vat").val() || $("#purch-req-is-vat").val();
    var vat = parseFloat($('#summary-vat-amount').val()) || 0;
    if (isVatVal == 1 || isVatVal == '1') {
        if (vat === 0 && afterDiscount > 0) {
            vat = afterDiscount * 0.07;
            $('#summary-vat-amount').val(vat.toFixed(2));
        }
    } else if (isVatVal == 2 || isVatVal == '2') {
        vat = 0;
        $('#summary-vat-amount').val('0.00');
    }
    
    var netAmount = afterDiscount + vat - tax_amount;
    
    $('#purch-total_amount').val(subtotal.toFixed(2));
    $('#purch-vat_amount').val(vat.toFixed(2));
    $('#purch-net_amount').val(netAmount.toFixed(2));
    $('#purch-discount_total_amount').val(discount.toFixed(2));
    
    $('#summary-subtotal').text(subtotal.toFixed(2));
    $('#summary-discount').text(discount.toFixed(2));
    $('#summary-net').text(netAmount.toFixed(2));
    
    $('#purch-tax_amount').val(tax_amount.toFixed(2));
    updateThbCalculations();
}

// Aliases for compatibility with existing onchange handlers
function calculateGrandTotal2() {
    calculateGrandTotal();
}
function calculateGrandTotal3() {
    calculateGrandTotalManual();
}

function calculateLineTotal(index) {
    var qty = parseFloat($('.qty-input[data-index="' + index + '"]').val()) || 0;
    var price = parseFloat($('.price-input[data-index="' + index + '"]').val()) || 0;
    var total = qty * price;
    $('.line-total[data-index="' + index + '"]').val(total.toFixed(2));
    calculateGrandTotal();
}

$(document).ready(function() {
    // Initial calculation on load
    calculateGrandTotalManual();

    $(document).on('change keyup input', '.qty-input, .price-input', function() {
        var index = $(this).attr('data-index');
        calculateLineTotal(index);
    });

    $(document).on('change keyup input', '#purch-currency_id, #purch-exchange_rate', function() {
        updateThbCalculations();
    });

    $(".dynamicform_wrapper").on("afterDelete", function(e) {
        calculateGrandTotal();
    });
    
    $(".dynamicform_wrapper").on("afterInsert", function(e, item) {
        updateThbCalculations();
    });
});

function addCommas(nStr) {
    nStr += '';
    x = nStr.split('.');
    x1 = x[0];
    x2 = x.length > 1 ? '.' + x[1] : '';
    var rgx = /(\d+)(\d{3})/;
    while (rgx.test(x1)) {
        x1 = x1.replace(rgx, '$1' + ',' + '$2');
    }
    return x1 + x2;
}

function fetchVendorVat(vendorId) {
    if (!vendorId) return;
    $.ajax({
        url: 'index.php?r=vendor/get-vat-status',
        type: 'GET',
        data: {id: vendorId},
        success: function(res) {
            if (res && res.is_vat) {
                var currentVat = $('#purch-is_vat').val();
                if (!currentVat || currentVat === '') {
                    $('#purch-is_vat').val(res.is_vat);
                    $('#purch-req-is-vat').val(res.is_vat);
                    calculateGrandTotal();
                }
            }
        }
    });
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
        "- สำหรับงานไฟฟ้า คู่ค้าจะต้องจัดเตรียมและส่งรายการอุปกรณ์ให้หน่วยงานตรวจสอบและอนุมัติก่อนเริ่มงาน\n" +
        "- ผู้รับเหมาทุกคนที่เข้าปฏิบัติงานต้องผ่านการอบรมความปลอดภัยก่อนเริ่มปฏิบัติงาน\n";
        
    var noteField = $('#purch-note');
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
$isApproved = ($model->approve_status == \backend\models\Purch::APPROVE_STATUS_APPROVED && !$model->isNewRecord && $currentUser !== 'mcoadmin') ? 'true' : 'false';
$script_disable = <<< JS
$(document).ready(function() {
    var isApproved = {$isApproved};
    if (isApproved) {
        // Selector for fields allowed to be edited for billing & deposit collection after approval
        var allowedInputs = 'input[name="purch_bill_date"], input[name="purch_vendor_bill_date"], input[name="purch_vendor_bill_doc"], input[name="deposit_receive_date"], input[name="deposit_receive_amount"], input[name="deposit_receive_doc"]';

        // Make inputs readonly (not disabled, so they still POST), except allowed billing/deposit fields
        $('#purch-form input:not([type="file"]):not([type="hidden"]), #purch-form textarea')
            .not(allowedInputs)
            .prop('readonly', true)
            .css('background-color', '#e9ecef');
        
        // Prevent interacting with selects
        $('#purch-form select').css({
            'pointer-events': 'none',
            'background-color': '#e9ecef',
            'touch-action': 'none'
        }).attr('tabindex', '-1').on('mousedown', function(e) { e.preventDefault(); });
        
        $('.select2-container').css('pointer-events', 'none');
        
        // Prevent clicking on checkboxes and radio buttons
        $('#purch-form input[type="checkbox"], #purch-form input[type="radio"]').on('click', function(e) {
            e.preventDefault();
            return false;
        });
        
        // Hide UI elements that modify the rows (items, quantity, price)
        $('.add-item, .remove-item').hide();
        $('button[onclick="addServiceRemark()"]').hide();
        
        // Hide save revise option
        $('input[name="save_revise"]').closest('label').hide();
        
        // Dim switchery if exists
        setTimeout(function(){
            $('.switchery').css({'pointer-events': 'none', 'opacity': '0.5'});
        }, 500);
    }
});
JS;
$this->registerJs($script_disable, static::POS_END);
?>
