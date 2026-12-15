<?php
use yii\helpers\Html;
use yii\helpers\Url;

$this->title = 'รายงานสรุปภาษีหัก ณ ที่จ่าย ประจำเดือน';
$this->params['breadcrumbs'][] = ['label' => 'ระบบภาษีหัก ณ ที่จ่าย', 'url' => ['index']];
$this->params['breadcrumbs'][] = $this->title;

$months = [
    'all' => '-- ทั้งปี (ทุกเดือน) --',
    '01' => 'มกราคม', '02' => 'กุมภาพันธ์', '03' => 'มีนาคม',
    '04' => 'เมษายน', '05' => 'พฤษภาคม', '06' => 'มิถุนายน',
    '07' => 'กรกฎาคม', '08' => 'สิงหาคม', '09' => 'กันยายน',
    '10' => 'ตุลาคม', '11' => 'พฤศจิกายน', '12' => 'ธันวาคม'
];

$dateFrom = $dateFrom ?? '';
$dateTo = $dateTo ?? '';
$vendorName = $vendorName ?? '';
$whtType = $whtType ?? '';
$sortBy = $sortBy ?? 'date_asc';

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

$batchParams = [
    'wht/print-batch',
    'month' => $month,
    'year' => $year,
    'date_from' => $dateFrom,
    'date_to' => $dateTo,
    'vendor_name' => $vendorName,
    'wht_type' => $whtType,
    'sort_by' => $sortBy,
    'include_summary' => 1,
];
$itemCount = count($dataProvider->models);
?>
<div class="wht-report">

    <div class="row no-print">
        <div class="col-md-12">
            <div class="card">
                <div class="card-body">
                    <!-- แท็บเลือกแบบฟอร์ม (สรุปรวม / ภ.ง.ด. 3 / ภ.ง.ด. 53) -->
                    <ul class="nav nav-pills mb-3">
                        <li class="nav-item mr-1">
                            <a class="nav-link <?= $whtType === '' ? 'active' : 'bg-light border' ?>"
                               href="<?= Url::to(['wht/report', 'month' => $month, 'year' => $year, 'date_from' => $dateFrom, 'date_to' => $dateTo, 'vendor_name' => $vendorName, 'wht_type' => '', 'sort_by' => $sortBy]) ?>">
                                รายงานสรุปรวมทั้งหมด
                            </a>
                        </li>
                        <li class="nav-item mr-1">
                            <a class="nav-link <?= $whtType === '3' ? 'active' : 'bg-light border' ?>"
                               href="<?= Url::to(['wht/report', 'month' => $month, 'year' => $year, 'date_from' => $dateFrom, 'date_to' => $dateTo, 'vendor_name' => $vendorName, 'wht_type' => '3', 'sort_by' => $sortBy]) ?>">
                                รายงาน ภ.ง.ด. 3
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link <?= $whtType === '53' ? 'active' : 'bg-light border' ?>"
                               href="<?= Url::to(['wht/report', 'month' => $month, 'year' => $year, 'date_from' => $dateFrom, 'date_to' => $dateTo, 'vendor_name' => $vendorName, 'wht_type' => '53', 'sort_by' => $sortBy]) ?>">
                                รายงาน ภ.ง.ด. 53
                            </a>
                        </li>
                    </ul>

                    <form action="<?= Url::to(['wht/report']) ?>" method="GET">
                        <input type="hidden" name="r" value="wht/report">
                        <div class="row">
                            <div class="col-md-2 mb-2">
                                <label class="small font-weight-bold mb-1">เดือน</label>
                                <select name="month" class="form-control form-control-sm">
                                    <?php foreach ($months as $k => $v): ?>
                                        <option value="<?= $k ?>" <?= (string)$k === (string)$month ? 'selected' : '' ?>><?= $v ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-md-2 mb-2">
                                <label class="small font-weight-bold mb-1">ปี (ค.ศ.)</label>
                                <select name="year" class="form-control form-control-sm">
                                    <?php for ($y = date('Y') + 1; $y >= date('Y') - 5; $y--): ?>
                                        <option value="<?= $y ?>" <?= (string)$y === (string)$year ? 'selected' : '' ?>><?= $y ?></option>
                                    <?php endfor; ?>
                                </select>
                            </div>
                            <div class="col-md-2 mb-2">
                                <label class="small font-weight-bold mb-1">ตั้งแต่วันที่</label>
                                <input type="date" name="date_from" value="<?= Html::encode($dateFrom) ?>" class="form-control form-control-sm">
                            </div>
                            <div class="col-md-2 mb-2">
                                <label class="small font-weight-bold mb-1">ถึงวันที่</label>
                                <input type="date" name="date_to" value="<?= Html::encode($dateTo) ?>" class="form-control form-control-sm">
                            </div>
                            <div class="col-md-2 mb-2">
                                <label class="small font-weight-bold mb-1">แบบ ภ.ง.ด.</label>
                                <select name="wht_type" class="form-control form-control-sm">
                                    <option value="" <?= $whtType === '' ? 'selected' : '' ?>>ทั้งหมด (สรุปรวม)</option>
                                    <option value="3" <?= $whtType === '3' ? 'selected' : '' ?>>ภ.ง.ด. 3 (บุคคลธรรมดา)</option>
                                    <option value="53" <?= $whtType === '53' ? 'selected' : '' ?>>ภ.ง.ด. 53 (นิติบุคคล)</option>
                                </select>
                            </div>
                            <div class="col-md-2 mb-2">
                                <label class="small font-weight-bold mb-1">จัดเรียงตาม</label>
                                <select name="sort_by" class="form-control form-control-sm">
                                    <option value="date_asc" <?= $sortBy === 'date_asc' ? 'selected' : '' ?>>วันที่ (เก่า → ใหม่)</option>
                                    <option value="date_desc" <?= $sortBy === 'date_desc' ? 'selected' : '' ?>>วันที่ (ใหม่ → เก่า)</option>
                                    <option value="no_asc" <?= $sortBy === 'no_asc' ? 'selected' : '' ?>>เลขที่เอกสาร (น้อย → มาก)</option>
                                    <option value="no_desc" <?= $sortBy === 'no_desc' ? 'selected' : '' ?>>เลขที่เอกสาร (มาก → น้อย)</option>
                                </select>
                            </div>
                        </div>

                        <div class="row mt-1 align-items-end">
                            <div class="col-md-4 mb-2">
                                <label class="small font-weight-bold mb-1">ชื่อบุคคล / บริษัท / ห้างร้าน / เลขผู้เสียภาษี</label>
                                <input type="text" name="vendor_name" value="<?= Html::encode($vendorName) ?>" class="form-control form-control-sm" placeholder="พิมพ์ชื่อผู้ถูกหักภาษี หรือเลขที่ 50 ทวิ...">
                            </div>
                            <div class="col-md-8 mb-2">
                                <button type="submit" class="btn btn-primary btn-sm"><i class="fas fa-search"></i> ค้นหา</button>
                                <a href="<?= Url::to(['wht/report']) ?>" class="btn btn-outline-secondary btn-sm ml-1">ล้างค่า</a>
                                <button type="button" class="btn btn-success btn-sm ml-2" onclick="window.print()">
                                    <i class="fas fa-print"></i> พิมพ์หน้าสรุป
                                </button>
                                <?php if ($itemCount > 0): ?>
                                    <a href="<?= Url::to($batchParams) ?>" target="_blank" class="btn btn-info btn-sm ml-1">
                                        <i class="fas fa-copy"></i> พิมพ์หน้าสรุป + ใบ 50 ทวิ ทั้งหมด (<?= $itemCount ?> ใบ)
                                    </a>
                                <?php endif; ?>
                            </div>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <div class="card mt-3">
        <div class="card-body">
            <h4 class="text-center mb-1">รายงานสรุปภาษีหัก ณ ที่จ่าย — <?= Html::encode($formTitle) ?></h4>
            <p class="text-center text-muted mb-3">
                ช่วงเวลา: <?= $periodText ?>
                <?php if ($vendorName !== ''): ?>
                    | ผู้ถูกหักภาษี: <strong><?= Html::encode($vendorName) ?></strong>
                <?php endif; ?>
                | จำนวน <?= number_format($itemCount) ?> รายการ
            </p>
            
            <div class="table-responsive">
                <table class="table table-bordered table-sm table-striped">
                    <thead class="thead-light text-center">
                        <tr>
                            <th>ลำดับ</th>
                            <th>วันที่จ่ายเงิน</th>
                            <th>เลขที่ 50 ทวิ</th>
                            <th>แบบ ภ.ง.ด.</th>
                            <th>ชื่อผู้ถูกหักภาษี</th>
                            <th>เลขประจำตัวผู้เสียภาษี</th>
                            <th>สาขา</th>
                            <th>ประเภทเงินได้</th>
                            <th>อัตราที่หัก (%)</th>
                            <th>จำนวนเงินที่จ่าย (ก่อนภาษี)</th>
                            <th>จำนวนภาษีที่หัก (WHT)</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php 
                        $total_base = 0;
                        $total_wht = 0;
                        $index = 1;
                        foreach ($dataProvider->models as $model): 
                            $total_base += $model->base_amount;
                            $total_wht += $model->wht_amount;
                            
                            $vendorBranch = '';
                            if ($model->vendor && !empty($model->vendor->branch_name)) {
                                $vendorBranch = $model->vendor->branch_name;
                            } else {
                                $vendorBranch = '-';
                            }

                            $pndLabel = '-';
                            if (!empty($model->wht_type)) {
                                $pndLabel = 'ภ.ง.ด. ' . $model->wht_type;
                            }

                            $whtPercentDisplay = ($model->wht_percent !== null && $model->wht_percent !== '')
                                ? (rtrim(rtrim(number_format((float)$model->wht_percent, 2), '0'), '.') . '%')
                                : '-';

                            $whtDescRaw = trim((string)$model->wht_desc);
                            $otherDescRaw = trim((string)$model->other_desc);
                            if ($whtDescRaw === 'อื่นๆ' || $whtDescRaw === 'อื่นๆ (ระบุ)') {
                                $incomeTypeDisplay = $otherDescRaw !== '' ? $otherDescRaw : $whtDescRaw;
                            } else {
                                $incomeTypeDisplay = $whtDescRaw !== '' ? $whtDescRaw : ($otherDescRaw !== '' ? $otherDescRaw : '-');
                            }
                        ?>
                        <tr>
                            <td class="text-center"><?= $index++ ?></td>
                            <td class="text-center"><?= $model->trans_date ? date('d/m/Y', strtotime($model->trans_date)) : '' ?></td>
                            <td><?= Html::encode($model->wht_no) ?></td>
                            <td class="text-center"><?= Html::encode($pndLabel) ?></td>
                            <td><?= $model->vendor ? Html::encode($model->vendor->name) : '-' ?></td>
                            <td class="text-center"><?= $model->vendor ? Html::encode($model->vendor->taxid) : '-' ?></td>
                            <td class="text-center"><?= Html::encode($vendorBranch) ?></td>
                            <td><?= Html::encode($incomeTypeDisplay) ?></td>
                            <td class="text-center"><?= Html::encode($whtPercentDisplay) ?></td>
                            <td class="text-right"><?= number_format($model->base_amount, 2) ?></td>
                            <td class="text-right"><?= number_format($model->wht_amount, 2) ?></td>
                        </tr>
                        <?php endforeach; ?>
                        
                        <?php if (empty($dataProvider->models)): ?>
                        <tr>
                            <td colspan="11" class="text-center">ไม่พบข้อมูลในเดือนที่เลือก</td>
                        </tr>
                        <?php else: ?>
                        <tr class="font-weight-bold bg-light">
                            <td colspan="9" class="text-right">รวมทั้งสิ้น</td>
                            <td class="text-right text-primary"><?= number_format($total_base, 2) ?></td>
                            <td class="text-right text-danger"><?= number_format($total_wht, 2) ?></td>
                        </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
            
        </div>
    </div>
</div>

<style>
@media print {
    body * { visibility: hidden; }
    .wht-report, .wht-report * { visibility: visible; }
    .wht-report { position: absolute; left: 0; top: 0; width: 100%; }
    .no-print { display: none !important; }
    .card { border: none !important; }
    .table-bordered th, .table-bordered td { border: 1px solid #000 !important; }
    .table th { background-color: #f2f2f2 !important; -webkit-print-color-adjust: exact; }
}
</style>
