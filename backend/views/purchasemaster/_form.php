<?php

use kartik\date\DatePicker;
use yii\helpers\Html;
use yii\widgets\ActiveForm;
use yii\helpers\Url;

/** @var yii\web\View $this */
/** @var backend\models\PurchaseMaster $model */
/** @var yii\widgets\ActiveForm $form */

$this->registerCss("
.table-details {
    font-size: 0.9rem;
}
.table-details th {
    background-color: #f8f9fa;
    font-weight: 600;
}
.autocomplete-suggestions {
    border: 1px solid #d4d4d4;
    background: #fff;
    overflow: auto;
    max-height: 200px;
    position: absolute;
    z-index: 9999;
}
.autocomplete-suggestion {
    padding: 5px 10px;
    cursor: pointer;
}
.autocomplete-suggestion:hover {
    background: #e8e8e8;
}
.bg-blue-light {
    background-color: #e3f2fd !important;
}
#detail-table th {
    white-space: nowrap;
    padding: 12px 10px !important;
    vertical-align: middle;
}
#detail-table td {
    white-space: nowrap;
    padding: 0 !important;
    vertical-align: middle;
}
#detail-table td .btn {
    margin: 2px;
}
#detail-table input.form-control {
    width: 100%;
    border: none !important;
    border-radius: 0 !important;
    margin: 0 !important;
    height: 38px;
    box-shadow: none !important;
    background-color: transparent;
}
#detail-table input.form-control:focus {
    outline: none;
    background-color: #fff;
    box-shadow: inset 0 0 0 1px #007bff !important;
}
");
$model_doc = \common\models\PurchNonePrDoc::find()->where(['purchase_master_id' => $model->id])->all();

$isCancelled = ($model->status == \backend\models\PurchaseMaster::STATUS_CANCELLED);
$canEditTax = ($model->isNewRecord || !$isCancelled);

$urlSearchProduct = Url::to(['search-product']);
$urlGetVendor = Url::to(['get-vendor']);
$urlGetPaymentDays = Url::to(['get-payment-days']);

$this->registerJs(<<<JS
var detailRowIndex = 0;

// เพิ่มแถวรายละเอียด
function addDetailRow() {
    // Determine the next index based on existing rows to avoid skipping indices
    var maxIndex = -1;
    $('.detail-row').each(function() {
        var idx = parseInt($(this).data('index'));
        if (idx > maxIndex) maxIndex = idx;
    });
    detailRowIndex = maxIndex + 1;

    var row = `
        <tr class='detail-row' data-index='` + detailRowIndex + `'>
            <td class='text-center'></td>
            <td>
                <input type='text' class='form-control form-control-sm product-autocomplete' 
                    name='PurchaseDetail[` + detailRowIndex + `][stkcod]' 
                    data-index='` + detailRowIndex + `'
                    placeholder='รหัสสินค้า'>
            </td>
            <td>
                <input type='text' class='form-control form-control-sm' 
                    name='PurchaseDetail[` + detailRowIndex + `][stkdes]' 
                    placeholder='รายละเอียด'>
            </td>
            <td>
                <input type='number' step='0.001' class='form-control form-control-sm text-right qty-input' 
                    name='PurchaseDetail[` + detailRowIndex + `][uqnty]' 
                    value='0.000'>
            </td>
            <td>
                <input type='number' step='0.01' class='form-control form-control-sm text-right price-input' 
                    name='PurchaseDetail[` + detailRowIndex + `][unitpr]' 
                    value='0.00'>
            </td>
            <td>
                <input type='text' class='form-control form-control-sm' 
                    name='PurchaseDetail[` + detailRowIndex + `][disc]' 
                    placeholder='10% หรือ 100'>
            </td>
            <td>
                <input type='number' step='0.01' class='form-control form-control-sm text-right amount-input' 
                    name='PurchaseDetail[` + detailRowIndex + `][amount]' 
                    value='0' readonly>
            </td>
            <td class='text-center align-middle'>
                <input type='hidden' name='PurchaseDetail[` + detailRowIndex + `][has_vat]' value='0'>
                <input type='checkbox' class='has-vat-checkbox' name='PurchaseDetail[` + detailRowIndex + `][has_vat]' value='1' checked title='คิด VAT'>
            </td>
            <td class='text-center align-middle'>
                <select class='form-control form-control-sm text-center line-tax-percent' name='PurchaseDetail[` + detailRowIndex + `][tax_percent]' style='min-width: 75px;'>
                    <option value='0'>ไม่มี</option>
                    <option value='1'>1%</option>
                    <option value='2'>2%</option>
                    <option value='3'>3%</option>
                    <option value='5'>5%</option>
                </select>
            </td>
            <td class='text-center'>
                <button type='button' class='btn btn-danger btn-sm btn-remove-row'>
                    <i class='fas fa-trash'></i>
                </button>
            </td>
        </tr>
    `;
    
    $('#detail-table tbody').append(row);
    updateRowNumbers();
    initAutocomplete();
}

// Event listener for Add Row button
$(document).on('click', '.btn-add-row', function() {
    addDetailRow();
});

// ลบแถว
$(document).on('click', '.btn-remove-row', function() {
    $(this).closest('tr').remove();
    updateRowNumbers();
    calculateTotal(true);
});

function updateRowNumbers() {
    $('#detail-table tbody tr').each(function(index) {
        $(this).find('td:first').text(index + 1);
    });
}

// คำนวณยอดเงินในแต่ละแถว
$(document).on('input', '.qty-input, .price-input', function() {
    var row = $(this).closest('tr');
    var qty = parseFloat(row.find('.qty-input').val()) || 0;
    var price = parseFloat(row.find('.price-input').val()) || 0;
    var amount = qty * price;
    
    row.find('.amount-input').val(amount.toFixed(2));
    calculateTotal(true);
});

$(document).on('blur', '.qty-input', function() {
    var val = parseFloat($(this).val()) || 0;
    $(this).val(val.toFixed(3));
});

$(document).on('blur', '.price-input', function() {
    var val = parseFloat($(this).val()) || 0;
    $(this).val(val.toFixed(2));
});

// คำนวณยอดรวมทั้งหมด
function calculateTotal(recalcTax) {
    if (typeof recalcTax === 'undefined') {
        recalcTax = false;
    }
    var subtotal = 0;
    var vatableSubtotal = 0;
    var totalItemTax = 0;
    var hasLineTax = false;
    
    $('.detail-row').each(function() {
        var rowAmount = parseFloat($(this).find('.amount-input').val()) || 0;
        subtotal += rowAmount;
        var hasVat = $(this).find('.has-vat-checkbox').is(':checked');
        if (hasVat) {
            vatableSubtotal += rowAmount;
        }
        var lineTaxPer = parseFloat($(this).find('.line-tax-percent').val()) || 0;
        if (lineTaxPer > 0) {
            hasLineTax = true;
            totalItemTax += (rowAmount * lineTaxPer) / 100;
        }
    });
    
    var discount = parseFloat($('#purchasemaster-disc').val()) || 0;
    var afterDiscount = subtotal - discount;
    if (afterDiscount < 0) afterDiscount = 0;

    // คำนวณสัดส่วนส่วนลดสำหรับยอดที่มี VAT (ถ้ามีส่วนลดท้ายบิล)
    var vatableAfterDiscount = vatableSubtotal;
    var discountRatio = 1;
    if (subtotal > 0 && discount > 0) {
        discountRatio = (subtotal - discount) / subtotal;
        vatableAfterDiscount = vatableSubtotal * discountRatio;
    }
    if (vatableAfterDiscount < 0) vatableAfterDiscount = 0;

    var vatPercent = parseFloat($('#purchasemaster-vat_percent').val()) || 0;
    var taxPercent = parseFloat($('#purchasemaster-tax_percent').val()) || 0;
    
    var vatAmount = (vatableAfterDiscount * vatPercent) / 100;
    
    $('#purchasemaster-vatpr0').val(vatableAfterDiscount.toFixed(2));
    $('#purchasemaster-vat_amount').val(vatAmount.toFixed(2));

    // หากมีการเลือกหัก ณ ที่จ่ายในระดับรายการสินค้า ให้คำนวณยอด TAX รวมจากแต่ละรายการ
    if (hasLineTax) {
        var calculatedLineTax = totalItemTax * discountRatio;
        if (calculatedLineTax < 0) calculatedLineTax = 0;
        $('#purchasemaster-tax_amount').val(calculatedLineTax.toFixed(2));
    } else if (recalcTax) {
        var taxAmount = (afterDiscount * taxPercent) / 100;
        if (taxAmount < 0) taxAmount = 0;
        $('#purchasemaster-tax_amount').val(taxAmount.toFixed(2));
    }
    
    calculateGrandTotal();
    
    $('#display-subtotal').text(afterDiscount.toFixed(2));
}

// คำนวณยอดสุทธิสุดท้าย (Grand Total) แยกออกมาเพื่อให้เรียกใช้ตอนคีย์ VAT/TAX เองได้
function calculateGrandTotal() {
    var subtotal = 0;
    $('.amount-input').each(function() {
        subtotal += parseFloat($(this).val()) || 0;
    });
    var discount = parseFloat($('#purchasemaster-disc').val()) || 0;
    var afterDiscount = subtotal - discount;
    if (afterDiscount < 0) afterDiscount = 0;
    
    var vatAmount = parseFloat($('#purchasemaster-vat_amount').val()) || 0;
    if (vatAmount < 0) {
        vatAmount = 0;
        $('#purchasemaster-vat_amount').val('0.00');
    }

    var taxAmount = parseFloat($('#purchasemaster-tax_amount').val()) || 0;
    if (taxAmount < 0) {
        taxAmount = 0;
        $('#purchasemaster-tax_amount').val('0.00');
    }
    
    var total = afterDiscount + vatAmount - taxAmount;
    if (total < 0) {
        total = 0;
    }
    
    $('#purchasemaster-total_amount').val(total.toFixed(2));
    $('#display-total').text(total.toFixed(2));
}

$(document).on('change', '.has-vat-checkbox, .line-tax-percent', function() {
    calculateTotal(false);
});

$(document).on('input', '#purchasemaster-disc', function() {
    calculateTotal(true);
});

$(document).on('input', '#purchasemaster-vat_percent', function() {
    calculateTotal(false);
});

$(document).on('input', '#purchasemaster-tax_percent', function() {
    calculateTotal(true);
});

$(document).on('input change blur', '#purchasemaster-vat_amount, #purchasemaster-tax_amount', function() {
    var taxVal = parseFloat($('#purchasemaster-tax_amount').val()) || 0;
    if (taxVal < 0) {
        $('#purchasemaster-tax_amount').val('0.00');
    }
    calculateGrandTotal();
});

// Autocomplete สำหรับสินค้า
function initAutocomplete() {
    $('.product-autocomplete').each(function() {
        var input = $(this);
        var index = input.data('index');
        var suggestionsDiv = $('<div class="autocomplete-suggestions"></div>');
        input.after(suggestionsDiv);
        suggestionsDiv.hide();
        
        input.on('input', function() {
            var query = $(this).val();
            
            if (query.length < 2) {
                suggestionsDiv.hide();
                return;
            }
            
            $.ajax({
                url: '$urlSearchProduct',
                data: { q: query },
                dataType: 'json',
                success: function(data) {
                    suggestionsDiv.empty();
                    
                    if (data.length > 0) {
                        $.each(data, function(i, item) {
                            var div = $('<div class="autocomplete-suggestion"></div>')
                                .text(item.code + ' - ' + item.name)
                                .data('item', item);
                            suggestionsDiv.append(div);
                        });
                        suggestionsDiv.show();
                    } else {
                        suggestionsDiv.hide();
                    }
                }
            });
        });
        
        suggestionsDiv.on('click', '.autocomplete-suggestion', function() {
            var item = $(this).data('item');
            var row = input.closest('tr');
            
            row.find('input[name*="[stkcod]"]').val(item.code);
            row.find('input[name*="[stkdes]"]').val(item.name);
            row.find('input[name*="[unitpr]"]').val(item.price || 0);
            
            suggestionsDiv.hide();
            
            // คำนวณยอดเงิน
            row.find('.qty-input').trigger('input');
        });
        
        $(document).on('click', function(e) {
            if (!$(e.target).closest('.product-autocomplete, .autocomplete-suggestions').length) {
                $('.autocomplete-suggestions').hide();
            }
        });
    });
}

// เริ่มต้น
$(document).ready(function() {
    // ถ้ามีรายละเอียดอยู่แล้ว (กรณี update)
    var existingRows = $('#detail-table tbody tr').length;
    if (existingRows > 0) {
        detailRowIndex = existingRows;
    }
    
    // เพิ่มแถวเริ่มต้น 1 แถว (กรณี create)
    if (existingRows === 0) {
        for (var i = 0; i < 1; i++) {
            addDetailRow();
        }
    }

    // ดึงข้อมูลผู้ขายเมื่อมีการเลือก
    $('#purchasemaster-supcod').on('change', function() {
        var vendorId = $(this).val();
        if (vendorId) {
            $.ajax({
                url: '$urlGetVendor',
                data: { id: vendorId },
                dataType: 'json',
                success: function(data) {
                    if (data) {
                        $('#purchasemaster-supnam').val(data.name);
                        $('#purchasemaster-addr01').val(data.addr01);
                        $('#purchasemaster-addr02').val(data.addr02);
                        $('#purchasemaster-addr03').val(data.addr03);
                        $('#purchasemaster-zipcod').val(data.zipcod);
                        $('#purchasemaster-telnum').val(data.telnum);
                        $('#purchasemaster-taxid').val(data.taxid);
                        $('#purchasemaster-orgnum').val(data.orgnum);

                        // อัพเดตข้อมูลธนาคารและที่อยู่แสดงในหน้าจอ
                        var bankInfo = [];
                        if (data.bank_name) bankInfo.push(data.bank_name);
                        if (data.bank_branch) bankInfo.push('สาขา ' + data.bank_branch);
                        if (data.account_num) bankInfo.push('เลขที่ ' + data.account_num);
                        if (data.account_name) bankInfo.push('(' + data.account_name + ')');
                        $('#vendor-bank-display').text(bankInfo.length > 0 ? bankInfo.join(' ') : '-');

                        var addrDisplay = [data.addr01, data.addr02, data.addr03, data.zipcod].filter(Boolean).join(' ');
                        $('#vendor-address-display').text(addrDisplay || (data.full_address || '-'));
                    }
                }
            });
        } else {
            $('#purchasemaster-supnam').val('');
            $('#purchasemaster-addr01').val('');
            $('#purchasemaster-addr02').val('');
            $('#purchasemaster-addr03').val('');
            $('#purchasemaster-zipcod').val('');
            $('#purchasemaster-telnum').val('');
            $('#purchasemaster-taxid').val('');
            $('#purchasemaster-orgnum').val('');
            $('#vendor-bank-display').text('-');
            $('#vendor-address-display').text('-');
        }
    });
    
    // คำนวณวันครบกำหนด
    function calculateDueDate() {
        var termId = $('#purchasemaster-paytrm').val();
        var docDate = $('#purchasemaster-docdat').val();
        
        console.log('Calculating due date for term: ' + termId + ', date: ' + docDate);
        
        if (termId && docDate) {
            $.ajax({
                url: '$urlGetPaymentDays',
                data: { id: termId },
                dataType: 'json',
                success: function(days) {
                    console.log('Payment days received: ' + days);
                    if (days !== undefined && days !== null) {
                        var parts = docDate.split('-');
                        if (parts.length === 3) {
                            var date = new Date(parts[0], parts[1] - 1, parts[2]);
                            date.setDate(date.getDate() + parseInt(days));
                            
                            var year = date.getFullYear();
                            var month = ('0' + (date.getMonth() + 1)).slice(-2);
                            var day = ('0' + date.getDate()).slice(-2);
                            
                            var calculatedDate = year + '-' + month + '-' + day;
                            console.log('Calculated due date: ' + calculatedDate);
                            $('#purchasemaster-duedat').val(calculatedDate);
                        }
                    }
                },
                error: function(err) {
                    console.error('Error fetching payment days:', err);
                }
            });
        }
    }

    $(document).on('change', '#purchasemaster-paytrm, #purchasemaster-docdat', function() {
        calculateDueDate();
    });

    initAutocomplete();
    calculateTotal();
    calculateGrandTotal();
    calculateDueDate();
});
JS
);
?>

<div class="purchase-master-form">
    <!-- Flash Messages -->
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
    <?php $form = ActiveForm::begin([
        'id' => 'purchase-form',
        'options' => ['class' => 'form-horizontal','enctype' => 'multipart/form-data'],
    ]); ?>

    <?= $form->errorSummary($model) ?>

    <div class="row">
        <div class="col-md-12">
            <div class="card">
                <div class="card-body">
                    <div class="row">
                        <!-- Left Column -->
                        <div class="col-md-6">
                            <div class="form-group row mb-2">
                                <label class="col-sm-4 col-form-label">แผนก</label>
                                <div class="col-sm-8">
                                    <?= $form->field($model, 'department_id')->widget(\kartik\select2\Select2::className(),[
                                        'data'=>\yii\helpers\ArrayHelper::map(\backend\models\Department::find()->all(),'id','name'),
                                        'options'=>['placeholder'=>'เลือกแผนก'],
                                        'pluginOptions' => ['allowClear' => true]
                                    ])->label(false) ?>
                                </div>
                            </div>
                            <div class="form-group row mb-2">
                                <label class="col-sm-4 col-form-label">รหัสผู้จำหน่าย</label>
                                <div class="col-sm-8">
                                    <?php
                                    $allowedVendorList = \yii\helpers\ArrayHelper::map(\backend\models\Vendor::getAllowedVendors($model->company_id)->all(), 'id', function($v) {
                                        return $v->code . ' ' . $v->name;
                                    });
                                    $resolvedVendor = $model->getVendor();
                                    if ($resolvedVendor) {
                                        if (!isset($allowedVendorList[$resolvedVendor->id])) {
                                            $allowedVendorList[$resolvedVendor->id] = $resolvedVendor->code . ' ' . $resolvedVendor->name;
                                        }
                                        if (empty($model->supcod) || !is_numeric($model->supcod)) {
                                            $model->supcod = (string)$resolvedVendor->id;
                                        }
                                    }
                                    ?>
                                    <?= $form->field($model, 'supcod')->widget(\kartik\select2\Select2::className(),[
                                        'data' => $allowedVendorList,
                                        'options'=>['placeholder'=>'เลือกรหัสผู้ขาย'],
                                        'pluginOptions' => ['allowClear' => true]
                                    ])->label(false) ?>
                                </div>
                            </div>
                            <div class="form-group row mb-2">
                                <label class="col-sm-4 col-form-label">ชื่อผู้จำหน่าย</label>
                                <div class="col-sm-8">
                                    <?= $form->field($model, 'supnam')->textInput(['readonly'=>'readonly', 'placeholder'=>'ดึงมาจากฐานข้อมูลผู้ขาย'])->label(false) ?>
                                </div>
                            </div>
                            
                            <div style="display: none;">
                                <?= $form->field($model, 'addr01')->hiddenInput()->label(false) ?>
                                <?= $form->field($model, 'addr02')->hiddenInput()->label(false) ?>
                                <?= $form->field($model, 'addr03')->hiddenInput()->label(false) ?>
                                <?= $form->field($model, 'zipcod')->hiddenInput()->label(false) ?>
                                <?= $form->field($model, 'telnum')->hiddenInput()->label(false) ?>
                                <?= $form->field($model, 'orgnum')->hiddenInput()->label(false) ?>
                            </div>

                            <div class="form-group row mb-2">
                                <label class="col-sm-4 col-form-label">เลขผู้เสียภาษี</label>
                                <div class="col-sm-8">
                                    <?= $form->field($model, 'taxid')->textInput(['placeholder'=>'เลขประจำตัวผู้เสียภาษี', 'class' => 'form-control form-control-sm'])->label(false) ?>
                                </div>
                            </div>

                            <?php
                            $initVendor = $model->getVendor();
                            $initBankText = '-';
                            if ($initVendor) {
                                $bArr = [];
                                if (!empty($initVendor->bank_name)) $bArr[] = $initVendor->bank_name;
                                if (!empty($initVendor->bank_branch)) $bArr[] = 'สาขา ' . $initVendor->bank_branch;
                                if (!empty($initVendor->account_num)) $bArr[] = 'เลขที่ ' . $initVendor->account_num;
                                if (!empty($initVendor->account_name)) $bArr[] = '(' . $initVendor->account_name . ')';
                                if (!empty($bArr)) $initBankText = implode(' ', $bArr);
                            }
                            $initAddrText = $model->getVendorFullAddress();
                            if (empty($initAddrText)) $initAddrText = '-';
                            ?>
                            <div class="form-group row mb-2">
                                <label class="col-sm-4 col-form-label text-muted small">ที่อยู่ผู้จำหน่าย</label>
                                <div class="col-sm-8">
                                    <div id="vendor-address-display" class="form-control-plaintext small text-secondary bg-light px-2 py-1 border rounded" style="min-height: 32px;">
                                        <?= Html::encode($initAddrText) ?>
                                    </div>
                                </div>
                            </div>
                            <div class="form-group row mb-2">
                                <label class="col-sm-4 col-form-label text-muted small">ข้อมูลธนาคาร</label>
                                <div class="col-sm-8">
                                    <div id="vendor-bank-display" class="form-control-plaintext small text-primary bg-light px-2 py-1 border rounded font-weight-bold" style="min-height: 32px;">
                                        <i class="fas fa-university me-1"></i> <?= Html::encode($initBankText) ?>
                                    </div>
                                </div>
                            </div>
                        </div>

                         <!-- Right Column -->
                        <div class="col-md-6">
                            <div class="form-group row mb-2">
                                <label class="col-sm-4 col-form-label">เลขที่บิล</label>
                                <div class="col-sm-8">
                                    <?= $form->field($model, 'refnum')->textInput(['placeholder'=>'กรอกข้อมูลเอง'])->label(false) ?>
                                </div>
                            </div>
                            <div class="form-group row mb-2">
                                <label class="col-sm-4 col-form-label">วันที่บิล</label>
                                <div class="col-sm-8">
                                    <?= $form->field($model, 'docdat')->input('date')->label(false) ?>
                                </div>
                            </div>
                            <div class="form-group row mb-2">
                                <label class="col-sm-4 col-form-label">JOB No.</label>
                                <div class="col-sm-8">
                                    <?php
                                    $session_company_id = Yii::$app->session->get('company_id');
                                    $job_query = \backend\models\Job::find();
                                    if ($session_company_id != 100) {
                                        $job_query->andWhere(['company_id' => $session_company_id]);
                                    }
                                    ?>
                                    <?= $form->field($model, 'job_no')->widget(\kartik\select2\Select2::className(),[
                                        'data'=>\yii\helpers\ArrayHelper::map($job_query->all(),'id', function($model) {
                                            return $model->job_no . ' - ' . $model->getCustomerName();
                                        }),
                                        'options'=>['placeholder'=>'ดึงมาจากฐานข้อมูลใบงาน'],
                                        'pluginOptions' => ['allowClear' => true]
                                    ])->label(false) ?>
                                </div>
                            </div>
                            
                            <div class="form-group row mb-2">
                                <label class="col-sm-4 col-form-label">เครดิต</label>
                                <div class="col-sm-8">
                                    <?php
                                    $paymentTermsData = \yii\helpers\ArrayHelper::map(\backend\models\Paymentterm::find()->all(), 'id', 'name');
                                    // If model has a custom text paytrm that is not in the terms list, include it in data options
                                    if (!empty($model->paytrm) && !isset($paymentTermsData[$model->paytrm])) {
                                        $paymentTermsData[$model->paytrm] = $model->paytrm;
                                    }
                                    ?>
                                    <?= $form->field($model, 'paytrm')->widget(\kartik\select2\Select2::className(),[
                                        'data' => $paymentTermsData,
                                        'options' => ['placeholder' => 'เลือก หรือพิมพ์ระบุเอง (Other)'],
                                        'pluginOptions' => [
                                            'allowClear' => true,
                                            'tags' => true
                                        ]
                                    ])->label(false) ?>
                                </div>
                            </div>
                            <div class="form-group row mb-2">
                                <label class="col-sm-4 col-form-label">วันครบกำหนด</label>
                                <div class="col-sm-8">
                                    <?= $form->field($model, 'duedat')->textInput(['readonly' => true, 'placeholder'=>'คำนวณจากเครดิต'])->label(false) ?>
                                </div>
                            </div>
                            
                            <!-- ตัวเลือก Advance สำหรับ None PR -->
                            <div class="card card-outline card-warning p-2 mb-2 bg-light border-warning">
                                <?= Html::activeHiddenInput($model, 'is_advance', ['id' => 'npr-is_advance']) ?>
                                <div class="d-flex flex-wrap align-items-center mb-1" style="gap: 16px;">
                                    <label class="mb-0 font-weight-bold text-dark" style="cursor: pointer;">
                                        <input type="checkbox" id="npr-adv-full" value="2" <?= (int)$model->is_advance === 2 ? 'checked' : '' ?>
                                               onchange="if(this.checked){$('#npr-adv-deposit').prop('checked',false);$('#npr-is_advance').val(2);}else{$('#npr-is_advance').val($('#npr-adv-deposit').is(':checked')?1:0);}$('#npr-advance-due-wrap').toggle($('#npr-is_advance').val()!=0);">
                                        จ่ายเงินล่วงหน้า/ยังไม่ได้รับสินค้า (Advance)
                                    </label>
                                    <label class="mb-0 font-weight-bold text-dark" style="cursor: pointer;">
                                        <input type="checkbox" id="npr-adv-deposit" value="1" <?= (int)$model->is_advance === 1 ? 'checked' : '' ?>
                                               onchange="if(this.checked){$('#npr-adv-full').prop('checked',false);$('#npr-is_advance').val(1);}else{$('#npr-is_advance').val($('#npr-adv-full').is(':checked')?2:0);}$('#npr-advance-due-wrap').toggle($('#npr-is_advance').val()!=0);">
                                        จ่ายเงินล่วงหน้า/มัดจำ (Advance)
                                    </label>
                                </div>
                                <div id="npr-advance-due-wrap" style="<?= !empty($model->is_advance) ? '' : 'display: none;' ?>">
                                    <label class="small text-danger font-weight-bold mb-1">วันที่นัดจ่ายเงิน/โอนมัดจำ:</label>
                                    <?= $form->field($model, 'payment_due_date')->input('date', [
                                        'class' => 'form-control form-control-sm',
                                        'id' => 'npr-payment_due_date'
                                    ])->label(false) ?>
                                    <small class="text-muted d-block mt-n1">
                                        <i class="fas fa-info-circle text-warning"></i> ระบบจะแจ้งเตือนไปยังหน้า <strong>ใบสำคัญจ่าย (PV)</strong> เมื่อถึงกำหนด
                                    </small>
                                </div>
                            </div>
                            <div class="form-group row mb-2">
                                <label class="col-sm-4 col-form-label">หมายเหตุ</label>
                                <div class="col-sm-8">
                                    <?= $form->field($model, 'remark')->textInput(['placeholder'=>'กรอกข้อมูลเอง'])->label(false) ?>
                                </div>
                            </div>
                            <div class="form-group row mb-2">
                                <label class="col-sm-4 col-form-label">สกุลเงิน</label>
                                <div class="col-sm-8">
                                    <?= $form->field($model, 'currency_id')->widget(\kartik\select2\Select2::className(),[
                                        'data'=>\yii\helpers\ArrayHelper::map(\backend\models\Currency::find()->all(),'id','code'),
                                        'options'=>['placeholder'=>'สกุลเงิน'],
                                        'pluginOptions' => ['allowClear' => true]
                                    ])->label(false) ?>
                                </div>
                            </div>
                            <div class="form-group row mb-2">
                                <label class="col-sm-4 col-form-label">อัตราแลกเปลี่ยน</label>
                                <div class="col-sm-8">
                                    <?= $form->field($model, 'exchange_rate')->textInput(['type' => 'number', 'step' => '0.0001'])->label(false) ?>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="card mt-3">
        <div class="card-header">
            <h5 class="card-title">รายละเอียดสินค้า</h5>
            <div class="card-tools">
                <button type="button" class="btn btn-primary btn-sm btn-add-row">
                    <i class="fas fa-plus"></i> เพิ่มแถว
                </button>
            </div>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-bordered table-sm table-details mb-0" id="detail-table">
                    <thead>
                    <tr>
                        <th width="50" class="text-center">ลำดับที่</th>
                        <th width="150">รหัสสินค้า</th>
                        <th>ชื่อสินค้า</th>
                        <th width="100" class="text-center">จำนวน</th>
                        <th width="120" class="text-center">ราคาต่อหน่วย</th>
                        <th width="150" class="text-center">ส่วนลดแต่ละรายการ</th>
                        <th width="150" class="text-center">จำนวนเงิน</th>
                        <th width="60" class="text-center">คิด VAT</th>
                        <th width="85" class="text-center">หัก ณ ที่จ่าย</th>
                        <th width="50" class="text-center">ลบ</th>
                    </tr>
                    </thead>
                    <tbody>
                    <?php if (!$model->isNewRecord): ?>
                        <?php foreach ($model->purchaseDetails as $index => $detail): ?>
                            <tr class="detail-row" data-index="<?= $index ?>">
                                <td class="text-center"><?= $index + 1 ?></td>
                                <td>
                                    <input type="text" class="form-control form-control-sm product-autocomplete"
                                           name="PurchaseDetail[<?= $index ?>][stkcod]"
                                           value="<?= Html::encode($detail->stkcod) ?>"
                                           data-index="<?= $index ?>"
                                           placeholder="ดึงมาจากฐานข้อมูลสินค้า">
                                </td>
                                <td>
                                    <input type="text" class="form-control form-control-sm"
                                           name="PurchaseDetail[<?= $index ?>][stkdes]"
                                           value="<?= Html::encode($detail->stkdes) ?>"
                                           placeholder="กรอกข้อมูลเอง">
                                </td>
                                <td>
                                    <input type="number" step="0.001" class="form-control form-control-sm text-right qty-input"
                                           name="PurchaseDetail[<?= $index ?>][uqnty]"
                                           value="<?= number_format($detail->uqnty, 3, '.', '') ?>" placeholder="กรอกข้อมูลเอง">
                                </td>
                                <td>
                                    <input type="number" step="0.01" class="form-control form-control-sm text-right price-input"
                                           name="PurchaseDetail[<?= $index ?>][unitpr]"
                                           value="<?= number_format($detail->unitpr, 2, '.', '') ?>" placeholder="กรอกข้อมูลเอง">
                                </td>
                                <td>
                                    <input type="text" class="form-control form-control-sm"
                                           name="PurchaseDetail[<?= $index ?>][disc]"
                                           value="<?= Html::encode($detail->disc) ?>"
                                           placeholder="กรอกข้อมูลเอง">
                                </td>
                                <td>
                                    <input type="number" step="0.01" class="form-control form-control-sm text-right amount-input"
                                           name="PurchaseDetail[<?= $index ?>][amount]"
                                           value="<?= $detail->amount ?>" readonly placeholder="คำนวณจาก (จำนวน x ราคาต่อหน่วย)">
                                </td>
                                <td class="text-center align-middle">
                                    <input type="hidden" name="PurchaseDetail[<?= $index ?>][has_vat]" value="0">
                                    <input type="checkbox" class="has-vat-checkbox" name="PurchaseDetail[<?= $index ?>][has_vat]" value="1" <?= ((int)$detail->has_vat === 1) ? 'checked' : '' ?> title="คิด VAT">
                                </td>
                                <td class="text-center align-middle">
                                    <?php $curTax = (float)($detail->tax_percent ?? 0); ?>
                                    <select class="form-control form-control-sm text-center line-tax-percent" name="PurchaseDetail[<?= $index ?>][tax_percent]" style="min-width: 75px;">
                                        <option value="0" <?= $curTax == 0 ? 'selected' : '' ?>>ไม่มี</option>
                                        <option value="1" <?= $curTax == 1 ? 'selected' : '' ?>>1%</option>
                                        <option value="2" <?= $curTax == 2 ? 'selected' : '' ?>>2%</option>
                                        <option value="3" <?= $curTax == 3 ? 'selected' : '' ?>>3%</option>
                                        <option value="5" <?= $curTax == 5 ? 'selected' : '' ?>>5%</option>
                                    </select>
                                </td>
                                <td class="text-center">
                                    <button type="button" class="btn btn-danger btn-sm btn-remove-row">
                                        <i class="fas fa-trash"></i>
                                    </button>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="row mt-3">
        <div class="col-md-7">
            <div class="card">
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group row mb-2">
                                <label class="col-sm-4 col-form-label">เลขที่ใบกำกับ</label>
                                <div class="col-sm-8">
                                    <?= $form->field($model, 'invoice_no')->textInput(['class' => 'form-control form-control-sm', 'placeholder' => 'กรอกข้อมูลเอง'])->label(false) ?>
                                </div>
                            </div>
                            <div class="form-group row mb-2">
                                <label class="col-sm-4 col-form-label">ลงวันที่บิล</label>
                                <div class="col-sm-8">
                                    <?= $form->field($model, 'vatdat')->input('date', ['class' => 'form-control form-control-sm'])->label(false) ?>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group row mb-2">
                                <label class="col-sm-5 col-form-label">ยื่นภาษีรวมในงวด</label>
                                <div class="col-sm-7">
                                    <?= $form->field($model, 'vat_period')->textInput(['class' => 'form-control form-control-sm', 'placeholder' => 'กรอกข้อมูลเอง'])->label(false) ?>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="form-group row mt-2">
                        <label class="col-sm-2 col-form-label">อื่นเพิ่มเติม</label>
                        <div class="col-sm-10">
                            <?= $form->field($model, 'additional_note')->textInput(['class' => 'form-control form-control-sm', 'placeholder' => 'กรอกข้อมูลเอง'])->label(false) ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-md-5">
            <div class="card">
                <div class="card-body p-2">
                    <table class="table table-sm table-bordered mb-0">
                        <tr>
                            <td class="text-right" width="50%"><strong>ส่วนลดท้ายบิล</strong></td>
                            <td width="50%">
                                <?= $form->field($model, 'disc')->textInput(['id' => 'purchasemaster-disc', 'class' => 'form-control form-control-sm text-right', 'placeholder' => 'กรอกข้อมูลเอง'])->label(false) ?>
                            </td>
                        </tr>
                        <tr>
                            <td class="text-right"><strong>รวมเงิน</strong></td>
                            <td class="text-right">
                                <span id="display-subtotal">0.00</span>
                                <?= $form->field($model, 'vatpr0')->hiddenInput()->label(false) ?>
                            </td>
                        </tr>
                        <tr>
                            <td class="text-right">
                                <strong>VAT</strong>
                                <div class="d-inline-block" style="width: 60px;">
                                    <?= $form->field($model, 'vat_percent')->textInput(['type' => 'number', 'step' => '0.01', 'class' => 'form-control form-control-sm text-right'])->label(false) ?>
                                </div>
                                <strong>%</strong>
                            </td>
                            <td class="text-right">
                                <?= $form->field($model, 'vat_amount')->textInput(['id' => 'purchasemaster-vat_amount', 'class' => 'form-control form-control-sm text-right bg-blue-light', 'placeholder' => 'VAT'])->label(false) ?>
                            </td>
                        </tr>
                        <tr>
                            <td class="text-right">
                                <strong>TAX</strong>
                                <div class="d-inline-block" style="width: 60px;">
                                    <?php if ($canEditTax): ?>
                                        <?= $form->field($model, 'tax_percent')->textInput(['type' => 'number', 'step' => '0.01', 'min' => '0', 'class' => 'form-control form-control-sm text-right'])->label(false) ?>
                                    <?php else: ?>
                                        <?= $form->field($model, 'tax_percent')->textInput(['readonly' => true, 'class' => 'form-control form-control-sm text-right', 'style' => 'background-color: #e9ecef;'])->label(false) ?>
                                    <?php endif; ?>
                                </div>
                                <strong>%</strong>
                            </td>
                            <td class="text-right">
                                <?php if ($canEditTax): ?>
                                    <?= $form->field($model, 'tax_amount')->textInput([
                                        'id' => 'purchasemaster-tax_amount', 
                                        'type' => 'number', 
                                        'step' => '0.01', 
                                        'min' => '0', 
                                        'class' => 'form-control form-control-sm text-right bg-blue-light', 
                                        'placeholder' => 'TAX'
                                    ])->label(false) ?>
                                <?php else: ?>
                                    <?= $form->field($model, 'tax_amount')->textInput([
                                        'id' => 'purchasemaster-tax_amount', 
                                        'readonly' => true, 
                                        'class' => 'form-control form-control-sm text-right', 
                                        'style' => 'background-color: #e9ecef;',
                                        'placeholder' => 'TAX'
                                    ])->label(false) ?>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <tr class="table-active">
                            <td class="text-right"><strong>รวมสุทธิ</strong></td>
                            <td class="text-right">
                                <strong><span id="display-total">0.00</span></strong>
                                <?= $form->field($model, 'total_amount')->hiddenInput()->label(false) ?>
                            </td>
                        </tr>
                    </table>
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
                            <label for="">เอกสารที่แนบแล้ว</label><br />
                            <?php
                            $deposit_doc_show = '';
                            if ($model_deposit_line_all != null) {
                                $deposit_doc_show = $model_deposit_line_all->deposit_doc;
                            }
                            ?>
                            <?php if ($deposit_doc_show!=''): ?>
                                <a href="<?= Yii::$app->request->BaseUrl . '/uploads/purch_doc/' . $deposit_doc_show ?>"
                                   target="_blank" class="btn btn-outline-info btn-sm">
                                    <i class="fas fa-search"></i> ดูเอกสาร
                                </a>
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
                            <label for="">เอกสารที่แนบแล้ว</label><br />
                            <?php
                            $receive_doc_show = '';
                            if ($model_deposit_line_all != null) {
                                $receive_doc_show = $model_deposit_line_all->receive_doc;
                            }
                            ?>
                            <?php if ($receive_doc_show!=''): ?>
                                <a href="<?= Yii::$app->request->BaseUrl . '/uploads/purch_doc/' . $receive_doc_show ?>"
                                   target="_blank" class="btn btn-outline-info btn-sm">
                                    <i class="fas fa-search"></i> ดูเอกสาร
                                </a>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="form-group mt-3">
        <br/>
        <div class="row">
            <div class="col-lg-6">
                <div style="padding: 10px;background-color: lightgrey;border-radius: 5px">
                    <div class="row">
                        <div class="col-lg-12">
                            <label for="">ประเภทเอกสาร</label>
                            <select name="doc_type_id" id="doc_type_id" class="form-control" onchange="checkDocType(this)" required>
                                <?php foreach (\backend\helpers\PurchNonePrDocType::asArray() as $k => $v): ?>
                                    <option value="<?= $k ?>"><?= $v ?></option>
                                <?php endforeach; ?>
                            </select>
                            <div id="other_doc_type_div" style="display: none; margin-top: 10px;">
                                <label for="">ระบุรายละเอียดเอกสารอื่นๆ <span class="text-danger">*</span></label>
                                <input type="text" name="other_doc_type_detail" id="other_doc_type_detail" class="form-control" placeholder="เช่น สลิปโอนเงิน, ใบส่งของ">
                            </div>
                        </div>
                    </div>
                    <div style="height: 10px;"></div>
                    <div class="row">
                        <div class="col-lg-12">
                            <label for="">แนบไฟล์ (เลือกได้หลายไฟล์พร้อมกัน)</label>
                            <input type="file" name="file_doc[]" class="form-control" multiple>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="form-group mt-3 d-flex align-items-center">
        <?= Html::submitButton('<i class="fas fa-save"></i> บันทึก', ['class' => 'btn btn-success']) ?>
        <?php if (!$model->isNewRecord): ?>
            <label class="ml-3" style="margin-left: 20px; cursor: pointer;">
                <input type="checkbox" name="save_revise" value="1" style="transform: scale(1.5); margin-right: 5px;">
                <b>บันทึกเป็น Revise เพื่อเก็บประวัติ (เพิ่มครั้งที่แก้ไข)</b>
            </label>
        <?php endif; ?>
        <?= Html::a('<i class="fas fa-times"></i> ยกเลิก', ['index'], ['class' => 'btn btn-secondary', 'style' => 'margin-left: auto;']) ?>
    </div>

    <?php ActiveForm::end(); ?>

    <hr>
    <br/>
    <div class="label">
        <h4><i class="fas fa-paperclip text-primary"></i> เอกสารแนบ</h4>
    </div>
    <div class="row">
        <div class="col-lg-12">
            <table class="table table-bordered table-striped" style="width: 100%">
                <thead>
                <tr>
                    <th style="width: 5%;text-align: center">#</th>
                    <th style="width: 50%;text-align: center">ชื่อไฟล์</th>
                    <th style="width: 30%;text-align: center">ประเภทเอกสาร</th>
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
                                <?= \backend\helpers\PurchNonePrDocType::getTypeById($value->doc_type_id) ?>
                                <?php if ($value->doc_type_id == 3 && !empty($value->type_description)): ?>
                                    <br><small class="text-muted">(<?= $value->type_description ?>)</small>
                                <?php endif; ?>
                            </td>
                            <td style="text-align: center">
                                <a href="<?= Yii::$app->request->BaseUrl . '/uploads/purch_doc/' . $value->doc_name ?>"
                                   target="_blank" class="btn btn-outline-info btn-sm">
                                    <i class="fas fa-search"></i> ดูเอกสาร
                                </a>
                            </td>
                            <td style="text-align: center">
                                <div class="btn btn-danger btn-sm" data-value="<?=$value->id;?>" data-var="<?= trim($value->doc_name) ?>"
                                     onclick="delete_doc($(this))"><i class="fas fa-trash"></i> ลบ
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="5" class="text-center text-muted">ยังไม่มีเอกสารแนบ</td>
                    </tr>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
    <br/>

</div>

<?php
$url_to_delete_doc = Url::to(['purchasemaster/delete-doc'],true);
$js=<<<JS
$(function(){
    if ($('#doc_type_id').length) {
        checkDocType($('#doc_type_id')[0]);
    }
    // Calculate total on load to show correct summary in update mode without overwriting tax_amount
    calculateTotal(false);
});
function checkDocType(e) {
    if ($(e).val() == '3') {
        $('#other_doc_type_div').show();
        $('#other_doc_type_detail').prop('required', true);
    } else {
        $('#other_doc_type_div').hide();
        $('#other_doc_type_detail').val('');
        $('#other_doc_type_detail').prop('required', false);
    }
}
function delete_doc(e){
    var id = e.attr("data-value");
    var doc_name = e.attr("data-var");
    if(id){
        if(confirm('ต้องการลบไฟล์ใช่หรือไม่?')){
            $.ajax({
                 url:'$url_to_delete_doc',
                 type:'POST',
                 dataType:'html',
                 data:{id:id,doc_name:doc_name},
                 success:function(data){
                   //  alert();
                     console.log(data);
                     location.reload();
                 },
                 error:function(jqXHR, textStatus, errorThrown){
                     console.log(jqXHR, textStatus, errorThrown);
                 }
            });
        }
    }
}
JS;
$this->registerJs($js,static::POS_END);
?>