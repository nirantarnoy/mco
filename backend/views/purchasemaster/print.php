<?php
use yii\helpers\Html;

$this->title = 'None PR - ' . $model->docnum;

// Fetch vendor for additional info if needed
$vendor = $model->getVendor();
if (!$vendor && !empty($model->supcod)) {
    // Check if supcod is numeric (Vendor ID) or code
    if (is_numeric($model->supcod)) {
        $vendor = \backend\models\Vendor::findOne($model->supcod);
    }
    if (!$vendor) {
        $vendor = \backend\models\Vendor::findOne(['code' => trim($model->supcod)]);
    }
}
if (!$vendor && !empty($model->taxid)) {
    $cleanTax = preg_replace('/[^0-9]/', '', $model->taxid);
    $vendor = \backend\models\Vendor::find()
        ->where(['taxid' => $cleanTax])
        ->andWhere(['or', ['!=', 'bank_name', ''], ['!=', 'account_num', '']])
        ->orderBy(['id' => SORT_DESC])
        ->one();
    if (!$vendor) {
        $vendor = \backend\models\Vendor::find()
            ->where(['taxid' => $cleanTax])
            ->orderBy(['id' => SORT_DESC])
            ->one();
    }
}
if (!$vendor && !empty($model->supnam)) {
    $cleanName = trim($model->supnam);
    $vendor = \backend\models\Vendor::find()
        ->where(['name' => $cleanName])
        ->andWhere(['or', ['!=', 'bank_name', ''], ['!=', 'account_num', '']])
        ->orderBy(['id' => SORT_DESC])
        ->one();
    if (!$vendor) {
        $vendor = \backend\models\Vendor::find()
            ->where(['like', 'name', $cleanName])
            ->orderBy(['id' => SORT_DESC])
            ->one();
    }
}
$vendor_email = $vendor ? $vendor->email : '';
$is_head = $vendor ? $vendor->is_head : 0;
$branch_name = $vendor ? $vendor->branch_name : '';
$is_head_office = ($is_head == 1 || empty(trim($branch_name)) || trim($branch_name) === '00000' || trim($branch_name) === '0000');

// Bank Information
$vendor_account_name = $vendor ? $vendor->account_name : '';
$vendor_account_no = $vendor ? $vendor->account_num : '';
$vendor_bank_name = $vendor ? $vendor->bank_name : '';
$vendor_bank_branch = $vendor ? $vendor->bank_branch : '';

// Payment Term Information
$payment_term_name = '';
if (!empty($model->paytrm)) {
    $term = \backend\models\Paymentterm::findOne($model->paytrm);
    $payment_term_name = $term ? $term->name : $model->paytrm;
}
$is_advance = ($model->paytrm == 'Advance Payment' || (isset($term) && (stripos($term->name, 'advance') !== false || stripos($term->description, 'advance') !== false)));
$is_immediately = ($model->paytrm == 'Immediately' || (isset($term) && (stripos($term->name, 'เงินสด') !== false || stripos($term->name, 'immediately') !== false || stripos($term->description, 'cash') !== false)));
$is_30days = ($model->paytrm == '30 Days' || (isset($term) && ($term->day_count == 30 || stripos($term->name, '30') !== false)));
$is_other = (!$is_advance && !$is_immediately && !$is_30days && !empty($model->paytrm));

$fmt = Yii::$app->formatter;
$isCancelled = ($model->status == \backend\models\PurchaseMaster::STATUS_CANCELLED || $model->approve_status == \backend\models\PurchaseMaster::STATUS_CANCELLED);
?>

<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <title><?= Html::encode($this->title) ?></title>
    <style>
        @page {
            size: A4;
            margin: 15mm;
        }
        body {
            font-family: 'Arial', sans-serif;
            font-size: 14px;
            color: #000;
            line-height: 1.5;
            position: relative;
        }
        .header-box {
            border: 1px solid #000;
            padding: 15px;
            display: flex;
            align-items: center;
            margin-bottom: 25px;
        }
        .header-logo {
            width: 200px;
        }
        .header-text {
            flex: 1;
            padding-left: 20px;
        }
        .header-text h2 {
            margin: 0 0 10px 0;
            font-size: 20px;
            font-weight: bold;
        }
        .header-text p {
            margin: 3px 0;
            font-size: 12px;
        }
        .row-group {
            display: flex;
            margin-bottom: 10px;
            align-items: flex-end;
        }
        .field-label {
            font-weight: bold;
            margin-right: 10px;
            white-space: nowrap;
        }
        .field-value {
            border-bottom: 1px solid #000;
            flex: 1;
            min-height: 20px;
            padding-left: 10px;
        }
        .field-value-inline {
            border-bottom: 1px solid #000;
            display: inline-block;
            min-width: 150px;
            padding: 0 10px;
            text-align: center;
        }
        
        .radio-box {
            display: inline-block;
            width: 15px;
            height: 15px;
            border: 1px solid #000;
            border-radius: 50%;
            margin-right: 5px;
            position: relative;
            top: 3px;
        }
        .radio-box.checked {
            background-color: #000;
        }
        
        .items-table {
            width: 100%;
            margin-top: 25px;
            border-collapse: collapse;
        }
        .items-table th {
            text-align: center;
            font-weight: bold;
            padding: 10px;
            border-bottom: 2px solid transparent;
        }
        .items-table td {
            padding: 8px 10px;
            text-align: center;
        }
        .items-table td:first-child {
            text-align: left;
        }
        
        .totals-section {
            width: 300px;
            float: right;
            margin-top: 50px;
            margin-bottom: 30px;
        }
        .totals-row {
            display: flex;
            justify-content: space-between;
            margin-bottom: 5px;
            font-weight: bold;
        }
        
        .clearfix::after {
            content: "";
            clear: both;
            display: table;
        }
        
        .sign-section {
            display: flex;
            justify-content: space-between;
            margin-top: 50px;
        }
        .sign-box {
            width: 45%;
        }
        
        .watermark {
            position: absolute;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%);
            opacity: 0.1;
            z-index: -1;
            width: 80%;
        }
        
        .footer-logos {
            text-align: center;
            margin-top: 50px;
        }
        .footer-logos img {
            max-height: 60px;
            margin: 0 10px;
        }
        
        .cancelled-watermark {
            position: absolute;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%) rotate(-30deg);
            font-size: 60px;
            font-weight: bold;
            font-style: italic;
            color: #d32f2f;
            opacity: 0.8;
            letter-spacing: 4px;
            text-transform: uppercase;
            z-index: 9999;
            pointer-events: none;
            white-space: nowrap;
            user-select: none;
            -webkit-print-color-adjust: exact !important;
            color-adjust: exact !important;
            print-color-adjust: exact !important;
        }

        @media print {
            .no-print { display: none; }
            body { -webkit-print-color-adjust: exact; print-color-adjust: exact; }
            .cancelled-watermark {
                display: block !important;
                position: absolute !important;
                top: 50% !important;
                left: 50% !important;
                transform: translate(-50%, -50%) rotate(-30deg) !important;
                font-size: 60px !important;
                font-weight: bold !important;
                font-style: italic !important;
                color: #d32f2f !important;
                opacity: 0.8 !important;
                letter-spacing: 4px !important;
                z-index: 9999 !important;
                -webkit-print-color-adjust: exact !important;
                color-adjust: exact !important;
                print-color-adjust: exact !important;
            }
        }
    </style>
</head>
<body>
    <?php if ($isCancelled): ?>
        <div class="cancelled-watermark">CANCELLED</div>
    <?php endif; ?>
    <div class="no-print" style="text-align: right; margin-bottom: 20px;">
        <button onclick="window.print()" style="padding: 10px 20px; font-size: 16px; cursor: pointer;">Print</button>
    </div>

    <!-- Watermark -->
    <img src="<?= Yii::getAlias('@web') ?>/uploads/logo/mco_logo_2.png" class="watermark" alt="Watermark">

    <!-- Header Box -->
    <div class="header-box">
        <div class="header-logo">
            <img src="<?= Yii::getAlias('@web') ?>/uploads/logo/mco_logo_2.png" style="width: 100%;" alt="MCO Logo">
        </div>
        <div class="header-text">
            <h2>M.C.O. COMPANY LIMITED</h2>
            <p>8/18 KOH-KLOY, TAMBON CHERNGNOEN, MUANG, RAYONG 21000 THAILAND</p>
            <p>
                <a href="#" style="color: #0000EE; text-decoration: underline;">Tel :</a> (6638) 875258, <u>875259 FAX</u> : (6638) 619559<br>
                <a href="http://www.thai-mco.com" style="color: #0000EE; text-decoration: underline;">http://www.thai-mco.com</a> 
                e-mail: <a href="mailto:info@thai-mco.com" style="color: #0000EE; text-decoration: underline;">info@thai-mco.com</a>
            </p>
        </div>
    </div>

    <!-- Doc Info -->
    <?php
    $jobNo = \backend\models\Job::findJobNo($model->job_no);
    if (empty($jobNo) && !empty($model->job_no)) {
        $jobNo = $model->job_no;
    }
    if (empty($jobNo) && !empty($model->refnum)) {
        $jobNo = $model->refnum;
    }
    ?>
    <div class="row-group">
        <div class="field-label">Date:</div>
        <div class="field-value" style="flex: 0 0 200px; margin-right: 50px;">
            <?= $fmt->asDate($model->docdat, 'php:d/m/Y') ?>
        </div>
        <div class="field-label" style="margin-left: auto;">NPR No. :</div>
        <div class="field-value" style="flex: 0 0 280px;">
            <?= Html::encode($model->docnum) . (!empty($jobNo) ? ' / ' . Html::encode($jobNo) : '') ?>
        </div>
    </div>

    <div class="row-group">
        <div class="field-label">Payment to (Company Name / Contact Name) :</div>
        <div class="field-value">
            <?= Html::encode($model->supnam) ?>
        </div>
    </div>

    <div class="row-group">
        <div class="field-label">Branch :</div>
        <div style="margin-right: 20px;">
            <div class="radio-box <?= $is_head_office ? 'checked' : '' ?>"></div> สำนักงานใหญ่
        </div>
        <div>
            <div class="radio-box <?= !$is_head_office ? 'checked' : '' ?>"></div> สำนักงานสาขาที่
            <div class="field-value-inline" style="min-width: 100px;"><?= Html::encode(!$is_head_office ? $branch_name : '') ?></div>
        </div>
        <div class="field-label" style="margin-left: auto;">Tax ID :</div>
        <div class="field-value" style="flex: 0 0 200px;">
            <?= Html::encode($model->taxid) ?>
        </div>
    </div>

    <div class="row-group">
        <div class="field-label">Address:</div>
        <div class="field-value">
            <?= Html::encode($model->getVendorFullAddress()) ?>
        </div>
    </div>

    <div class="row-group">
        <div class="field-label">Telephone :</div>
        <div class="field-value" style="margin-right: 20px;">
            <?= Html::encode($model->telnum) ?>
        </div>
        <div class="field-label">E-mail Address :</div>
        <div class="field-value">
            <?= Html::encode($vendor_email) ?>
        </div>
    </div>

    <!-- Items -->
    <table class="items-table">
        <thead>
            <tr>
                <th style="width: 42%;">Description</th>
                <th style="width: 10%;">Qt'y</th>
                <th style="width: 12%;">Unit</th>
                <th style="width: 18%; text-align: right;">Unit Price</th>
                <th style="width: 18%; text-align: right;">Amount</th>
            </tr>
        </thead>
        <tbody>
            <?php 
            $subtotal = 0;
            foreach ($model->purchaseDetails as $detail): 
                $subtotal += (float)$detail->amount;
                $unitPrice = (isset($detail->unitpr) && $detail->unitpr !== null && $detail->unitpr !== '')
                    ? (float)$detail->unitpr
                    : ((float)$detail->uqnty > 0 ? ((float)$detail->amount / (float)$detail->uqnty) : 0);
            ?>
            <tr>
                <td><?= Html::encode($detail->stkdes) ?></td>
                <td><?= number_format($detail->uqnty, 1) ?></td>
                <td><?= Html::encode($detail->unit ?? '') ?></td>
                <td style="text-align: right;"><?= number_format($unitPrice, 2) ?></td>
                <td style="text-align: right;"><?= number_format($detail->amount, 2) ?></td>
            </tr>
            <?php endforeach; ?>
            
            <?php 
            // Add some empty rows to keep the layout nice
            $emptyRows = 5 - count($model->purchaseDetails);
            for ($i = 0; $i < $emptyRows; $i++): 
            ?>
            <tr>
                <td><br></td>
                <td></td>
                <td></td>
                <td></td>
                <td></td>
            </tr>
            <?php endfor; ?>
        </tbody>
    </table>

    <div class="clearfix">
        <div style="float: left; width: 55%; margin-top: 30px;">
            <?php if (!empty($model->remark)): ?>
                <div style="font-weight: bold; margin-bottom: 5px;">หมายเหตุ:</div>
                <div style="border: 1px solid #ccc; padding: 10px; min-height: 80px; font-size: 13px; white-space: pre-wrap; background-color: #fafafa; border-radius: 4px;">
                    <?= nl2br(Html::encode($model->remark)) ?>
                </div>
            <?php endif; ?>
        </div>
        <div class="totals-section">
            <?php 
            $discount = floatval($model->disc);
            $afterDiscount = $subtotal - $discount;
            ?>
            <div class="totals-row">
                <div>Total</div>
                <div><?= number_format($subtotal, 2) ?></div>
            </div>
            <div class="totals-row">
                <div>Discount</div>
                <div><?= number_format($discount, 2) ?></div>
            </div>
            <div class="totals-row">
                <div>Amount</div>
                <div><?= number_format($afterDiscount, 2) ?></div>
            </div>
            <div class="totals-row">
                <div>Vat <?= ($model->vat_percent !== null && $model->vat_percent !== '') ? '(' . (float)$model->vat_percent . '%)' : '' ?></div>
                <div><?= number_format($model->vat_amount, 2) ?></div>
            </div>
            <div class="totals-row">
                <div>WHT <?= ($model->tax_percent !== null && $model->tax_percent !== '') ? '(' . (float)$model->tax_percent . '%)' : '' ?></div>
                <div><?= number_format($model->tax_amount, 2) ?></div>
            </div>
            <div class="totals-row">
                <div>Total Amount</div>
                <div><?= number_format($model->total_amount, 2) ?></div>
            </div>
        </div>
    </div>

    <!-- Bottom Fields -->
    <div class="row-group" style="margin-top: 20px;">
        <div class="field-label">Term Payment :</div>
        <div style="margin-right: 15px;">
            <div class="radio-box <?= $is_advance ? 'checked' : '' ?>"></div> Advance Payment
        </div>
        <div style="margin-right: 15px;">
            <div class="radio-box <?= $is_immediately ? 'checked' : '' ?>"></div> Immediately
        </div>
        <div style="margin-right: 15px;">
            <div class="radio-box <?= $is_30days ? 'checked' : '' ?>"></div> 30 Days
        </div>
        <div>
            <div class="radio-box <?= $is_other ? 'checked' : '' ?>"></div> Other
            <div class="field-value-inline" style="min-width: 80px;">
                <?= Html::encode($is_other ? $payment_term_name : '') ?>
            </div>
        </div>
    </div>

    <div class="row-group">
        <div class="field-label">Account Name :</div>
        <div class="field-value" style="margin-right: 10px;"><?= Html::encode($vendor_account_name) ?></div>
        
        <div class="field-label">Account No.</div>
        <div class="field-value" style="margin-right: 10px;"><?= Html::encode($vendor_account_no) ?></div>
        
        <div class="field-label">Bank Name :</div>
        <div class="field-value" style="margin-right: 10px;"><?= Html::encode($vendor_bank_name) ?></div>
        
        <div class="field-label">Branch :</div>
        <div class="field-value"><?= Html::encode($vendor_bank_branch) ?></div>
    </div>

    <!-- Signatures -->
    <?php
    // Requestor / Creator info
    $requestor_sig = '';
    $requestor_name = '';
    if ($model->created_by) {
        $requestor_sig = \backend\models\User::findEmployeeSignature($model->created_by);
        $requestor_name = \backend\models\User::findEmployeeNameByUserId($model->created_by);
        if (empty($requestor_name)) {
            $u = \common\models\User::findOne($model->created_by);
            $requestor_name = $u ? $u->username : '';
        }
    }

    // Approver info
    $approve_sig = '';
    $approver_name = '';
    $approve_date_val = '';
    if ($model->approve_status == \backend\models\PurchaseMaster::APPROVE_STATUS_APPROVED) {
        // Use approve_by if it exists, otherwise fall back to updated_by
        $approver_id = !empty($model->approve_by) ? $model->approve_by : ($model->updated_by ?: null);
        if ($approver_id) {
            $approve_sig = \backend\models\User::findEmployeeSignature($approver_id);
            $approver_name = \backend\models\User::findEmployeeNameByUserId($approver_id);
            if (empty($approver_name)) {
                $u = \common\models\User::findOne($approver_id);
                $approver_name = $u ? $u->username : '';
            }
        }
        $approve_date_val = !empty($model->approve_date) ? $fmt->asDate($model->approve_date, 'php:d/m/Y') : ($model->updated_at ? $fmt->asDate($model->updated_at, 'php:d/m/Y') : ($model->docdat ? $fmt->asDate($model->docdat, 'php:d/m/Y') : ''));
    }
    ?>
    <div class="sign-section">
        <div class="sign-box">
            <div class="row-group">
                <div class="field-label">Request / Prepare By :</div>
                <div class="field-value" style="display: flex; align-items: center; justify-content: flex-start; gap: 8px; min-height: 35px;">
                    <?php if (!empty($requestor_sig)): ?>
                        <img src="<?= Yii::getAlias('@web') ?>/uploads/employee_signature/<?= Html::encode($requestor_sig) ?>" alt="Signature" style="max-height: 32px; max-width: 120px;">
                    <?php endif; ?>
                    <span><?= Html::encode($requestor_name) ?></span>
                </div>
            </div>
            <div class="row-group" style="margin-top: 20px;">
                <div class="field-label">Date :</div>
                <div class="field-value">
                    <?php $prepareDate = !empty($model->updated_at) ? $model->updated_at : $model->created_at; ?>
                    <?= $prepareDate ? $fmt->asDate($prepareDate, 'php:d/m/Y') : '' ?>
                </div>
            </div>
        </div>
        <div class="sign-box">
            <div class="row-group">
                <div class="field-label">Authorized By :</div>
                <div class="field-value" style="display: flex; align-items: center; justify-content: flex-start; gap: 8px; min-height: 35px;">
                    <?php if (!empty($approve_sig)): ?>
                        <img src="<?= Yii::getAlias('@web') ?>/uploads/employee_signature/<?= Html::encode($approve_sig) ?>" alt="Authorized Signature" style="max-height: 32px; max-width: 120px;">
                    <?php endif; ?>
                    <span><?= Html::encode($approver_name) ?></span>
                </div>
            </div>
            <div class="row-group" style="margin-top: 20px;">
                <div class="field-label">Date :</div>
                <div class="field-value">
                    <?= Html::encode($approve_date_val) ?>
                </div>
            </div>
        </div>
    </div>

    <!-- Footer Logos -->
    <div class="footer-logos">
        <img src="<?= Yii::getAlias('@web') ?>/uploads/Picture1.png" alt="MCO Stamp">
    </div>

</body>
</html>
