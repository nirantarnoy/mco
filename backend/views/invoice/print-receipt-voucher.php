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
$extraRows = [];

foreach ($payments as $p) {
    $totalReceived += (float)$p->amount;
    if (!empty($p->payment_date)) {
        $paymentDate = $p->payment_date;
    }
    if (!empty($p->payment_method)) {
        $paymentMethods[] = $p->payment_method;
    }
    if (!empty($p->bank_name)) {
        $bankDetails[] = trim($p->bank_name . ($p->account_number ? ' ' . $p->account_number : ''));
    }
    if (method_exists($p, 'getExtras')) {
        foreach ($p->extras as $ex) {
            $amt = (float)$ex->amount;
            $totalExtras += $amt;
            $optName = ($ex->option && !empty($ex->option->name)) ? $ex->option->name : 'รายการหัก/ปรับปรุงยอด';
            $extraRows[] = [
                'name' => $optName,
                'amount' => $amt,
            ];
        }
    }
}

$paymentMethods = array_values(array_unique($paymentMethods));
$bankDetails = array_values(array_unique($bankDetails));

// ยอดรวมฝั่ง Credit (ยอดใบเสร็จ หรือยอดรับจริง + รายการหัก)
$creditTotal = ($totalReceived + $totalExtras) > 0 ? ($totalReceived + $totalExtras) : (float)$invoice->total_amount;
$debitCash = $totalReceived > 0 ? $totalReceived : (float)$invoice->total_amount;

$amountText = \backend\models\PurchReq::numtothai(number_format($creditTotal, 2, '.', ''));
$isCashOrTransfer = true;
$isCheque = false;
foreach ($paymentMethods as $pm) {
    if (mb_stripos($pm, 'เช็ค') !== false || mb_stripos($pm, 'cheque') !== false) {
        $isCheque = true;
        $isCashOrTransfer = false;
    }
}

$preparedBy = '';
if (!Yii::$app->user->isGuest) {
    $preparedBy = \backend\models\User::findEmployeeNameByUserId(Yii::$app->user->id) ?: Yii::$app->user->identity->username;
}
?>
<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <title>Receipt Voucher - <?= Html::encode($rvNo) ?></title>
    <style>
        @page {
            size: A4 portrait;
            margin: 10mm;
        }
        body {
            font-family: 'THSarabunNew', 'Sarabun', Arial, sans-serif;
            font-size: 14pt;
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
            min-height: 277mm;
            margin: 15px auto;
            background: #fff;
            padding: 12mm;
            box-sizing: border-box;
            box-shadow: 0 2px 12px rgba(0,0,0,0.1);
        }
        .header-row {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            margin-bottom: 12px;
        }
        .title-center {
            text-align: center;
            flex: 1;
        }
        .title-main {
            font-size: 18pt;
            font-weight: bold;
            letter-spacing: 1px;
        }
        .title-sub {
            font-size: 13pt;
        }
        .doc-meta {
            width: 220px;
            font-size: 13pt;
        }
        .doc-meta table {
            width: 100%;
            border-collapse: collapse;
        }
        .doc-meta td {
            padding: 2px 4px;
        }
        .meta-val {
            border-bottom: 1px solid #000;
            text-align: center;
            font-weight: bold;
        }
        .info-grid {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 12px;
            font-size: 13pt;
        }
        .info-grid td {
            padding: 4px 6px;
            vertical-align: bottom;
        }
        .line-val {
            border-bottom: 1px solid #000;
        }
        .section-title {
            font-weight: bold;
            font-size: 13.5pt;
            margin: 10px 0 6px 0;
            border-left: 3px solid #000;
            padding-left: 8px;
        }
        table.data-table {
            width: 100%;
            border-collapse: collapse;
            font-size: 12.5pt;
            margin-bottom: 12px;
        }
        table.data-table th, table.data-table td {
            border: 1px solid #000;
            padding: 5px 8px;
        }
        table.data-table th {
            background: #e9ecef;
            text-align: center;
            font-weight: bold;
        }
        .text-right { text-align: right; }
        .text-center { text-align: center; }
        .sign-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 24px;
            font-size: 12.5pt;
        }
        .sign-table td {
            border: 1px solid #000;
            width: 25%;
            height: 85px;
            vertical-align: bottom;
            text-align: center;
            padding-bottom: 8px;
        }
        @media print {
            body { background: #fff; }
            .toolbar { display: none !important; }
            .page { margin: 0; box-shadow: none; width: 100%; min-height: auto; padding: 0; }
        }
    </style>
</head>
<body>

<div class="toolbar">
    <div>
        <strong>RECEIPT VOUCHER (ใบสำคัญรับ)</strong> — <?= Html::encode($rvNo) ?> (อ้างอิง <?= Html::encode($invoice->invoice_number) ?>)
    </div>
    <button type="button" onclick="window.print()">🖨️ พิมพ์ใบสำคัญรับ (RV)</button>
</div>

<div class="page">
    <div class="header-row">
        <div style="width: 150px;">
            <img src="<?= Yii::$app->request->baseUrl ?>/uploads/logo/mco_logo_2.png" style="max-width: 130px;" alt="MCO">
        </div>
        <div class="title-center">
            <div class="title-main">RECEIPT VOUCHER</div>
            <div class="title-sub">(ใบสำคัญรับ / รายละเอียดการรับเงินและการลงบัญชี)</div>
        </div>
        <div class="doc-meta">
            <table>
                <tr>
                    <td style="width: 65px; font-weight: bold;">RV No.</td>
                    <td class="meta-val"><?= Html::encode($rvNo) ?></td>
                </tr>
                <tr>
                    <td style="font-weight: bold;">Date</td>
                    <td class="meta-val"><?= $paymentDate ? date('d/m/Y', strtotime($paymentDate)) : date('d/m/Y') ?></td>
                </tr>
            </table>
        </div>
    </div>

    <table class="info-grid">
        <tr>
            <td style="width: 120px; font-weight: bold;">Received From</td>
            <td class="line-val" colspan="3"><strong><?= Html::encode($invoice->customer_name) ?></strong></td>
        </tr>
        <tr>
            <td style="font-weight: bold;">By</td>
            <td style="width: 300px;">
                <?= $isCashOrTransfer ? '◉' : '○' ?> Cash/TR/TT &nbsp;&nbsp;
                <?= $isCheque ? '◉' : '○' ?> Cheque
                <?php if (!empty($paymentMethods)): ?>
                    (<?= Html::encode(implode(', ', $paymentMethods)) ?>)
                <?php endif; ?>
            </td>
            <td style="width: 110px; font-weight: bold;">Receipt No.</td>
            <td class="line-val"><?= Html::encode($invoice->invoice_number) ?></td>
        </tr>
        <tr>
            <td style="font-weight: bold;">Amount</td>
            <td class="line-val"><strong><?= number_format($creditTotal, 2) ?></strong> บาท (<?= Html::encode($amountText) ?>)</td>
            <td style="font-weight: bold;">Ref. INV / PO</td>
            <td class="line-val"><?= Html::encode(!empty($parentInvs) ? implode(', ', $parentInvs) : ($invoice->po_number ?: '-')) ?></td>
        </tr>
    </table>

    <!-- รายละเอียดการรับเงินจากตาราง invoice_payment_receipt -->
    <div class="section-title">รายละเอียดการบันทึกรับเงิน (Payment Receipt Details)</div>
    <table class="data-table">
        <thead>
            <tr>
                <th style="width: 45px;">#</th>
                <th style="width: 100px;">วันที่รับเงิน</th>
                <th style="width: 140px;">ช่องทางรับเงิน</th>
                <th>ธนาคาร / หมายเหตุ</th>
                <th style="width: 130px;">จำนวนเงินที่รับ</th>
            </tr>
        </thead>
        <tbody>
            <?php if (!empty($payments)): ?>
                <?php foreach ($payments as $idx => $p): ?>
                    <tr>
                        <td class="text-center"><?= $idx + 1 ?></td>
                        <td class="text-center"><?= $p->payment_date ? date('d/m/Y', strtotime($p->payment_date)) : '-' ?></td>
                        <td class="text-center"><?= Html::encode($p->payment_method ?: '-') ?></td>
                        <td><?= Html::encode(trim(($p->bank_name ?: '') . ' ' . ($p->note ?: ''))) ?: '-' ?></td>
                        <td class="text-right"><?= number_format((float)$p->amount, 2) ?></td>
                    </tr>
                <?php endforeach; ?>
            <?php else: ?>
                <tr>
                    <td colspan="5" class="text-center" style="color: #666;">ยังไม่มีการบันทึกรับเงินในใบเสร็จนี้ (แสดงยอดตามใบเสร็จรับเงิน <?= number_format((float)$invoice->total_amount, 2) ?> บาท)</td>
                </tr>
            <?php endif; ?>
        </tbody>
    </table>

    <!-- การลงบันทึกบัญชี (Accounting Posting) -->
    <div class="section-title">การลงบันทึกบัญชี (Accounting Posting)</div>
    <table class="data-table">
        <thead>
            <tr>
                <th style="width: 100px;">Code Acc.</th>
                <th>Description</th>
                <th style="width: 130px;">Debit</th>
                <th style="width: 130px;">Credit</th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td class="text-center">1112-01</td>
                <td>เงินฝากธนาคาร / เงินสดรับ <?= !empty($bankDetails) ? '(' . Html::encode(implode(', ', $bankDetails)) . ')' : '' ?></td>
                <td class="text-right"><?= number_format($debitCash, 2) ?></td>
                <td class="text-right"></td>
            </tr>
            <?php foreach ($extraRows as $er): ?>
                <tr>
                    <td class="text-center"></td>
                    <td><?= Html::encode($er['name']) ?></td>
                    <td class="text-right"><?= $er['amount'] > 0 ? number_format($er['amount'], 2) : '' ?></td>
                    <td class="text-right"><?= $er['amount'] < 0 ? number_format(abs($er['amount']), 2) : '' ?></td>
                </tr>
            <?php endforeach; ?>
            <tr>
                <td class="text-center">1130-01</td>
                <td>ลูกหนี้การค้า — <?= Html::encode($invoice->customer_name) ?> (<?= Html::encode($invoice->invoice_number) ?>)</td>
                <td class="text-right"></td>
                <td class="text-right"><?= number_format($creditTotal, 2) ?></td>
            </tr>
            <?php for ($e = 0; $e < 4; $e++): ?>
                <tr>
                    <td>&nbsp;</td>
                    <td></td>
                    <td></td>
                    <td></td>
                </tr>
            <?php endfor; ?>
            <tr style="font-weight: bold; background: #f8f9fa;">
                <td colspan="2" class="text-right">Total</td>
                <td class="text-right"><?= number_format($creditTotal, 2) ?></td>
                <td class="text-right"><?= number_format($creditTotal, 2) ?></td>
            </tr>
        </tbody>
    </table>

    <table class="sign-table">
        <tr>
            <td>
                <div style="margin-bottom: 4px; font-weight: bold;"><?= Html::encode($preparedBy) ?></div>
                Prepared by
            </td>
            <td>Checked by</td>
            <td>Authorized by</td>
            <td>Received by</td>
        </tr>
    </table>
</div>

</body>
</html>
