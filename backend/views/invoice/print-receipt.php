<?php

use yii\helpers\Html; ?>
<style>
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

    @page {
        size: A5 landscape;
        margin: 2mm;
    }



    @media print {

        .no-print,
        .receipt-print-controls,
        .main-footer,
        .main-header,
        .main-sidebar,
        .content-wrapper .content-header {
            display: none !important;
        }

        body {
            margin: 0 !important;
            padding: 0 !important;
            font-family: 'THSarabunPSK' !important;
            font-size: 18px !important;
            color: #000 !important;
        }

        .receipt-container {
            box-shadow: none !important;
            margin: 0 !important;
            padding: 0 !important;
            max-width: 100% !important;
            zoom: 0.84;
            page-break-inside: avoid;
            break-inside: avoid;
        }
    }

    * {
        box-sizing: border-box;
    }

    table {
        page-break-inside: avoid;
    }

    .receipt-container {
        max-width: 210mm;
        margin: 0 auto;
        background: white;
        padding: 5px;
        box-shadow: 0 2px 15px rgba(0, 0, 0, 0.1);
        font-family: 'THSarabunPSK', Arial, sans-serif;
        font-size: 18px;
        line-height: 1.1;
    }

    @media screen {
        .receipt-container {
            min-height: 148mm;
        }
    }



    /* Print Controls */
    .receipt-print-controls {
        margin-bottom: 20px;
        text-align: center;
    }

    .receipt-btn-group {
        display: inline-flex;
        gap: 10px;
    }

    .receipt-btn {
        padding: 6px 12px;
        border: none;
        border-radius: 4px;
        cursor: pointer;
        font-size: 14px;
        text-decoration: none;
        display: inline-block;
    }

    .receipt-btn-primary {
        background-color: #007bff;
        color: white;
    }

    .receipt-btn-success {
        background-color: #28a745;
        color: white;
    }

    .receipt-btn:hover {
        opacity: 0.8;
    }

    /* Header Section */
    .receipt-header-section {
        display: flex;
        justify-content: flex-start;
        align-items: flex-start;
        margin-bottom: 1px;
        padding-bottom: 0;
    }

    .receipt-header-left {
        display: flex;
        flex-direction: row;
        align-items: center;
        gap: 10px;
    }

    .receipt-logo-section {
        display: flex;
        flex-direction: column;
        align-items: flex-start;
        gap: 3px;
        margin-right: 20px;
    }

    .receipt-company-info {
        flex: 1;
        padding: 2px 12px;
        margin: 0 10px;
        text-align: left;
    }

    .receipt-company-name-thai {
        font-size: 60px;
        font-weight: 800;
        color: #000;
        text-shadow: none;
        text-decoration: underline;
        text-decoration-thickness: 2px;
        text-decoration-color: #000;
        text-underline-offset: 6px;
    }

    .receipt-company-name-eng {
        font-size: 45px;
        font-weight: 800;
        color: #000;
        margin-bottom: 1px;
        margin-top: -15px;
    }

    .receipt-company-address {
        font-size: 16px;
        line-height: 1.1;
        color: #333;
        font-weight: 700;
        word-break: normal;
        overflow-wrap: break-word;
        line-break: loose;
    }

    .receipt-row {
        display: flex;
        margin-bottom: 1px;
    }

    .receipt-col {
        flex: 1;
        padding: 1px 2px;
    }

    .receipt-title {
        font-size: 26px;
        line-height: 1.05;
        font-weight: 800;
        text-align: center;
        color: #0066CC;
        text-transform: uppercase;
        letter-spacing: 0.8px;
        padding: 0;
        background: none;
        border: none;
        box-shadow: none;
    }

    /* Customer and Details Table */
    .receipt-details-table {
        width: 100%;
        border-collapse: collapse;
        margin-bottom: 2px;
        font-size: 18px;
        line-height: 1.18;
        border: 1px solid #000;
    }

    .receipt-details-table td {
        border: 1px solid #000;
        padding: 2px 5px;
        vertical-align: middle;
    }

    /* Label cells are bold */
    .receipt-label-cell {
        font-weight: 700;
        color: #000;
    }

    .receipt-data-cell {
        font-weight: 600;
        word-break: normal;
        overflow-wrap: break-word;
        line-break: normal;
        text-align: left;
    }

    /* Items Table */
    .receipt-items-table {
        width: 100%;
        border-collapse: collapse;
        margin-bottom: 2px;
        font-size: 18px;
        line-height: 1.08;
        border: 1px solid #000;
    }

    .receipt-items-table th,
    .receipt-items-table td {
        border: 1px solid #000;
        padding: 2px 5px;
        text-align: center;
        vertical-align: middle;
    }

    .receipt-items-table th {
        background: white;
        color: black;
        font-weight: 800;
        height: 24px;
        font-size: 16px;
        line-height: 1.05;
        text-transform: uppercase;
        letter-spacing: 0.3px;
    }

    .receipt-items-table td {
        height: 20px;
        font-weight: 800;
    }

    .receipt-items-table tbody td {
        border-top: none !important;
        border-bottom: none !important;
    }

    .receipt-items-table tfoot td {
        background-color: #fff;
        font-weight: 700;
        font-size: 17px;
        line-height: 1.05;
    }

    .receipt-text-left {
        text-align: left !important;
    }

    .receipt-text-right {
        text-align: right !important;
    }

    /* Footer Note */
    .receipt-footer-note {
        font-size: 15px;
        text-align: left;
        margin: 1px 0;
        line-height: 1.12;
        color: #555;
    }

    /* Payment and Signature Section */
    .receipt-payment-signature-table {
        width: 100%;
        border-collapse: collapse;
        font-size: 14px;
        line-height: 1.08;
        border: 1px solid #000;
    }

    .receipt-payment-signature-table td {
        border: 1px solid #000;
        padding: 3px 5px;
        vertical-align: top;
    }

    .receipt-checkbox {
        width: 13px;
        height: 13px;
        border: 1.5px solid #333;
        display: inline-block;
        margin-right: 3px;
        vertical-align: middle;
        border-radius: 2px;
    }

    .receipt-signature-line {
        border-bottom: 1.5px solid #333;
        height: 48px;
        margin-bottom: 4px;
    }

    /* Form Code */
    .receipt-form-code {
        text-align: right;
        font-size: 13px;
        margin-top: 1px;
        color: #666;
        font-style: italic;
    }

    /* Compact spacing */
    .receipt-compact-row {
        margin-bottom: 1px;
    }

    /* Summary Section Enhancement */
    .receipt-summary-highlight {
        background: linear-gradient(135deg, #fff9c4 0%, #fff59d 100%);
        font-weight: 800;
        font-size: 19px !important;
    }
</style>

<div class="receipt-print-controls no-print">
    <div style="display: flex; justify-content: center; align-items: center; gap: 15px; flex-wrap: wrap; margin-bottom: 10px;">
        <!-- Language Switcher -->
        <div style="display: flex; align-items: center; gap: 10px;">
            <label for="languageSelect" style="font-weight: bold; margin: 0;">ภาษา:</label>
            <select id="languageSelect" onchange="changeLanguage()" style="padding: 8px 15px; font-size: 14px; border-radius: 4px; border: 1px solid #ccc;">
                <option value="th" selected>ไทย</option>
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
        <div class="receipt-btn-group">
            <button onclick="printReceipt()" class="receipt-btn receipt-btn-primary">
                <i class="fas fa-print"></i> พิมพ์
            </button>
            <button onclick="generateNewReceipt()" class="receipt-btn receipt-btn-success">
                <i class="fas fa-plus"></i> สร้างใหม่
            </button>
        </div>
    </div>
</div>

<?php
// Check if we are referencing another document (Invoice or Bill Placement)
// First evaluate $refNo logic from earlier lines 452-486 so we can use it here
$totalModel = $model;
$refNo = '';
$refDate = '';
$taxInvoice = null;
$relatedCreditNotes = [];
$relatedDebitNotes = [];

if ($model->invoice_type == 'receipt' || $model->invoice_type == 'bill_placement') {
    // 1. Direct relations from InvoiceRelation
    $relations = \backend\models\InvoiceRelation::find()
        ->where(['child_invoice_id' => $model->id])
        ->all();

    foreach ($relations as $rel) {
        if ($rel->relation_type == 'credit_note_to_receipt') {
            $cn = \backend\models\CreditNote::findOne($rel->parent_invoice_id);
            if ($cn && !in_array($cn->id, array_column($relatedCreditNotes, 'id'))) {
                $relatedCreditNotes[] = $cn;
            }
        } elseif ($rel->relation_type == 'debit_note_to_receipt') {
            $dn = \backend\models\DebitNote::findOne($rel->parent_invoice_id);
            if ($dn && !in_array($dn->id, array_column($relatedDebitNotes, 'id'))) {
                $relatedDebitNotes[] = $dn;
            }
        } elseif (in_array($rel->relation_type, ['tax_invoice_to_receipt', 'invoice_to_receipt']) || empty($taxInvoice)) {
            $parent = \backend\models\Invoice::findOne($rel->parent_invoice_id);
            if ($parent) {
                if ($parent->invoice_type == \backend\models\Invoice::TYPE_BILL_PLACEMENT) {
                    $grandRel = \backend\models\InvoiceRelation::find()->where(['child_invoice_id' => $parent->id])->one();
                    if ($grandRel && $grandRel->parentInvoice && $grandRel->parentInvoice->invoice_type == \backend\models\Invoice::TYPE_TAX_INVOICE) {
                        $taxInvoice = $grandRel->parentInvoice;
                    } else {
                        $taxInvoice = $parent;
                    }
                } elseif ($parent->invoice_type == \backend\models\Invoice::TYPE_TAX_INVOICE) {
                    $taxInvoice = $parent;
                }
            }
        }
    }

    // 2. If tax invoice not found via relation, search by po_number
    if (!$taxInvoice && !empty($model->po_number)) {
        $taxInvoice = \backend\models\Invoice::find()
            ->where(['invoice_number' => $model->po_number, 'invoice_type' => \backend\models\Invoice::TYPE_TAX_INVOICE, 'status' => \backend\models\Invoice::STATUS_ACTIVE])
            ->one();
        if (!$taxInvoice) {
            $taxInvoice = \backend\models\Invoice::find()
                ->where(['po_number' => $model->po_number, 'invoice_type' => \backend\models\Invoice::TYPE_TAX_INVOICE, 'status' => \backend\models\Invoice::STATUS_ACTIVE])
                ->one();
        }
    }

    // 3. If tax invoice not found, search by quotation_id
    if (!$taxInvoice && !empty($model->quotation_id)) {
        $taxInvoice = \backend\models\Invoice::find()
            ->where(['quotation_id' => $model->quotation_id, 'invoice_type' => \backend\models\Invoice::TYPE_TAX_INVOICE, 'status' => \backend\models\Invoice::STATUS_ACTIVE])
            ->orderBy(['id' => SORT_DESC])
            ->one();

        if (!$taxInvoice) {
            $directInvoice = \backend\models\Invoice::findOne($model->quotation_id);
            if ($directInvoice && $directInvoice->invoice_type == \backend\models\Invoice::TYPE_TAX_INVOICE) {
                $taxInvoice = $directInvoice;
            }
        }
    }

    // Set $refNo and $refDate from tax invoice
    if ($taxInvoice) {
        $refNo = $taxInvoice->invoice_number;
        $refDate = $taxInvoice->invoice_date;

        if (empty($relatedCreditNotes)) {
            $cns = \backend\models\CreditNote::find()
                ->where(['invoice_id' => $taxInvoice->id, 'status' => 1])
                ->all();
            foreach ($cns as $cn) {
                $relatedCreditNotes[] = $cn;
            }
        }
    }

    // Fallback for refNo if still empty
    if (empty($refNo) && !empty($model->quotation_id)) {
        $refQuotation = \backend\models\Quotation::findOne($model->quotation_id);
        if ($refQuotation) {
            $refNo = $refQuotation->quotation_no;
            $refDate = $refQuotation->quotation_date;
        }
    }
} else {
    $refQuotation = \backend\models\Quotation::findOne($model->quotation_id);
    if ($refQuotation) {
        $refNo = $refQuotation->quotation_no;
        $refDate = $refQuotation->quotation_date;
    }
}

$isRefDocument = ($model->invoice_type == 'receipt' || $model->invoice_type == 'bill_placement') && !empty($refNo);

// Determine actual customer_id:
// 1. If parent tax invoice exists, it has highest authority
$actualCustomerId = $model->customer_id;
$refParentInvoice = !empty($taxInvoice) ? $taxInvoice : (!empty($parent) ? $parent : null);
if ($refParentInvoice && !empty($refParentInvoice->customer_id)) {
    $actualCustomerId = $refParentInvoice->customer_id;
} elseif (!empty($model->quotation_id)) {
    $quotationObj = \backend\models\Quotation::findOne($model->quotation_id);
    if ($quotationObj && !empty($quotationObj->customer_id)) {
        $actualCustomerId = $quotationObj->customer_id;
    }
}

// Auto-heal if model customer_id was mismatched
if ($actualCustomerId && $model->customer_id != $actualCustomerId) {
    $model->customer_id = $actualCustomerId;
    $model->save(false);
}

// Build display items
$displayItems = [];
$calcSubtotal = 0;

if ($isRefDocument) {
    $baseSubtotal = $taxInvoice ? (float)$taxInvoice->subtotal : (float)$totalModel->subtotal;
    
    // Row 1: Tax Invoice
    $displayItems[] = [
        'item_no' => 1,
        'description' => 'ใบกำกับภาษี เลขที่ ' . $refNo,
        'quantity' => 1,
        'unit' => 'Lot',
        'unit_price' => $baseSubtotal,
        'amount' => $baseSubtotal,
    ];
    $calcSubtotal += $baseSubtotal;

    // Credit Note rows
    foreach ($relatedCreditNotes as $cn) {
        $adj = (float)($cn->adjust_amount > 0 ? $cn->adjust_amount : $cn->total_amount);
        $displayItems[] = [
            'item_no' => '',
            'description' => 'ใบลดหนี้ เลขที่ ' . $cn->document_no,
            'quantity' => 1,
            'unit' => 'Lot',
            'unit_price' => -$adj,
            'amount' => -$adj,
        ];
        $calcSubtotal -= $adj;
    }

    // Debit Note rows
    foreach ($relatedDebitNotes as $dn) {
        $adj = (float)($dn->adjust_amount > 0 ? $dn->adjust_amount : $dn->total_amount);
        $displayItems[] = [
            'item_no' => '',
            'description' => 'ใบเพิ่มหนี้ เลขที่ ' . $dn->document_no,
            'quantity' => 1,
            'unit' => 'Lot',
            'unit_price' => $adj,
            'amount' => $adj,
        ];
        $calcSubtotal += $adj;
    }
} else {
    $model_line = \backend\models\InvoiceItem::find()->where(['invoice_id' => $model->id])->all();
    foreach ($model_line as $idx => $line) {
        $displayItems[] = [
            'item_no' => $idx + 1,
            'description' => \backend\helpers\ProductHelper::cleanDescription($line->item_description),
            'quantity' => $line->quantity,
            'unit' => $line->unit,
            'unit_price' => (float)$line->unit_price,
            'amount' => (float)$line->amount,
        ];
    }
}

// Totals calculation
if ($isRefDocument && (!empty($relatedCreditNotes) || !empty($relatedDebitNotes) || $taxInvoice)) {
    $printSubtotal = $calcSubtotal;
    $printVat = round($printSubtotal * 0.07, 2);
    $printTotal = $printSubtotal + $printVat;
} else {
    $printSubtotal = (float)$totalModel->subtotal;
    $printVat = (float)$totalModel->vat_amount;
    $printTotal = (float)$totalModel->total_amount;
}

if (isset($totalModel->total_amount_text) && !empty($totalModel->total_amount_text) && empty($relatedCreditNotes) && empty($relatedDebitNotes)) {
    $textThai = $totalModel->total_amount_text;
} else {
    $textThai = (new \backend\models\Quotation())->numtothai($printTotal);
}
$textEng = \backend\helpers\NumberToText::convert($printTotal);

$itemsPerPage = 3;
$chunks = array_chunk($displayItems, $itemsPerPage);
if (empty($chunks)) $chunks = [[]];

$totalPages = count($chunks);

foreach ($chunks as $pageIndex => $chunk):
    $pageNumber = $pageIndex + 1;
    $isLastPage = ($pageNumber == $totalPages);
?>
<div class="receipt-container" style="<?= $totalPages > 1 ? 'page-break-after: always;' : '' ?>">
    <!-- Header Section -->
    <div class="receipt-header-section" style="display: flex; align-items: center; justify-content: space-between; min-height: 70px; position: relative;">
        <?php if ($totalPages > 1): ?>
            <div style="position: absolute; top: 0; right: 0; font-size: 16px; font-weight: bold; color: #d32f2f;">
                Page <?= $pageNumber ?> / <?= $totalPages ?>
            </div>
        <?php endif; ?>
        <div class="receipt-logo-section" style="min-width: 150px; margin-right: 8px;">
            <img id="companyLogo" src="<?= $isAricatDefault ? '../../backend/web/uploads/logo/aricat.png' : '../../backend/web/uploads/logo/mco_logo_2.png' ?>" style="max-width: 160px; max-height: 68px;" alt="">
        </div>
        <div class="receipt-company-info" style="flex: 1; text-align: left; padding-left: 15px; margin: 0;">
            <div class="receipt-company-name-thai" id="companyNameThai" style="text-decoration: none; font-size: 30px; line-height: 1.05; text-align: left;">บริษัท <span id="companyNameThaiText"><?= $isAricatDefault ? 'นำคนต่างด้าวมาทำงานในประเทศ อริแคท(ประเทศไทย)' : 'เอ็ม. ซี. โอ.' ?></span> จำกัด (สำนักงานใหญ่)</div>
            <div class="receipt-company-name-eng" id="companyNameEng" style="font-size: 23px; line-height: 1.05; margin-top: -2px;"><?= $isAricatDefault ? 'ARICAT (THAILAND) CO., LTD.' : 'M.C.O. COMPANY LIMITED' ?></div>
            <div class="receipt-company-address" id="addressThai" style="font-size: 16px; line-height: 1.1;">
                <?= $isAricatDefault ? '50/5 หมู่ที่ 4 ตำบลห้วยกะปิ อำเภอเมืองชลบุรี จังหวัดชลบุรี 20000 โทร. 061 - 9784489' : '8/18 ถ.เกาะกลอย ต.เชิงเนิน อ.เมือง จ.ระยอง 21000 โทร 66-(0)3887-5258-59 แฟกซ์ 66-(0)3861-9559' ?>
            </div>
        </div>
        <div class="tax-info" style="min-width: 165px; text-align: right; font-weight: bold; font-size: 18px;">
            TAXID: <?= $isAricatDefault ? '0215557000320' : '0215543000985' ?>
        </div>
    </div>

    <!-- Title and Receipt Info -->
    <div class="receipt-row receipt-compact-row">
        <div class="receipt-col" style="text-align: left; padding-left: 8px;">
            <strong id="taxIdLabel" style="font-size: 15px; margin-top: 4px; display: inline-block;">(สำนักงานใหญ่)</strong>
        </div>
        <div class="receipt-col">
            <div class="receipt-title" style="<?= $isAricatDefault ? 'background-color: #C58900; color: #fff; padding: 4px 12px; border-radius: 4px;' : '' ?>">ใบเสร็จรับเงิน<br>RECEIPT</div>
        </div>
        <div class="receipt-col"></div>
    </div>

    <!-- Customer Details Table -->
    <table class="receipt-details-table">
        <tr>
            <td class="receipt-label-cell" style="width: 9%; border-right: none; white-space: nowrap;">รหัสลูกค้า<br>CODE</td>
            <td class="receipt-data-cell" style="width: 27%;"><?= Html::encode(\backend\models\Customer::findCode($actualCustomerId) ?: '') ?></td>
            <td class="receipt-label-cell" style="width: 14%; border-right: none; white-space: nowrap;">วันที่<br>DATE</td>
            <td class="receipt-data-cell" style="width: 17%;"><?= date('d/m/Y', strtotime($model->invoice_date)) ?></td>
            <td class="receipt-label-cell" style="width: 16%; border-right: none; white-space: nowrap;">เลขที่<br>NO</td>
            <td class="receipt-data-cell" style="width: 17%;"><?= Html::encode($model->invoice_number) ?></td>
        </tr>
        <tr>
            <td class="receipt-label-cell" rowspan="2" style="border-right: none; white-space: nowrap;">ขายให้<br>SALE TO</td>
            <td class="receipt-data-cell" style="border-bottom: none;">
                <?php
                $customerBranchText = '';
                if ($actualCustomerId) {
                    $customerObj = \backend\models\Customer::findOne($actualCustomerId);
                    if ($customerObj) {
                        $isEng = !preg_match('/[ก-๙]/u', $model->customer_name);
                        if ($customerObj->is_head == 1) {
                            $customerBranchText = $isEng ? ' (HEAD OFFICE)' : ' (สำนักงานใหญ่)';
                        } elseif (!empty($customerObj->branch_name)) {
                            $customerBranchText = $isEng ? ' (Branch ' . $customerObj->branch_name . ')' : ' (สาขาที่ ' . $customerObj->branch_name . ')';
                        }
                    }
                }
                echo Html::encode($model->customer_name ?: '');
                if ($customerBranchText !== '') {
                    echo ' <span style="white-space: nowrap;">' . Html::encode(trim($customerBranchText)) . '</span>';
                }
                ?>
            </td>
            <td class="receipt-label-cell" style="border-right: none; white-space: nowrap;">ใบสั่งซื้อเลขที่<br>PO NO</td>
            <td class="receipt-data-cell"><?= Html::encode($model->po_number ?: '') ?></td>
            <td class="receipt-label-cell" style="border-right: none; white-space: nowrap;">วันที่สั่งซื้อ<br>PO DATE</td>
            <td class="receipt-data-cell"><?= date('d/m/Y', strtotime($model->po_date)) ?></td>
        </tr>
        <tr>
            <td class="receipt-data-cell" style="border-top: none;">
                <?php
                // Clean up address by removing empty fields like "ซอย -", "ถนน -", etc.
                $address = $model->customer_address ?: '';
                $address = preg_replace('/\s*(ซอย|ถนน|ตำบล|อำเภอ|จังหวัด|แขวง|เขต|หมู่|Soi|Road|Sub-district|District|Province)\s*-\s*/u', '', $address);
                $address = preg_replace('/\s+/', ' ', $address); // Remove extra spaces
                $address = trim($address);
                echo Html::encode($address);
                ?><br>
                TAXID: <?= Html::encode($model->customer_tax_id ?: '') ?>
            </td>
            <?php
            // $refNo and $refDate are already computed above.
            ?>
            <td class="receipt-label-cell" style="border-right: none; white-space: nowrap;">อ้างถึงเลขที่ใบแจ้งหนี้<br>RFQ.IV</td>
            <td class="receipt-data-cell"><?= Html::encode($refNo) ?></td>
            <td class="receipt-label-cell" style="border-right: none; white-space: nowrap;">อ้างถึงวันที่ใบแจ้งหนี้<br>RFQ.DATE.IV</td>
            <td class="receipt-data-cell">
                <?= $refDate ? date('d/m/Y', strtotime($refDate)) : '' ?>
            </td>
        </tr>
    </table>

    <!-- Items Table -->
    <table class="receipt-items-table">
        <thead>
            <tr>
                <th style="width: 8%;">ลำดับ<br>ITEM</th>
                <th style="width: 50%;">รายการ<br>DESCRIPTION</th>
                <th style="width: 12%;">จำนวน<br>QUANTITY</th>
                <th style="width: 15%;">ราคาต่อหน่วย<br>UNIT PRICE</th>
                <th style="width: 15%;">จำนวนเงิน<br>AMOUNT</th>
            </tr>
        </thead>
        <tbody>
            <?php
            if (!empty($chunk)): 
                foreach ($chunk as $idx => $item): 
                    $globalIndex = ($pageIndex * $itemsPerPage) + $idx + 1;
                    $itemNo = isset($item['item_no']) ? $item['item_no'] : $globalIndex;
                    $isBold = !empty($item['item_no']) || $isRefDocument;
                    ?>
                    <tr>
                        <td style="text-align: center;"><?= !empty($itemNo) ? '<b>' . Html::encode($itemNo) . '</b>' : '&nbsp;' ?></td>
                        <td class="receipt-text-left">
                            <?= $isBold ? '<b>' . nl2br(Html::encode($item['description'])) . '</b>' : nl2br(Html::encode($item['description'])) ?>
                        </td>
                        <td><?= number_format($item['quantity'], 0) ?> <?= Html::encode($item['unit']) ?></td>
                        <td class="receipt-text-right"><?= number_format($item['unit_price'], 2) ?></td>
                        <td class="receipt-text-right"><?= number_format($item['amount'], 2) ?></td>
                    </tr>
                <?php endforeach; 
            endif; 
            ?>
            <?php
            $displayedRows = count($chunk);
            $emptyRows = $itemsPerPage - $displayedRows;
            if ($emptyRows < 0) $emptyRows = 0;
            
            for ($i = 0; $i < $emptyRows; $i++): 
            ?>
                <tr>
                    <td>&nbsp;</td>
                    <td>&nbsp;</td>
                    <td>&nbsp;</td>
                    <td>&nbsp;</td>
                    <td>&nbsp;</td>
                </tr>
            <?php endfor; ?>
        </tbody>
        <tfoot style="<?= !$isLastPage ? 'visibility: hidden;' : '' ?>">
            <tr>
                <td colspan="3" rowspan="2" style="border-top: 1px solid #000; border-right: none; border-bottom: none; border-left: none;">
                    <div class="receipt-footer-note">
                        <strong>ผิด ตก ยกเว็น E.&O.E.</strong><br>
                        <strong>หมายเหตุ</strong> ใบเสร็จรับเงินฉบับนี้จะสมบูรณ์ต่อเมื่อเก็บเงินตามเช็คได้เรียบร้อยแล้ว<br>
                        <strong>This receipt will be valued only when the cheque is cleared with the Bank</strong>
                    </div>
                </td>
                <td class="receipt-text-left" style="border: 1px solid #000; border-top: 1px solid #000;"><strong style="font-weight: 800;">รวมเงิน<br>TOTAL</strong></td>
                <td class="receipt-text-right" style="border: 1px solid #000; border-top: 1px solid #000;"><strong style="font-weight: 800;"><?= number_format($printSubtotal, 2) ?></strong></td>
            </tr>
            <tr>
                <td class="receipt-text-left" style="border: 1px solid #000; border-top: none;"><strong style="font-weight: 800;">ภาษีมูลค่าเพิ่ม<br>VAT 7%</strong></td>
                <td class="receipt-text-right" style="border: 1px solid #000; border-top: none;"><strong style="font-weight: 800;"><?= number_format($printVat, 2) ?></strong></td>
            </tr>
            <tr>
                <td colspan="3" class="receipt-summary-highlight" style="border: none; padding: 4px 6px;">
                    <strong id="amountText" data-th="<?= Html::encode($textThai) ?>" data-en="<?= Html::encode($textEng) ?>">
                        <?= Html::encode($textThai) ?>
                    </strong>
                </td>
                <td class="receipt-text-left receipt-summary-highlight" style="border: 1px solid #000; border-top: none;"><strong style="font-weight: 800;">รวมเงินทั้งสิ้น<br>TOTAL AMOUNT</strong></td>
                <td class="receipt-text-right receipt-summary-highlight" style="border: 1px solid #000; border-top: none;"><strong style="font-weight: 800;"><?= number_format($printTotal, 2) ?></strong></td>
            </tr>
        </tfoot>
    </table>

    <!-- Payment and Signature Section -->
    <table class="receipt-payment-signature-table" style="<?= !$isLastPage ? 'visibility: hidden;' : '' ?>">
        <tr>
            <td style="width: 44%; padding: 12px 6px; vertical-align: middle;">
                <div style="display: flex; align-items: center; gap: 6px; flex-wrap: nowrap;">
                    <strong style="font-size: 14px; white-space: nowrap;">ชำระโดย PAID BY</strong>
                    <div style="display: flex; align-items: center; gap: 2px; white-space: nowrap;">
                        <span class="receipt-checkbox"></span> <strong style="font-size: 14px;">เงินสด CASH</strong>
                    </div>
                    <div style="display: flex; align-items: center; gap: 2px; white-space: nowrap;">
                        <span class="receipt-checkbox"></span> <strong style="font-size: 14px;">เช็ค CHEQUE</strong>
                    </div>
                    <div style="display: flex; align-items: center; gap: 2px; white-space: nowrap;">
                        <span class="receipt-checkbox"></span> <strong style="font-size: 14px;">เงินโอน TRANSFER</strong>
                    </div>
                </div>
            </td>
            <td colspan="2" style="padding: 12px 8px; vertical-align: bottom; font-size: 14px;">
                <div style="display: flex; align-items: flex-end; gap: 10px;">
                    <div style="display: flex; align-items: flex-end; flex: 1.1;">
                        <strong style="white-space: nowrap;">ธนาคาร BANK:</strong>
                        <div style="flex-grow: 1; border-bottom: 1px solid #000; margin-left: 5px; height: 22px;"></div>
                    </div>
                    <div style="display: flex; align-items: flex-end; flex: 1.1;">
                        <strong style="white-space: nowrap;">เลขที่เช็ค CHEQUE NO.:</strong>
                        <div style="flex-grow: 1; border-bottom: 1px solid #000; margin-left: 5px; height: 22px;"></div>
                    </div>
                    <div style="display: flex; align-items: flex-end; flex: 0.9;">
                        <strong style="white-space: nowrap;">ลงวันที่ DATE:</strong>
                        <div style="flex-grow: 1; border-bottom: 1px solid #000; margin-left: 5px; height: 22px;"></div>
                    </div>
                </div>
            </td>
        </tr>
        <tr>
            <td style="text-align: center; width: 35%; padding: 4px 8px; height: 74px; vertical-align: top;">
                <div class="receipt-signature-line"></div>
                <strong style="font-size: 14px;">จำนวนเงิน / AMOUNT</strong>
            </td>
            <td style="text-align: center; width: 32.5%; padding: 4px 8px; height: 74px; vertical-align: top;">
                <div class="receipt-signature-line"></div>
                <strong style="font-size: 14px;">ผู้รับเงิน / COLLECTOR</strong><br>
                <strong style="font-size: 14px;">วันที่ / DATE</strong>
            </td>
            <td style="text-align: center; width: 32.5%; padding: 4px 8px; height: 74px; vertical-align: top;">
                <div class="receipt-signature-line"></div>
                <strong style="font-size: 14px;">ผู้จัดการ / ผู้มีอำนาจลงนาม</strong><br>
                <strong style="font-size: 14px;">MANAGER / AUTHORIZED SIGNATURE</strong>
            </td>
        </tr>
    </table>

    <!-- Form Code -->
    <div class="receipt-form-code">
        F-WP-FMA-006-002Rev.N
    </div>
</div>
<?php endforeach; ?>

<script>
    // Function to change company header
    function changeHeader() {
        const headerSelect = document.getElementById('headerSelect');
        const selectedValue = headerSelect.value;

        const companyNameThai = document.getElementById('companyNameThai');
        const companyNameThaiText = document.getElementById('companyNameThaiText');
        const companyNameEng = document.getElementById('companyNameEng');
        const companyLogo = document.getElementById('companyLogo');
        const addressThai = document.getElementById('addressThai');
        const taxInfo = document.querySelector('.tax-info');
        const titleDiv = document.querySelector('.receipt-title');

        if (selectedValue === 'mco') {
            if (companyNameThai) companyNameThai.style.display = 'block';
            if (companyNameThaiText) companyNameThaiText.textContent = 'เอ็ม. ซี. โอ.';
            if (companyNameEng) { companyNameEng.style.display = 'block'; companyNameEng.textContent = 'M.C.O. COMPANY LIMITED'; }
            if (companyLogo) companyLogo.src = '../../backend/web/uploads/logo/mco_logo_2.png';
            if (addressThai) addressThai.textContent = '8/18 ถ.เกาะกลอย ต.เชิงเนิน อ.เมือง จ.ระยอง 21000 โทร 66-(0)3887-5258-59 แฟกซ์ 66-(0)3861-9559';
            if (taxInfo) taxInfo.textContent = 'TAXID: 0215543000985';
            if (titleDiv) { titleDiv.style.backgroundColor = ''; titleDiv.style.color = ''; titleDiv.style.padding = ''; }
        } else if (selectedValue.toUpperCase().includes('ARICAT')) {
            if (companyNameThai) companyNameThai.style.display = 'block';
            if (companyNameThaiText) companyNameThaiText.textContent = 'นำคนต่างด้าวมาทำงานในประเทศ อริแคท(ประเทศไทย)';
            if (companyNameEng) { companyNameEng.style.display = 'block'; companyNameEng.textContent = 'ARICAT (THAILAND) CO., LTD.'; }
            if (companyLogo) companyLogo.src = '../../backend/web/uploads/logo/aricat.png';
            if (addressThai) addressThai.textContent = '50/5 หมู่ที่ 4 ตำบลห้วยกะปิ อำเภอเมืองชลบุรี จังหวัดชลบุรี 20000 โทร. 061 - 9784489';
            if (taxInfo) taxInfo.textContent = 'TAXID: 0215557000320';
            if (titleDiv) { titleDiv.style.backgroundColor = '#C58900'; titleDiv.style.color = '#fff'; titleDiv.style.padding = '6px 15px'; titleDiv.style.borderRadius = '4px'; }
        } else {
            if (companyNameThai) companyNameThai.style.display = 'none';
            if (companyNameEng) { companyNameEng.style.display = 'block'; companyNameEng.textContent = selectedValue; }
            if (titleDiv) { titleDiv.style.backgroundColor = ''; titleDiv.style.color = ''; titleDiv.style.padding = ''; }
        }
    }

    function changeLanguage() {
        const lang = document.getElementById('languageSelect').value;

        // Tax ID label
        const taxIdLabel = document.getElementById('taxIdLabel');
        if (taxIdLabel) {
            taxIdLabel.innerHTML = lang === 'en' ? 'Tax ID: 0215543000985<br>(Head Office)' : 'เลขประจำตัวผู้เสียภาษี: 0215543000985<br>(สำนักงานใหญ่)';
        }

        // Receipt title
        const receiptTitle = document.querySelector('.receipt-title');
        if (receiptTitle) {
            receiptTitle.innerHTML = lang === 'en' ? 'RECEIPT' : 'ใบเสร็จรับเงิน<br>RECEIPT';
        }

        // Amount Text
        const amountText = document.getElementById('amountText');
        if (amountText) {
            amountText.textContent = lang === 'en' ? amountText.getAttribute('data-en') : amountText.getAttribute('data-th');
        }

        // Details table labels
        const detailsLabels = document.querySelectorAll('.receipt-details-table .receipt-label-cell');
        if (lang === 'en') {
            if (detailsLabels[0]) detailsLabels[0].innerHTML = 'CODE';
            if (detailsLabels[1]) detailsLabels[1].innerHTML = 'DATE';
            if (detailsLabels[2]) detailsLabels[2].innerHTML = 'NO';
            if (detailsLabels[3]) detailsLabels[3].innerHTML = 'SALE TO';
            if (detailsLabels[4]) detailsLabels[4].innerHTML = 'PO NO';
            if (detailsLabels[5]) detailsLabels[5].innerHTML = 'PO DATE';
            if (detailsLabels[6]) detailsLabels[6].innerHTML = 'RFQ.IV';
            if (detailsLabels[7]) detailsLabels[7].innerHTML = 'RFQ.DATE.IV';
        } else {
            if (detailsLabels[0]) detailsLabels[0].innerHTML = 'รหัสลูกค้า<br>CODE';
            if (detailsLabels[1]) detailsLabels[1].innerHTML = 'วันที่<br>DATE';
            if (detailsLabels[2]) detailsLabels[2].innerHTML = 'เลขที่<br>NO';
            if (detailsLabels[3]) detailsLabels[3].innerHTML = 'ขายให้<br>SALE TO';
            if (detailsLabels[4]) detailsLabels[4].innerHTML = 'ใบสั่งซื้อเลขที่<br>PO NO';
            if (detailsLabels[5]) detailsLabels[5].innerHTML = 'วันที่สั่งซื้อ<br>PO DATE';
            if (detailsLabels[6]) detailsLabels[6].innerHTML = 'อ้างถึงเลขที่ใบแจ้งหนี้<br>RFQ.IV';
            if (detailsLabels[7]) detailsLabels[7].innerHTML = 'อ้างถึงวันที่ใบแจ้งหนี้<br>RFQ.DATE.IV';
        }

        // Items table headers
        const itemHeaders = document.querySelectorAll('.receipt-items-table thead th');
        if (itemHeaders.length >= 5) {
            if (lang === 'en') {
                itemHeaders[0].innerHTML = 'ITEM';
                itemHeaders[1].innerHTML = 'DESCRIPTION';
                itemHeaders[2].innerHTML = 'QUANTITY';
                itemHeaders[3].innerHTML = 'UNIT PRICE';
                itemHeaders[4].innerHTML = 'AMOUNT';
            } else {
                itemHeaders[0].innerHTML = 'ลำดับ<br>ITEM';
                itemHeaders[1].innerHTML = 'รายการ<br>DESCRIPTION';
                itemHeaders[2].innerHTML = 'จำนวน<br>QUANTITY';
                itemHeaders[3].innerHTML = 'ราคาต่อหน่วย<br>UNIT PRICE';
                itemHeaders[4].innerHTML = 'จำนวนเงิน<br>AMOUNT';
            }
        }

        // Footer summary labels
        const footerRows = document.querySelectorAll('.receipt-items-table tfoot tr');
        if (footerRows.length >= 3) {
            const totalLabel = footerRows[0].querySelectorAll('td')[1];
            if (totalLabel && totalLabel.querySelector('strong')) {
                totalLabel.querySelector('strong').innerHTML = lang === 'en' ? 'TOTAL' : 'รวมเงิน<br>TOTAL';
            }

            const vatLabel = footerRows[1].querySelectorAll('td')[0];
            if (vatLabel && vatLabel.querySelector('strong')) {
                vatLabel.querySelector('strong').innerHTML = lang === 'en' ? 'VAT 7%' : 'ภาษีมูลค่าเพิ่ม<br>VAT 7%';
            }

            const totalAmountLabel = footerRows[2].querySelectorAll('td')[1];
            if (totalAmountLabel && totalAmountLabel.querySelector('strong')) {
                totalAmountLabel.querySelector('strong').innerHTML = lang === 'en' ? 'TOTAL AMOUNT' : 'รวมเงินทั้งสิ้น<br>TOTAL AMOUNT';
            }
        }

        // Footer note
        const footerNote = document.querySelector('.receipt-footer-note');
        if (footerNote) {
            if (lang === 'en') {
                footerNote.innerHTML = '<strong>E.&O.E.</strong><br><strong>Note:</strong> This receipt will be valued only when the cheque is cleared with the Bank';
            } else {
                footerNote.innerHTML = '<strong>ผิด ตก ยกเว็น E.&O.E.</strong><br><strong>หมายเหตุ</strong> ใบเสร็จรับเงินฉบับนี้จะสมบูรณ์ต่อเมื่อเก็บเงินตามเช็คได้เรียบร้อยแล้ว<br><strong>This receipt will be valued only when the cheque is cleared with the Bank</strong>';
            }
        }

        // Payment section
        const paymentLabels = document.querySelectorAll('.receipt-payment-signature-table strong');
        if (lang === 'en') {
            if (paymentLabels[0]) paymentLabels[0].textContent = 'PAID BY';
            if (paymentLabels[1]) paymentLabels[1].textContent = 'CASH';
            if (paymentLabels[2]) paymentLabels[2].textContent = 'CHEQUE';
            if (paymentLabels[3]) paymentLabels[3].textContent = 'TRANSFER';
            if (paymentLabels[4]) paymentLabels[4].textContent = 'BANK:';
            if (paymentLabels[5]) paymentLabels[5].textContent = 'CHEQUE NO.:';
            if (paymentLabels[6]) paymentLabels[6].textContent = 'DATE:';
            if (paymentLabels[7]) paymentLabels[7].textContent = 'AMOUNT';
            if (paymentLabels[8]) paymentLabels[8].innerHTML = 'COLLECTOR';
            if (paymentLabels[9]) paymentLabels[9].textContent = 'DATE';
            if (paymentLabels[10]) paymentLabels[10].innerHTML = 'MANAGER / AUTHORIZED SIGNATURE';
            if (paymentLabels[11]) paymentLabels[11].textContent = '';
        } else {
            if (paymentLabels[0]) paymentLabels[0].textContent = 'ชำระโดย PAID BY';
            if (paymentLabels[1]) paymentLabels[1].textContent = 'เงินสด CASH';
            if (paymentLabels[2]) paymentLabels[2].textContent = 'เช็ค CHEQUE';
            if (paymentLabels[3]) paymentLabels[3].textContent = 'เงินโอน TRANSFER';
            if (paymentLabels[4]) paymentLabels[4].textContent = 'ธนาคาร BANK:';
            if (paymentLabels[5]) paymentLabels[5].textContent = 'เลขที่เช็ค CHEQUE NO.:';
            if (paymentLabels[6]) paymentLabels[6].textContent = 'ลงวันที่ DATE:';
            if (paymentLabels[7]) paymentLabels[7].textContent = 'จำนวนเงิน / AMOUNT';
            if (paymentLabels[8]) paymentLabels[8].innerHTML = 'ผู้รับเงิน / COLLECTOR';
            if (paymentLabels[9]) paymentLabels[9].textContent = 'วันที่ / DATE';
            if (paymentLabels[10]) paymentLabels[10].innerHTML = 'ผู้จัดการ / ผู้มีอำนาจลงนาม';
            if (paymentLabels[11]) paymentLabels[11].textContent = 'MANAGER / AUTHORIZED SIGNATURE';
        }
    }

    function printReceipt() {
        window.print();
    }

    function generateNewReceipt() {
        const receipts = [{
                number: 'MCO-25-000043',
                date: '9/5/2025',
                customer: 'บริษัท ไทยออยล์ จำกัด (มหาชน)',
                amount: 125000.00
            },
            {
                number: 'MCO-25-000044',
                date: '10/5/2025',
                customer: 'บริษัท ปตท. สำรวจและผลิตปิโตรเลียม จำกัด (มหาชน)',
                amount: 89500.00
            }
        ];

        const randomReceipt = receipts[Math.floor(Math.random() * receipts.length)];
        console.log('Generated new receipt:', randomReceipt);
    }

    window.addEventListener('beforeprint', function() {
        document.body.style.zoom = '1';
    });
</script>
