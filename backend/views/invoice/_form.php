<?php

use backend\models\Unit;
use yii\helpers\ArrayHelper;
use yii\helpers\Html;
use yii\widgets\ActiveForm;
use yii\helpers\Url;
use kartik\date\DatePicker;
use kartik\select2\Select2;
use backend\models\Invoice;

/* @var $this yii\web\View */
/* @var $model backend\models\Invoice */
/* @var $items backend\models\InvoiceItem[] */
/* @var $customers array */
/* @var $form yii\widgets\ActiveForm */

// Check if this is a Receipt Copy scenario
$copy_from = isset($copy_from) && !empty($copy_from) ? $copy_from : null;
$copyFromStr = $copy_from ? (string)$copy_from : '';
$isCopyReceipt = ($model->invoice_type == Invoice::TYPE_RECEIPT && !empty($copy_from));

// ตั้งค่าตัวแปร URLs ก่อน
$getProductInfoUrl = Url::to(['get-product-info']);
$getJobItemsUrl = Url::to(['get-job-items']);
$getCustomerUrl = Url::to(['get-customer']);
$getJobUrl = Url::to(['get-job']);
$getRelatedDocsUrl = Url::to(['get-related-docs']);

// เรียง units ตามตัวอักษร
$units = Unit::find()->where(['status' => 1])->all();
usort($units, function ($a, $b) {
    return strcmp($a->name, $b->name);
});

$sortedUnits = ArrayHelper::map($units, 'id', 'name');
$unitsData = json_encode($sortedUnits);

$company_id = \Yii::$app->session->get('company_id');
$quotationQuery = \backend\models\Quotation::find()
    ->where(in_array($company_id, [1, 2]) ? ['in', 'company_id', [1, 2]] : ['company_id' => $company_id]);

// Always show the currently selected quotation when editing, even if its status is no longer active
if (!$model->isNewRecord && $model->quotation_id) {
    $quotationQuery->andWhere(['or', 
        ['status' => \backend\models\Quotation::STATUS_ACTIVE], 
        ['id' => $model->quotation_id]
    ]);
} else {
    $quotationQuery->andWhere(['status' => \backend\models\Quotation::STATUS_ACTIVE]);
}

// Filter quotations for Tax Invoices: Only hide if all items from the quotation have been invoiced
if ($model->invoice_type == Invoice::TYPE_TAX_INVOICE) {
    $activeTaxInvoicesQuery = \backend\models\Invoice::find()
        ->select('quotation_id')
        ->where(['invoice_type' => Invoice::TYPE_TAX_INVOICE, 'status' => Invoice::STATUS_ACTIVE])
        ->andWhere(in_array($company_id, [1, 2]) ? ['in', 'company_id', [1, 2]] : ['company_id' => $company_id])
        ->andWhere(['not', ['quotation_id' => null]])
        ->distinct();

    $quotationIdsInTaxInvoices = $activeTaxInvoicesQuery->column();

    $fullyUsedQuotationIds = [];
    foreach ($quotationIdsInTaxInvoices as $qId) {
        $totalQuotationQty = (float)\backend\models\QuotationLine::find()
            ->where(['quotation_id' => $qId])
            ->sum('qty');

        $totalInvoicedQty = (float)\backend\models\InvoiceItem::find()
            ->alias('ii')
            ->innerJoin('invoices i', 'ii.invoice_id = i.id')
            ->where([
                'i.quotation_id' => $qId,
                'i.invoice_type' => Invoice::TYPE_TAX_INVOICE,
                'i.status' => Invoice::STATUS_ACTIVE
            ])
            ->sum('ii.quantity');

        if ($totalQuotationQty > 0 && ($totalInvoicedQty + 0.0001) >= $totalQuotationQty) {
            $fullyUsedQuotationIds[] = $qId;
        }
    }

    if (!empty($fullyUsedQuotationIds)) {
        if (!$model->isNewRecord && $model->quotation_id) {
            $quotationQuery->andWhere(['or', ['not in', 'id', $fullyUsedQuotationIds], ['id' => $model->quotation_id]]);
        } else {
            $quotationQuery->andWhere(['not in', 'id', $fullyUsedQuotationIds]);
        }
    }
}
$quotationData = ArrayHelper::map($quotationQuery->all(), 'id', function($model) {
    $customerName = $model->customer ? $model->customer->name : $model->customer_name;
    return $model->quotation_no . ($customerName ? ' ' . $customerName : '');
});

$js = <<<JS
// ตัวแปรเก็บข้อมูลสินค้า
var productsData = [];
var isProductsLoaded = false;
var isInitialLoad = true;

// ตัวแปรเก็บข้อมูล units
var unitsData = {$unitsData} || {};

// ฟังก์ชันสร้าง unit options (เรียงตามตัวอักษร)
function createUnitOptions(selectedUnit) {
    var options = '<option value="">เลือกหน่วย</option>';
    
    // แปลง object เป็น array และเรียงตามชื่อ
    var unitsArray = Object.keys(unitsData).map(function(id) {
        return { id: id, name: unitsData[id] };
    });
    
    // เรียงตามตัวอักษร
    unitsArray.sort(function(a, b) {
        return a.name.localeCompare(b.name);
    });
    
    // สร้าง options
    unitsArray.forEach(function(unit) {
        var selected = (unit.name === selectedUnit || unit.id == selectedUnit) ? 'selected' : '';
        options += '<option value="' + unit.id + '" ' + selected + '>' + unit.name + '</option>';
    });
    
    return options;
}

// ฟังก์ชันโหลดข้อมูลสินค้า
function loadProductsData() {
    if (isProductsLoaded) return;
    
    $.ajax({
        url: '{$getProductInfoUrl}',
        type: 'GET',
        data: { action: 'get-all-products' },
        dataType: 'json',
        success: function(data) {
            productsData = data || [];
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
        var code = (product.product_code || '').toLowerCase();
        var name = (product.product_name || '').toLowerCase();
        return code.indexOf(query) > -1 || name.indexOf(query) > -1;
    }).slice(0, 10); // จำกัดผลลัพธ์ 10 รายการ
}

// ฟังก์ชันเลือกสินค้า
function selectProduct(input, product) {
    var row = input.closest('tr');
    
    // ใส่ชื่อสินค้า
    input.val(product.product_name);
    
    // ใส่รหัสสินค้าใน hidden field (ถ้ามี)
    row.find('.product-id-input').val(product.id);
    
    // ใส่ราคา
    row.find('.unit-price-input').val(product.price);
    
    // ใส่หน่วยนับ
    // หา unit id จากชื่อหน่วย หรือใช้ default
    var unitSelect = row.find('select[name*="[unit_id]"]');
    if (product.unit_id) {
        unitSelect.val(product.unit_id);
    }
    
    // คำนวณยอดเงิน
    calculateItemAmount(row);
    
    // ซ่อน dropdown
    $('.autocomplete-dropdown').hide();
}

// ฟังก์ชันคำนวณยอดเงินต่อรายการ
function calculateItemAmount(row) {
    var quantity = parseFloat(row.find('.quantity-input').val()) || 0;
    var unitPrice = parseFloat(row.find('.unit-price-input').val()) || 0;
    var amount = quantity * unitPrice;
    
    row.find('.amount-input').val(amount.toFixed(2));
    
    calculateTotal();
}

// ฟังก์ชันจัดรูปแบบตัวเลข
function formatNumber(num, decimals) {
    if (decimals === undefined) decimals = 2;
    return parseFloat(num).toFixed(decimals).replace(/(\d)(?=(\d{3})+(?!\d))/g, '$1,');
}

// ฟังก์ชันคำนวณยอดรวมทั้งใบ
function calculateTotal(source) {
    var subtotal = 0;
    var vatableSubtotal = 0;
    
    // รวมยอดรายการ และยอดเฉพาะรายการที่คิด VAT
    $('#items-table tbody tr').each(function() {
        var rowAmount = parseFloat($(this).find('.amount-input').val()) || 0;
        subtotal += rowAmount;
        var hasVat = $(this).find('.has-vat-checkbox').is(':checked');
        if (hasVat) {
            vatableSubtotal += rowAmount;
        }
    });
    
    // แสดงยอดรวม
    $('#invoice-subtotal').val(formatNumber(subtotal));
    $('#invoice-subtotal-hidden').val(subtotal.toFixed(4));
    
    // คำนวณส่วนลด
    var discountPercent = parseFloat($('#invoice-discount_percent').val()) || 0;
    var discountAmount = parseFloat($('#invoice-discount_amount-hidden').val()) || 0;

    if (isInitialLoad) {
        if (discountPercent <= 0 && discountAmount > 0 && subtotal > 0) {
            discountPercent = (discountAmount / subtotal) * 100;
            $('#invoice-discount_percent').val(discountPercent.toFixed(4));
        } else if (discountPercent > 0) {
            discountAmount = subtotal * (discountPercent / 100);
        }
        isInitialLoad = false;
    } else {
        if (source === 'discount_percent') {
            discountAmount = subtotal * (discountPercent / 100);
            $('#invoice-discount_amount').val(formatNumber(discountAmount, 2));
        } else if (source === 'discount_amount') {
            var rawAmount = $('#invoice-discount_amount').val().replace(/,/g, '');
            discountAmount = parseFloat(rawAmount) || 0;
            if (subtotal > 0) {
                discountPercent = (discountAmount / subtotal) * 100;
                $('#invoice-discount_percent').val(discountPercent.toFixed(4));
            }
        } else {
            // Item change or other, default to percent-based
            discountAmount = subtotal * (discountPercent / 100);
            $('#invoice-discount_amount').val(formatNumber(discountAmount, 2));
        }
    }
    
    $('#invoice-discount_amount-hidden').val(discountAmount.toFixed(4));
    
    // ยอดหลังหักส่วนลด
    var afterDiscount = subtotal - discountAmount;
    if (afterDiscount < 0) afterDiscount = 0;

    // คำนวณสัดส่วนส่วนลดสำหรับยอดที่คิด VAT (กรณีมีส่วนลดท้ายบิล)
    var vatableAfterDiscount = vatableSubtotal;
    if (subtotal > 0 && discountAmount > 0) {
        var discountRatio = (subtotal - discountAmount) / subtotal;
        vatableAfterDiscount = vatableSubtotal * discountRatio;
    }
    if (vatableAfterDiscount < 0) vatableAfterDiscount = 0;
    
    // คำนวณ VAT เฉพาะรายการที่เลือกคำนวณ VAT
    var vatPercent = parseFloat($('#invoice-vat_percent').val()) || 0;
    var vatAmount = vatableAfterDiscount * (vatPercent / 100);
    $('#invoice-vat_amount').val(formatNumber(vatAmount, 2));
    $('#invoice-vat_amount-hidden').val(vatAmount.toFixed(4));
    
    // ยอดสุทธิ
    var totalAmount = afterDiscount + vatAmount;
    $('#invoice-total_amount').val(formatNumber(totalAmount, 2));
    $('#invoice-total_amount-hidden').val(totalAmount.toFixed(4));

    // Calculate Remaining Amount for Copy Receipt
    var sourceTotalElem = $('#source-total-amount');
    if (sourceTotalElem.length > 0) {
        var sourceTotal = parseFloat(sourceTotalElem.data('amount')) || 0;
        var totalPaid = parseFloat(sourceTotalElem.data('paid')) || 0;
        var remaining = sourceTotal - totalPaid - totalAmount;
        $('#remaining-amount').text(formatNumber(remaining, 2));
        
        if (remaining < 0) {
            $('#remaining-amount').addClass('text-danger').removeClass('text-success');
        } else {
            $('#remaining-amount').addClass('text-success').removeClass('text-danger');
        }
    }
}

// ฟังก์ชันเพิ่มแถวรายการ
function addItemRow() {
    var table = $('#items-table tbody');
    var rowCount = table.find('tr').length;
    var newRow = '<tr>' +
        '<td class="text-center">' + (rowCount + 1) + '</td>' +
        '<td>' +
            '<input type="hidden" name="InvoiceItem[' + rowCount + '][product_id]" class="product-id-input">' +
            '<input type="text" name="InvoiceItem[' + rowCount + '][item_description]" class="form-control form-control-sm item-description-input" placeholder="รายละเอียดสินค้า/บริการ" autocomplete="off">' +
            '<div class="autocomplete-dropdown"></div>' +
        '</td>' +
        '<td>' +
            '<input type="number" name="InvoiceItem[' + rowCount + '][quantity]" class="form-control form-control-sm quantity-input text-right" value="1" step="0.001" min="0">' +
        '</td>' +
        '<td>' +
            '<select name="InvoiceItem[' + rowCount + '][unit_id]" class="form-control form-control-sm text-center">' +
                createUnitOptions('') +
            '</select>' +
        '</td>' +
        '<td>' +
            '<input type="number" name="InvoiceItem[' + rowCount + '][unit_price]" class="form-control form-control-sm unit-price-input text-right" value="0.00" step="0.001" min="0">' +
        '</td>' +
        '<td>' +
            '<input type="text" name="InvoiceItem[' + rowCount + '][amount]" class="form-control form-control-sm amount-input text-right" readonly style="background-color: #f8f9fa;" value="0.00">' +
        '</td>' +
        '<td class="text-center align-middle">' +
            '<input type="hidden" name="InvoiceItem[' + rowCount + '][has_vat]" value="0">' +
            '<input type="checkbox" class="has-vat-checkbox" name="InvoiceItem[' + rowCount + '][has_vat]" value="1" checked title="คิด VAT">' +
        '</td>' +
        '<td class="text-center">' +
            '<button type="button" class="btn btn-sm btn-danger btn-remove-item" title="ลบรายการ"><i class="fas fa-trash"></i></button>' +
        '</td>' +
    '</tr>';
    
    table.append(newRow);
    
    // Initialize autocomplete for the new row
    initializeAutocomplete(table.find('tr:last .item-description-input'));
}

// ฟังก์ชันลบแถวรายการ
function removeItemRow(btn) {
    $(btn).closest('tr').remove();
    
    // Re-index rows
    $('#items-table tbody tr').each(function(index) {
        $(this).find('td:first').text(index + 1);
        // Update input names if needed, but for simple array submission it might not be strictly necessary if keys are unique or index-based
        // But to be safe, we can update names
        $(this).find('input, select').each(function() {
            var name = $(this).attr('name');
            if (name) {
                $(this).attr('name', name.replace(/\[\d+\]/, '[' + index + ']'));
            }
        });
    });
    
    calculateTotal();
}

// ฟังก์ชันเคลียร์รายการทั้งหมด
function clearAllItems() {
    $('#items-table tbody').empty();
    calculateTotal();
}

// ฟังก์ชันโหลดรายการจากใบงาน
function loadJobItems(jobId) {
    if (!confirm('การโหลดรายการใหม่จะลบรายการที่มีอยู่เดิม คุณต้องการดำเนินการต่อหรือไม่?')) {
        return;
    }
    
    $.ajax({
        url: '{$getJobItemsUrl}',
        type: 'POST',
        data: { 
            id: jobId, 
            invoice_type: '{$model->invoice_type}',
            current_invoice_id: '{$model->id}'
        },
        dataType: 'json',
        success: function(data) {
            if (data.success && data.items && data.items.length > 0) {
                clearAllItems();
                
                data.items.forEach(function(item) {
                    var table = $('#items-table tbody');
                    var rowCount = table.find('tr').length;
                    
                    var unitId = item.unit_id || '';
                    
                    var newRow = '<tr>' +
                        '<td class="text-center">' + (rowCount + 1) + '</td>' +
                        '<td>' +
                            '<input type="hidden" name="InvoiceItem[' + rowCount + '][product_id]" class="product-id-input" value="' + (item.product_id || '') + '">' +
                            '<input type="text" name="InvoiceItem[' + rowCount + '][item_description]" class="form-control form-control-sm item-description-input" value="' + (item.item_description || '') + '" autocomplete="off">' +
                            '<div class="autocomplete-dropdown"></div>' +
                        '</td>' +
                        '<td>' +
                            '<input type="number" name="InvoiceItem[' + rowCount + '][quantity]" class="form-control form-control-sm quantity-input text-right" value="' + (item.quantity || 1) + '" step="0.001" min="0">' +
                        '</td>' +
                        '<td>' +
                            '<select name="InvoiceItem[' + rowCount + '][unit_id]" class="form-control form-control-sm text-center">' +
                                createUnitOptions(unitId) +
                            '</select>' +
                        '</td>' +
                        '<td>' +
                            '<input type="number" name="InvoiceItem[' + rowCount + '][unit_price]" class="form-control form-control-sm unit-price-input text-right" value="' + (item.unit_price || 0) + '" step="0.001" min="0">' +
                        '</td>' +
                        '<td>' +
                            '<input type="text" name="InvoiceItem[' + rowCount + '][amount]" class="form-control form-control-sm amount-input text-right" readonly style="background-color: #f8f9fa;" value="' + (item.amount || 0) + '">' +
                        '</td>' +
                        '<td class="text-center align-middle">' +
                            '<input type="hidden" name="InvoiceItem[' + rowCount + '][has_vat]" value="0">' +
                            '<input type="checkbox" class="has-vat-checkbox" name="InvoiceItem[' + rowCount + '][has_vat]" value="1" ' + (parseInt(item.has_vat) === 1 ? 'checked' : '') + ' title="คิด VAT">' +
                        '</td>' +
                        '<td class="text-center">' +
                            '<button type="button" class="btn btn-sm btn-danger btn-remove-item" title="ลบรายการ"><i class="fas fa-trash"></i></button>' +
                        '</td>' +
                    '</tr>';
                    
                    table.append(newRow);
                    initializeAutocomplete(table.find('tr:last .item-description-input'));
                });
                
                calculateTotal();
            } else {
                showMessage('warning', data.message || 'ไม่พบรายการสินค้าในใบเสนอราคานี้');
            }
        },
        error: function() {
            showMessage('error', 'เกิดข้อผิดพลาดในการโหลดรายการ');
        }
    });
}

function cleanAddress(address) {
    if (!address) return '';
    return address.replace(/\\s+/g, ' ').trim();
}

function loadCustomerData(customerId) {
    if (!customerId) return;
    
    $.ajax({
        url: '{$getCustomerUrl}',
        type: 'GET',
        data: { id: customerId },
        dataType: 'json',
        success: function(data) {
            if (data) {
                $('#invoice-customer-name').val(data.name);
                $('#invoice-customer-address').val(cleanAddress(data.address));
                $('#invoice-customer-tax-id').val(data.tax_id);
            }
        }
    });
}

function initializeAutocomplete(input) {
    var dropdown = input.siblings('.autocomplete-dropdown');
    
    input.on('input', function() {
        var query = $(this).val();
        if (query.length < 1) {
            dropdown.hide();
            return;
        }
        
        var results = searchProducts(query);
        if (results.length > 0) {
            var html = '';
            results.forEach(function(product) {
                html += '<div class="autocomplete-item" data-product=\'' + JSON.stringify(product) + '\'>' +
                        '<div>' + product.product_name + '</div>' +
                        '<div class="product-code">' + (product.product_code || '-') + '</div>' +
                        '</div>';
            });
            dropdown.html(html).show();
        } else {
            dropdown.hide();
        }
    });
    
    // Hide dropdown when clicking outside
    $(document).on('click', function(e) {
        if (!$(e.target).closest('.autocomplete-dropdown').length && !$(e.target).is(input)) {
            dropdown.hide();
        }
    });
    
    // Keyboard navigation
    input.on('keydown', function(e) {
        var items = dropdown.find('.autocomplete-item');
        var highlighted = items.filter('.highlighted');
        
        if (e.keyCode === 40) { // Down arrow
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
        } else if (e.keyCode === 38) { // Up arrow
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
}

function showMessage(type, message) {
    var alertClass = 'alert-info';
    switch(type) {
        case 'success': alertClass = 'alert-success'; break;
        case 'error': alertClass = 'alert-danger'; break;
        case 'warning': alertClass = 'alert-warning'; break;
    }
    var alertHtml = '<div class="alert ' + alertClass + ' alert-dismissible fade show" role="alert">' +
                    message +
                    '<button type="button" class="close" data-dismiss="alert" aria-label="Close">' +
                    '<span aria-hidden="true">&times;</span>' +
                    '</button>' +
                    '</div>';
    $('.invoice-form').prepend(alertHtml);
    setTimeout(function() {
        $('.alert').fadeOut();
    }, 5000);
}

$(document).on('input', '.quantity-input, .unit-price-input', function() {
    calculateItemAmount($(this).closest('tr'));
});

$(document).on('change', '.has-vat-checkbox', function() {
    calculateTotal();
});

$(document).on('input', '#invoice-discount_percent, #invoice-vat_percent', function() {
    calculateTotal($(this).attr('id') === 'invoice-discount_percent' ? 'discount_percent' : '');
});

$(document).on('input', '#invoice-discount_amount', function() {
    calculateTotal('discount_amount');
});

$(document).on('blur', '#invoice-discount_amount', function() {
    var val = parseFloat($(this).val().replace(/,/g, '')) || 0;
    $(this).val(formatNumber(val));
});

$(document).on('focus', '#invoice-discount_amount', function() {
    var val = $(this).val().replace(/,/g, '');
    $(this).val(val);
});

$(document).on('click', '.btn-add-item', function() {
    addItemRow();
});

$(document).on('click', '.btn-remove-item', function() {
    removeItemRow(this);
});

$(document).on('click', '.btn-load-job-items', function() {
    var jobId = $('#invoice-job-id').val();
    if (jobId) {
        loadJobItems(jobId);
    } else {
        showMessage('warning', 'กรุณาเลือกใบเสนอราคาก่อน');
    }
});

$(document).on('click', '.autocomplete-item', function() {
    var product = $(this).data('product');
    var dropdown = $(this).closest('.autocomplete-dropdown');
    var row = dropdown.closest('tr');
    var input = row.find('.item-description-input');
    selectProduct(input, product);
});

$(document).on('change', '#invoice-invoice_date', function() {
    calculateDueDate($('#invoice-payment_term_id'));
});

$(document).on('change', '#invoice-customer_code', function() {
    loadCustomerData($(this).val());
});

$(document).on('change', '#invoice-job-id', function() {
    var jobId = $(this).val();
    if (jobId) {
        $.ajax({
            url: '{$getJobUrl}',
            data: {id: jobId},
            dataType: 'json',
            type: 'POST',
            success: function(data) {
                if (data != null && data.length > 0) {
                    $('#invoice-customer-name').val(data[0].customer_name);
                    $('#invoice-customer-address').val(data[0].customer_address);
                    $('#invoice-customer-tax-id').val(data[0].customer_tax_id);
                    $('#invoice-due-date').val(data[0].invoice_due_date);
                }
            }
        });

        // ถ้าเป็นใบเสร็จรับเงิน (receipt) ให้ดึงเอกสารใบแจ้งหนี้ / ใบกำกับ / ใบลดหนี้ ที่ผูกกับ QT มาแสดง
        if ('{$model->invoice_type}' === 'receipt') {
            loadRelatedDocs(jobId);
        }
    } else {
        $('#invoice-customer-name').val('');
        $('#invoice-customer-address').val('');
        $('#invoice-customer-tax-id').val('');
        $('#invoice-due-date').val('');
        if ('{$model->invoice_type}' === 'receipt') {
            $('#related-docs-container').hide();
            $('#related-docs-table tbody').empty();
        }
    }
});

// เก็บ cache ข้อมูลเอกสารที่โหลดมา
var cachedRelatedDocs = {
    invoices: [],
    credit_notes: [],
    debit_notes: []
};

function loadRelatedDocs(quotationId, copyFromId) {
    if (!quotationId && !copyFromId) return;

    var container = $('#related-docs-container');
    var tbody = $('#related-docs-table tbody');
    tbody.html('<tr><td colspan="7" class="text-center py-3 text-muted"><i class="fas fa-spinner fa-spin mr-1"></i> กำลังโหลดเอกสารที่เกี่ยวข้อง...</td></tr>');
    container.show();

    $.ajax({
        url: '{$getRelatedDocsUrl}',
        type: 'POST',
        data: {
            quotation_id: quotationId || '',
            copy_from: copyFromId || '{$copyFromStr}' || '',
            current_invoice_id: '{$model->id}'
        },
        dataType: 'json',
        success: function(res) {
            if (res.success) {
                cachedRelatedDocs = res;
                renderRelatedDocsTable(res);
            } else {
                tbody.html('<tr><td colspan="7" class="text-center py-3 text-danger">' + (res.message || 'ไม่สามารถโหลดข้อมูลได้') + '</td></tr>');
            }
        },
        error: function() {
            tbody.html('<tr><td colspan="7" class="text-center py-3 text-danger">เกิดข้อผิดพลาดในการเชื่อมต่อเซิร์ฟเวอร์</td></tr>');
        }
    });
}

function renderRelatedDocsTable(data) {
    var tbody = $('#related-docs-table tbody');
    tbody.empty();

    var allDocs = [];
    if (data.invoices && data.invoices.length > 0) {
        data.invoices.forEach(function(item) {
            allDocs.push(item);
        });
    }
    if (data.credit_notes && data.credit_notes.length > 0) {
        data.credit_notes.forEach(function(item) {
            allDocs.push(item);
        });
    }
    if (data.debit_notes && data.debit_notes.length > 0) {
        data.debit_notes.forEach(function(item) {
            allDocs.push(item);
        });
    }

    if (allDocs.length === 0) {
        tbody.html('<tr><td colspan="7" class="text-center py-3 text-muted">ไม่พบใบแจ้งหนี้ ใบกำกับภาษี หรือใบลดหนี้/เพิ่มหนี้ ที่ผูกกับใบเสนอราคานี้</td></tr>');
        $('.btn-apply-selected-docs').prop('disabled', true);
        return;
    }

    allDocs.forEach(function(doc, idx) {
        var isUsed = doc.is_used;
        var docKey = doc.doc_type + ':' + doc.id;
        var badgeClass = (doc.doc_type === 'credit_note') ? 'badge-danger' : ((doc.doc_type === 'debit_note') ? 'badge-info' : 'badge-primary');
        var amountDisplay = (doc.doc_type === 'credit_note' ? '-' : '') + formatNumber(doc.amount) + ' บาท';
        var amountClass = (doc.doc_type === 'credit_note') ? 'text-danger font-weight-bold' : 'font-weight-bold';

        var statusHtml = '';
        if (isUsed) {
            statusHtml = '<span class="badge badge-warning text-dark p-1">' +
                '<i class="fas fa-exclamation-circle mr-1"></i> ดำเนินการทำใบเสร็จไปแล้ว' +
                (doc.used_by_receipt ? ' (' + doc.used_by_receipt + ')' : '') +
                '</span>';
        } else {
            statusHtml = '<span class="badge badge-success p-1"><i class="fas fa-check mr-1"></i> ยังไม่ได้ทำใบเสร็จ</span>';
        }

        var tr = $('<tr>').addClass(isUsed ? 'table-secondary text-muted' : '');
        var chkBox = $('<input type="checkbox" class="related-doc-chk">')
            .val(docKey)
            .data('doc', doc);
        if (isUsed) {
            chkBox.prop('disabled', true).prop('title', 'เอกสารนี้ได้ดำเนินการทำใบเสร็จไปแล้ว (' + (doc.used_by_receipt || '') + ') ไม่สามารถเลือกซ้ำได้');
        }

        var tdChk = $('<td>').addClass('text-center').append(chkBox);
        var tdType = $('<td>').html('<span class="badge ' + badgeClass + '">' + doc.type_label + '</span>');
        var tdNo = $('<td>').addClass('font-weight-bold').text(doc.doc_no);
        var tdDate = $('<td>').addClass('text-center text-nowrap').text(doc.doc_date || '-');
        var tdAmount = $('<td>').addClass('text-right ' + amountClass).text(amountDisplay);
        var tdVat = $('<td>').addClass('text-right').text(doc.vat_amount ? formatNumber(doc.vat_amount) : '0.00');
        var tdStatus = $('<td>').addClass('text-center').html(statusHtml);

        tr.append(tdChk, tdType, tdNo, tdDate, tdAmount, tdVat, tdStatus);
        tbody.append(tr);
    });

    updateApplyButtonState();
}

function updateApplyButtonState() {
    var count = $('.related-doc-chk:checked').length;
    $('.btn-apply-selected-docs').prop('disabled', count === 0);
}

$(document).on('change', '#check-all-related-docs', function() {
    var isChecked = $(this).is(':checked');
    $('.related-doc-chk:not(:disabled)').prop('checked', isChecked);
    updateApplyButtonState();
});

$(document).on('change', '.related-doc-chk', function() {
    var total = $('.related-doc-chk:not(:disabled)').length;
    var checked = $('.related-doc-chk:checked').length;
    $('#check-all-related-docs').prop('checked', total > 0 && total === checked);
    updateApplyButtonState();

    // หากคลิกเลือกรายการที่ดำเนินการไปแล้ว ให้แจ้งเตือนผู้ใช้ทันที
    if ($(this).is(':checked')) {
        var doc = $(this).data('doc');
        if (doc && doc.is_used) {
            var msg = 'คำเตือน: เอกสาร ' + doc.doc_no + ' (' + doc.type_label + ') ได้ดำเนินการทำใบเสร็จไปแล้ว' +
                (doc.used_by_receipt ? ' ในใบเสร็จเลขที่ ' + doc.used_by_receipt : '') +
                '\\nไม่สามารถนำมาทำใบเสร็จซ้ำได้';
            alert(msg);
            $(this).prop('checked', false);
            updateApplyButtonState();
        }
    }
});

$(document).on('click', '.btn-refresh-related-docs', function() {
    var jobId = $('#invoice-job-id').val();
    var copyFromId = '{$copyFromStr}';
    if (jobId || copyFromId) {
        loadRelatedDocs(jobId, copyFromId);
    } else {
        showMessage('warning', 'กรุณาเลือกใบเสนอราคาก่อน');
    }
});

$(document).on('click', '.btn-apply-selected-docs', function() {
    var selected = [];
    var usedCount = 0;
    var usedDocNames = [];

    $('.related-doc-chk:checked').each(function() {
        var doc = $(this).data('doc');
        if (doc) {
            selected.push(doc);
            if (doc.is_used) {
                usedCount++;
                usedDocNames.push(doc.doc_no + (doc.used_by_receipt ? ' (' + doc.used_by_receipt + ')' : ''));
            }
        }
    });

    if (selected.length === 0) {
        showMessage('warning', 'กรุณาเลือกเอกสารที่ต้องการนำมาทำใบเสร็จ');
        return;
    }

    if (usedCount > 0) {
        alert('ไม่สามารถนำมาทำใบเสร็จซ้ำได้:\\nพบเอกสารที่ดำเนินการทำใบเสร็จไปแล้ว ' + usedCount + ' รายการ:\\n- ' +
            usedDocNames.join('\\n- ') +
            '\\n\\nกรุณายกเลิกการเลือกเอกสารที่ทำไปแล้วก่อนดำเนินการต่อ');
        return;
    }

    if (!confirm('ต้องการนำรายการเอกสารที่เลือก ' + selected.length + ' รายการ มาเพิ่มลงในตารางสินค้า/บริการของใบเสร็จหรือไม่?')) {
        return;
    }

    // ล้างรายการเริ่มต้นถ้ามีแถวว่างแถวเดียว
    var table = $('#items-table tbody');
    var existingRows = table.find('tr');
    if (existingRows.length === 1) {
        var firstDesc = existingRows.first().find('.item-description-input').val();
        var firstAmt = parseFloat(existingRows.first().find('.amount-input').val()) || 0;
        if (!firstDesc && firstAmt === 0) {
            table.empty();
        }
    }

    selected.forEach(function(doc) {
        var rowCount = table.find('tr').length;
        var description = '';
        var qty = 1;
        var unitPrice = 0;
        var hasVat = (doc.vat_amount > 0) ? 1 : 0;

        if (doc.doc_type === 'credit_note') {
            description = 'ใบลดหนี้ เลขที่ ' + doc.doc_no + (doc.reason ? ' (' + doc.reason + ')' : '');
            // ใบลดหนี้ให้ใส่มูลค่าที่ลดเป็นยอดลบ
            var rawPrice = (doc.adjust_amount > 0) ? doc.adjust_amount : doc.amount;
            unitPrice = -Math.abs(rawPrice);
        } else if (doc.doc_type === 'debit_note') {
            description = 'ใบเพิ่มหนี้ เลขที่ ' + doc.doc_no + (doc.reason ? ' (' + doc.reason + ')' : '');
            unitPrice = (doc.adjust_amount > 0) ? doc.adjust_amount : doc.amount;
        } else {
            description = doc.type_label + ' เลขที่ ' + doc.doc_no;
            // ถ้ายอดรวมมี VAT ให้เอา subtotal ก่อน vat หรือยอดรวม
            if (doc.vat_amount > 0 && doc.amount > doc.vat_amount) {
                unitPrice = doc.amount - doc.vat_amount;
            } else {
                unitPrice = doc.amount;
            }
        }

        var amount = (qty * unitPrice).toFixed(2);

        var newRow = '<tr>' +
            '<td class="text-center">' + (rowCount + 1) + '</td>' +
            '<td>' +
                '<input type="hidden" name="InvoiceItem[' + rowCount + '][product_id]" class="product-id-input" value="">' +
                '<input type="text" name="InvoiceItem[' + rowCount + '][item_description]" class="form-control form-control-sm item-description-input" value="' + description + '" autocomplete="off">' +
                '<input type="hidden" name="selected_related_docs[]" value="' + doc.doc_type + ':' + doc.id + '">' +
                '<div class="autocomplete-dropdown"></div>' +
            '</td>' +
            '<td>' +
                '<input type="number" name="InvoiceItem[' + rowCount + '][quantity]" class="form-control form-control-sm quantity-input text-right" value="' + qty + '" step="0.001" min="0">' +
            '</td>' +
            '<td>' +
                '<select name="InvoiceItem[' + rowCount + '][unit_id]" class="form-control form-control-sm text-center">' +
                    createUnitOptions('') +
                '</select>' +
            '</td>' +
            '<td>' +
                '<input type="number" name="InvoiceItem[' + rowCount + '][unit_price]" class="form-control form-control-sm unit-price-input text-right" value="' + unitPrice + '" step="0.01">' +
            '</td>' +
            '<td>' +
                '<input type="text" name="InvoiceItem[' + rowCount + '][amount]" class="form-control form-control-sm amount-input text-right" readonly style="background-color: #f8f9fa;" value="' + amount + '">' +
            '</td>' +
            '<td class="text-center align-middle">' +
                '<input type="hidden" name="InvoiceItem[' + rowCount + '][has_vat]" value="0">' +
                '<input type="checkbox" class="has-vat-checkbox" name="InvoiceItem[' + rowCount + '][has_vat]" value="1" ' + (hasVat ? 'checked' : '') + ' title="คิด VAT">' +
            '</td>' +
            '<td class="text-center">' +
                '<button type="button" class="btn btn-sm btn-danger btn-remove-item" title="ลบรายการ"><i class="fas fa-trash"></i></button>' +
            '</td>' +
        '</tr>';

        table.append(newRow);
        initializeAutocomplete(table.find('tr:last .item-description-input'));
    });

    calculateTotal();
    showMessage('success', 'เพิ่มรายการจากเอกสารที่เลือกเรียบร้อยแล้ว');
});

$(document).ready(function() {
    loadProductsData();
    calculateTotal();
    $('.item-description-input').each(function() {
        initializeAutocomplete($(this));
    });

    // หากเปิดฟอร์มใบเสร็จมาแล้วมีเลือก quotation_id อยู่แล้ว หรือ copy มา ให้โหลด related docs
    if ('{$model->invoice_type}' === 'receipt') {
        var currentJobId = $('#invoice-job-id').val();
        var copyFromId = '{$copyFromStr}';
        if (currentJobId || copyFromId) {
            loadRelatedDocs(currentJobId, copyFromId);
        }
    }
});
JS;

$this->registerJs($js);

$typeLabels = Invoice::getTypeOptions();
$currentTypeLabel = isset($typeLabels[$model->invoice_type]) ? $typeLabels[$model->invoice_type] : 'เอกสาร';
?>

<div class="invoice-form">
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
        'id' => 'invoice-form',
        'options' => ['class' => 'form-horizontal'],
    ]); ?>

    <div class="card">
        <div class="card-header">
            <h5 class="card-title mb-0">
                <i class="fas fa-file-invoice"></i> ข้อมูล<?= $currentTypeLabel ?>
            </h5>
        </div>
        <div class="card-body">
            <div class="row">
                <div class="col-md-4">
                    <?= $form->field($model, 'invoice_number')->textInput([
                        'maxlength' => true,
                        'readonly' => !$model->isNewRecord && !$isCopyReceipt,
                        'placeholder' => 'จะสร้างอัตโนมัติ'
                    ]) ?>

                    <?= $form->field($model, 'invoice_date')->widget(DatePicker::class, [
                        'options' => ['placeholder' => 'เลือกวันที่'],
                        'pluginOptions' => [
                            'autoclose' => true,
                            'format' => 'yyyy-mm-dd',
                            'todayHighlight' => true,
                        ]
                    ]) ?>

                    <?= $form->field($model, 'quotation_id')->widget(Select2::className(), [
                        'data' => $quotationData,
                        'language' => 'th',
                        'options' => [
                            'placeholder' => '...เลือกใบเสนอราคา...',
                            'id' => 'invoice-job-id',
                        ],
                        'pluginOptions' => [
                            'allowClear' => true,
                        ],
                    ]) ?>

                    <?= $form->field($model, 'customer_name')->textInput([
                        'maxlength' => true,
                        'placeholder' => 'ชื่อลูกค้า',
                        'id' => 'invoice-customer-name',
                        'readonly' => $isCopyReceipt,
                    ]) ?>

                    <?= $form->field($model, 'customer_address')->textarea([
                        'rows' => 3,
                        'placeholder' => 'ที่อยู่ลูกค้า',
                        'id' => 'invoice-customer-address',
                        'readonly' => $isCopyReceipt,
                    ]) ?>
                </div>
                <div class="col-md-4" style="padding-top: 20px;">
                    <?= $form->field($model, 'customer_tax_id')->textInput([
                        'maxlength' => true,
                        'placeholder' => 'เลขประจำตัวผู้เสียภาษี',
                        'id' => 'invoice-customer-tax-id',
                        'readonly' => $isCopyReceipt,
                    ]) ?>

                    <?= $form->field($model, 'payment_term_id')->widget(
                        Select2::className(),
                        [
                            'data' => \yii\helpers\ArrayHelper::map(\backend\models\Paymentterm::find()->all(), 'id', 'name'),
                            'options' => [
                                'placeholder' => 'เลือกเงื่อนไขชําระเงิน...',
                                'id' => 'invoice-payment_term_id',
                                'onchange' => 'calculateDueDate($(this))',
                                'disabled' => $isCopyReceipt,
                            ],
                            'pluginOptions' => [
                                'allowClear' => true,
                            ],
                        ]
                    ) ?>
                    <?php if ($isCopyReceipt): ?>
                        <?= Html::activeHiddenInput($model, 'payment_term_id') ?>
                    <?php endif; ?>

                    <?= $form->field($model, 'due_date')->widget(DatePicker::class, [
                        'options' => ['placeholder' => 'วันครบกำหนดชำระ', 'id' => 'invoice-due-date', 'readonly' => true],
                        'pluginOptions' => [
                            'autoclose' => true,
                            'format' => 'yyyy-mm-dd',
                            'todayHighlight' => true,
                        ]
                    ]) ?>

                    <?php if ($model->invoice_type == Invoice::TYPE_BILL_PLACEMENT): ?>
                        <?= $form->field($model, 'payment_due_date')->widget(DatePicker::class, [
                            'options' => ['placeholder' => 'วันนัดชำระเงิน'],
                            'pluginOptions' => [
                                'autoclose' => true,
                                'format' => 'yyyy-mm-dd',
                            ]
                        ]) ?>

                        <?= $form->field($model, 'check_due_date')->widget(DatePicker::class, [
                            'options' => ['placeholder' => 'วันนัดรับเช็ค'],
                            'pluginOptions' => [
                                'autoclose' => true,
                                'format' => 'yyyy-mm-dd',
                            ]
                        ]) ?>
                    <?php endif; ?>
                </div>
                <div class="col-md-4" style="padding-top: 20px;">
                    <?= $form->field($model, 'po_number')->textInput(['maxlength' => true, 'placeholder' => 'เลขที่ใบสั่งซื้อ', 'readonly' => $isCopyReceipt]) ?>

                    <?= $form->field($model, 'po_date')->widget(DatePicker::class, [
                        'options' => ['placeholder' => 'วันที่ใบสั่งซื้อ', 'readonly' => $isCopyReceipt],
                        'pluginOptions' => [
                            'autoclose' => true,
                            'format' => 'yyyy-mm-dd',
                        ]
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
            <?php if (!$isCopyReceipt): ?>
                <?php if ($model->invoice_type == Invoice::TYPE_RECEIPT): ?>
                    <button type="button" class="btn btn-sm btn-warning btn-refresh-related-docs me-2">
                        <i class="fas fa-file-invoice-dollar"></i> โหลดเอกสารแจ้งหนี้/ลดหนี้ที่ผูกกับ QT
                    </button>
                <?php endif; ?>
                <button type="button" class="btn btn-sm btn-info btn-load-job-items me-2">
                    <i class="fas fa-download"></i> โหลดจากใบงาน
                </button>
                <button type="button" class="btn btn-sm btn-primary btn-add-item">
                    <i class="fas fa-plus"></i> เพิ่มรายการ
                </button>
            <?php endif; ?>
        </div>
        <?php if ($model->invoice_type == Invoice::TYPE_RECEIPT): ?>
            <!-- Card Section สำหรับเลือกใบแจ้งหนี้ / ใบกำกับ / ใบลดหนี้ ที่ผูกกับใบเสนอราคา -->
            <div id="related-docs-container" class="border-bottom p-3" style="background-color: #fcfcfc; display: none;">
                <div class="d-flex justify-content-between align-items-center mb-2">
                    <h6 class="mb-0 text-primary font-weight-bold">
                        <i class="fas fa-link mr-1"></i> รายการใบแจ้งหนี้ / ใบกำกับภาษี และใบลดหนี้/ใบเพิ่มหนี้ ที่ผูกกับใบเสนอราคานี้
                    </h6>
                    <button type="button" class="btn btn-sm btn-success btn-apply-selected-docs" disabled>
                        <i class="fas fa-plus-circle mr-1"></i> นำรายการที่เลือกไปทำใบเสร็จ
                    </button>
                </div>
                <div class="alert alert-info py-2 px-3 mb-2 small">
                    <i class="fas fa-info-circle mr-1"></i> ท่านสามารถเลือกใบแจ้งหนี้/ใบกำกับภาษี และใบลดหนี้/ใบเพิ่มหนี้ เพื่อดึงรายการมาบันทึกในใบเสร็จรับเงินนี้ได้ (รายการที่เคยออกใบเสร็จไปแล้วจะมีการแจ้งเตือน)
                </div>
                <div class="table-responsive">
                    <table class="table table-sm table-bordered table-hover mb-0" id="related-docs-table">
                        <thead class="thead-light">
                            <tr class="text-center small">
                                <th width="4%"><input type="checkbox" id="check-all-related-docs"></th>
                                <th width="15%">ประเภทเอกสาร</th>
                                <th width="18%">เลขที่เอกสาร</th>
                                <th width="12%">วันที่เอกสาร</th>
                                <th width="15%" class="text-right">มูลค่า/ยอดสุทธิ</th>
                                <th width="12%" class="text-right">VAT</th>
                                <th width="24%">สถานะการทำใบเสร็จ</th>
                            </tr>
                        </thead>
                        <tbody>
                            <!-- Populated by JS -->
                        </tbody>
                    </table>
                </div>
            </div>
        <?php endif; ?>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table id="items-table" class="table table-bordered table-sm mb-0">
                    <thead class="table-light">
                        <tr>
                            <th width="5%">ลำดับ</th>
                            <th width="35%">รายการ</th>
                            <th width="10%">จำนวน</th>
                            <th width="10%">หน่วย</th>
                            <th width="15%">ราคาต่อหน่วย</th>
                            <th width="12%">จำนวนเงิน</th>
                            <th width="8%" class="text-center">คิด VAT</th>
                            <th width="5%"></th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($items as $index => $item): ?>
                            <tr>
                                <td class="text-center"><?= $index + 1 ?></td>
                                <td>
                                    <?= Html::hiddenInput("InvoiceItem[{$index}][product_id]", $item->product_id, [
                                        'class' => 'product-id-input'
                                    ]) ?>
                                    <?= Html::textInput("InvoiceItem[{$index}][item_description]", $item->item_description, [
                                        'class' => 'form-control form-control-sm item-description-input',
                                        'placeholder' => 'รายละเอียดสินค้า/บริการ',
                                        'autocomplete' => 'off',
                                        'readonly' => $isCopyReceipt,
                                    ]) ?>
                                    <div class="autocomplete-dropdown"></div>
                                </td>
                                <td>
                                    <?= Html::textInput("InvoiceItem[{$index}][quantity]", $item->quantity ?: '1', [
                                        'class' => 'form-control form-control-sm quantity-input text-right',
                                        'type' => 'number',
                                        'step' => '0.001',
                                        'min' => '0',
                                        'readonly' => $isCopyReceipt,
                                    ]) ?>
                                </td>
                                <td>
                                    <?= Html::dropDownList(
                                        "InvoiceItem[{$index}][unit_id]",
                                        $item->unit_id,
                                        $sortedUnits,
                                        [
                                            'prompt' => 'เลือกหน่วย',
                                            'class' => 'form-control form-control-sm text-center',
                                            'disabled' => $isCopyReceipt,
                                        ]
                                    ) ?>
                                    <?php if ($isCopyReceipt): ?>
                                        <?= Html::hiddenInput("InvoiceItem[{$index}][unit_id]", $item->unit_id) ?>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?= Html::textInput("InvoiceItem[{$index}][unit_price]", $item->unit_price ?: '0.000', [
                                        'class' => 'form-control form-control-sm unit-price-input text-right',
                                        'type' => 'number',
                                        'step' => '0.001',
                                    ]) ?>
                                </td>
                                <td>
                                    <?= Html::textInput("InvoiceItem[{$index}][amount]", $item->amount ?: '0.000', [
                                        'class' => 'form-control form-control-sm amount-input text-right',
                                        'readonly' => true,
                                        'style' => 'background-color: #f8f9fa;'
                                    ]) ?>
                                </td>
                                <td class="text-center align-middle">
                                    <input type="hidden" name="InvoiceItem[<?= $index ?>][has_vat]" value="0">
                                    <input type="checkbox" class="has-vat-checkbox" name="InvoiceItem[<?= $index ?>][has_vat]" value="1" <?= ((int)$item->has_vat === 1) ? 'checked' : '' ?> <?= $isCopyReceipt ? 'disabled' : '' ?> title="คิด VAT">
                                    <?php if ($isCopyReceipt): ?>
                                        <input type="hidden" name="InvoiceItem[<?= $index ?>][has_vat]" value="<?= ((int)$item->has_vat === 1) ? 1 : 0 ?>">
                                    <?php endif; ?>
                                </td>
                                <td class="text-center">
                                    <?php if (!$isCopyReceipt): ?>
                                    <button type="button" class="btn btn-sm btn-danger btn-remove-item"
                                        title="ลบรายการ">
                                        <i class="fas fa-trash"></i>
                                    </button>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- Summary Section -->
    <div class="card mt-3">
        <div class="card-header">
            <h5 class="card-title mb-0">
                <i class="fas fa-calculator"></i> สรุปยอดเงิน
            </h5>
        </div>
        <div class="card-body">
            <div class="row">
                <div class="col-md-6">
                    <?= $form->field($model, 'notes')->textarea([
                        'rows' => 4,
                        'placeholder' => 'หมายเหตุเพิ่มเติม'
                    ]) ?>
                </div>
                <div class="col-md-6">
                    <div class="row">
                        <div class="col-sm-12">
                            <?= Html::hiddenInput('Invoice[subtotal]', $model->subtotal, ['id' => 'invoice-subtotal-hidden']) ?>
                            <?= $form->field($model, 'subtotal', ['enableClientValidation' => false])->textInput([
                                'type' => 'text',
                                'readonly' => true,
                                'disabled' => true,
                                'class' => 'form-control text-right',
                                'style' => 'background-color: #f8f9fa;'
                            ]) ?>
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-sm-6">
                            <?= $form->field($model, 'discount_percent', [
                                'template' => '{label}<div class="input-group"><div class="input-group-prepend"><span class="input-group-text">%</span></div>{input}</div>{error}'
                            ])->textInput([
                                'type' => 'number',
                                'step' => 'any',
                                'min' => '0',
                                'max' => '100',
                                'class' => 'form-control text-right',
                                'readonly' => $isCopyReceipt,
                            ]) ?>
                        </div>
                        <div class="col-sm-6">
                            <?= $form->field($model, 'discount_amount', ['enableClientValidation' => false])->textInput([
                                'id' => 'invoice-discount_amount',
                                'class' => 'form-control text-right',
                                'readonly' => $isCopyReceipt,
                                'name' => 'discount_amount_display',
                                'value' => number_format($model->discount_amount, 2)
                            ]) ?>
                            <?= Html::hiddenInput('Invoice[discount_amount]', $model->discount_amount, ['id' => 'invoice-discount_amount-hidden']) ?>
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-sm-6">
                            <?= $form->field($model, 'vat_percent', [
                                'template' => '{label}<div class="input-group"><div class="input-group-prepend"><span class="input-group-text">%</span></div>{input}</div>{error}'
                            ])->textInput([
                                'type' => 'number',
                                'step' => '0.01',
                                'min' => '0',
                                'max' => '100',
                                'class' => 'form-control text-right',
                                'readonly' => $isCopyReceipt,
                            ]) ?>
                        </div>
                        <div class="col-sm-6">
                            <?= Html::hiddenInput('Invoice[vat_amount]', $model->vat_amount, ['id' => 'invoice-vat_amount-hidden']) ?>
                            <?= $form->field($model, 'vat_amount', ['enableClientValidation' => false])->textInput([
                                'type' => 'text',
                                'readonly' => true,
                                'disabled' => true,
                                'class' => 'form-control text-right',
                                'style' => 'background-color: #f8f9fa;'
                            ]) ?>
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-sm-6 text-right">
                            <label class="col-form-label"><strong>จำนวนเงินรวมทั้งสิ้น</strong></label>
                        </div>
                        <div class="col-sm-6">
                            <?= Html::hiddenInput('Invoice[total_amount]', $model->total_amount, ['id' => 'invoice-total_amount-hidden']) ?>
                            <?= $form->field($model, 'total_amount', ['enableClientValidation' => false])->textInput([
                                'type' => 'text',
                                'readonly' => true,
                                'disabled' => true,
                                'class' => 'form-control text-right font-weight-bold',
                                'style' => 'background-color: #e9ecef; font-size: 1.2em;'
                            ])->label(false) ?>
                        </div>
                    </div>

                    <?php if ($isCopyReceipt && isset($sourceInvoice)): ?>
                    <div class="row mt-3">
                        <div class="col-sm-12">
                            <div class="alert alert-info">
                                <div class="d-flex justify-content-between align-items-center mb-2">
                                    <strong>ยอดตามใบวางบิล:</strong>
                                    <span id="source-total-amount" data-amount="<?= $sourceInvoice->total_amount ?>" data-paid="<?= isset($totalPaid) ? $totalPaid : 0 ?>" class="font-weight-bold">
                                        <?= number_format($sourceInvoice->total_amount, 2) ?>
                                    </span>
                                </div>
                                <div class="d-flex justify-content-between align-items-center mb-2">
                                    <strong>ยอดที่ชำระแล้ว:</strong>
                                    <span class="text-success">
                                        <?= number_format(isset($totalPaid) ? $totalPaid : 0, 2) ?>
                                    </span>
                                </div>
                                <div class="d-flex justify-content-between align-items-center">
                                    <strong>ยอดคงเหลือ:</strong>
                                    <span id="remaining-amount" class="font-weight-bold">0.00</span>
                                </div>
                            </div>
                        </div>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
        <div class="card-footer text-right">
            <?= Html::submitButton('<i class="fas fa-save"></i> บันทึก', ['class' => 'btn btn-success']) ?>
            <?= Html::a('<i class="fas fa-times"></i> ยกเลิก', ['index'], ['class' => 'btn btn-secondary']) ?>
        </div>
    </div>

    <?php ActiveForm::end(); ?>
</div>
<style>
.autocomplete-dropdown {
    position: absolute;
    top: 100%;
    left: 0;
    width: 100%;
    max-height: 200px;
    overflow-y: auto;
    background-color: #fff;
    border: 1px solid #ced4da;
    border-radius: 0.25rem;
    z-index: 1050;
    display: none;
    box-shadow: 0 0.5rem 1rem rgba(0, 0, 0, 0.15);
}

.autocomplete-item {
    padding: 0.5rem;
    cursor: pointer;
    border-bottom: 1px solid #e9ecef;
}

.autocomplete-item:last-child {
    border-bottom: none;
}

.autocomplete-item:hover, .autocomplete-item.highlighted {
    background-color: #f8f9fa;
}

.product-code {
    color: #666;
    font-size: 12px;
}

.autocomplete-item.highlighted .product-code {
    color: #e9ecef;
}

td {
    position: relative;
}

/* ป้องกันปัญหา overflow ของ table */
.table-responsive {
    overflow: visible !important;
}

.table {
    overflow: visible !important;
}

.card-body {
    overflow: visible !important;
}

/* เพิ่ม z-index สำหรับ table cell ที่มี autocomplete */
td:has(.autocomplete-dropdown) {
    z-index: 1000;
    position: relative;
}
</style>

<?php
$url_to_get_payment_term_day = Url::to(['invoice/get-payment-term-day'], true);
$script = <<< JS
function delete_doc(e){
    var file_name = e.attr('data-var');
    if(file_name != null){
        $(".delete-doc-list").val(file_name);
        $("#form-delete-doc-file").submit();
    }
}

function calculateDueDate(e){
    var id = $(e).val();
    var invoiceDate = $('#invoice-invoice_date').val();
    if(id!=null && id!=''){
        $.ajax({
            url: '$url_to_get_payment_term_day',
            type: 'post',
            dataType: 'html',
            data: {id: id},
            success: function(data){
                var startDate = new Date();
                if(invoiceDate != ''){
                    startDate = new Date(invoiceDate);
                }
                var dueDate = new Date(startDate); // copy date object
                dueDate.setDate(dueDate.getDate() + parseInt(data)); // เพิ่มจำนวนวัน
                $("#invoice-due-date").val(
                    dueDate.getFullYear() + "-" + 
                    ("0" + (dueDate.getMonth() + 1)).slice(-2) + "-" + 
                    ("0" + dueDate.getDate()).slice(-2)
                );
            },
            error: function(data){
                console.log(data);
            }
            });
    }
}
JS;
$this->registerJs($script, static::POS_END);
?>