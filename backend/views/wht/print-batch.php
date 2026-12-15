<?php
use yii\helpers\Html;

/* @var $this yii\web\View */
/* @var $models backend\models\Wht[] */
/* @var $month string */
/* @var $year string */
/* @var $dateFrom string */
/* @var $dateTo string */
/* @var $vendorName string */
/* @var $whtType string */
/* @var $includeSummary int */

$months = [
    'all' => 'ทั้งปี',
    '01' => 'มกราคม', '02' => 'กุมภาพันธ์', '03' => 'มีนาคม',
    '04' => 'เมษายน', '05' => 'พฤษภาคม', '06' => 'มิถุนายน',
    '07' => 'กรกฎาคม', '08' => 'สิงหาคม', '09' => 'กันยายน',
    '10' => 'ตุลาคม', '11' => 'พฤศจิกายน', '12' => 'ธันวาคม'
];

$formTitle = 'รายงานสรุปรวม ภ.ง.ด. 3 และ ภ.ง.ด. 53';
if ($whtType === '3') {
    $formTitle = 'แบบ ภ.ง.ด. 3 (บุคคลธรรมดา)';
} elseif ($whtType === '53') {
    $formTitle = 'แบบ ภ.ง.ด. 53 (นิติบุคคล)';
}

if ($dateFrom !== '' || $dateTo !== '') {
    $periodText = ($dateFrom ? date('d/m/Y', strtotime($dateFrom)) : '...') . ' ถึง ' . ($dateTo ? date('d/m/Y', strtotime($dateTo)) : '...');
} elseif ($month === 'all') {
    $periodText = 'ทั้งปี ' . Html::encode($year);
} else {
    $periodText = ($months[$month] ?? $month) . ' ' . Html::encode($year);
}

// ดึง CSS และ body ของใบ 50 ทวิแต่ละใบจาก print.php
$certStyles = '';
$certBodies = [];
foreach ($models as $m) {
    $rawHtml = $this->render('print', ['model' => $m]);
    if ($certStyles === '' && preg_match('/<style[^>]*>(.*?)<\/style>/is', $rawHtml, $sm)) {
        $certStyles = $sm[1];
    }
    if (preg_match('/<body[^>]*>(.*?)<\/body>/is', $rawHtml, $bm)) {
        // ลบปุ่มพิมพ์เดิมที่ติดมาจาก print.php ออก
        $bodyInner = preg_replace('/<div[^>]*class="[^"]*no-print[^"]*"[^>]*>.*?<\/div>/is', '', $bm[1]);
        $certBodies[] = $bodyInner;
    }
}
?>
<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <title>พิมพ์ชุดรายงานและใบ 50 ทวิ (<?= count($models) ?> ใบ)</title>
    <style>
        <?= $certStyles ?>

        .batch-toolbar {
            position: sticky;
            top: 0;
            z-index: 999;
            background: #1e293b;
            color: #fff;
            padding: 10px 20px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            font-family: 'Sarabun', sans-serif;
        }
        .batch-toolbar button {
            background: #16a34a;
            color: #fff;
            border: none;
            padding: 8px 18px;
            border-radius: 6px;
            font-size: 14px;
            cursor: pointer;
            font-weight: bold;
        }
        .batch-summary-page {
            background: #fff;
            width: 100%;
            max-width: 1280px;
            margin: 15px auto;
            padding: 15px 24px;
            box-sizing: border-box;
            font-family: 'THSarabunNew', 'Sarabun', sans-serif;
            font-size: 14pt;
            page-break-after: always;
        }
        .batch-summary-table {
            width: 100%;
            border-collapse: collapse;
            font-size: 12pt;
            table-layout: auto;
        }
        .batch-summary-table th, .batch-summary-table td {
            border: 1px solid #000;
            padding: 5px 8px;
        }
        .batch-summary-table th {
            background: #f2f2f2;
            text-align: center;
            white-space: nowrap;
        }
        .cert-page-break {
            page-break-before: always;
        }
        @media print {
            .batch-toolbar { display: none !important; }
            .batch-summary-page { margin: 0; width: 100%; max-width: none; padding: 5mm; }
            .batch-summary-table { font-size: 10pt; }
            .batch-summary-table th, .batch-summary-table td { padding: 3px 5px; }
        }
    </style>
</head>
<body>

<div class="batch-toolbar">
    <div>
        <strong>พิมพ์ชุดเอกสารภาษีหัก ณ ที่จ่าย</strong> — <?= Html::encode($formTitle) ?> (<?= $periodText ?>) | ทั้งหมด <?= count($models) ?> ใบ
    </div>
    <div>
        <button type="button" onclick="window.print()">🖨️ สั่งพิมพ์ทั้งหมด (หน้าสรุป + <?= count($models) ?> ใบ)</button>
    </div>
</div>

<?php if ($includeSummary): ?>
<div class="batch-summary-page">
    <h3 style="text-align: center; margin: 0 0 4px 0;">รายงานสรุปภาษีหัก ณ ที่จ่าย — <?= Html::encode($formTitle) ?></h3>
    <div style="text-align: center; margin-bottom: 12px; font-size: 12pt;">
        ช่วงเวลา: <?= $periodText ?>
        <?php if ($vendorName !== ''): ?> | ผู้ถูกหักภาษี: <strong><?= Html::encode($vendorName) ?></strong><?php endif; ?>
        | จำนวน <?= count($models) ?> รายการ
    </div>
    <table class="batch-summary-table">
        <thead>
            <tr>
                <th>ลำดับ</th>
                <th>วันที่จ่ายเงิน</th>
                <th>เลขที่ 50 ทวิ</th>
                <th>แบบ ภ.ง.ด.</th>
                <th>ชื่อผู้ถูกหักภาษี</th>
                <th>เลขผู้เสียภาษี</th>
                <th>ประเภทเงินได้</th>
                <th>อัตรา (%)</th>
                <th>จำนวนเงินที่จ่าย</th>
                <th>ภาษีที่หัก</th>
            </tr>
        </thead>
        <tbody>
            <?php
            $totalBase = 0;
            $totalWht = 0;
            foreach ($models as $idx => $m):
                $totalBase += (float)$m->base_amount;
                $totalWht += (float)$m->wht_amount;
                $pnd = !empty($m->wht_type) ? ('ภ.ง.ด. ' . $m->wht_type) : '-';
                $pct = ($m->wht_percent !== null && $m->wht_percent !== '')
                    ? (rtrim(rtrim(number_format((float)$m->wht_percent, 2), '0'), '.') . '%')
                    : '-';
                $wDesc = trim((string)$m->wht_desc);
                $oDesc = trim((string)$m->other_desc);
                $desc = ($wDesc === 'อื่นๆ' || $wDesc === 'อื่นๆ (ระบุ)')
                    ? ($oDesc !== '' ? $oDesc : $wDesc)
                    : ($wDesc !== '' ? $wDesc : ($oDesc !== '' ? $oDesc : '-'));
            ?>
            <tr>
                <td style="text-align: center;"><?= $idx + 1 ?></td>
                <td style="text-align: center;"><?= $m->trans_date ? date('d/m/Y', strtotime($m->trans_date)) : '' ?></td>
                <td><?= Html::encode($m->wht_no) ?></td>
                <td style="text-align: center;"><?= Html::encode($pnd) ?></td>
                <td><?= $m->vendor ? Html::encode($m->vendor->name) : '-' ?></td>
                <td style="text-align: center;"><?= $m->vendor ? Html::encode($m->vendor->taxid) : '-' ?></td>
                <td><?= Html::encode($desc) ?></td>
                <td style="text-align: center;"><?= Html::encode($pct) ?></td>
                <td style="text-align: right;"><?= number_format((float)$m->base_amount, 2) ?></td>
                <td style="text-align: right;"><?= number_format((float)$m->wht_amount, 2) ?></td>
            </tr>
            <?php endforeach; ?>
            <tr style="font-weight: bold; background: #f2f2f2;">
                <td colspan="8" style="text-align: right;">รวมทั้งสิ้น</td>
                <td style="text-align: right;"><?= number_format($totalBase, 2) ?></td>
                <td style="text-align: right;"><?= number_format($totalWht, 2) ?></td>
            </tr>
        </tbody>
    </table>
</div>
<?php endif; ?>

<?php foreach ($certBodies as $cIdx => $certHtml): ?>
    <div class="<?= ($includeSummary || $cIdx > 0) ? 'cert-page-break' : '' ?>">
        <?= $certHtml ?>
    </div>
<?php endforeach; ?>

</body>
</html>
