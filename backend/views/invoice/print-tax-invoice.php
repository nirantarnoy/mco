<?php

use yii\helpers\Html;

/* @var $this yii\web\View */
/* @var $model backend\models\Invoice */

$this->title = 'พิมพ์ใบกำกับภาษี - ' . $model->invoice_number;

// Calculate Due Date based on Credit Terms if due_date is empty
$displayDueDate = $model->due_date;
if (empty($displayDueDate) && !empty($model->invoice_date)) {
    $creditDays = 0;
    if ($model->paymentTerm && $model->paymentTerm->day_count > 0) {
        $creditDays = (int)$model->paymentTerm->day_count;
    } elseif (!empty($model->credit_terms)) {
        preg_match('/\d+/', $model->credit_terms, $matches);
        if (!empty($matches)) {
            $creditDays = (int)$matches[0];
        }
    }
    
    if ($creditDays > 0) {
        $displayDueDate = date('Y-m-d', strtotime($model->invoice_date . " + $creditDays days"));
    }
}

// Add print styles that match the original form exactly with multi-copy support
$this->registerCss("
@page {
    size: A4;
    margin: 8mm;
}
    @font-face {
        font-family: 'THSarabunPSK';
        src: url('../../backend/web/fonts/thsarabun/THSarabunPSK.ttf') format('truetype');
        font-weight: normal;
    }

    @font-face {
        font-family: 'THSarabunPSK';
        src: url('../../backend/web/fonts/thsarabun/THSarabunPSK-Bold.ttf') format('truetype');
        font-weight: bold;
    }

    @font-face {
        font-family: 'THSarabunPSK';
        src: url('../../backend/web/fonts/thsarabun/THSarabunPSK-Italic.ttf') format('truetype');
        font-style: italic;
    }

@media print {
    .no-print { display: none !important; }
    .main-footer,
    .main-header,
    .main-sidebar,
    .content-wrapper .content-header { 
        display: none !important; 
    }
    body { 
        margin: 0 !important; 
        padding: 0 !important; 
        font-family: 'THSarabunPSK', sans-serif !important;
        font-size: 20px !important;
        color: #000 !important;
    }
    .print-container { 
        font-family: 'THSarabunPSK', sans-serif !important;
        max-width: none !important; 
        box-shadow: none !important; 
        border: none !important; 
        page-break-after: always !important;
        margin: 0 !important;
        padding: 0 !important;
        width: 100% !important;
    }
    .print-container:last-child {
        page-break-after: auto !important;
    }
    .copy-watermark {
        display: none !important;
    }
    * {
        box-sizing: border-box !important;
    }
}

* {
    margin: 0;
    padding: 0;
    box-sizing: border-box;
}

body {
    font-family: 'Sarabun', 'TH SarabunPSK', Arial, sans-serif;
    font-size: 20px;
    line-height: 1.3;
    color: #000;
    background: #fff;
}

.print-container {
    font-family: 'THSarabunPSK', sans-serif !important;
    max-width: 0 auto;
    margin: 0 auto;
    background: white;
    padding: 15px;
    border: 1px solid #ddd;
    box-shadow: 0 0 10px rgba(0,0,0,0.1);
    margin-bottom: 20px;
    position: relative;
}

.copy-watermark {
    display: none;
}

/* Header Section */
.header {
    display: flex;
    justify-content: space-between;
    align-items: flex-start;
    margin-bottom: 5px;
    padding-bottom: 5px;
}

.company-logo {
    display: flex;
    align-items: center;
    gap: 12px;
}

.logo {
    width: 70px;
    height: 70px;
    background: linear-gradient(45deg, #d32f2f, #f57c00);
    border-radius: 6px;
    display: flex;
    align-items: center;
    justify-content: center;
    color: white;
    font-size: 20px;
    font-weight: bold;
}

.company-info {
    flex: 1;
    padding: 2px 12px;
    margin: 0 10px;
    text-align: left;
}

.company-name-thai {
    font-size: 28px;
    font-weight: 900;
    margin-bottom: 0px;
}

.company-name-eng {
    font-size: 24px;
    font-weight: 900;
    margin-bottom: 3px;
    margin-top: -5px;
}

.company-address {
    font-size: 14px;
    line-height: 1.2;
    margin-bottom: 0px;
    font-weight: 800;
    word-break: normal;
    overflow-wrap: break-word;
    line-break: loose;
}

.invoice-info {
    text-align: center;
    min-width: 180px;
}

.invoice-title {
    font-size: 30px;
    font-weight: 900;
    margin-bottom: 5px;
    position: relative;
}

.invoice-subtitle {
    font-size: 24px;
    margin-bottom: 10px;
    font-weight: 800;
}

/* Copy Label Styles */
.invoice-title-section {
    text-align: center;
    position: relative;
    margin: 5px 0;
}

.copy-label {
    position: absolute;
    right: 0;
    top: 50%;
    transform: translateY(-50%);
    font-size: 20px;
    font-weight: bold;
    padding: 4px 8px;
    background-color: rgba(255, 255, 255, 0.9);
}

.copy-label.original {
    color: #000;
    border: 2px solid #000;
}

.copy-label.copy {
    color: #ff0000;
    border: 2px solid #ff0000;
}

/* Customer Section */
.customer-section {
    display: flex;
    justify-content: space-between;
    margin: 10px 0;
    gap: 20px;
}

.customer-left, .customer-right {
    flex: 1;
    line-height: 1.4;
}

.field-group {
    display: flex;
    align-items: flex-start; /* ให้กลุ่มอยู่บน */
}

.field-value {
    display: block; 
    margin-top: 0; 
    padding-top: 0;
    margin-left: 10px;
    word-break: normal;
    overflow-wrap: anywhere;
    line-break: normal;
    text-align: left;
}

.field-value-right {
    display: block;
    text-align: left;
    font-weight: normal;
    padding-left: 10px;
}

.field-label {
    min-width: 100px;
    font-weight: bold;
}


/* Items Table */
.items-section {
    margin: 10px 0;
}

.items-table {
    width: 100%;
    border-collapse: collapse;
    font-size: 18px;
    // border: 1px solid #000; /* เส้นรอบนอกเท่านั้น */
}

/* Header: ให้มีเฉพาะเส้นบนและเส้นล่าง */
.items-table thead th {
    border-top: 1px solid #000;
    border-bottom: 1px solid #000;

    /* ❗ สำคัญ: ห้ามมี border-left/right มิฉะนั้นจะซ้อนกับ tbody */
    border-left: none !important;
    border-right: none !important;

    background-color: #f8f9fa;
    font-weight: 800;
    padding: 4px 4px;
}


/* Empty rows */
.empty-row {
    height: 30px;
}

/* Summary Section */
.summary-section {
    margin-top: 10px;
    display: flex;
    justify-content: space-between;
    gap: 15px; /* Reduced gap slightly */
    width: 100%;
    box-sizing: border-box;
}

.summary-left {
    flex: 1;
    border: 1px solid #000;
    padding: 12px;
    height: fit-content;
    box-sizing: border-box;
}

.summary-right {
    flex: 0 0 300px; /* Use flex basis instead of width */
    height: fit-content;
    border: 1px solid #000 !important; /* Force border */
    padding: 0;
    box-sizing: border-box;
}

.summary-row {
    display: flex;
    justify-content: space-between;
    padding: 6px 10px;
    // border-bottom: 1px solid #000;
    font-size: 18px;
    font-weight: 800;
}

.summary-row:last-child {
    border-bottom: none;
}

.summary-row.total {
    font-weight: bold;
    background-color: #f0f0f0;
}

.amount-text {
    margin-top: 5px;
    font-size: 18px;
    font-weight: 800;
}

/* Notes Section */
.notes-section {
    margin: 10px 0;
    font-size: 16px;
    line-height: 1.3;
    font-weight: 800;
}

.notes-title {
    font-weight: 800;
    margin-bottom: 5px;
}

.note-item {
    margin-bottom: 3px;
    text-indent: 15px;
}

/* Signature Section */
.signature-section {
    margin-top: 10px;
    display: flex;
    justify-content: space-between;
    gap: 15px;
}

.signature-box {
    flex: 1;
    border: 1px solid #000;
    padding: 10px 8px;
    text-align: center;
    height: 115px;
    position: relative;
}

.signature-title {
    font-weight: 800;
    margin-bottom: 10px;
    font-size: 14px;
}

.signature-line {
    border-bottom: 1px solid #000;
    margin: 30px 10px 8px;
}

.signature-date {
    font-size: 14px;
    text-align: center;
    margin-top: 5px;
    font-weight: 800;
}

/* Print controls */
.print-controls {
    margin-bottom: 20px;
    text-align: center;
}

.btn {
    padding: 10px 20px;
    margin: 0 5px;
    border: none;
    border-radius: 5px;
    cursor: pointer;
    font-size: 14px;
    text-decoration: none;
    display: inline-block;
}

.btn-primary { background-color: #007bff; color: white; }
.btn-success { background-color: #28a745; color: white; }
.btn-secondary { background-color: #6c757d; color: white; }
.btn:hover { opacity: 0.8; }

.btn:disabled {
    opacity: 0.6;
    cursor: not-allowed;
}

/* Progress Bar */
.progress-container {
    margin: 20px 0;
    display: none;
}

.progress-bar {
    width: 100%;
    height: 30px;
    background-color: #f0f0f0;
    border-radius: 15px;
    overflow: hidden;
    border: 2px solid #ddd;
}

.progress-fill {
    height: 100%;
    background: linear-gradient(90deg, #007bff, #28a745);
    width: 0%;
    transition: width 0.5s ease;
    display: flex;
    align-items: center;
    justify-content: center;
    color: white;
    font-weight: bold;
    font-size: 12px;
}

.progress-text {
    text-align: center;
    margin-top: 10px;
    font-weight: bold;
    color: #333;
}
    .field-label-group {
    width: 80px; /* กำหนดความกว้าง label ทั้งก้อน */
}

/* Utilities */
.text-center { text-align: center; }
.text-right { text-align: right; }
.font-bold { font-weight: bold; }

/* Responsive adjustments */
@media screen and (max-width: 768px) {
    .header {
        flex-direction: column;
        text-align: center;
    }
    
    .customer-section {
        flex-direction: column;
    }
    
    .signature-section {
        flex-direction: column;
        gap: 20px;
    }
    
    .signature-box {
        width: 100%;
    }
}
");

// Enhanced JavaScript for multi-copy printing with progress
$this->registerJs("
// Global variables
let printInProgress = false;
let currentCopy = 0;
const totalCopies = 3;

// Function declarations with window object to ensure global scope
window.updateProgress = function(current, total) {
    const progressContainer = document.querySelector('.progress-container');
    const progressFill = document.querySelector('.progress-fill');
    const progressText = document.querySelector('.progress-text');
    
    if (!progressContainer) return;
    
    progressContainer.style.display = 'block';
    const percentage = (current / total) * 100;
    progressFill.style.width = percentage + '%';
    progressFill.textContent = percentage.toFixed(0) + '%';
    
    if (current === 0) {
        progressText.textContent = 'กำลังเตรียมพิมพ์...';
    } else if (current === total) {
        progressText.textContent = 'พิมพ์เสร็จสิ้น!';
        setTimeout(() => {
            progressContainer.style.display = 'none';
            progressFill.style.width = '0%';
        }, 2000);
    } else {
        progressText.textContent = 'กำลังพิมพ์ใบที่ ' + current + ' จาก ' + total + ' ใบ';
    }
};

window.createPrintCopies = function() {
    // Remove existing copies if any
    const existingCopies = document.querySelectorAll('.print-copy');
    existingCopies.forEach(copy => copy.remove());
    
    let originalContainers = document.querySelectorAll('.print-container.original');
    if (originalContainers.length === 0) {
        const containers = document.querySelectorAll('.print-container');
        containers.forEach(container => container.classList.add('original'));
        originalContainers = document.querySelectorAll('.print-container.original');
    }
    
    if (originalContainers.length === 0) return;
    
    // Add original label to the first copy of each page
    originalContainers.forEach(container => {
        const originalTitleSection = container.querySelector('.invoice-title-section');
        if (originalTitleSection && !originalTitleSection.querySelector('.copy-label')) {
            const originalLabel = document.createElement('div');
            originalLabel.className = 'copy-label original';
            originalLabel.textContent = 'ต้นฉบับ';
            originalTitleSection.appendChild(originalLabel);
        }
    });
    
    // Create 2 copies of all pages
    const parentNode = originalContainers[0].parentNode;
    for (let i = 1; i <= 2; i++) {
        originalContainers.forEach(originalContainer => {
            const copy = originalContainer.cloneNode(true);
            copy.classList.remove('original');
            copy.classList.add('print-copy');
            
            // Add copy label next to invoice title
            const titleSection = copy.querySelector('.invoice-title-section');
            if (titleSection) {
                // Remove existing label if any
                const existingLabel = titleSection.querySelector('.copy-label');
                if (existingLabel) {
                    existingLabel.remove();
                }
                
                const copyLabel = document.createElement('div');
                copyLabel.className = 'copy-label copy';
                copyLabel.textContent = 'สำเนา';
                titleSection.appendChild(copyLabel);
            }
            
            parentNode.appendChild(copy);
        });
    }
};

window.printMultipleCopies = function() {
    if (printInProgress) return;
    
    printInProgress = true;
    currentCopy = 0;
    
    // Disable print button
    const printBtn = document.querySelector('.btn-print');
    if (printBtn) {
        printBtn.disabled = true;
        printBtn.innerHTML = '⏳ กำลังพิมพ์...';
    }
    
    window.updateProgress(0, totalCopies);
    
    // Create copies for printing
    window.createPrintCopies();
    
    // Start printing process
    setTimeout(() => {
        window.print();
    }, 500);
};

// Enhanced print event handlers
window.addEventListener('beforeprint', function() {
    document.body.style.zoom = '1';
    window.updateProgress(1, totalCopies);
});

window.addEventListener('afterprint', function() {
    currentCopy++;
    window.updateProgress(totalCopies, totalCopies);
    
    // Re-enable print button
    const printBtn = document.querySelector('.btn-print');
    if (printBtn) {
        printBtn.disabled = false;
        printBtn.innerHTML = '🖨️ พิมพ์ 3 ใบ';
    }
    
    printInProgress = false;
    
    // Clean up copies after printing
    setTimeout(() => {
        const copies = document.querySelectorAll('.print-copy');
        copies.forEach(copy => copy.remove());
        
        // Also remove the original label from the first copy
        const originalLabel = document.querySelector('.copy-label.original');
        if (originalLabel) {
            originalLabel.remove();
        }
    }, 1000);
});

// Auto print when page loads (disabled for demo)
// window.onload = function() {
//     setTimeout(function() {
//         window.printMultipleCopies();
//     }, 1000);
// };
");
?>

<div class="print-controls no-print">
    <!-- Combined Controls Row -->
    <div style="display: flex; justify-content: center; align-items: center; gap: 15px; flex-wrap: wrap; margin-bottom: 10px;">
        <!-- Language Switcher -->
        <div style="display: flex; align-items: center; gap: 10px;">
            <label for="languageSelect" style="font-weight: bold; margin: 0;">ภาษา / Language:</label>
            <select id="languageSelect" onchange="changeLanguage()" style="padding: 8px 15px; font-size: 14px; border-radius: 4px; border: 1px solid #ccc;">
                <option value="th" selected>ไทย/อังกฤษ (Bilingual)</option>
                <option value="en">English Only</option>
            </select>
        </div>

        <!-- Header Selection -->
        <div style="display: flex; align-items: center; gap: 10px;">
            <label for="headerSelect" style="font-weight: bold; margin: 0;">เลือกหัวบริษัท:</label>
            <select id="headerSelect" onchange="changeHeader()" style="padding: 8px 15px; font-size: 14px; border-radius: 4px; border: 1px solid #ccc;">
                <option value="mco">M.C.O. Company Limited (Default)</option>
                <?php
                $isAricatDefault = false;
                if (isset($model->company_id) && $model->company_id == 3) {
                    $isAricatDefault = true;
                } elseif (isset($model->company) && stripos($model->company->name, 'ARICAT') !== false) {
                    $isAricatDefault = true;
                }
                
                $companies = \backend\models\Company::find()->all();
                foreach ($companies as $comp) {
                    if (strtoupper($comp->name) !== 'M.C.O. COMPANY LIMITED') {
                        $selected = ($isAricatDefault && stripos($comp->name, 'ARICAT') !== false) ? 'selected' : '';
                        echo '<option value="' . Html::encode($comp->name) . '" ' . $selected . '>' . Html::encode($comp->name) . '</option>';
                    }
                }
                ?>
            </select>
        </div>
    </div>

    <!-- Print Buttons -->
    <div style="display: flex; justify-content: center; align-items: center; margin-bottom: 10px;">
        <div>
            <button onclick="window.printMultipleCopies()" class="btn btn-primary btn-print">
                🖨️ พิมพ์ 3 ใบ (ต้นฉบับ + สำเนา 2 ใบ)
            </button>
            <button onclick="window.close()" class="btn btn-secondary">
                ❌ ปิด
            </button>
            <a href="<?= \yii\helpers\Url::to(['view', 'id' => $model->id]) ?>" class="btn btn-success">
                👁️ ดูรายละเอียด
            </a>
        </div>
    </div>

    <!-- Progress Bar -->
    <div class="progress-container">
        <div class="progress-bar">
            <div class="progress-fill"></div>
        </div>
        <div class="progress-text">เตรียมพิมพ์...</div>
    </div>
</div>

    <?php
    $model_line = \backend\models\InvoiceItem::find()->where(['invoice_id' => $model->id])->all();
    $maxWithFooter = 12;
    $maxWithoutFooter = 20; // Fits cleanly on A4 without overflowing to an extra blank page
    
    $chunks = [];
    $remaining = $model_line;
    
    if (empty($remaining)) {
        $chunks[] = [];
    } else {
        while (count($remaining) > 0) {
            if (count($remaining) <= $maxWithFooter) {
                // Fits in one page with footer
                $chunks[] = array_splice($remaining, 0, count($remaining));
            } else {
                // Does not fit with footer. Take up to maxWithoutFooter.
                $take = min(count($remaining), $maxWithoutFooter);
                $chunks[] = array_splice($remaining, 0, $take);
                
                // If we took everything but it exceeded maxWithFooter, append an empty chunk for the footer
                if (count($remaining) == 0) {
                    $chunks[] = []; 
                }
            }
        }
    }
    $totalPages = count($chunks);
    $runningItemNo = 0;

    foreach ($chunks as $pageIndex => $chunk):
        $pageNumber = $pageIndex + 1;
        $isLastPage = ($pageNumber == $totalPages);
        $itemsPerPage = $isLastPage ? $maxWithFooter : $maxWithoutFooter;
    ?>
<div class="print-container original">
    <!-- Header -->
    <div class="header" style="display: flex; align-items: center; justify-content: space-between; min-height: 100px; position: relative;">
        <?php if ($totalPages > 1): ?>
            <div style="position: absolute; top: 0; right: 0; font-size: 16px; font-weight: bold; color: #d32f2f;">
                Page <?= $pageNumber ?> / <?= $totalPages ?>
            </div>
        <?php endif; ?>
        <div class="logox" style="min-width: 180px;">
            <img id="companyLogo" src="<?= $isAricatDefault ? '../../backend/web/uploads/logo/aricat.png' : '../../backend/web/uploads/logo/mco_logo_2.png' ?>" style="max-width: 180px;" alt="">
        </div>
        <div class="company-info" style="flex: 1; text-align: left; padding-left: 80px;">
            <div class="company-name-thai" style="text-align: left;">บริษัท <span id="companyNameThai"><?= $isAricatDefault ? 'นำคนต่างด้าวมาทำงานในประเทศ อริแคท(ประเทศไทย)' : 'เอ็ม. ซี. โอ.' ?></span> จำกัด (สำนักงานใหญ่)</div>
            <div class="company-name-eng"><span id="companyNameEng"><?= $isAricatDefault ? 'ARICAT (THAILAND) CO., LTD.' : 'M.C.O. COMPANY LIMITED' ?></span></div>
            <div class="company-address" id="addressThai">
                <?= $isAricatDefault ? '50/5 หมู่ที่ 4 ตำบลห้วยกะปิ อำเภอเมืองชลบุรี จังหวัดชลบุรี 20000 โทร. 061 - 9784489' : '8/18 ถ.เกาะกลอย ต.เชิงเนิน อ.เมือง จ.ระยอง 21000 โทร 66-(0)-38875258-59 แฟ๊กซ์ 66-(0)-3861-9559' ?>
            </div>
            <div class="company-address" id="addressEng">
                <?= $isAricatDefault ? '50/5 Moo 4, Huai Kapi, Mueang Chon Buri, Chon Buri 20000 Tel. 061 - 9784489' : '8/18 Koh-Kloy-Rd., Cherngnoen, Muang, Rayong 21000 Tel. 66-(0)3887-5258-59 Fax. 66-(0)3861-9559' ?>
            </div>
        </div>
        <div class="company-tax-id" style="min-width: 180px; text-align: right; font-weight: bold; font-size: 18px;">
            TAXID: <?= $isAricatDefault ? '0215557000320' : '0215543000985' ?>
        </div>
    </div>
    <div class="row">
        <div class="col-lg-12" style="text-align: center">
            <div class="invoice-title-section" style="<?= $isAricatDefault ? 'background-color: #002060; color: #fff; padding: 6px 15px; border-radius: 4px;' : '' ?>">
                <div class="invoice-title">ใบกำกับภาษี</div>
                <div class="invoice-subtitle">Tax Invoice</div>
            </div>
        </div>
    </div>

    <?php
    $customer_code = '';
    $po_no = '';
    $po_date  = null;
    $job_id = 0;
    $quotation_data = \backend\models\Quotation::find()->where(['id' => $model->quotation_id])->one();
    if ($quotation_data != null) {
        $customer_code = \backend\models\Customer::findCode($quotation_data->customer_id);
    }

    $po_no = $model->po_number;
    $po_date = $model->po_date;
    ?>

    <!-- Customer Information -->
    <div class="customer-section">
        <table style="width: 100%; table-layout: fixed;">
            <tr>
                <td style="width: 60%; vertical-align: top;">
                    <table style="width: 100%;">
                        <tr>
                            <td class="field-label" style="vertical-align: top; padding: 2px 0;">รหัสลูกค้า : Code</td>
                            <td class="field-value" style="padding: 2px 0;"><?= $customer_code ?></td>
                        </tr>
                        <tr>
                            <td class="field-label" style="vertical-align: top; padding: 2px 0;">ขายให้ : Sold To</td>
                            <td class="field-value" style="padding: 2px 0;">
                                <?php
                                $customerBranchText = '';
                                if ($model->customer_id) {
                                    $customerObj = \backend\models\Customer::findOne($model->customer_id);
                                    if ($customerObj) {
                                        $isEng = !preg_match('/[ก-๙]/u', $model->customer_name);
                                        if ($customerObj->is_head == 1) {
                                            $customerBranchText = $isEng ? ' (HEAD OFFICE)' : ' (สำนักงานใหญ่)';
                                        } elseif (!empty($customerObj->branch_name)) {
                                            $customerBranchText = $isEng ? ' (Branch ' . $customerObj->branch_name . ')' : ' (สาขาที่ ' . $customerObj->branch_name . ')';
                                        }
                                    }
                                }
                                $fullCustomerName = Html::encode($model->customer_name ?: '') . $customerBranchText;
                                ?>
                                <div style="font-weight: bold; font-size: 20px;"><?= $fullCustomerName ?></div>
                                <div style="margin-top: 4px;">
                                    <?php
                                    // Clean up address by removing empty fields like "ซอย -", "ถนน -", etc.
                                    $address = $model->customer_address ?: '';
                                    $address = preg_replace('/\s*(ซอย|ถนน|ตำบล|อำเภอ|จังหวัด|แขวง|เขต|หมู่|Soi|Road|Sub-district|District|Province)\s*-\s*/u', '', $address);
                                    $address = preg_replace('/\s+/', ' ', $address); // Remove extra spaces
                                    $address = trim($address);
                                    echo Html::encode($address);
                                    ?>
                                </div>
                                <div style="margin-top: 4px;"><span class="field-label">เลขประจำตัวผู้เสียภาษี:</span> <?= Html::encode($model->customer_tax_id ?: '') ?></div>
                            </td>
                        </tr>
                    </table>
                </td>
                <td style="width: 45%; vertical-align: top; padding-left: 0;">
                    <table style="width: 100%;">
                        <tr>
                            <td class="field-label" style="width: 180px; vertical-align: top; padding: 2px 0;">วันที่ / Date:</td>
                            <td class="field-value-right" style="padding: 2px 0;"><?= Yii::$app->formatter->asDate($model->invoice_date, 'php:d/m/Y') ?></td>
                        </tr>
                        <tr>
                            <td class="field-label" style="vertical-align: top; padding: 2px 0;">เลขที่ / Inv.No.:</td>
                            <td class="field-value-right" style="padding: 2px 0;"><?= Html::encode($model->invoice_number) ?></td>
                        </tr>
                        <tr>
                            <td class="field-label" style="vertical-align: top; padding: 2px 0;">ใบสั่งซื้อเลขที่ / P/O No.:</td>
                            <td class="field-value-right" style="padding: 2px 0;"><?= Html::encode($po_no ?: '') ?></td>
                        </tr>
                        <tr>
                            <td class="field-label" style="vertical-align: top; padding: 2px 0;">วันที่สั่งซื้อ / P/O Date:</td>
                            <td class="field-value-right" style="padding: 2px 0;"><?= $po_date ? Yii::$app->formatter->asDate($po_date, 'php:d/m/Y') : '' ?></td>
                        </tr>
                        <tr>
                            <td class="field-label" style="vertical-align: top; padding: 2px 0;">เงื่อนไข / วันที่ครบกำหนด / Credit, Due:</td>
                            <td class="field-value-right" style="padding: 4px 0 0 3px;"><span> <?= $displayDueDate ? Yii::$app->formatter->asDate($displayDueDate, 'php:d/m/Y') : '' ?></span></td>
                        </tr>
                    </table>
                </td>
            </tr>
        </table>

    </div>

    <!-- Items Table -->
    <div class="items-section">
        <table class="items-table">
            <thead>
                <tr>
                    <th style="width: 8%;border-left: 1px solid #000;text-align:center">ลำดับ<br>Item</th>
                    <th style="width: 40%;text-align:center">รายการ<br>Description</th>
                    <th style="width: 12%;text-align:center">จำนวน<br>Quantity</th>
                    <th style="width: 15%;text-align:center">ราคาต่อหน่วย<br>Unit/Price</th>
                    <th style="width: 15%;border-right: 1px solid #000;text-align:center">จำนวนเงินรวม<br>Amount</th>
                </tr>
            </thead>
            <tbody>
                <?php if (!empty($chunk)): ?>
                    <?php foreach ($chunk as $idx => $item): 
                        $globalIndex = ++$runningItemNo;
                    ?>
                        <tr>
                            <td style=" padding:8px;text-align:center"><?= $globalIndex ?></td>
                    <td class="text-left" style=" padding:8px;"><?= nl2br(Html::encode(\backend\helpers\ProductHelper::cleanDescription($item->item_description))) ?></td>
                    <td style="padding:8px;text-align:center"><?= is_numeric($item->quantity) ? (float)$item->quantity : $item->quantity ?> <?= Html::encode(\backend\models\Unit::findName($item->unit_id)) ?></td>
                            <td class=" text-right" style="padding:8px;"><?= number_format($item->unit_price, 2) ?></td>
                    <td class="text-right" style="padding:8px;"><?= number_format($item->amount, 2) ?></td>
                </tr>
            <?php endforeach; ?>
        <?php else: ?>

        <?php endif; ?>

        <!-- Empty rows for spacing -->
        <?php for ($i = count($chunk); $i < $itemsPerPage; $i++): ?>
            <tr class="empty-row">
                <td style="padding:8px;">&nbsp;</td>
                <td style="padding:8px;">&nbsp;</td>
                <td style="padding:8px;">&nbsp;</td>
                <td style="padding:8px;">&nbsp;</td>
                <td style="padding:8px;">&nbsp;</td>
            </tr>
        <?php endfor; ?>
        </tbody>
        </table>
    </div>

    <!-- Summary Section (Only show on last page) -->
    <div class="summary-section" style="<?= !$isLastPage ? 'display: none;' : '' ?>">
        <div class="summary-left" style="border: 1px solid #000; padding: 10px;">
            <div style="display: flex; justify-content: space-between; margin-bottom: 8px;">
                <span style="font-weight: 800;">ส่วนลด / Discount</span>
                <span style="font-weight: 800;"><?= number_format($model->discount_amount, 2) ?></span>
            </div>
            <div style="font-weight: 800; margin-bottom: 8px;">
                <span id="labelAmountText">ตัวอักษร</span>
            </div>
            <div class="amount-text" style="text-align: left; margin-top: 10px;">
                <?php
                $textThai = $model->total_amount_text ?: '-';
                $textEng = \backend\helpers\NumberToText::convert($model->total_amount);
                ?>
                <span id="amountText" data-th="<?= Html::encode($textThai) ?>" data-en="<?= Html::encode($textEng) ?>">
                    <?= Html::encode($textThai) ?>
                </span>
            </div>
        </div>
        <div class="summary-right">
            <div class="summary-row" style="border-bottom: 1px solid #000;">
                <span class="label-subtotal">รวมเงิน<br>Total</span>
                <span class="value-subtotal"><?= number_format($model->subtotal - $model->discount_amount, 2) ?></span>
            </div>
            <div class="summary-row" style="border-bottom: 1px solid #000;">
                <span class="label-vat">ภาษีมูลค่าเพิ่ม<br>VAT <?= $model->vat_percent ?>%</span>
                <span class="value-vat"><?= number_format($model->vat_amount, 2) ?></span>
            </div>
            <div class="summary-row total" style="background-color: #f0f0f0; border-bottom: none;">
                <span class="label-grand-total">รวมเงินทั้งสิ้น<br>TOTAL</span>
                <span class="value-grand-total"><?= number_format($model->total_amount, 2) ?></span>
            </div>
        </div>
    </div>

    <!-- Notes Section (Only show on last page) -->
    <div class="notes-section" style="<?= !$isLastPage ? 'display: none;' : '' ?>">
        <div class="notes-title">หมายเหตุ :</div>
        <div class="note-item">1. ตามรายการข้างต้น แม้จะได้ส่งมอบสินค้าแก่ผู้ซื้อแล้วก็ยังเป็นทรัพย์สินของบริษัทฯ จนกว่าจะได้รับชำระเงินครบถ้วน</div>
        <div class="note-item">2. สินค้าที่ซื้อไปเกินกว่า 7 วัน ทางบริษัทฯ ใคร่ขอสงวนสิทธิ์ไม่รับคืนสินค้า และคิดดอกเบี้ยร้อยละ 1.5 ต่อเดือน</div>
        <div class="note-item">3. สามารถชำระผ่านช่องทางธนาคารกรุงเทพจำกัด (มหาชน) สาขาระยอง ชื่อบัญชี บจ.เอ็ม.ซี.โอ. เลขบัญชี 277-3-02318-5 บัญชีกระแสรายวัน</div>
    </div>

    <!-- Signature Section (Only show on last page) -->
    <div class="signature-section" style="<?= !$isLastPage ? 'display: none;' : '' ?>">
        <div class="signature-box">
            <div class="signature-title">ได้ตรวจรับสินค้าตามรายการข้างต้นถูกต้อง</div>
            <div class="signature-line"></div>
            <div class="signature-title">ผู้รับสินค้า / Received By</div>
            <div class="signature-date">วันที่/Date ____/_____/_____</div>
        </div>
        <div class="signature-box">
            <div class="signature-title">&nbsp;</div>
            <div class="signature-line"></div>
            <div class="signature-title">ผู้ส่งสินค้า / Delivery By</div>
            <div class="signature-date">วันที่/Date ____/_____/_____</div>
        </div>
        <div class="signature-box">
            <div class="signature-title">&nbsp;</div>
            <div class="signature-line"></div>
            <div class="signature-title">ผู้มีอำนาจลงนาม / Authorized Signature</div>
            <div class="signature-date">วันที่/Date ____/_____/_____</div>
        </div>
    </div>
</div>
<?php endforeach; ?>
<script>
    function changeHeader() {
        const headerSelect = document.getElementById('headerSelect');
        const selectedValue = headerSelect.value;

        const companyNameThaiDiv = document.querySelector('.company-name-thai');
        const companyNameEngDiv = document.querySelector('.company-name-eng');
        const companyNameThai = document.getElementById('companyNameThai');
        const companyNameEng = document.getElementById('companyNameEng');
        const companyLogo = document.getElementById('companyLogo');
        const addressThai = document.getElementById('addressThai');
        const addressEng = document.getElementById('addressEng');
        const taxIdDiv = document.querySelector('.company-tax-id');
        const titleSection = document.querySelector('.invoice-title-section');
        const noteItems = document.querySelectorAll('.note-item');

        if (selectedValue === 'mco') {
            if (companyNameThaiDiv) companyNameThaiDiv.style.display = 'block';
            if (companyNameEngDiv) companyNameEngDiv.style.display = 'block';
            if (companyNameThai) companyNameThai.textContent = 'เอ็ม. ซี. โอ.';
            if (companyNameEng) companyNameEng.textContent = 'M. C. O. COMPANY LIMITED';
            if (companyLogo) companyLogo.src = '../../backend/web/uploads/logo/mco_logo_2.png';
            if (addressThai) addressThai.textContent = '8/18 ถ.เกาะกลอย ต.เชิงเนิน อ.เมือง จ.ระยอง 21000 โทร 66-(0)-38875258-59 แฟ๊กซ์ 66-(0)-3861-9559';
            if (addressEng) addressEng.textContent = '8/18 Koh-Kloy-Rd., Cherngnoen, Muang, Rayong 21000 Tel. 66-(0)3887-5258-59 Fax. 66-(0)3861-9559';
            if (taxIdDiv) taxIdDiv.textContent = 'TAXID: 0215543000985';
            if (titleSection) { titleSection.style.backgroundColor = ''; titleSection.style.color = ''; titleSection.style.padding = ''; }
            if (noteItems.length >= 3) {
                noteItems[2].textContent = '3. สามารถชำระผ่านช่องทางธนาคารกรุงเทพจำกัด (มหาชน) สาขาระยอง ชื่อบัญชี บจ.เอ็ม.ซี.โอ. เลขบัญชี 277-3-02318-5 บัญชีกระแสรายวัน';
            }
        } else if (selectedValue.toUpperCase().includes('ARICAT')) {
            if (companyNameThaiDiv) companyNameThaiDiv.style.display = 'block';
            if (companyNameEngDiv) companyNameEngDiv.style.display = 'block';
            if (companyNameThai) companyNameThai.textContent = 'นำคนต่างด้าวมาทำงานในประเทศ อริแคท(ประเทศไทย)';
            if (companyNameEng) companyNameEng.textContent = 'ARICAT (THAILAND) CO., LTD.';
            if (companyLogo) companyLogo.src = '../../backend/web/uploads/logo/aricat.png';
            if (addressThai) addressThai.textContent = '50/5 หมู่ที่ 4 ตำบลห้วยกะปิ อำเภอเมืองชลบุรี จังหวัดชลบุรี 20000 โทร. 061 - 9784489';
            if (addressEng) addressEng.textContent = '50/5 Moo 4, Huai Kapi, Mueang Chon Buri, Chon Buri 20000 Tel. 061 - 9784489';
            if (taxIdDiv) taxIdDiv.textContent = 'TAXID: 0215557000320';
            if (titleSection) { titleSection.style.backgroundColor = '#002060'; titleSection.style.color = '#fff'; titleSection.style.padding = '6px 15px'; titleSection.style.borderRadius = '4px'; }
            if (noteItems.length >= 3) {
                noteItems[2].textContent = '3. สามารถชำระผ่านช่องทางธนาคารกรุงเทพ สาขาระยอง ชื่อบัญชี บริษัท นำคนต่างด้าวมาทำงานในประเทศ อริแคท (ประเทศไทย) จำกัด เลขที่บัญชี 277-3-08214-0';
            }
        } else {
            if (companyNameThaiDiv) companyNameThaiDiv.style.display = 'none';
            if (companyNameEngDiv) companyNameEngDiv.style.display = 'block';
            if (companyNameEng) companyNameEng.textContent = selectedValue;
            if (titleSection) { titleSection.style.backgroundColor = ''; titleSection.style.color = ''; titleSection.style.padding = ''; }
        }
    }

    function changeLanguage() {
        const lang = document.getElementById('languageSelect').value;

        // Invoice title
        const invoiceTitle = document.querySelector('.invoice-title');
        const invoiceSubtitle = document.querySelector('.invoice-subtitle');
        if (lang === 'en') {
            if (invoiceTitle) invoiceTitle.textContent = 'Tax Invoice';
            if (invoiceSubtitle) invoiceSubtitle.style.display = 'none';
        } else {
            if (invoiceTitle) invoiceTitle.textContent = 'ใบกำกับภาษี';
            if (invoiceSubtitle) {
                invoiceSubtitle.style.display = 'block';
                invoiceSubtitle.textContent = 'Tax Invoice';
            }
        }

        // Table headers - hide Thai text when English only
        const tableHeaders = document.querySelectorAll('.items-table thead th');
        if (tableHeaders.length >= 5) {
            if (lang === 'en') {
                tableHeaders[0].innerHTML = 'Item';
                tableHeaders[1].innerHTML = 'Description';
                tableHeaders[2].innerHTML = 'Quantity';
                tableHeaders[3].innerHTML = 'Unit/Price';
                tableHeaders[4].innerHTML = 'Amount';
            } else {
                tableHeaders[0].innerHTML = 'ลำดับ<br>Item';
                tableHeaders[1].innerHTML = 'รายการ<br>Description';
                tableHeaders[2].innerHTML = 'จำนวน<br>Quantity';
                tableHeaders[3].innerHTML = 'ราคาต่อหน่วย<br>Unit/Price';
                tableHeaders[4].innerHTML = 'จำนวนเงินรวม<br>Amount';
            }
        }

        // Summary section labels
        const labelSubtotal = document.querySelector('.label-subtotal');
        const labelDiscount = document.querySelector('.label-discount');
        const labelNetTotal = document.querySelector('.label-net-total');
        const labelVat = document.querySelector('.label-vat');
        const labelGrandTotal = document.querySelector('.label-grand-total');

        if (lang === 'en') {
            if (labelSubtotal) labelSubtotal.innerHTML = 'Sub Total';
            if (labelDiscount) labelDiscount.innerHTML = 'Discount';
            if (labelNetTotal) labelNetTotal.innerHTML = 'Net Total';
            if (labelVat) labelVat.innerHTML = 'VAT <?= $model->vat_percent ?>%';
            if (labelGrandTotal) labelGrandTotal.innerHTML = 'TOTAL';
        } else {
            if (labelSubtotal) labelSubtotal.innerHTML = 'รวมเงิน<br>Total';
            if (labelDiscount) labelDiscount.innerHTML = 'ส่วนลด<br>Discount';
            if (labelNetTotal) labelNetTotal.innerHTML = 'รวมเงินหลังหักส่วนลด<br>Net Total';
            if (labelVat) labelVat.innerHTML = 'ภาษีมูลค่าเพิ่ม<br>VAT <?= $model->vat_percent ?>%';
            if (labelGrandTotal) labelGrandTotal.innerHTML = 'รวมเงินทั้งสิ้น<br>TOTAL';
        }

        // Discount label in summary-left
        const discountLabel = document.querySelector('.summary-left span:first-child');
        if (discountLabel && discountLabel.textContent.includes('Discount')) {
            discountLabel.textContent = lang === 'en' ? 'Discount' : 'ส่วนลด / Discount';
        } else if (discountLabel && discountLabel.textContent.includes('ส่วนลด')) {
            discountLabel.textContent = lang === 'en' ? 'Discount' : 'ส่วนลด / Discount';
        }

        // Signature titles
        const signatureTitles = document.querySelectorAll('.signature-title');
        if (signatureTitles.length >= 6) {
            if (lang === 'en') {
                signatureTitles[0].textContent = 'Goods received as per above list correctly';
                signatureTitles[1].textContent = 'Received By';
                signatureTitles[3].textContent = 'Delivery By';
                signatureTitles[5].textContent = 'Authorized Signature';
            } else {
                signatureTitles[0].textContent = 'ได้ตรวจรับสินค้าตามรายการข้างต้นถูกต้อง';
                signatureTitles[1].textContent = 'ผู้รับสินค้า / Received By';
                signatureTitles[3].textContent = 'ผู้ส่งสินค้า / Delivery By';
                signatureTitles[5].textContent = 'ผู้มีอำนาจลงนาม / Authorized Signature';
            }
        }

        // Signature dates
        const signatureDates = document.querySelectorAll('.signature-date');
        signatureDates.forEach(dateDiv => {
            dateDiv.textContent = lang === 'en' ?
                'Date ____/_____/_____' :
                'วันที่/Date ____/_____/_____';
        });

        // Field labels - hide Thai text when English only
        const fieldLabels = document.querySelectorAll('.field-label');
        fieldLabels.forEach(label => {
            const text = label.innerHTML;
            if (lang === 'en') {
                if (text.includes('เลขประจำตัวผู้เสียภาษี:')) label.textContent = 'Tax ID:';
                else if (text.includes('รหัสลูกค้า :')) label.textContent = 'Code';
                else if (text.includes('ขายให้ :')) label.textContent = 'Sold To';
                else if (text.includes('วันที่ / Date:')) label.textContent = 'Date:';
                else if (text.includes('เลขที่ / Inv.No.:')) label.textContent = 'Inv.No.:';
                else if (text.includes('ใบสั่งซื้อเลขที่ / P/O No.:')) label.textContent = 'P/O No.:';
                else if (text.includes('วันที่สั่งซื้อ / P/O Date:')) label.textContent = 'P/O Date:';
                else if (text.includes('เงื่อนไข / วันที่ครบกำหนด / Credit, Due:')) label.textContent = 'Credit, Due:';
            } else {
                if (text === 'Tax ID:') label.textContent = 'เลขประจำตัวผู้เสียภาษี:';
                else if (text === 'Code') label.innerHTML = 'รหัสลูกค้า :<br>Code';
                else if (text === 'Sold To') label.innerHTML = 'ขายให้ :<br>Sold To';
                else if (text === 'Date:') label.textContent = 'วันที่ / Date:';
                else if (text === 'Inv.No.:') label.textContent = 'เลขที่ / Inv.No.:';
                else if (text === 'P/O No.:') label.textContent = 'ใบสั่งซื้อเลขที่ / P/O No.:';
                else if (text === 'P/O Date:') label.textContent = 'วันที่สั่งซื้อ / P/O Date:';
                else if (text === 'Credit, Due:') label.textContent = 'เงื่อนไข / วันที่ครบกำหนด / Credit, Due:';
            }
        });

        // Amount Text switching
        const amountText = document.getElementById('amountText');
        const labelAmountText = document.getElementById('labelAmountText');

        if (amountText) {
            amountText.textContent = lang === 'en' ? amountText.getAttribute('data-en') : amountText.getAttribute('data-th');
        }
        if (labelAmountText) {
            labelAmountText.textContent = lang === 'en' ? 'Amount in Text' : 'ตัวอักษร';
        }

        // Notes section
        const notesTitle = document.querySelector('.notes-title');
        const noteItems = document.querySelectorAll('.note-item');
        if (lang === 'en') {
            if (notesTitle) notesTitle.textContent = 'Notes:';
            if (noteItems.length >= 3) {
                noteItems[0].textContent = '1. The above items remain the property of the company until full payment is received.';
                noteItems[1].textContent = '2. Products purchased over 7 days, the company reserves the right not to accept returns and charge 1.5% interest per month.';
                noteItems[2].textContent = '3. Payment via Bangkok Bank PCL, Rayong Branch, Account: M.C.O. Company Limited, No: 277-3-02318-5, Current Account.';
            }
        } else {
            if (notesTitle) notesTitle.textContent = 'หมายเหตุ :';
            if (noteItems.length >= 3) {
                noteItems[0].textContent = '1. ตามรายการข้างต้น แม้จะได้ส่งมอบสินค้าแก่ผู้ซื้อแล้วก็ยังเป็นทรัพย์สินของบริษัทฯ จนกว่าจะได้รับชำระเงินครบถ้วน';
                noteItems[1].textContent = '2. สินค้าที่ซื้อไปเกินกว่า 7 วัน ทางบริษัทฯ ใคร่ขอสงวนสิทธิ์ไม่รับคืนสินค้า และคิดดอกเบี้ยร้อยละ 1.5 ต่อเดือน';
                noteItems[2].textContent = '3. สามารถชำระผ่านช่องทางธนาคารกรุงเทพจำกัด (มหาชน) สาขาระยอง ชื่อบัญชี บจ.เอ็ม.ซี.โอ. เลขบัญชี 277-3-02318-5 บัญชีกระแสรายวัน';
            }
        }
    }
</script>