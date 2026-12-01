<?php

use wbraganca\dynamicform\DynamicFormWidget;
use yii\helpers\Html;
use yii\widgets\ActiveForm;
use yii\helpers\ArrayHelper;
use backend\models\JournalTrans;
use backend\models\Product;
use kartik\date\DatePicker;
use kartik\select2\Select2;
use yii\helpers\Url;

/* @var $this yii\web\View */
/* @var $model common\models\JournalTransX */
/* @var $lines common\models\JournalTransLineX[] */
/* @var $form yii\widgets\ActiveForm */

$this->registerJsFile('@web/js/journal-trans.js', ['depends' => [\yii\web\JqueryAsset::class]]);

$model_doc = \common\models\JournalTransDoc::find()->where(['journal_trans_id' => $model->id])->all();

// CSS สำหรับ autocomplete และ alerts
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
    z-index: 1050;
    background: white;
    border: 1px solid #ccc;
    max-height: 280px;
    overflow-y: auto;
    min-width: 420px;
    max-width: 560px;
    white-space: normal;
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
}

.item-number {
    font-weight: bold;
    color: #6c757d;
}

.dynamicform_wrapper .btn-success {
    margin-right: 5px;
}

.table-responsive {
    overflow: visible !important;
    border: 1px solid #dee2e6;
    border-radius: 0.375rem;
}

.table-responsive .table {
    overflow: visible !important;
}

.bg-light {
    background-color: #f8f9fa !important;
}

.stock-alert {
    position: relative;
}

.stock-warning {
    background-color: #fff3cd !important;
    border-color: #ffeaa7 !important;
    color: #856404;
}

.stock-error {
    background-color: #f8d7da !important;
    border-color: #f5c6cb !important;
    color: #721c24;
}

.warehouse-option-with-stock {
    display: flex;
    justify-content: space-between;
}

.warehouse-stock-info {
    color: #666;
    font-size: 0.9em;
}

.alert-message {
    position: absolute;
    top: -25px;
    left: 0;
    right: 0;
    z-index: 1000;
    font-size: 11px;
    padding: 2px 5px;
    border-radius: 3px;
    display: none;
}

.alert-warning {
    background-color: #fff3cd;
    color: #856404;
    border: 1px solid #ffeaa7;
}

.alert-danger {
    background-color: #f8d7da;
    color: #721c24;
    border: 1px solid #f5c6cb;
}
CSS;

$this->registerCss($autocompleteCSS);

// Register Font Awesome
$this->registerCssFile('https://cdnjs.cloudflare.com/ajax/libs/font-awesome/4.7.0/css/font-awesome.min.css');

// URL สำหรับ AJAX
$ajax_url = Url::to(['get-product-info']);
$stock_url = Url::to(['get-product-stock']);
$lot_url = Url::to(['get-product-lots']);

// JavaScript สำหรับ autocomplete และ stock management
$autocompleteJs = <<<JS
// ตัวแปรเก็บข้อมูลสินค้า
var productsData = [];
var productStockData = {};
var productLotData = {};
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

// ฟังก์ชันโหลดข้อมูลสต็อกสินค้า
function loadProductStock(productId, index, preselectWarehouseId, preselectLotNo) {
    $.ajax({
        url: '$stock_url',
        type: 'GET',
        data: { 
            action: 'get-product-stock',
            product_id: productId 
        },
        dataType: 'json',
        success: function(data) {
            productStockData[productId] = data;
            updateWarehouseOptions(index, productId, preselectWarehouseId, preselectLotNo);
        },
        error: function() {
            console.log('Error loading product stock data');
            productStockData[productId] = [];
        }
    });
}

// ฟังก์ชันโหลดรายการ Lot และรายละเอียดสินค้าในคลังที่เลือก
function loadProductLots(productId, warehouseId, index, preselectLotNo) {
    var lotSelect = $('.lot-select[data-index="' + index + '"]');
    var descPreview = $('.lot-desc-preview[data-index="' + index + '"]');

    lotSelect.empty();
    lotSelect.append('<option value="">-- ตัดอัตโนมัติ (FIFO) --</option>');
    descPreview.text('').hide();

    if (!productId || !warehouseId) {
        return;
    }

    var cacheKey = productId + '_' + warehouseId;
    var renderLots = function(lots) {
        lotSelect.empty();
        lotSelect.append('<option value="">-- ตัดอัตโนมัติ (FIFO) --</option>');
        if (lots && lots.length > 0) {
            lots.forEach(function(lot) {
                if (lot.lot_no !== '') {
                    var opt = $('<option>')
                        .val(lot.lot_no)
                        .text(lot.label)
                        .attr('data-qty', lot.qty)
                        .attr('data-price', lot.unit_price)
                        .attr('data-desc', lot.description || '');
                    lotSelect.append(opt);
                }
            });
        }
        if (preselectLotNo) {
            lotSelect.val(preselectLotNo).trigger('change');
        }
    };

    $.ajax({
        url: '$lot_url',
        type: 'GET',
        data: {
            product_id: productId,
            warehouse_id: warehouseId
        },
        dataType: 'json',
        success: function(data) {
            productLotData[cacheKey] = data || [];
            renderLots(productLotData[cacheKey]);
        },
        error: function() {
            productLotData[cacheKey] = [];
            renderLots([]);
        }
    });
}

// ฟังก์ชันอัพเดตตัวเลือกคลังสินค้า
function updateWarehouseOptions(index, productId, preselectWarehouseId, preselectLotNo) {
    var warehouseSelect = $('.warehouse-select[data-index="' + index + '"]');
    var stockData = productStockData[productId] || [];
    // Clear current options
    warehouseSelect.empty();
    warehouseSelect.append('<option value="">-- เลือกคลัง --</option>');
    
    var availableWarehouses = [];
    // Add warehouses that have this product in stock
    stockData.forEach(function(stock) {
        if (stock.qty > 0) {
            var optionText = stock.warehouse_name + ' (คงเหลือ: ' + stock.qty + ' ' + (stock.unit || '') + ')';
            warehouseSelect.append('<option value="' + stock.warehouse_id + '" data-stock="' + stock.qty + '">' + optionText + '</option>');
            availableWarehouses.push(stock);
        }
    });
    
    // Clear stock display
    $('.line-product-onhand[data-index="' + index + '"]').val('');

    if (preselectWarehouseId) {
        warehouseSelect.val(preselectWarehouseId);
        var selOpt = warehouseSelect.find('option:selected');
        if (selOpt.length && selOpt.val()) {
            $('.line-product-onhand[data-index="' + index + '"]').val(selOpt.data('stock') || 0);
            loadProductLots(productId, preselectWarehouseId, index, preselectLotNo);
        }
    } else if (availableWarehouses.length === 1) {
        // ถ้ามีคลังที่มีสต็อกเพียงคลังเดียว เลือกให้อัตโนมัติแล้วโหลด Lot เลย
        var onlyWhId = availableWarehouses[0].warehouse_id;
        warehouseSelect.val(onlyWhId);
        $('.line-product-onhand[data-index="' + index + '"]').val(availableWarehouses[0].qty || 0);
        loadProductLots(productId, onlyWhId, index, preselectLotNo);
    } else {
        $('.lot-select[data-index="' + index + '"]').empty().append('<option value="">-- เลือกคลังก่อน --</option>');
        $('.lot-desc-preview[data-index="' + index + '"]').text('').hide();
    }
}

// ฟังก์ชันค้นหาสินค้า (รองรับทั้งรหัส, ชื่อสินค้า และรายละเอียดของ Lot)
function searchProducts(query) {
    if (!query || query.length < 1) return [];
    
    query = query.toLowerCase();
    var matched = productsData.filter(function(product) {
        var inBasic = (product.name && product.name.toLowerCase().includes(query)) ||
                      (product.code && product.code.toLowerCase().includes(query)) ||
                      (product.display && product.display.toLowerCase().includes(query));
        var inLot = product.is_lot_item && (
            (product.lot_description && product.lot_description.toLowerCase().includes(query)) ||
            (product.lot_no && product.lot_no.toLowerCase().includes(query))
        );
        return inBasic || inLot;
    });

    // จัดลำดับ: ถ้าพิมพ์คำที่ตรงกับรายละเอียด Lot ให้นำรายการ Lot ที่ตรงขึ้นมาก่อน
    matched.sort(function(a, b) {
        var aLotMatch = a.is_lot_item && a.lot_description && a.lot_description.toLowerCase().includes(query) ? 1 : 0;
        var bLotMatch = b.is_lot_item && b.lot_description && b.lot_description.toLowerCase().includes(query) ? 1 : 0;
        if (aLotMatch !== bLotMatch) return bLotMatch - aLotMatch;
        return (a.is_lot_item ? 1 : 0) - (b.is_lot_item ? 1 : 0);
    });

    return matched.slice(0, 15);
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
        var html = '';
        if (product.is_lot_item) {
            var shortDesc = product.lot_description.length > 90 ? product.lot_description.substring(0, 90) + '...' : product.lot_description;
            html = '<div><span class="badge badge-info bg-info text-white" style="font-size:10px;">Lot: ' + $('<div>').text(product.lot_no).html() + '</span> <strong>' + $('<div>').text(shortDesc).html() + '</strong></div>' +
                   '<div class="product-code">' + $('<div>').text(product.code + ' - ' + product.name).html() + ' | คลัง: ' + $('<div>').text(product.warehouse_name).html() + ' (คงเหลือ: ' + product.lot_qty + ' ' + $('<div>').text(product.unit_name || '').html() + ')</div>';
        } else {
            html = '<div>' + $('<div>').text(product.name).html() + '</div><div class="product-code">' + $('<div>').text(product.code).html() + '</div>';
        }
        var item = $('<div class="autocomplete-item">')
            .html(html)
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
    
    // อัพเดตราคา
    $('.price-input[data-index="' + index + '"]').val(product.price);
    
    $('.line-unit-id[data-index="' + index + '"]').val(product.unit_id);
     
    $('.line-unit-name[data-index="' + index + '"]').val(product.unit_name);

    // ล้างค่าเดิม
    $('.warehouse-select[data-index="' + index + '"]').val('');
    $('.line-product-onhand[data-index="' + index + '"]').val('');
    $('.qty-input[data-index="' + index + '"]').val('');
    $('.line-remark-hidden[data-index="' + index + '"]').val(product.is_lot_item ? (product.lot_description || '') : '');
    
    // โหลดข้อมูลสต็อกและอัพเดตคลังสินค้า (ถ้าเลือกจากรายการ Lot ให้ pre-select คลังและ Lot ให้อัตโนมัติ)
    if (product.is_lot_item && product.warehouse_id && product.lot_no) {
        loadProductStock(product.id, index, product.warehouse_id, product.lot_no);
    } else {
        loadProductStock(product.id, index, null, null);
    }
    
    // ซ่อน dropdown
    $('.autocomplete-dropdown[data-index="' + index + '"]').hide();
    
    // คำนวณยอดรวม
    calculateLineTotal(index);
}

// ฟังก์ชันตรวจสอบจำนวนสินค้า
function validateQuantity(index) {
    var qtyInput = $('.qty-input[data-index="' + index + '"]');
    var stockOnHand = parseFloat($('.line-product-onhand[data-index="' + index + '"]').val()) || 0;
    var requestedQty = parseFloat(qtyInput.val()) || 0;
    var alertDiv = $('.alert-message[data-index="' + index + '"]');
    
    // Remove existing alert classes
    qtyInput.removeClass('stock-warning stock-error');
    alertDiv.hide();
    
    if (requestedQty > stockOnHand && stockOnHand > 0) {
        qtyInput.addClass('stock-error');
        qtyInput.val(stockOnHand);
        
        alertDiv.removeClass('alert-warning').addClass('alert-danger');
        alertDiv.html('จำนวนเกินคงเหลือ! ปรับเป็น ' + stockOnHand + ' แทน');
        alertDiv.show();
        
        // Hide alert after 3 seconds
        setTimeout(function() {
            alertDiv.fadeOut();
        }, 3000);
        
        return stockOnHand;
    } else if (requestedQty > stockOnHand * 0.8 && stockOnHand > 0) {
        qtyInput.addClass('stock-warning');
        alertDiv.removeClass('alert-danger').addClass('alert-warning');
        alertDiv.html('เตือน: ใกล้หมดสต็อก!');
        alertDiv.show();
        
        setTimeout(function() {
            alertDiv.fadeOut();
        }, 3000);
    }
    
    return requestedQty;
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
    
    // Event การเลือกคลังสินค้า
    $(document).on('change', '.warehouse-select', function() {
        var index = $(this).attr('data-index');
        var warehouseId = $(this).val();
        var productId = $('.product-id-hidden[data-index="' + index + '"]').val();
        var selectedOption = $(this).find('option:selected');
        var stockQty = selectedOption.data('stock') || 0;
        
        $('.line-product-onhand[data-index="' + index + '"]').val(stockQty);
        
        // โหลดรายการ Lot ของสินค้าในคลังที่เลือก
        loadProductLots(productId, warehouseId, index, null);
        
        // Clear quantity when warehouse changes
        $('.qty-input[data-index="' + index + '"]').val('');
        calculateLineTotal(index);
    });

    // Event การเลือก Lot / รายละเอียดสินค้า
    $(document).on('change', '.lot-select', function() {
        var index = $(this).attr('data-index');
        var selectedOpt = $(this).find('option:selected');
        var lotNo = $(this).val();
        var descPreview = $('.lot-desc-preview[data-index="' + index + '"]');

        if (lotNo) {
            var lotQty = parseFloat(selectedOpt.attr('data-qty')) || 0;
            var lotPrice = parseFloat(selectedOpt.attr('data-price')) || 0;
            var lotDesc = selectedOpt.attr('data-desc') || '';

            $('.line-product-onhand[data-index="' + index + '"]').val(lotQty);
            if (lotPrice > 0) {
                $('.price-input[data-index="' + index + '"]').val(lotPrice.toFixed(2));
            }
            $('.line-remark-hidden[data-index="' + index + '"]').val(lotDesc);

            if (lotDesc) {
                descPreview.text(lotDesc).show();
            } else {
                descPreview.text('').hide();
            }
        } else {
            // กลับไปใช้ยอดคงเหลือรวมของคลัง (FIFO)
            var whOpt = $('.warehouse-select[data-index="' + index + '"] option:selected');
            var whStock = whOpt.data('stock') || 0;
            if (whStock > 0) {
                $('.line-product-onhand[data-index="' + index + '"]').val(whStock);
            }
            $('.line-remark-hidden[data-index="' + index + '"]').val('');
            descPreview.text('').hide();
        }
        validateQuantity(index);
        calculateLineTotal(index);
    });
    
    // Event การกรอกจำนวน
    $(document).on('input change', '.qty-input', function() {
        var index = $(this).attr('data-index');
        var validatedQty = validateQuantity(index);
        $(this).val(validatedQty);
        //calculateLineTotal(index);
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

// 3. แก้ไข JavaScript - ลบ click handler ที่ซ้ำซ้อน
$dynamicFormJs = <<<JS
$(document).ready(function() {
    console.log('Dynamic form JS loaded');
    
    // ลบ click handler เดิมออก และใช้แค่ event ของ DynamicFormWidget
    
    // จัดการเมื่อเพิ่มรายการใหม่
    $('.dynamicform_wrapper').on('afterInsert', function(e, item) {
        console.log('After insert triggered');
        setTimeout(function() {
            updateAllDataIndexes();
            updateItemNumbers();
            
            var \$item = $(item);
            \$item.find('.product-autocomplete').val('');
            \$item.find('.product-id-hidden').val('');
            \$item.find('.lot-select').empty().append('<option value="">-- ตัดอัตโนมัติ (FIFO) --</option>');
            \$item.find('.line-remark-hidden').val('');
            \$item.find('.lot-desc-preview').text('').hide();
            \$item.find('.line-product-onhand').val('');
            \$item.find('input[type="number"]').val('');
            
            calculateGrandTotal();
        }, 100);
    });
    
    $('.dynamicform_wrapper').on('afterDelete', function(e) {
        console.log('After delete triggered');
        setTimeout(function() {
            updateAllDataIndexes();
            updateItemNumbers();
            calculateGrandTotal();
        }, 100);
    });
    
    // เพิ่ม beforeInsert event เพื่อ debug
    $('.dynamicform_wrapper').on('beforeInsert', function(e, item) {
        console.log('Before insert triggered');
    });
    
    function updateAllDataIndexes() {
        $('.dynamicform_wrapper .item').each(function(index) {
            var \$item = $(this);
            
            \$item.find('.product-autocomplete').attr('data-index', index);
            \$item.find('.product-id-hidden').attr('data-index', index);
            \$item.find('.autocomplete-dropdown').attr('data-index', index);
            \$item.find('.warehouse-select').attr('data-index', index);
            \$item.find('.lot-select').attr('data-index', index);
            \$item.find('.line-remark-hidden').attr('data-index', index);
            \$item.find('.lot-desc-preview').attr('data-index', index);
            \$item.find('.line-product-onhand').attr('data-index', index);
            \$item.find('.qty-input').attr('data-index', index);
            \$item.find('.price-input').attr('data-index', index);
            \$item.find('.line-unit-id').attr('data-index', index);
            \$item.find('.line-unit-name').attr('data-index', index);
            \$item.find('.line-total').attr('data-index', index);
            \$item.find('.alert-message').attr('data-index', index);
        });
    }
    
    function updateItemNumbers() {
        $('.dynamicform_wrapper .item').each(function(index) {
            $(this).find('.item-number').text(index + 1);
        });
    }
    
    // Debug: เช็ค DynamicFormWidget initialization
    setTimeout(function() {
        console.log('Add button count:', $('.add-item').length);
        console.log('DynamicForm wrapper:', $('.dynamicform_wrapper').length);
        
        // Test manual click
        $('.add-item').off('click').on('click', function(e) {
            console.log('Manual add button clicked');
            e.preventDefault();
            // DynamicFormWidget จะจัดการเอง
        });
    }, 1000);
    
    updateAllDataIndexes();
    updateItemNumbers();
});
JS;
$this->registerJs($dynamicFormJs, \yii\web\View::POS_READY);
// 4. เพิ่ม debug script เพิ่มเติม
$debugJs = <<<JS
$(document).ready(function() {
    // ตรวจสอบ jQuery และ DynamicFormWidget
    console.log('jQuery version:', $.fn.jquery);
    console.log('DynamicFormWidget available:', typeof $.fn.dynamicform !== 'undefined');
    
    // เช็ค elements หลังจาก DOM ready
    setTimeout(function() {
        console.log('Form ID:', $('#journal-trans-form').length);
        console.log('Dynamic wrapper:', $('.dynamicform_wrapper').length);
        console.log('Add buttons:', $('.add-item').length);
        console.log('Container items:', $('.container-items').length);
        console.log('Items:', $('.item').length);
        
        // เช็ค data attributes
        $('.add-item').each(function(i) {
            console.log('Add button ' + i + ' classes:', this.className);
        });
    }, 2000);
});
JS;

$this->registerJs($debugJs, \yii\web\View::POS_READY);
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
    
    var discount = parseFloat($('#purchreq-discount_amount').val()) || 0;
    var afterDiscount = subtotal - discount;
    var vat = afterDiscount * 0.07; // 7% VAT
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

$(document).on('change keyup input', '.price-input', function() {
    var index = $(this).attr('data-index');
    if (index !== undefined) {
        calculateLineTotal(index);
    }
});

$(document).on('change keyup', '#purchreq-discount_amount', function() {
    calculateGrandTotal();
});

$(document).ready(function() {
    calculateGrandTotal();
});


JS;

$this->registerJs($calculationJs, \yii\web\View::POS_READY);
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

<?php if (\Yii::$app->session->hasFlash('warning')): ?>
    <div class="alert alert-warning alert-dismissible fade show" role="alert">
        <i class="fas fa-exclamation-triangle me-2"></i>
        <?= \Yii::$app->session->getFlash('warning') ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
    </div>
<?php endif; ?>

<?php if (\Yii::$app->session->hasFlash('info')): ?>
    <div class="alert alert-info alert-dismissible fade show" role="alert">
        <i class="fas fa-info-circle me-2"></i>
        <?= \Yii::$app->session->getFlash('info') ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
    </div>
<?php endif; ?>


<div class="journal-trans-form">

    <?php $form = ActiveForm::begin([
        'id' => 'journal-trans-form',
        'options' => ['class' => 'form-horizontal'],
        'fieldConfig' => [
            'template' => "{label}\n<div class=\"col-sm-12\">{input}\n{error}</div>",
            'labelOptions' => ['class' => 'col-sm-3 control-label'],
        ],
    ]); ?>

    <div class="row">
        <div class="col-md-6">
            <?php $model->trans_date = $model->isNewRecord ? date('Y-m-d') : date('Y-m-d', strtotime($model->trans_date)); ?>
            <?= $form->field($model, 'trans_date')->widget(DatePicker::class, [
                'options' => ['placeholder' => 'Select transaction date'],
                'pluginOptions' => [
                    'autoclose' => true,
                    'format' => 'yyyy-mm-dd',
                    'todayHighlight' => true,
                ]
            ]) ?>

            <?php $crate_type = $_GET['type'] ?? null; ?>
            <?= $form->field($model, 'trans_type_id')->dropDownList(
                JournalTrans::getTransTypeOptions(),
                [
                    'prompt' => 'Select Transaction Type',
                    'id' => 'trans-type-select',
                    'value' => $model->isNewRecord ? $crate_type : $model->trans_type_id,
                    'onchange' => 'updateStockType(this.value)'
                ]
            ) ?>
            <?php //echo $crate_type; ?>
            <?php if ($model->isNewRecord && $crate_type): ?>
                <?php
                $this->registerJs("
                     $(document).ready(function() {
                        $('#trans-type-select').val('$crate_type').trigger('change');
                         // ตรวจสอบ type และเปิดใช้งาน return-for-trans-select ถ้าเป็น 4 หรือ 5
                        
                            var crateType = parseInt('$crate_type');
                            // alert(crateType);
                            if (crateType === 4 || crateType === 5) {
                                $('#return-for-trans-select').prop('disabled', false);
                            }
                     });
                  ");
                ?>
            <?php endif; ?>

            <?= $form->field($model, 'stock_type_id')->dropDownList(
                JournalTrans::getStockTypeOptions(),
                ['prompt' => 'Select Stock Type', 'id' => 'stock-type-select', 'readonly' => true]
            ) ?>

            <?= $form->field($model, 'job_id')->widget(Select2::class, [
                'data' => \backend\models\Job::getJobOptions(),
                'options' => ['placeholder' => 'เลือกงาน'],
                'pluginOptions' => ['allowClear' => true],
            ])->label() ?>
            <?= $form->field($model, 'emp_trans_id')->widget(Select2::class, [
                'data' => ArrayHelper::map(\backend\models\Employee::find()->all(), 'id', function ($model) {
                    return $model->fname . ' - ' . $model->lname;
                }),
                'options' => [
                    'id' => 'emp-trans-select',
                    'placeholder' => 'เลือกผู้เบิก/คืน',
                ],
            ]) ?>

        </div>

        <div class="col-md-6">
            <?= $form->field($model, 'customer_name')->textInput(['maxlength' => true]) ?>

            <?= $form->field($model, 'return_for_trans_id')->widget(Select2::className(), [
                'data' => ArrayHelper::map(JournalTrans::find()->where(['trans_type_id' => 3])->asArray()->all(), 'id', 'journal_no'),
                'options' => ['id' => 'return-for-trans-select', 'placeholder' => 'Select Return for Transaction', 'disabled' => true],
            ]) ?>

            <?= $form->field($model, 'remark')->textarea(['rows' => 3]) ?>

            <?php if (!$model->isNewRecord): ?>
                <div class="form-group">
                    <label class="col-sm-3 control-label">Journal No</label>
                    <div class="col-sm-9">
                        <p class="form-control-static"><?= Html::encode($model->journal_no) ?></p>
                    </div>
                </div>

                <div class="form-group">
                    <label class="col-sm-3 control-label">Status</label>
                    <div class="col-sm-9">
                        <p class="form-control-static">
                            <span class="label label-<?= $model->status === 'approved' ? 'success' : 'default' ?>">
                                <?= Html::encode(ucfirst($model->status)) ?>
                            </span>
                        </p>
                    </div>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <hr>
    <div class="card mt-4">
        <div class="card-header">
            <h5 class="card-title mb-0">รายละเอียดสินค้า</h5>
        </div>
        <div class="card-body">
            <?php DynamicFormWidget::begin([
                'widgetContainer' => 'dynamicform_wrapper',
                'widgetBody' => '.container-items',
                'widgetItem' => '.item',
                'limit' => 50,
                'min' => 1,
                'insertButton' => '.add-item',
                'deleteButton' => '.remove-item',
                'model' => $model->journalTransLines[0] ?? new \backend\models\JournalTransLine(),
                'formId' => 'journal-trans-form',
                'formFields' => [
                    'product_id',
                    'warehouse_id',
                    'lot_no',
                    'remark',
                    'stock_onhand',
                    'qty',
                    'line_price',
                    'unit',
                    'line_total',
                ],
            ]); ?>

            <div class="table-responsive">
                <table class="table table-bordered">
                    <thead class="table-light">
                    <tr>
                        <th style="width: 45px;">ลำดับ</th>
                        <th style="width: 220px;">สินค้า (ค้นหาได้จากรหัส/ชื่อ/รายละเอียด Lot)</th>
                        <th style="width: 140px;">คลังจัดเก็บ</th>
                        <th style="width: 240px;">Lot / รายละเอียดสินค้า</th>
                        <th style="width: 95px;">ยอดคงเหลือ</th>
                        <th style="width: 95px;">ยอดเบิก</th>
                        <th style="width: 105px;">ราคาต่อหน่วย</th>
                        <th style="width: 85px;">หน่วยนับ</th>
                        <th style="width: 45px;">
                            <button type="button" class="btn btn-success btn-sm add-item">
                                <i class="fas fa-plus"></i>
                            </button>
                        </th>
                    </tr>
                    </thead>
                    <tbody class="container-items">
                    <?php 
                    $lines_to_show = $lines ?? $model->journalTransLines;
                    if (empty($lines_to_show)) {
                        $lines_to_show = [new \backend\models\JournalTransLine()];
                    }
                    $warehouses = \yii\helpers\ArrayHelper::map(\common\models\Warehouse::find()->where(['status' => 1])->all(), 'id', 'name');
                    ?>
                    <?php foreach ($lines_to_show as $index => $journaltransline): ?>
                        <tr class="item">
                            <td class="text-center align-middle">
                                <?= $form->field($journaltransline, "[{$index}]unit_id")->hiddenInput([
                                        'class' => 'line-unit-id',
                                ])->label(false) ?>
                                <span class="item-number"><?= $index + 1 ?></span>
                            </td>
                            <td>
                                <?php if (!$journaltransline->isNewRecord): ?>
                                    <?= Html::activeHiddenInput($journaltransline, "[{$index}]id") ?>
                                <?php endif; ?>

                                <div class="product-field-container">
                                    <?= Html::activeHiddenInput($journaltransline, "[{$index}]product_id", [
                                        'class' => 'product-id-hidden',
                                        'data-index' => $index,
                                    ]) ?>

                                    <?= $form->field($journaltransline, "[{$index}]product_name")->textInput([
                                        'class' => 'form-control product-autocomplete',
                                        'placeholder' => 'พิมพ์ชื่อสินค้าหรือรหัสสินค้า...',
                                        'data-index' => $index,
                                        'autocomplete' => 'off',
                                        'value' => $journaltransline->product_id ? \backend\models\Product::findName($journaltransline->product_id) : '',
                                    ])->label(false) ?>

                                    <div class="autocomplete-dropdown" data-index="<?= $index ?>"></div>
                                </div>
                            </td>

                            <td>
                                <?= $form->field($journaltransline, "[{$index}]warehouse_id")->dropDownList(
                                    $warehouses,
                                    [
                                        'prompt' => '-- เลือกคลัง --',
                                        'class' => 'form-control warehouse-select',
                                        'data-index' => $index
                                    ]
                                )->label(false) ?>
                            </td>
                            <td>
                                <?php
                                $initLotOptions = [];
                                $initLotOnHand = '';
                                $initLotDesc = $journaltransline->remark ?? '';
                                if (!empty($journaltransline->product_id) && !empty($journaltransline->warehouse_id)) {
                                    $initLots = \backend\models\StockSum::find()
                                        ->where(['product_id' => $journaltransline->product_id, 'warehouse_id' => $journaltransline->warehouse_id])
                                        ->andWhere(['>', 'qty', 0])
                                        ->orderBy(['created_at' => SORT_ASC, 'id' => SORT_ASC])
                                        ->all();
                                    $initTotalWhQty = 0;
                                    foreach ($initLots as $il) {
                                        $initTotalWhQty += (float)$il->qty;
                                        if (!empty($il->lot_no)) {
                                            $d = $il->getLotDescription('text');
                                            $shortD = mb_strlen($d) > 65 ? (mb_substr($d, 0, 65) . '...') : $d;
                                            $initLotOptions[$il->lot_no] = '[' . $il->lot_no . '] ' . ($shortD ? $shortD . ' ' : '') . '(คงเหลือ: ' . number_format((float)$il->qty, 2) . ')';
                                            if ($journaltransline->lot_no === $il->lot_no) {
                                                $initLotOnHand = (float)$il->qty;
                                                if (empty($initLotDesc)) {
                                                    $initLotDesc = $d;
                                                }
                                            }
                                        }
                                    }
                                    if ($initLotOnHand === '' && $initTotalWhQty > 0) {
                                        $initLotOnHand = $initTotalWhQty;
                                    }
                                }
                                if (!empty($journaltransline->lot_no) && !isset($initLotOptions[$journaltransline->lot_no])) {
                                    $initLotOptions[$journaltransline->lot_no] = '[' . $journaltransline->lot_no . '] ' . ($initLotDesc ?: '');
                                }
                                ?>
                                <?= $form->field($journaltransline, "[{$index}]lot_no")->dropDownList(
                                    $initLotOptions,
                                    [
                                        'prompt' => '-- ตัดอัตโนมัติ (FIFO) --',
                                        'class' => 'form-control lot-select',
                                        'data-index' => $index,
                                    ]
                                )->label(false) ?>
                                <?= Html::activeHiddenInput($journaltransline, "[{$index}]remark", [
                                    'class' => 'line-remark-hidden',
                                    'data-index' => $index,
                                ]) ?>
                                <div class="lot-desc-preview text-info small mt-1" data-index="<?= $index ?>" style="white-space: normal; line-height: 1.25; <?= !empty($initLotDesc) ? '' : 'display:none;' ?>">
                                    <?= Html::encode($initLotDesc) ?>
                                </div>
                            </td>
                            <td>
                                <input type="text" class="form-control line-product-onhand" name="stock_qty"
                                       readonly value="<?= Html::encode($initLotOnHand) ?>" data-index="<?= $index ?>">
                            </td>
                            <td>
                                <div class="stock-alert" style="position: relative;">
                                    <?= $form->field($journaltransline, "[{$index}]qty")->textInput([
                                        'type' => 'number',
                                        'step' => '0.01',
                                        'min' => '0',
                                        'placeholder' => '0',
                                        'class' => 'form-control qty-input',
                                        'data-index' => $index,
                                    ])->label(false) ?>
                                    <div class="alert-message" data-index="<?= $index ?>"></div>
                                </div>
                            </td>
                            <td>
                                <?= $form->field($journaltransline, "[{$index}]line_price")->textInput([
                                    'type' => 'number',
                                    'step' => '0.01',
                                    'min' => '0',
                                    'placeholder' => '0.00',
                                    'class' => 'form-control price-input',
                                    'data-index' => $index,
                                ])->label(false) ?>
                            </td>
                            <td>
                                <?= $form->field($journaltransline, "[{$index}]unit_name")->textInput([
                                    'readonly' => true,
                                    'class' => 'form-control line-unit-name',
                                    'style' => 'background-color: #f8f9fa;',
                                    'data-index' => $index,
                                    'value' => $journaltransline->unit_id ? \backend\models\Unit::findName($journaltransline->unit_id) : ($journaltransline->product_id ? \backend\models\Unit::findName(\backend\models\Product::findOne($journaltransline->product_id)->unit_id) : ''),
                                ])->label(false) ?>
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

    <hr>

    <div class="form-group">
        <div class="col-sm-offset-3 col-sm-9">
            <?= Html::submitButton($model->isNewRecord ? 'Create' : 'Update', [
                'class' => $model->isNewRecord ? 'btn btn-success' : 'btn btn-primary'
            ]) ?>
            <?= Html::a('Cancel', ['index'], ['class' => 'btn btn-default']) ?>
        </div>
    </div>

    <?php ActiveForm::end(); ?>

</div>

<?php if (!$model->isNewRecord): ?>
    <div class="row">
        <div class="col-lg-12">
            <div class="card">
                <div class="card-header">
                    <h5 class="card-title mb-0">เอกสารแนบ</h5>
                </div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-lg-12">
                            <table class="table table-bordered">
                                <thead>
                                <tr>
                                    <th style="width: 50px;text-align: center">#</th>
                                    <th>ชื่อไฟล์</th>
                                    <th style="width: 150px;text-align: center">ดูเอกสาร</th>
                                    <th style="width: 100px;text-align: center">-</th>
                                </tr>
                                </thead>
                                <tbody>
                                <?php if (empty($model_doc)): ?>
                                    <tr>
                                        <td colspan="4" class="text-center">ไม่มีเอกสารแนบ</td>
                                    </tr>
                                <?php else: ?>
                                    <?php foreach ($model_doc as $key => $doc): ?>
                                        <tr>
                                            <td style="text-align: center"><?= $key + 1 ?></td>
                                            <td><?= $doc->doc_name ?></td>
                                            <td style="text-align: center">
                                                <a href="<?= Yii::$app->request->BaseUrl . '/uploads/journal_trans_doc/' . $doc->doc_name ?>"
                                                   target="_blank">
                                                    ดูเอกสาร
                                                </a>
                                            </td>
                                            <td style="text-align: center">
                                                <div class="btn btn-danger btn-sm" data-var="<?= trim($doc->doc_name) ?>"
                                                     onclick="delete_doc($(this))">
                                                    <i class="fas fa-trash"></i> ลบ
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
                    <form action="<?= Url::to(['journaltrans/add-doc-file'], true) ?>" method="post"
                          enctype="multipart/form-data">
                        <input type="hidden" name="id" value="<?= $model->id ?>">
                        <div style="padding: 10px;background-color: lightgrey;border-radius: 5px">
                            <div class="row">
                                <div class="col-lg-12">
                                    <label for="">อัพโหลดเอกสารแนบ</label>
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
                    <form id="form-delete-doc-file" action="<?= Url::to(['journaltrans/delete-doc-file'], true) ?>" method="post">
                        <input type="hidden" name="id" value="<?= $model->id ?>">
                        <input type="hidden" class="delete-doc-list" name="doc_delete_list" value="">
                    </form>
                </div>
            </div>
        </div>
    </div>
<?php endif; ?>

<script>
    // Transaction type to stock type mapping
    const transTypeStockTypeMap = {
        '1': '1', // PO Receive -> Stock In
        '2': '2', // Cancel PO Receive -> Stock Out
        '3': '2', // Issue Stock -> Stock Out
        '4': '1', // Return Issue -> Stock In
        '5': '2', // Issue Borrow -> Stock Out
        '6': '1'  // Return Borrow -> Stock In
    };

    function updateStockType(transTypeId) {
        const stockTypeSelect = document.getElementById('stock-type-select');
        if (transTypeStockTypeMap[transTypeId]) {
            stockTypeSelect.value = transTypeStockTypeMap[transTypeId];
        }

        // Show/hide return borrow fields
        const isReturnBorrow = transTypeId == '6';
        $('.return-borrow-fields').toggle(isReturnBorrow);

        if (isReturnBorrow) {
            $('.return-borrow-fields').show();
        } else {
            $('.return-borrow-fields').hide();
            $('.return-type-select').val('');
            $('.return-note-field').hide();
        }
    }

    function delete_doc(e){
        var file_name = e.attr('data-var');
        if(file_name != null){
            if(confirm('ต้องการลบไฟล์นี้ใช่หรือไม่?')){
                $(".delete-doc-list").val(file_name);
                $("#form-delete-doc-file").submit();
            }
        }
    }

    // Initialize on page load
    $(document).ready(function() {
        const transType = $('#trans-type-select').val();
        if (transType) {
            updateStockType(transType);
        }

        // Load stock for existing items
        $('.item').each(function() {
            var index = $(this).find('.product-id-hidden').attr('data-index');
            var productId = $(this).find('.product-id-hidden').val();
            var warehouseId = $(this).find('.warehouse-select').val();
            
            if (productId) {
                // Load warehouse options and stock info
                $.ajax({
                    url: '<?= $stock_url ?>',
                    type: 'GET',
                    data: { 
                        action: 'get-product-stock',
                        product_id: productId 
                    },
                    dataType: 'json',
                    success: function(data) {
                        productStockData[productId] = data;
                        
                        // Update warehouse options but keep current selection
                        var warehouseSelect = $('.warehouse-select[data-index="' + index + '"]');
                        var currentWarehouseId = warehouseId;
                        
                        warehouseSelect.empty();
                        warehouseSelect.append('<option value="">-- เลือกคลัง --</option>');
                        
                        data.forEach(function(stock) {
                            var optionText = stock.warehouse_name + ' (คงเหลือ: ' + stock.qty + ' ' + stock.unit + ')';
                            var selected = (stock.warehouse_id == currentWarehouseId) ? 'selected' : '';
                            warehouseSelect.append('<option value="' + stock.warehouse_id + '" data-stock="' + stock.qty + '" ' + selected + '>' + optionText + '</option>');
                        });
                        
                        // Update stock on hand display for the selected warehouse
                        if (currentWarehouseId) {
                            var selectedStock = data.find(s => s.warehouse_id == currentWarehouseId);
                            if (selectedStock) {
                                $('.line-product-onhand[data-index="' + index + '"]').val(selectedStock.qty);
                            }
                        }
                    }
                });
            }
        });
    });
</script>