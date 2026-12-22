<?php

use yii\helpers\Html;

/* @var $this yii\web\View */
/* @var $invoice backend\models\Invoice */
/* @var $payments backend\models\InvoicePaymentReceipt[] */
/* @var $parentInvs array */

$rvNo = preg_replace('/^RE/i', 'RV', (string)$invoice->invoice_number);
if ($rvNo === $invoice->invoice_number) {
    $rvNo = 'RV-' . $invoice->invoice_number;
}

$totalReceived = 0.0;
$totalExtras = 0.0;
$paymentDate = $invoice->invoice_date;
$paymentMethods = [];
$bankDetails = [];
$chequeNo = '';
$dueDate = $invoice->due_date ?: $invoice->check_due_date;
$extraRows = [];

foreach ($payments as $p) {
    $totalReceived += (float)$p->amount;
    if (!empty($p->payment_date)) {
        $paymentDate = $p->payment_date;
    }
    if (!empty($p->payment_method)) {
        $paymentMethods[] = $p->payment_method;
    }
    if ($p->hasAttribute('bank_account') && !empty($p->bank_account)) {
        $bankDetails[] = 'บ/ช: ' . $p->bank_account;
    } elseif ($p->hasAttribute('bank_name') && !empty($p->bank_name)) {
        $bankDetails[] = trim($p->bank_name . ($p->hasAttribute('account_number') && !empty($p->account_number) ? ' ' . $p->account_number : ''));
    }
    if ($p->hasAttribute('cheque_no') && !empty($p->cheque_no)) {
        $chequeNo = $p->cheque_no;
    }

    // ดึงรายการหัก/ปรับปรุงยอด เช่น ภาษีถูกหัก ณ ที่จ่าย จากตาราง invoice_payment_extra
    $extras = \backend\models\InvoicePaymentExtra::find()
        ->where(['payment_receipt_id' => $p->id])
        ->all();
    foreach ($extras as $ex) {
        $amt = (float)$ex->amount;
        $totalExtras += $amt;
        $opt = !empty($ex->extra_option_id) ? \backend\models\PaymentExtraOption::findOne($ex->extra_option_id) : null;
        $optName = ($opt && !empty($opt->name)) ? $opt->name : 'ภาษีถูกหัก ณ ที่จ่าย / รายการปรับปรุงยอด';
        $extraRows[] = [
            'name' => $optName,
            'amount' => $amt,
        ];
    }
}

$paymentMethods = array_values(array_unique($paymentMethods));
$bankDetails = array_values(array_unique($bankDetails));

$creditTotal = ($totalReceived + $totalExtras) > 0 ? ($totalReceived + $totalExtras) : (float)$invoice->total_amount;
$debitCash = $totalReceived > 0 ? $totalReceived : (float)$invoice->total_amount;

$isCash = false;
$isTransfer = false;
$isCheque = false;
foreach ($paymentMethods as $pm) {
    if (mb_stripos($pm, 'เงินสด') !== false || mb_stripos($pm, 'cash') !== false) {
        $isCash = true;
    } elseif (mb_stripos($pm, 'โอน') !== false || mb_stripos($pm, 'transfer') !== false || mb_stripos($pm, 'ธนาคาร') !== false) {
        $isTransfer = true;
    } elseif (mb_stripos($pm, 'เช็ค') !== false || mb_stripos($pm, 'cheque') !== false) {
        $isCheque = true;
    }
}
if (!$isCash && !$isTransfer && !$isCheque) {
    $isTransfer = true;
}

$receivedForText = $invoice->invoice_number;
if (!empty($parentInvs)) {
    $receivedForText .= ' (' . implode(', ', $parentInvs) . ')';
}

$preparedBy = '';
if (!Yii::$app->user->isGuest) {
    $preparedBy = \backend\models\User::findEmployeeNameByUserId(Yii::$app->user->id) ?: Yii::$app->user->identity->username;
}

// สร้างแถวตารางบัญชี (Code Acc. | Code Bill | Description | Debit | Credit)
$postingRows = [];
$postingRows[] = [
    'code_acc' => $isCash ? '1111-01' : '1112-01',
    'code_bill' => $invoice->invoice_number,
    'desc' => ($isCash ? 'เงินสด' : 'เงินฝากธนาคาร') . (!empty($bankDetails) ? ' ' . implode(', ', $bankDetails) : ''),
    'debit' => $debitCash,
    'credit' => null,
];
foreach ($extraRows as $er) {
    $postingRows[] = [
        'code_acc' => '',
        'code_bill' => '',
        'desc' => $er['name'],
        'debit' => $er['amount'] > 0 ? $er['amount'] : null,
        'credit' => $er['amount'] < 0 ? abs($er['amount']) : null,
    ];
}
$postingRows[] = [
    'code_acc' => '1130-01',
    'code_bill' => !empty($parentInvs) ? implode(', ', $parentInvs) : $invoice->invoice_number,
    'desc' => 'ลูกหนี้การค้า - ' . $invoice->customer_name,
    'debit' => null,
    'credit' => $creditTotal,
];
?>
<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <title>Receipt Voucher - <?= Html::encode($rvNo) ?></title>
    <style>
        @page {
            size: A5 landscape;
            margin: 5mm;
        }
        body {
            font-family: 'THSarabunNew', 'Sarabun', Arial, sans-serif;
            font-size: 11.5pt;
            color: #000;
            margin: 0;
            padding: 0;
            background: #f1f5f9;
        }
        .toolbar {
            background: #1e293b;
            color: #fff;
            padding: 10px 20px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        .toolbar button {
            background: #16a34a;
            color: #fff;
            border: none;
            padding: 8px 18px;
            border-radius: 6px;
            font-size: 14px;
            cursor: pointer;
            font-weight: bold;
        }
        .page {
            width: 210mm;
            min-height: 148mm;
            margin: 12px auto;
            background: #fff;
            padding: 6mm 8mm;
            box-sizing: border-box;
            box-shadow: 0 2px 12px rgba(0,0,0,0.1);
        }
        .header-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 5px;
        }
        .header-table td {
            vertical-align: top;
        }
        .title-main {
            font-size: 16pt;
            font-weight: bold;
            text-align: center;
            letter-spacing: 0.5px;
        }
        .info-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 7px;
            font-size: 11pt;
        }
        .info-table td {
            padding: 2px 5px;
            vertical-align: bottom;
        }
        .ul {
            border-bottom: 1px solid #000;
        }
        .radio-dot {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 12px;
            height: 12px;
            border: 1.5px solid #000;
            border-radius: 50%;
            margin-right: 4px;
            vertical-align: middle;
            font-size: 9pt;
            line-height: 1;
            font-weight: bold;
            position: relative;
            top: -1px;
        }
        .radio-dot.checked {
            -webkit-print-color-adjust: exact;
            print-color-adjust: exact;
        }
        table.voucher-table {
            width: 100%;
            border-collapse: collapse;
            border: 1.5px solid #000;
            font-size: 11pt;
        }
        table.voucher-table th {
            border: 1px solid #000;
            border-bottom: 1.5px solid #000;
            padding: 4px 6px;
            text-align: center;
            font-weight: bold;
            background: #fff;
        }
        table.voucher-table td {
            border: 1px solid #000;
            padding: 3px 6px;
            height: 24px;
        }
        .text-right { text-align: right; }
        .text-center { text-align: center; }
        .sign-wrapper {
            margin-top: 12px;
            border: 2.5px double #000;
        }
        table.sign-table {
            width: 100%;
            border-collapse: collapse;
            font-size: 10.5pt;
        }
        table.sign-table td {
            border: 1px solid #000;
            width: 25%;
            height: 60px;
            vertical-align: bottom;
            text-align: center;
            padding-bottom: 5px;
        }
        @media print {
            body { background: #fff; }
            .toolbar { display: none !important; }
            .page { margin: 0; box-shadow: none; width: 100%; min-height: auto; padding: 0; zoom: 0.96; page-break-inside: avoid; break-inside: avoid; }
        }
    </style>
</head>
<body>

<div class="toolbar">
    <div>
        <strong>RECEIPT VOUCHER</strong> — <?= Html::encode($rvNo) ?> (อ้างอิง <?= Html::encode($invoice->invoice_number) ?>)
    </div>
    <button type="button" onclick="window.print()">🖨️ พิมพ์ Receipt Voucher</button>
</div>

<div class="page">
    <!-- Header: Logo | RECEIPT VOUCHER | RV No. / Date -->
    <table class="header-table">
        <tr>
            <td style="width: 24%;">
                <img src="<?= Yii::$app->request->baseUrl ?>/uploads/logo/mco_logo_2.png" style="max-width: 110px;" alt="MCO">
            </td>
            <td style="width: 46%; padding-top: 2px;">
                <div class="title-main">RECEIPT VOUCHER</div>
            </td>
            <td style="width: 30%;">
                <table style="width: 100%; border-collapse: collapse; font-size: 11pt;">
                    <tr>
                        <td style="width: 55px; text-align: right; padding: 2px 4px; font-weight: bold;">RV No.</td>
                        <td class="ul text-center" style="font-weight: bold; padding: 2px 4px;"><?= Html::encode($rvNo) ?></td>
                    </tr>
                    <tr>
                        <td style="text-align: right; padding: 2px 4px; font-weight: bold;">Date</td>
                        <td class="ul text-center" style="padding: 2px 4px;"><?= $paymentDate ? date('d/m/Y', strtotime($paymentDate)) : date('d/m/Y') ?></td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>

    <!-- Form Fields matching MCO Excel template -->
    <table class="info-table">
        <tr>
            <td style="width: 90px; font-weight: bold;">Name</td>
            <td class="ul" colspan="4" style="font-weight: bold;"><?= Html::encode($invoice->customer_name) ?></td>
        </tr>
        <tr>
            <td style="font-weight: bold;">By</td>
            <td colspan="2" style="white-space: nowrap;">
                <span class="radio-dot <?= $isCash ? 'checked' : '' ?>"><?= $isCash ? '✓' : '' ?></span> Cash &nbsp;&nbsp;
                <span class="radio-dot <?= $isTransfer ? 'checked' : '' ?>"><?= $isTransfer ? '✓' : '' ?></span> โอนเงิน (Transfer) &nbsp;&nbsp;
                <span class="radio-dot <?= $isCheque ? 'checked' : '' ?>"><?= $isCheque ? '✓' : '' ?></span> Bank of Cheque
            </td>
            <td class="ul" colspan="2"><?= Html::encode(implode(', ', $bankDetails)) ?></td>
        </tr>
        <tr>
            <td></td>
            <td style="text-align: right; font-weight: bold;">Cheque No.</td>
            <td class="ul"><?= Html::encode($chequeNo) ?></td>
            <td style="width: 115px; text-align: right; font-weight: bold;">Due Date</td>
            <td class="ul text-center"><?= $dueDate ? date('d/m/Y', strtotime($dueDate)) : '' ?></td>
        </tr>
        <tr>
            <td style="font-weight: bold;">Amount</td>
            <td class="ul" colspan="2" style="font-weight: bold; text-align: left; padding-left: 8px;"><?= number_format($creditTotal, 2) ?></td>
            <td style="text-align: right; font-weight: bold;">Received For</td>
            <td class="ul"><?= Html::encode($receivedForText) ?></td>
        </tr>
    </table>

    <!-- Main 5-column Accounting Table -->
    <table class="voucher-table">
        <thead>
            <tr>
                <th style="width: 13%;">Code Acc.</th>
                <th style="width: 15%;">Code Bill</th>
                <th style="width: 44%;">Description</th>
                <th style="width: 14%;">Debit</th>
                <th style="width: 14%;">Credit</th>
            </tr>
        </thead>
        <tbody>
            <?php
            $minRows = 7;
            $rowCount = max($minRows, count($postingRows));
            for ($i = 0; $i < $rowCount; $i++):
                $r = $postingRows[$i] ?? null;
            ?>
                <tr>
                    <td class="text-center"><?= $r ? Html::encode($r['code_acc']) : '' ?></td>
                    <td class="text-center"><?= $r ? Html::encode($r['code_bill']) : '' ?></td>
                    <td><?= $r ? Html::encode($r['desc']) : '' ?></td>
                    <td class="text-right"><?= ($r && $r['debit'] !== null) ? number_format((float)$r['debit'], 2) : '' ?></td>
                    <td class="text-right"><?= ($r && $r['credit'] !== null) ? number_format((float)$r['credit'], 2) : '' ?></td>
                </tr>
            <?php endfor; ?>
            <tr style="font-weight: bold;">
                <td colspan="3" class="text-right">Total</td>
                <td class="text-right"><?= number_format($creditTotal, 2) ?></td>
                <td class="text-right"><?= number_format($creditTotal, 2) ?></td>
            </tr>
        </tbody>
    </table>

    <!-- 4 Signature Boxes in exact order -->
    <div class="sign-wrapper">
        <table class="sign-table">
            <tr>
                <td>Received by</td>
                <td>
                    <div style="margin-bottom: 4px; font-weight: bold;"><?= Html::encode($preparedBy) ?></div>
                    Prepared by
                </td>
                <td>Checker by</td>
                <td>Authorized by</td>
            </tr>
        </table>
    </div>
</div>

</body>
</html>
