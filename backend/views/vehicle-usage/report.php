<?php

use yii\helpers\Html;
use yii\helpers\Url;

/** @var \yii\web\View $this */
/** @var string $tab */
/** @var string $date_from */
/** @var string $date_to */
/** @var int|null $vehicle_id */
/** @var string|null $job_no */
/** @var \backend\models\Vehicle[] $vehicles */
/** @var array $grandTotal */
/** @var array $byDate */
/** @var array $byJob */
/** @var array $byVehicle */
/** @var array $byDriver */

$this->title = 'รายงานสรุปการใช้รถยนต์';
$this->params['breadcrumbs'][] = $this->title;

$tabs = [
    'date' => ['label' => 'สรุปตามวันที่', 'icon' => 'fas fa-calendar-alt'],
    'pivot_car' => ['label' => 'Pivot by Car', 'icon' => 'fas fa-table'],
    'car_detail' => ['label' => 'เจาะลึกรายคัน', 'icon' => 'fas fa-search-plus'],
    'job' => ['label' => 'สรุปตาม Job (ต้นทุน)', 'icon' => 'fas fa-briefcase'],
    'vehicle' => ['label' => 'สรุปตามทะเบียนรถ', 'icon' => 'fas fa-car'],
    'driver' => ['label' => 'สรุปตามพนักงาน', 'icon' => 'fas fa-users'],
];
?>
<style>
@media print {
    .no-print, .main-sidebar, .main-header, .main-footer, .content-header { display: none !important; }
    .content-wrapper { margin-left: 0 !important; }
    .card { border: none !important; box-shadow: none !important; }
}
.vu-table thead th {
    background-color: #343a40;
    color: #fff;
    vertical-align: middle;
    white-space: nowrap;
}
.vu-subtotal-row {
    background-color: #eef2f7 !important;
    font-weight: 700;
}
.vu-grand-row {
    background-color: #212529 !important;
    color: #fff !important;
    font-weight: 700;
}
</style>

<div class="vehicle-usage-report">
    <!-- Tabs + Quick Links -->
    <div class="d-flex justify-content-between align-items-center flex-wrap mb-3 no-print">
        <ul class="nav nav-pills">
            <?php foreach ($tabs as $tKey => $tInfo): ?>
                <li class="nav-item mr-1">
                    <a class="nav-link <?= $tab === $tKey ? 'active' : 'bg-white border' ?>"
                       href="<?= Url::to(['vehicle-usage/report', 'tab' => $tKey, 'date_from' => $date_from, 'date_to' => $date_to, 'vehicle_id' => $vehicle_id, 'job_no' => $job_no]) ?>">
                        <i class="<?= $tInfo['icon'] ?> mr-1"></i> <?= $tInfo['label'] ?>
                    </a>
                </li>
            <?php endforeach; ?>
        </ul>
        <div class="mt-2 mt-md-0">
            <a href="<?= Url::to(['vehicle-usage/monitor']) ?>" class="btn btn-warning btn-sm mr-1">
                <i class="fas fa-shield-alt mr-1"></i> Vehicle Monitor
            </a>
            <button type="button" id="btn-send-line-summary" class="btn btn-success btn-sm mr-1"
                    data-url="<?= Url::to(['vehicle-usage/send-line-summary']) ?>"
                    data-date-from="<?= Html::encode($date_from) ?>"
                    data-date-to="<?= Html::encode($date_to) ?>"
                    data-vehicle-id="<?= Html::encode($vehicle_id) ?>"
                    data-job-no="<?= Html::encode($job_no) ?>">
                <i class="fab fa-line mr-1"></i> ส่งสรุปเข้า LINE OA
            </button>
            <a href="<?= Url::to(['vehicle-usage/form']) ?>" class="btn btn-primary btn-sm">
                <i class="fas fa-mobile-alt mr-1"></i> ไปหน้าบันทึกใช้รถ (Mobile)
            </a>
            <button type="button" onclick="window.print()" class="btn btn-secondary btn-sm">
                <i class="fas fa-print mr-1"></i> พิมพ์รายงาน
            </button>
        </div>
    </div>

    <!-- Filter Card -->
    <div class="card shadow-sm mb-3 no-print">
        <div class="card-body py-3">
            <form method="get" class="mb-0">
                <input type="hidden" name="r" value="vehicle-usage/report">
                <input type="hidden" name="tab" value="<?= Html::encode($tab) ?>">
                <div class="row align-items-end">
                    <div class="col-md-2 col-6 mb-2 mb-md-0">
                        <label class="small font-weight-bold mb-1">จากวันที่</label>
                        <input type="date" name="date_from" value="<?= Html::encode($date_from) ?>" class="form-control form-control-sm">
                    </div>
                    <div class="col-md-2 col-6 mb-2 mb-md-0">
                        <label class="small font-weight-bold mb-1">ถึงวันที่</label>
                        <input type="date" name="date_to" value="<?= Html::encode($date_to) ?>" class="form-control form-control-sm">
                    </div>
                    <div class="col-md-3 col-6 mb-2 mb-md-0">
                        <label class="small font-weight-bold mb-1">ทะเบียนรถ</label>
                        <select name="vehicle_id" class="form-control form-control-sm">
                            <option value="">-- ทุกคัน --</option>
                            <?php foreach ($vehicles as $v): ?>
                                <option value="<?= $v->id ?>" <?= $vehicle_id == $v->id ? 'selected' : '' ?>>
                                    <?= Html::encode($v->getDisplayName()) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-3 col-6 mb-2 mb-md-0">
                        <label class="small font-weight-bold mb-1">Job ID / ประเภทงาน</label>
                        <input type="text" name="job_no" value="<?= Html::encode($job_no ?? '') ?>" class="form-control form-control-sm" placeholder="เช่น RY-QT26...">
                    </div>
                    <div class="col-md-2 col-12">
                        <button type="submit" class="btn btn-primary btn-sm btn-block">
                            <i class="fas fa-search mr-1"></i> แสดงรายงาน
                        </button>
                    </div>
                </div>
            </form>
        </div>
    </div>

    <!-- KPI Summary Boxes -->
    <div class="row mb-3">
        <div class="col-md-3 col-6">
            <div class="small-box bg-info">
                <div class="inner">
                    <h3><?= number_format($grandTotal['distance'], 1) ?> <small style="font-size: 14px;">กม.</small></h3>
                    <p>ระยะทางรวม (<?= number_format($grandTotal['trips']) ?> เที่ยว)</p>
                </div>
                <div class="icon"><i class="fas fa-road"></i></div>
            </div>
        </div>
        <div class="col-md-3 col-6">
            <div class="small-box bg-success">
                <div class="inner">
                    <h3><?= number_format($grandTotal['fuel_cost'], 2) ?> <small style="font-size: 14px;">฿</small></h3>
                    <p>ค่าใช้จ่ายรถ (ตาม Fuel Rate)</p>
                </div>
                <div class="icon"><i class="fas fa-gas-pump"></i></div>
            </div>
        </div>
        <div class="col-md-3 col-6">
            <div class="small-box bg-primary">
                <div class="inner">
                    <h3><?= number_format($grandTotal['daily_rate'], 2) ?> <small style="font-size: 14px;">฿</small></h3>
                    <p>ค่าจ้างรวม (Rate พนักงาน)</p>
                </div>
                <div class="icon"><i class="fas fa-users"></i></div>
            </div>
        </div>
        <div class="col-md-3 col-6">
            <div class="small-box bg-dark">
                <div class="inner">
                    <h3 class="text-warning"><?= number_format($grandTotal['total_cost'], 2) ?> <small style="font-size: 14px; color: #fff;">฿</small></h3>
                    <p>ค่าใช้จ่ายรวมทั้งหมด</p>
                </div>
                <div class="icon"><i class="fas fa-coins"></i></div>
            </div>
        </div>
    </div>

    <!-- TAB 1: สรุปตามวันที่ (Pivot Style) -->
    <?php if ($tab === 'date'): ?>
        <div class="card shadow-sm">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h5 class="mb-0"><i class="fas fa-calendar-alt text-primary mr-2"></i>รายงานสรุปการใช้รถตามวันที่ (<?= date('d/m/Y', strtotime($date_from)) ?> - <?= date('d/m/Y', strtotime($date_to)) ?>)</h5>
                <span class="badge badge-info"><?= count($byDate) ?> วัน / <?= $grandTotal['trips'] ?> เที่ยว</span>
            </div>
            <div class="card-body p-0">
                <?php if (empty($byDate)): ?>
                    <div class="text-center text-muted py-5">ไม่พบข้อมูลการใช้รถในช่วงวันที่ที่เลือก</div>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table table-bordered table-sm table-hover mb-0 vu-table">
                            <thead>
                                <tr>
                                    <th style="width: 130px;">วันที่</th>
                                    <th>Job ID</th>
                                    <th style="width: 140px;">ทะเบียนรถ</th>
                                    <th>คนขับ / ผู้ติดตาม</th>
                                    <th class="text-right" style="width: 110px;">ระยะทางรวม</th>
                                    <th class="text-right" style="width: 110px;">ค่าใช้จ่ายรถ</th>
                                    <th class="text-center" style="width: 100px;">จำนวนผู้ใช้รถ</th>
                                    <th class="text-right" style="width: 110px;">ค่าจ้างรวม</th>
                                    <th class="text-right" style="width: 120px;">รวมทั้งหมด</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($byDate as $dKey => $dGroup): ?>
                                    <?php $dateDisplay = date('j/n/Y', strtotime($dKey)); ?>
                                    <?php foreach ($dGroup['rows'] as $rIdx => $r): ?>
                                        <tr class="date-row-<?= Html::encode($dKey) ?>">
                                            <td class="font-weight-bold">
                                                <?php if ($rIdx === 0): ?>
                                                    <a href="javascript:void(0)" onclick="toggleDateGroup('<?= Html::encode($dKey) ?>')" class="text-primary">
                                                        <i class="fas fa-minus-square mr-1" id="icon-<?= Html::encode($dKey) ?>"></i><?= $dateDisplay ?>
                                                    </a>
                                                <?php endif; ?>
                                            </td>
                                            <td>
                                                <strong><?= Html::encode($r['job_no']) ?></strong>
                                                <?php if (!empty($r['job_description']) && $r['job_description'] !== $r['job_no']): ?>
                                                    <small class="text-muted ml-1">(<?= Html::encode($r['job_description']) ?>)</small>
                                                <?php endif; ?>
                                            </td>
                                            <td><?= Html::encode($r['plate']) ?></td>
                                            <td>
                                                <?= Html::encode($r['driver']) ?>
                                                <?php if (!empty($r['companions'])): ?>
                                                    <small class="text-muted d-block">ผู้ติดตาม: <?= Html::encode($r['companions']) ?></small>
                                                <?php endif; ?>
                                            </td>
                                            <td class="text-right text-primary font-weight-bold"><?= number_format($r['distance'], 1) ?></td>
                                            <td class="text-right"><?= number_format($r['fuel_cost'], 2) ?></td>
                                            <td class="text-center"><?= $r['passengers'] ?></td>
                                            <td class="text-right"><?= number_format($r['daily_rate'], 2) ?></td>
                                            <td class="text-right font-weight-bold text-success"><?= number_format($r['total_cost'], 2) ?></td>
                                        </tr>
                                    <?php endforeach; ?>
                                    <tr class="vu-subtotal-row">
                                        <td colspan="4"><?= $dateDisplay ?> รวม (<?= count($dGroup['rows']) ?> เที่ยว)</td>
                                        <td class="text-right text-primary"><?= number_format($dGroup['distance'], 1) ?></td>
                                        <td class="text-right"><?= number_format($dGroup['fuel_cost'], 2) ?></td>
                                        <td class="text-center"><?= $dGroup['passengers'] ?></td>
                                        <td class="text-right"><?= number_format($dGroup['daily_rate'], 2) ?></td>
                                        <td class="text-right text-success"><?= number_format($dGroup['total_cost'], 2) ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                            <tfoot>
                                <tr class="vu-grand-row">
                                    <td colspan="4">รวมทั้งหมด (<?= $grandTotal['trips'] ?> เที่ยว)</td>
                                    <td class="text-right"><?= number_format($grandTotal['distance'], 1) ?></td>
                                    <td class="text-right"><?= number_format($grandTotal['fuel_cost'], 2) ?></td>
                                    <td class="text-center"><?= $grandTotal['passengers'] ?></td>
                                    <td class="text-right"><?= number_format($grandTotal['daily_rate'], 2) ?></td>
                                    <td class="text-right text-warning"><?= number_format($grandTotal['total_cost'], 2) ?></td>
                                </tr>
                            </tfoot>
                        </table>
                    </div>
                <?php endif; ?>
            </div>
        </div>

    <!-- TAB 1.5: Pivot by Car (เดือน -> ทะเบียนรถ -> Job ID) -->
    <?php elseif ($tab === 'pivot_car'): ?>
        <div class="card shadow-sm">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h5 class="mb-0"><i class="fas fa-table text-primary mr-2"></i>ตาราง Pivot by Car (<?= date('d/m/Y', strtotime($date_from)) ?> - <?= date('d/m/Y', strtotime($date_to)) ?>)</h5>
                <span class="badge badge-info"><?= count($pivotByCar) ?> เดือน / <?= $grandTotal['trips'] ?> เที่ยว</span>
            </div>
            <div class="card-body p-0">
                <?php if (empty($pivotByCar)): ?>
                    <div class="text-center text-muted py-5">ไม่พบข้อมูลการใช้รถในช่วงวันที่ที่เลือก</div>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table table-bordered table-sm table-hover mb-0 vu-table">
                            <thead>
                                <tr>
                                    <th style="width: 130px;">เดือน</th>
                                    <th style="width: 160px;">ทะเบียนรถ</th>
                                    <th>Job ID</th>
                                    <th class="text-right" style="width: 160px;">SUM ระยะทางรวม (กม.)</th>
                                    <th class="text-right" style="width: 160px;">SUM ค่าน้ำมันเติมจริง (บาท)</th>
                                    <th class="text-right" style="width: 160px;">SUM ค่ารถตาม Rate (บาท)</th>
                                    <th class="text-right" style="width: 120px;">จำนวนครั้ง (เที่ยว)</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($pivotByCar as $mKey => $mGroup): ?>
                                    <?php $mFirst = true; ?>
                                    <?php foreach ($mGroup['cars'] as $plateKey => $cGroup): ?>
                                        <?php $cFirst = true; ?>
                                        <?php foreach ($cGroup['jobs'] as $jRow): ?>
                                            <tr class="pivot-month-<?= Html::encode($mKey) ?>">
                                                <td class="font-weight-bold">
                                                    <?php if ($mFirst): $mFirst = false; ?>
                                                        <a href="javascript:void(0)" onclick="togglePivotMonth('<?= Html::encode($mKey) ?>')" class="text-primary">
                                                            <i class="fas fa-minus-square mr-1" id="picon-<?= Html::encode($mKey) ?>"></i><?= Html::encode($mKey) ?>
                                                        </a>
                                                    <?php endif; ?>
                                                </td>
                                                <td class="font-weight-bold text-dark">
                                                    <?php if ($cFirst): $cFirst = false; ?>
                                                        <a href="<?= Url::to(['vehicle-usage/report', 'tab' => 'car_detail', 'date_from' => $mKey . '-01', 'date_to' => date('Y-m-t', strtotime($mKey . '-01')), 'vehicle_id' => $cGroup['vehicle_id']]) ?>"
                                                           class="text-dark" title="คลิกดูรายละเอียดเจาะลึกของรถคันนี้">
                                                            <?= Html::encode($cGroup['plate']) ?> <i class="fas fa-external-link-alt text-muted" style="font-size: 10px;"></i>
                                                        </a>
                                                    <?php endif; ?>
                                                </td>
                                                <td>
                                                    <a href="<?= Url::to(['vehicle-usage/report', 'tab' => 'car_detail', 'date_from' => $mKey . '-01', 'date_to' => date('Y-m-t', strtotime($mKey . '-01')), 'vehicle_id' => $cGroup['vehicle_id'], 'job_no' => $jRow['job_no']]) ?>"
                                                       class="text-primary" title="คลิกดูรายละเอียดเจาะลึกของ Job นี้">
                                                        <?= Html::encode($jRow['job_no']) ?>
                                                    </a>
                                                </td>
                                                <td class="text-right text-primary font-weight-bold"><?= number_format($jRow['distance'], 1) ?></td>
                                                <td class="text-right"><?= number_format($jRow['actual_fuel'], 2) ?></td>
                                                <td class="text-right"><?= number_format($jRow['fuel_cost'], 2) ?></td>
                                                <td class="text-right"><?= number_format($jRow['trips']) ?></td>
                                            </tr>
                                        <?php endforeach; ?>
                                        <!-- Car Subtotal -->
                                        <tr class="pivot-month-<?= Html::encode($mKey) ?>" style="background-color: #f4f6f9; font-weight: 600;">
                                            <td></td>
                                            <td colspan="2"><?= Html::encode($cGroup['plate']) ?> รวม</td>
                                            <td class="text-right text-primary"><?= number_format($cGroup['distance'], 1) ?></td>
                                            <td class="text-right"><?= number_format($cGroup['actual_fuel'], 2) ?></td>
                                            <td class="text-right"><?= number_format($cGroup['fuel_cost'], 2) ?></td>
                                            <td class="text-right"><?= number_format($cGroup['trips']) ?></td>
                                        </tr>
                                    <?php endforeach; ?>
                                    <!-- Month Subtotal -->
                                    <tr class="vu-subtotal-row">
                                        <td colspan="3"><?= Html::encode($mKey) ?> รวม</td>
                                        <td class="text-right text-primary"><?= number_format($mGroup['distance'], 1) ?></td>
                                        <td class="text-right"><?= number_format($mGroup['actual_fuel'], 2) ?></td>
                                        <td class="text-right"><?= number_format($mGroup['fuel_cost'], 2) ?></td>
                                        <td class="text-right"><?= number_format($mGroup['trips']) ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                            <tfoot>
                                <tr class="vu-grand-row">
                                    <td colspan="3">รวมทั้งหมด</td>
                                    <td class="text-right"><?= number_format($grandTotal['distance'], 1) ?></td>
                                    <td class="text-right"><?= number_format($grandTotal['actual_fuel'], 2) ?></td>
                                    <td class="text-right"><?= number_format($grandTotal['fuel_cost'], 2) ?></td>
                                    <td class="text-right text-warning"><?= number_format($grandTotal['trips']) ?></td>
                                </tr>
                            </tfoot>
                        </table>
                    </div>
                <?php endif; ?>
            </div>
        </div>

    <!-- TAB 1.8: รายงานเจาะลึกรายคัน (Car Detail Drill-down) -->
    <?php elseif ($tab === 'car_detail'): ?>
        <div class="card shadow-sm">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h5 class="mb-0"><i class="fas fa-search-plus text-primary mr-2"></i>รายงานเจาะลึกรายละเอียดการใช้รถ (<?= date('d/m/Y', strtotime($date_from)) ?> - <?= date('d/m/Y', strtotime($date_to)) ?>)</h5>
                <span class="badge badge-info"><?= count($items) ?> รายการ</span>
            </div>
            <div class="card-body p-0">
                <?php if (empty($items)): ?>
                    <div class="text-center text-muted py-5">ไม่พบข้อมูลการใช้รถตามเงื่อนไขที่เลือก</div>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table table-bordered table-sm table-hover mb-0 vu-table" style="font-size: 12px; white-space: nowrap;">
                            <thead>
                                <tr>
                                    <th>ประทับเวลา</th>
                                    <th>วันที่ใช้รถ</th>
                                    <th>ทะเบียนรถ</th>
                                    <th>คนขับ / ผู้ติดตาม</th>
                                    <th>Job ID / รายละเอียด</th>
                                    <th>ภาระกิจ / สถานที่</th>
                                    <th class="text-right">ไมล์เริ่ม</th>
                                    <th class="text-right">ไมล์สิ้นสุด</th>
                                    <th class="text-right">ระยะทาง (กม.)</th>
                                    <th class="text-right">น้ำมันเติม (ลิตร)</th>
                                    <th class="text-right">ค่าน้ำมันจริง (฿)</th>
                                    <th class="text-right">ไมล์ตอนเติม</th>
                                    <th class="text-right">Rate มาตรฐาน/กม.</th>
                                    <th class="text-right">ใช้จริง/กม.</th>
                                    <th class="text-right">% คลาดเคลื่อน</th>
                                    <th class="text-right">ค่าใช้จ่ายรถ</th>
                                    <th class="text-center">ผู้ใช้รถ</th>
                                    <th class="text-right">ค่าจ้างรวม</th>
                                    <th class="text-right">ค่าใช้จ่ายรวม</th>
                                    <th class="text-center">รูปแนบ/บิล</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($items as $it): ?>
                                    <?php
                                    $dist = (float)$it->distance_km;
                                    $stdRate = (float)$it->fuel_rate;
                                    $actFuel = (float)$it->actual_fuel_cost;
                                    $actPerKm = ($dist > 0 && $actFuel > 0) ? ($actFuel / $dist) : null;
                                    $diffPct = ($actPerKm !== null && $stdRate > 0) ? ((($actPerKm - $stdRate) / $stdRate) * 100) : null;
                                    ?>
                                    <tr>
                                        <td class="text-muted"><?= $it->created_at ? date('d/m/Y H:i', $it->created_at) : '-' ?></td>
                                        <td class="font-weight-bold"><?= date('d/m/Y', strtotime($it->usage_date)) ?></td>
                                        <td class="font-weight-bold text-primary"><?= Html::encode($it->vehicle ? $it->vehicle->license_plate : '-') ?></td>
                                        <td>
                                            <?= Html::encode($it->driver_name) ?>
                                            <?php if (!empty($it->companions)): ?>
                                                <small class="text-muted d-block">+ <?= Html::encode($it->companions) ?></small>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <strong><?= Html::encode($it->job_no ?: '-') ?></strong>
                                            <?php if (!empty($it->job_description) && $it->job_description !== $it->job_no): ?>
                                                <small class="text-muted d-block"><?= Html::encode($it->job_description) ?></small>
                                            <?php endif; ?>
                                        </td>
                                        <td style="white-space: normal; min-width: 150px;"><?= Html::encode(trim($it->destination . ' ' . $it->purpose)) ?: '-' ?></td>
                                        <td class="text-right"><?= number_format((float)$it->start_mileage, 0) ?></td>
                                        <td class="text-right"><?= $it->end_mileage !== null ? number_format((float)$it->end_mileage, 0) : '-' ?></td>
                                        <td class="text-right font-weight-bold text-primary"><?= number_format($dist, 1) ?></td>
                                        <td class="text-right"><?= (float)$it->fuel_liters > 0 ? number_format((float)$it->fuel_liters, 3) : '' ?></td>
                                        <td class="text-right"><?= $actFuel > 0 ? number_format($actFuel, 2) : '' ?></td>
                                        <td class="text-right"><?= $it->refuel_mileage !== null && (float)$it->refuel_mileage > 0 ? number_format((float)$it->refuel_mileage, 0) : '' ?></td>
                                        <td class="text-right"><?= number_format($stdRate, 2) ?></td>
                                        <td class="text-right"><?= $actPerKm !== null ? number_format($actPerKm, 2) : '' ?></td>
                                        <td class="text-right font-weight-bold <?= $diffPct !== null ? ($diffPct > 0 ? 'text-danger' : 'text-success') : '' ?>">
                                            <?= $diffPct !== null ? number_format($diffPct, 2) . '%' : '' ?>
                                        </td>
                                        <td class="text-right"><?= number_format((float)$it->fuel_cost, 2) ?></td>
                                        <td class="text-center"><?= (int)($it->passenger_count ?: 1) ?></td>
                                        <td class="text-right"><?= number_format((float)$it->daily_rate, 2) ?></td>
                                        <td class="text-right font-weight-bold text-success"><?= number_format((float)$it->total_cost, 2) ?></td>
                                        <td class="text-center">
                                            <?php if (!empty($it->photos)): ?>
                                                <?php foreach ($it->photos as $pIdx => $ph): ?>
                                                    <a href="<?= Yii::$app->request->baseUrl . '/uploads/vehicle_usage/' . Html::encode($ph->file_name) ?>" target="_blank"
                                                       class="badge badge-info" title="<?= Html::encode($ph->getTypeLabel()) ?>">
                                                        <i class="fas fa-image"></i> <?= $pIdx + 1 ?>
                                                    </a>
                                                <?php endforeach; ?>
                                            <?php else: ?>
                                                <span class="text-muted">-</span>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                            <tfoot>
                                <tr class="vu-grand-row">
                                    <td colspan="8">รวมทั้งหมด (<?= $grandTotal['trips'] ?> รายการ)</td>
                                    <td class="text-right"><?= number_format($grandTotal['distance'], 1) ?></td>
                                    <td class="text-right"><?= number_format($grandTotal['fuel_liters'], 3) ?></td>
                                    <td class="text-right"><?= number_format($grandTotal['actual_fuel'], 2) ?></td>
                                    <td colspan="4"></td>
                                    <td class="text-right"><?= number_format($grandTotal['fuel_cost'], 2) ?></td>
                                    <td class="text-center"><?= $grandTotal['passengers'] ?></td>
                                    <td class="text-right"><?= number_format($grandTotal['daily_rate'], 2) ?></td>
                                    <td class="text-right text-warning"><?= number_format($grandTotal['total_cost'], 2) ?></td>
                                    <td></td>
                                </tr>
                            </tfoot>
                        </table>
                    </div>
                <?php endif; ?>
            </div>
        </div>

    <!-- TAB 2: สรุปตาม Job -->
    <?php elseif ($tab === 'job'): ?>
        <div class="card shadow-sm">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h5 class="mb-0"><i class="fas fa-briefcase text-primary mr-2"></i>รายงานสรุปต้นทุนการใช้รถตาม Job</h5>
                <span class="badge badge-info"><?= count($byJob) ?> Job</span>
            </div>
            <div class="card-body p-0">
                <?php if (empty($byJob)): ?>
                    <div class="text-center text-muted py-5">ไม่พบข้อมูล</div>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table table-bordered table-sm table-hover mb-0 vu-table">
                            <thead>
                                <tr>
                                    <th>Job ID</th>
                                    <th class="text-center" style="width: 90px;">จำนวนเที่ยว</th>
                                    <th class="text-right" style="width: 130px;">ระยะทาง (กม.)</th>
                                    <th class="text-right" style="width: 130px;">ค่าใช้จ่ายรถ</th>
                                    <th class="text-right" style="width: 130px;">ค่าจ้างรวม</th>
                                    <th class="text-right" style="width: 130px;">ทางด่วน/อื่นๆ</th>
                                    <th class="text-right" style="width: 140px;">ต้นทุนรวมทั้งหมด</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($byJob as $j): ?>
                                    <tr>
                                        <td>
                                            <strong><?= Html::encode($j['job_no']) ?></strong>
                                            <?php if (!empty($j['job_description']) && $j['job_description'] !== $j['job_no']): ?>
                                                <small class="text-muted ml-1">(<?= Html::encode($j['job_description']) ?>)</small>
                                            <?php endif; ?>
                                        </td>
                                        <td class="text-center"><?= $j['trips'] ?></td>
                                        <td class="text-right text-primary font-weight-bold"><?= number_format($j['distance'], 1) ?></td>
                                        <td class="text-right"><?= number_format($j['fuel_cost'], 2) ?></td>
                                        <td class="text-right"><?= number_format($j['daily_rate'], 2) ?></td>
                                        <td class="text-right"><?= number_format($j['toll_other'], 2) ?></td>
                                        <td class="text-right font-weight-bold text-success"><?= number_format($j['total_cost'], 2) ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                            <tfoot>
                                <tr class="vu-grand-row">
                                    <td>รวมทั้งหมด</td>
                                    <td class="text-center"><?= $grandTotal['trips'] ?></td>
                                    <td class="text-right"><?= number_format($grandTotal['distance'], 1) ?></td>
                                    <td class="text-right"><?= number_format($grandTotal['fuel_cost'], 2) ?></td>
                                    <td class="text-right"><?= number_format($grandTotal['daily_rate'], 2) ?></td>
                                    <td class="text-right"><?= number_format($grandTotal['toll_other'], 2) ?></td>
                                    <td class="text-right text-warning"><?= number_format($grandTotal['total_cost'], 2) ?></td>
                                </tr>
                            </tfoot>
                        </table>
                    </div>
                <?php endif; ?>
            </div>
        </div>

    <!-- TAB 3: สรุปตามทะเบียนรถ -->
    <?php elseif ($tab === 'vehicle'): ?>
        <div class="card shadow-sm">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h5 class="mb-0"><i class="fas fa-car text-primary mr-2"></i>รายงานสรุปการใช้รถตามทะเบียนรถ</h5>
                <span class="badge badge-info"><?= count($byVehicle) ?> คัน</span>
            </div>
            <div class="card-body p-0">
                <?php if (empty($byVehicle)): ?>
                    <div class="text-center text-muted py-5">ไม่พบข้อมูล</div>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table table-bordered table-sm table-hover mb-0 vu-table">
                            <thead>
                                <tr>
                                    <th>ทะเบียนรถ</th>
                                    <th class="text-center" style="width: 90px;">จำนวนเที่ยว</th>
                                    <th class="text-right" style="width: 130px;">ระยะทาง (กม.)</th>
                                    <th class="text-right" style="width: 130px;">น้ำมันเติมจริง (ลิตร)</th>
                                    <th class="text-right" style="width: 130px;">น้ำมันเติมจริง (฿)</th>
                                    <th class="text-right" style="width: 140px;">ค่าใช้จ่ายรถ (Rate)</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($byVehicle as $v): ?>
                                    <tr>
                                        <td>
                                            <strong><?= Html::encode($v['plate']) ?></strong>
                                            <?php if (!empty($v['brand_model'])): ?>
                                                <small class="text-muted ml-1">(<?= Html::encode($v['brand_model']) ?>)</small>
                                            <?php endif; ?>
                                        </td>
                                        <td class="text-center"><?= $v['trips'] ?></td>
                                        <td class="text-right text-primary font-weight-bold"><?= number_format($v['distance'], 1) ?></td>
                                        <td class="text-right"><?= number_format($v['fuel_liters'], 2) ?></td>
                                        <td class="text-right"><?= number_format($v['actual_fuel'], 2) ?></td>
                                        <td class="text-right font-weight-bold text-success"><?= number_format($v['fuel_cost'], 2) ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                            <tfoot>
                                <tr class="vu-grand-row">
                                    <td>รวมทั้งหมด</td>
                                    <td class="text-center"><?= $grandTotal['trips'] ?></td>
                                    <td class="text-right"><?= number_format($grandTotal['distance'], 1) ?></td>
                                    <td class="text-right"><?= number_format($grandTotal['fuel_liters'], 2) ?></td>
                                    <td class="text-right"><?= number_format($grandTotal['actual_fuel'], 2) ?></td>
                                    <td class="text-right text-warning"><?= number_format($grandTotal['fuel_cost'], 2) ?></td>
                                </tr>
                            </tfoot>
                        </table>
                    </div>
                <?php endif; ?>
            </div>
        </div>

    <!-- TAB 4: สรุปตามพนักงาน -->
    <?php else: ?>
        <div class="card shadow-sm">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h5 class="mb-0"><i class="fas fa-users text-primary mr-2"></i>รายงานสรุปการใช้รถตามพนักงาน</h5>
                <span class="badge badge-info"><?= count($byDriver) ?> คน</span>
            </div>
            <div class="card-body p-0">
                <?php if (empty($byDriver)): ?>
                    <div class="text-center text-muted py-5">ไม่พบข้อมูล</div>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table table-bordered table-sm table-hover mb-0 vu-table">
                            <thead>
                                <tr>
                                    <th>ชื่อพนักงาน (คนขับ)</th>
                                    <th class="text-center" style="width: 90px;">จำนวนเที่ยว</th>
                                    <th class="text-right" style="width: 130px;">ระยะทาง (กม.)</th>
                                    <th class="text-right" style="width: 130px;">ค่าจ้างรวม</th>
                                    <th class="text-right" style="width: 130px;">ค่าใช้จ่ายรถ</th>
                                    <th class="text-right" style="width: 140px;">รวมทั้งหมด</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($byDriver as $d): ?>
                                    <tr>
                                        <td class="font-weight-bold"><?= Html::encode($d['driver']) ?></td>
                                        <td class="text-center"><?= $d['trips'] ?></td>
                                        <td class="text-right text-primary font-weight-bold"><?= number_format($d['distance'], 1) ?></td>
                                        <td class="text-right"><?= number_format($d['daily_rate'], 2) ?></td>
                                        <td class="text-right"><?= number_format($d['fuel_cost'], 2) ?></td>
                                        <td class="text-right font-weight-bold text-success"><?= number_format($d['total_cost'], 2) ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                            <tfoot>
                                <tr class="vu-grand-row">
                                    <td>รวมทั้งหมด</td>
                                    <td class="text-center"><?= $grandTotal['trips'] ?></td>
                                    <td class="text-right"><?= number_format($grandTotal['distance'], 1) ?></td>
                                    <td class="text-right"><?= number_format($grandTotal['daily_rate'], 2) ?></td>
                                    <td class="text-right"><?= number_format($grandTotal['fuel_cost'], 2) ?></td>
                                    <td class="text-right text-warning"><?= number_format($grandTotal['total_cost'], 2) ?></td>
                                </tr>
                            </tfoot>
                        </table>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    <?php endif; ?>
</div>

<script>
function toggleDateGroup(dateKey) {
    var rows = document.querySelectorAll('.date-row-' + dateKey);
    var icon = document.getElementById('icon-' + dateKey);
    var hidden = false;
    for (var i = 1; i < rows.length; i++) {
        if (rows[i].style.display === 'none') {
            rows[i].style.display = '';
            hidden = false;
        } else {
            rows[i].style.display = 'none';
            hidden = true;
        }
    }
    if (icon) {
        icon.className = hidden ? 'fas fa-plus-square mr-1' : 'fas fa-minus-square mr-1';
    }
}

function togglePivotMonth(monthKey) {
    var rows = document.querySelectorAll('.pivot-month-' + monthKey);
    var icon = document.getElementById('picon-' + monthKey);
    var hidden = false;
    for (var i = 1; i < rows.length; i++) {
        if (rows[i].style.display === 'none') {
            rows[i].style.display = '';
            hidden = false;
        } else {
            rows[i].style.display = 'none';
            hidden = true;
        }
    }
    if (icon) {
        icon.className = hidden ? 'fas fa-plus-square mr-1' : 'fas fa-minus-square mr-1';
    }
}

document.addEventListener('DOMContentLoaded', function() {
    var lineBtn = document.getElementById('btn-send-line-summary');
    if (lineBtn) {
        function showReportPopup(type, title, msg, onConfirm) {
            var modal = document.getElementById('vu-report-popup');
            if (!modal) {
                var div = document.createElement('div');
                div.id = 'vu-report-popup';
                div.className = 'modal fade';
                div.tabIndex = -1;
                div.innerHTML =
                    '<div class="modal-dialog modal-dialog-centered modal-sm">' +
                    '  <div class="modal-content" style="border-radius:14px;overflow:hidden;">' +
                    '    <div class="modal-body text-center p-4">' +
                    '      <div id="vrp-icon" class="mb-2" style="font-size:2.2rem;"></div>' +
                    '      <h5 id="vrp-title" class="font-weight-bold mb-2"></h5>' +
                    '      <p id="vrp-msg" class="text-muted small mb-0"></p>' +
                    '    </div>' +
                    '    <div class="modal-footer justify-content-center border-0 pt-0 pb-3">' +
                    '      <button type="button" id="vrp-cancel" class="btn btn-sm btn-secondary px-3" data-dismiss="modal">ยกเลิก</button>' +
                    '      <button type="button" id="vrp-ok" class="btn btn-sm btn-primary px-4">ตกลง</button>' +
                    '    </div>' +
                    '  </div>' +
                    '</div>';
                document.body.appendChild(div);
                modal = div;
            }
            var iconHtml = type === 'success' ? '<i class="fas fa-check-circle text-success"></i>'
                : (type === 'error' ? '<i class="fas fa-exclamation-triangle text-danger"></i>'
                : '<i class="fab fa-line text-success"></i>');
            document.getElementById('vrp-icon').innerHTML = iconHtml;
            document.getElementById('vrp-title').textContent = title;
            document.getElementById('vrp-msg').textContent = msg;
            var cancelBtn = document.getElementById('vrp-cancel');
            var okBtn = document.getElementById('vrp-ok');
            cancelBtn.style.display = onConfirm ? '' : 'none';
            okBtn.textContent = onConfirm ? 'ยืนยันส่ง LINE' : 'ตกลง';
            okBtn.onclick = function() {
                if (window.jQuery) jQuery(modal).modal('hide');
                if (typeof onConfirm === 'function') onConfirm();
            };
            if (window.jQuery) jQuery(modal).modal('show');
        }

        lineBtn.addEventListener('click', function() {
            var df = lineBtn.getAttribute('data-date-from') || '';
            var dt = lineBtn.getAttribute('data-date-to') || '';
            showReportPopup('confirm', 'ยืนยันส่งเข้า LINE OA', 'ส่งสรุปยอดการใช้รถ คน และค่าแรง (' + df + ' ถึง ' + dt + ') เข้า LINE OA ใช่หรือไม่?', function() {
                var origHtml = lineBtn.innerHTML;
                lineBtn.disabled = true;
                lineBtn.innerHTML = '<i class="fas fa-spinner fa-spin mr-1"></i> กำลังส่ง LINE...';

                var formData = new FormData();
                formData.append('date_from', df);
                formData.append('date_to', dt);
                formData.append('vehicle_id', lineBtn.getAttribute('data-vehicle-id') || '');
                formData.append('job_no', lineBtn.getAttribute('data-job-no') || '');
                formData.append('_csrf-backend', '<?= Yii::$app->request->getCsrfToken() ?>');

                fetch(lineBtn.getAttribute('data-url'), {
                    method: 'POST',
                    body: formData
                })
                .then(function(r) { return r.json(); })
                .then(function(res) {
                    lineBtn.disabled = false;
                    lineBtn.innerHTML = origHtml;
                    if (res && res.success) {
                        showReportPopup('success', 'ส่ง LINE OA สำเร็จ', res.message);
                    } else {
                        showReportPopup('error', 'ส่ง LINE OA ไม่สำเร็จ', (res && res.message) ? res.message : 'กรุณาตรวจสอบการตั้งค่า LINE OA');
                    }
                })
                .catch(function(err) {
                    lineBtn.disabled = false;
                    lineBtn.innerHTML = origHtml;
                    showReportPopup('error', 'เกิดข้อผิดพลาดในการเชื่อมต่อ', err.message);
                });
            });
        });
    }
});
</script>
