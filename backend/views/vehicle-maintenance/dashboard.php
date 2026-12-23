<?php

use yii\helpers\Html;
use yii\helpers\Url;
use backend\models\VehicleMaintenance;

/** @var \yii\web\View $this */
/** @var VehicleMaintenance[] $items */
/** @var \backend\models\Vehicle[] $vehicles */
/** @var array $topSymptoms */
/** @var array $topVehicles */
/** @var array $dueAlerts */

$this->title = 'Dashboard จัดการแจ้งซ่อมรถ';
$this->params['breadcrumbs'][] = ['label' => 'การใช้รถยนต์', 'url' => ['/vehicle-usage/report']];
$this->params['breadcrumbs'][] = $this->title;

$exportUrl = Url::to([
    'export-excel',
    'date_from' => $date_from,
    'date_to' => $date_to,
    'vehicle_id' => $vehicle_id,
    'status' => $status,
    'q' => $q,
]);
?>

<style>
.vehicle-maintenance-dashboard select.form-control,
.vehicle-maintenance-dashboard input.form-control {
    height: auto !important;
    min-height: 38px !important;
    line-height: 1.5 !important;
    padding: 6px 10px !important;
    font-size: 14px !important;
}
@media print {
    .no-print, .main-header, .main-sidebar, .main-footer, .content-header { display: none !important; }
    .content-wrapper { margin-left: 0 !important; padding: 0 !important; }
    .card { box-shadow: none !important; border: 1px solid #ccc !important; }
}
</style>

<div class="vehicle-maintenance-dashboard">
    <!-- Filter & Action Toolbar -->
    <div class="card card-outline card-primary no-print">
        <div class="card-header d-flex justify-content-between align-items-center flex-wrap">
            <h3 class="card-title mb-0"><i class="fas fa-filter mr-1"></i> ค้นหาและกรองข้อมูลแจ้งซ่อมรถ</h3>
            <div class="ml-auto mt-2 mt-sm-0">
                <a href="<?= Url::to(['form']) ?>" class="btn btn-sm btn-primary mr-1">
                    <i class="fas fa-plus mr-1"></i> แจ้งซ่อมใหม่
                </a>
                <a href="<?= $exportUrl ?>" class="btn btn-sm btn-success mr-1">
                    <i class="fas fa-file-excel mr-1"></i> Export Excel
                </a>
                <button type="button" onclick="window.print()" class="btn btn-sm btn-secondary">
                    <i class="fas fa-print mr-1"></i> พิมพ์รายงาน
                </button>
            </div>
        </div>
        <div class="card-body py-2.5">
            <form method="get" action="<?= Url::to(['dashboard']) ?>" class="row align-items-end">
                <input type="hidden" name="r" value="vehicle-maintenance/dashboard">
                <div class="col-md-2 col-6 mb-2">
                    <label class="small text-muted mb-1">ตั้งแต่วันที่</label>
                    <input type="date" name="date_from" value="<?= Html::encode($date_from) ?>" class="form-control form-control-sm">
                </div>
                <div class="col-md-2 col-6 mb-2">
                    <label class="small text-muted mb-1">ถึงวันที่</label>
                    <input type="date" name="date_to" value="<?= Html::encode($date_to) ?>" class="form-control form-control-sm">
                </div>
                <div class="col-md-2 col-6 mb-2">
                    <label class="small text-muted mb-1">ทะเบียนรถ</label>
                    <select name="vehicle_id" class="form-control form-control-sm">
                        <option value="">-- รถทุกคัน --</option>
                        <?php foreach ($vehicles as $v): ?>
                            <option value="<?= $v->id ?>" <?= (string)$vehicle_id === (string)$v->id ? 'selected' : '' ?>>
                                <?= Html::encode($v->license_plate) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-2 col-6 mb-2">
                    <label class="small text-muted mb-1">สถานะ</label>
                    <select name="status" class="form-control form-control-sm">
                        <option value="">-- ทุกสถานะ --</option>
                        <option value="<?= VehicleMaintenance::STATUS_IN_PROGRESS ?>" <?= (string)$status === (string)VehicleMaintenance::STATUS_IN_PROGRESS ? 'selected' : '' ?>>กำลังซ่อม / รอดำเนินการ</option>
                        <option value="<?= VehicleMaintenance::STATUS_COMPLETED ?>" <?= (string)$status === (string)VehicleMaintenance::STATUS_COMPLETED ? 'selected' : '' ?>>ซ่อมเสร็จแล้ว</option>
                    </select>
                </div>
                <div class="col-md-2 col-8 mb-2">
                    <label class="small text-muted mb-1">คำค้นหา (อาการ / อู่)</label>
                    <input type="text" name="q" value="<?= Html::encode($q) ?>" placeholder="เช่น เบรก, ยาง, ถ่ายน้ำมัน" class="form-control form-control-sm">
                </div>
                <div class="col-md-2 col-4 mb-2">
                    <button type="submit" class="btn btn-sm btn-primary btn-block"><i class="fas fa-search mr-1"></i> ค้นหา</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Due Reminders Alert (Maintenance + Preventive Plans within 7 days / 500 km) -->
    <?php if (!empty($planAlerts) || !empty($dueAlerts)): ?>
        <div class="alert alert-warning">
            <h6 class="font-weight-bold mb-1">
                <i class="fas fa-bell mr-1"></i> แจ้งเตือนรถครบ/ใกล้ครบกำหนดบำรุงรักษา (ล่วงหน้า 7 วัน / 500 กม.) — <?= count($planAlerts) + count($dueAlerts) ?> รายการ
            </h6>
            <ul class="mb-0 pl-3 small">
                <?php foreach ($planAlerts as $pa): ?>
                    <li>
                        <span class="badge <?= $pa['level'] === 'overdue' ? 'badge-danger' : 'badge-warning' ?> mr-1"><?= $pa['level'] === 'overdue' ? 'เกินกำหนด' : 'ใกล้ครบกำหนด' ?></span>
                        <strong><?= Html::encode($pa['plan']->vehicle ? $pa['plan']->vehicle->license_plate : '-') ?></strong>
                        — <?= Html::encode($pa['plan']->plan_name) ?>:
                        <span class="text-danger font-weight-bold"><?= Html::encode($pa['message']) ?></span>
                    </li>
                <?php endforeach; ?>
                <?php foreach ($dueAlerts as $al): ?>
                    <li>
                        <span class="badge badge-info mr-1">จากใบซ่อม</span>
                        <strong><?= Html::encode($al['item']->vehicle ? $al['item']->vehicle->license_plate : '-') ?></strong>:
                        <?= Html::encode($al['item']->symptom) ?> — <span class="text-danger font-weight-bold"><?= Html::encode($al['message']) ?></span>
                    </li>
                <?php endforeach; ?>
            </ul>
        </div>
    <?php endif; ?>

    <!-- KPI Summary Row -->
    <div class="row">
        <div class="col-lg-3 col-6">
            <div class="small-box bg-info">
                <div class="inner">
                    <h3><?= number_format($totalCount) ?></h3>
                    <p>รายการแจ้งซ่อมทั้งหมด</p>
                </div>
                <div class="icon"><i class="fas fa-wrench"></i></div>
            </div>
        </div>
        <div class="col-lg-3 col-6">
            <div class="small-box bg-warning">
                <div class="inner">
                    <h3><?= number_format($inProgressCount) ?></h3>
                    <p>กำลังซ่อม / รอดำเนินการ</p>
                </div>
                <div class="icon"><i class="fas fa-tools"></i></div>
            </div>
        </div>
        <div class="col-lg-3 col-6">
            <div class="small-box bg-success">
                <div class="inner">
                    <h3><?= number_format($completedCount) ?></h3>
                    <p>ซ่อมเสร็จแล้ว</p>
                </div>
                <div class="icon"><i class="fas fa-check-circle"></i></div>
            </div>
        </div>
        <div class="col-lg-3 col-6">
            <div class="small-box bg-danger">
                <div class="inner">
                    <h3><?= number_format($totalCost, 0) ?> <sup style="font-size: 16px;">฿</sup></h3>
                    <p>ค่าซ่อมรวม (อะไหล่ <?= number_format($totalPartsCost, 0) ?> / แรง <?= number_format($totalLaborCost, 0) ?>)</p>
                </div>
                <div class="icon"><i class="fas fa-coins"></i></div>
            </div>
        </div>
    </div>

    <!-- Analytics Row: Top Issues & Top Vehicles -->
    <div class="row">
        <div class="col-md-6">
            <div class="card card-outline card-danger">
                <div class="card-header">
                    <h3 class="card-title font-weight-bold"><i class="fas fa-exclamation-triangle text-danger mr-1"></i> ปัญหา/อาการที่แจ้งซ่อมบ่อยที่สุด (Top 10)</h3>
                </div>
                <div class="card-body p-0">
                    <?php if (empty($topSymptoms)): ?>
                        <div class="p-3 text-center text-muted small">ไม่มีข้อมูล</div>
                    <?php else: ?>
                        <table class="table table-sm table-striped mb-0">
                            <thead>
                                <tr>
                                    <th>อาการ / ปัญหา</th>
                                    <th class="text-center" style="width: 80px;">จำนวนครั้ง</th>
                                    <th class="text-right" style="width: 120px;">ค่าซ่อมรวม</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php $maxSymCount = max(1, $topSymptoms[0]['count']); ?>
                                <?php foreach ($topSymptoms as $sym): ?>
                                    <?php $pct = round(($sym['count'] / $maxSymCount) * 100); ?>
                                    <tr>
                                        <td>
                                            <div class="font-weight-bold"><?= Html::encode($sym['symptom']) ?></div>
                                            <div class="progress progress-xxs mt-1">
                                                <div class="progress-bar bg-danger" style="width: <?= $pct ?>%"></div>
                                            </div>
                                        </td>
                                        <td class="text-center align-middle"><span class="badge badge-danger"><?= $sym['count'] ?> ครั้ง</span></td>
                                        <td class="text-right align-middle font-weight-bold"><?= number_format($sym['cost'], 2) ?> ฿</td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <div class="col-md-6">
            <div class="card card-outline card-warning">
                <div class="card-header">
                    <h3 class="card-title font-weight-bold"><i class="fas fa-car-crash text-warning mr-1"></i> รถที่ซ่อมบ่อย & ค่าซ่อมสูงสุด (Top 10)</h3>
                </div>
                <div class="card-body p-0">
                    <?php if (empty($topVehicles)): ?>
                        <div class="p-3 text-center text-muted small">ไม่มีข้อมูล</div>
                    <?php else: ?>
                        <table class="table table-sm table-striped mb-0">
                            <thead>
                                <tr>
                                    <th>ทะเบียนรถ</th>
                                    <th class="text-center">จำนวนครั้ง</th>
                                    <th class="text-right">ค่าอะไหล่</th>
                                    <th class="text-right">ค่าแรง</th>
                                    <th class="text-right">รวมค่าซ่อม</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($topVehicles as $tv): ?>
                                    <tr>
                                        <td class="font-weight-bold">
                                            <a href="<?= Url::to(['dashboard', 'vehicle_id' => $tv['vehicle_id']]) ?>"><?= Html::encode($tv['plate']) ?></a>
                                        </td>
                                        <td class="text-center"><span class="badge badge-warning"><?= $tv['count'] ?> ครั้ง</span></td>
                                        <td class="text-right"><?= number_format($tv['parts_cost'], 2) ?></td>
                                        <td class="text-right"><?= number_format($tv['labor_cost'], 2) ?></td>
                                        <td class="text-right font-weight-bold text-danger"><?= number_format($tv['total_cost'], 2) ?> ฿</td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <!-- Preventive Maintenance Plan Card -->
    <div class="card card-outline card-info">
        <div class="card-header d-flex justify-content-between align-items-center flex-wrap">
            <h3 class="card-title font-weight-bold mb-0">
                <i class="fas fa-calendar-check text-info mr-1"></i>
                แผนบำรุงรักษารถแต่ละคัน (ตามระยะเวลา / ระยะทาง — เตือนล่วงหน้า 7 วัน)
                <span class="badge badge-info ml-1"><?= count($plans ?? []) ?> แผน</span>
            </h3>
            <button type="button" class="btn btn-xs btn-info ml-auto no-print" onclick="document.getElementById('pm-plan-form-wrap').classList.toggle('d-none')">
                <i class="fas fa-plus mr-1"></i> เพิ่มแผนบำรุงรักษา
            </button>
        </div>
        <div id="pm-plan-form-wrap" class="card-body border-bottom bg-light d-none no-print">
            <form method="post" action="<?= Url::to(['save-plan']) ?>">
                <input type="hidden" name="<?= Yii::$app->request->csrfParam ?>" value="<?= Yii::$app->request->getCsrfToken() ?>">
                <input type="hidden" name="plan_id" id="pm-plan-id" value="">
                <div class="row">
                    <div class="col-md-2 col-6 mb-2">
                        <label class="small mb-1">ทะเบียนรถ <span class="text-danger">*</span></label>
                        <select name="vehicle_id" required class="form-control form-control-sm">
                            <option value="">-- เลือกรถ --</option>
                            <?php foreach ($vehicles as $v): ?>
                                <option value="<?= $v->id ?>"><?= Html::encode($v->license_plate) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-3 col-6 mb-2">
                        <label class="small mb-1">ชื่อแผนบำรุงรักษา <span class="text-danger">*</span></label>
                        <input type="text" name="plan_name" required placeholder="เช่น ถ่ายน้ำมันเครื่อง, ต่อ พรบ., สลับยาง" class="form-control form-control-sm">
                    </div>
                    <div class="col-md-2 col-6 mb-2">
                        <label class="small mb-1">ประเภทแผน</label>
                        <select name="plan_type" class="form-control form-control-sm">
                            <option value="both">ทั้งเวลาและระยะทาง</option>
                            <option value="date">ตามระยะเวลา (วัน)</option>
                            <option value="mileage">ตามระยะทาง (กม.)</option>
                        </select>
                    </div>
                    <div class="col-md-1 col-3 mb-2">
                        <label class="small mb-1">รอบ (วัน)</label>
                        <input type="number" name="interval_days" placeholder="180" class="form-control form-control-sm">
                    </div>
                    <div class="col-md-2 col-3 mb-2">
                        <label class="small mb-1">รอบ (กม.)</label>
                        <input type="number" name="interval_km" placeholder="10000" class="form-control form-control-sm">
                    </div>
                    <div class="col-md-2 col-6 mb-2">
                        <label class="small mb-1">เตือนล่วงหน้า (วัน)</label>
                        <input type="number" name="alert_before_days" value="7" class="form-control form-control-sm">
                    </div>
                    <div class="col-md-2 col-6 mb-2">
                        <label class="small mb-1">ทำล่าสุด (วันที่)</label>
                        <input type="date" name="last_done_date" value="<?= date('Y-m-d') ?>" class="form-control form-control-sm">
                    </div>
                    <div class="col-md-2 col-6 mb-2">
                        <label class="small mb-1">ไมล์ล่าสุด (กม.)</label>
                        <input type="number" step="0.1" name="last_done_mileage" placeholder="เลขไมล์ตอนทำ" class="form-control form-control-sm">
                    </div>
                    <div class="col-md-2 col-6 mb-2">
                        <label class="small mb-1">ครบกำหนดถัดไป (วันที่)</label>
                        <input type="date" name="next_due_date" class="form-control form-control-sm" title="เว้นว่างเพื่อให้คำนวณจากวันที่ทำล่าสุด + รอบวัน">
                    </div>
                    <div class="col-md-2 col-6 mb-2">
                        <label class="small mb-1">ไมล์ครบกำหนดถัดไป</label>
                        <input type="number" step="0.1" name="next_due_mileage" placeholder="คำนวณอัตโนมัติ" class="form-control form-control-sm">
                    </div>
                    <div class="col-md-2 col-6 mb-2">
                        <label class="small mb-1">หมายเหตุ</label>
                        <input type="text" name="note" placeholder="เช่น อู่ประจำ/ศูนย์" class="form-control form-control-sm">
                    </div>
                    <div class="col-md-2 col-6 mb-2 d-flex align-items-end">
                        <button type="submit" class="btn btn-sm btn-info btn-block"><i class="fas fa-save mr-1"></i> บันทึกแผน</button>
                    </div>
                </div>
            </form>
        </div>
        <div class="card-body p-0">
            <?php if (empty($plans)): ?>
                <div class="p-3 text-center text-muted small">ยังไม่ได้ตั้งแผนบำรุงรักษารถ กดปุ่ม "เพิ่มแผนบำรุงรักษา" ด้านบนเพื่อเริ่มต้น</div>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table table-bordered table-sm table-hover mb-0">
                        <thead class="thead-light">
                            <tr>
                                <th>ทะเบียนรถ</th>
                                <th>แผนบำรุงรักษา</th>
                                <th class="text-center">รอบกำหนด</th>
                                <th class="text-center">ครบกำหนด (วันที่)</th>
                                <th class="text-right">ไมล์กำหนด / ปัจจุบัน</th>
                                <th class="text-center">สถานะแจ้งเตือน</th>
                                <th class="text-center no-print" style="width: 140px;">จัดการ</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($plans as $pl): ?>
                                <?php
                                $curKm = (float)($latestMileages[$pl->vehicle_id] ?? 0);
                                $eval = $pl->evaluateStatus($curKm);
                                $rowCls = $eval['level'] === 'overdue' ? 'table-danger' : ($eval['level'] === 'due_soon' ? 'table-warning' : '');
                                ?>
                                <tr class="<?= $rowCls ?>">
                                    <td class="font-weight-bold"><?= Html::encode($pl->vehicle ? $pl->vehicle->license_plate : '-') ?></td>
                                    <td>
                                        <div class="font-weight-bold"><?= Html::encode($pl->plan_name) ?></div>
                                        <?php if (!empty($pl->note)): ?><div class="text-muted small"><?= Html::encode($pl->note) ?></div><?php endif; ?>
                                    </td>
                                    <td class="text-center small">
                                        <?= $pl->interval_days ? ($pl->interval_days . ' วัน') : '' ?>
                                        <?= ($pl->interval_days && $pl->interval_km) ? ' / ' : '' ?>
                                        <?= $pl->interval_km ? (number_format((float)$pl->interval_km, 0) . ' กม.') : '' ?>
                                    </td>
                                    <td class="text-center"><?= Html::encode($pl->next_due_date ?: '-') ?></td>
                                    <td class="text-right small">
                                        <?= $pl->next_due_mileage ? number_format((float)$pl->next_due_mileage, 0) : '-' ?>
                                        / <span class="text-muted"><?= $curKm > 0 ? number_format($curKm, 0) : '-' ?></span>
                                    </td>
                                    <td class="text-center">
                                        <?php if ($eval['level'] === 'overdue'): ?>
                                            <span class="badge badge-danger"><?= Html::encode(implode(', ', $eval['messages'])) ?></span>
                                        <?php elseif ($eval['level'] === 'due_soon'): ?>
                                            <span class="badge badge-warning"><?= Html::encode(implode(', ', $eval['messages'])) ?></span>
                                        <?php else: ?>
                                            <span class="badge badge-success">ปกติ</span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="text-center no-print">
                                        <a href="<?= Url::to(['complete-plan', 'id' => $pl->id]) ?>" onclick="return confirm('ยืนยันว่าทำบำรุงรักษารอบนี้แล้ว และเลื่อนรอบถัดไปอัตโนมัติ?')" class="btn btn-xs btn-success mr-1" title="ทำแล้ว (เลื่อนรอบถัดไป)">
                                            <i class="fas fa-check mr-0.5"></i> ทำแล้ว
                                        </a>
                                        <a href="<?= Url::to(['delete-plan', 'id' => $pl->id]) ?>" onclick="return confirm('ยืนยันลบแผนบำรุงรักษานี้?')" class="btn btn-xs btn-danger" title="ลบแผน">
                                            <i class="fas fa-trash"></i>
                                        </a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- Full Maintenance Records Table -->
    <div class="card">
        <div class="card-header">
            <h3 class="card-title font-weight-bold"><i class="fas fa-list mr-1"></i> รายการแจ้งซ่อมและประวัติการซ่อมทั้งหมด (<?= number_format($totalCount) ?> รายการ)</h3>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-bordered table-striped table-hover table-sm mb-0">
                    <thead class="thead-light">
                        <tr>
                            <th class="text-center" style="width: 45px;">#</th>
                            <th style="width: 100px;">วันที่แจ้ง</th>
                            <th style="width: 110px;">ทะเบียนรถ</th>
                            <th class="text-right" style="width: 90px;">เลขไมล์</th>
                            <th>อาการ / ปัญหาที่แจ้ง</th>
                            <th>งานที่ทำ / อู่ซ่อม</th>
                            <th class="text-right" style="width: 95px;">ค่าอะไหล่</th>
                            <th class="text-right" style="width: 90px;">ค่าแรง</th>
                            <th class="text-right" style="width: 105px;">รวม (บาท)</th>
                            <th class="text-center" style="width: 100px;">สถานะ</th>
                            <th class="text-center no-print" style="width: 130px;">จัดการ</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($items)): ?>
                            <tr><td colspan="11" class="text-center text-muted py-4">ไม่พบรายการแจ้งซ่อมตามเงื่อนไขที่เลือก</td></tr>
                        <?php else: ?>
                            <?php foreach ($items as $idx => $it): ?>
                                <tr>
                                    <td class="text-center"><?= $idx + 1 ?></td>
                                    <td><?= Html::encode($it->report_date) ?></td>
                                    <td class="font-weight-bold"><?= Html::encode($it->vehicle ? $it->vehicle->license_plate : '-') ?></td>
                                    <td class="text-right"><?= $it->current_mileage !== null ? number_format((float)$it->current_mileage, 0) : '-' ?></td>
                                    <td>
                                        <?= Html::encode($it->symptom) ?>
                                        <?php if (!empty($it->symptom_photo)): ?>
                                            <a href="<?= Yii::$app->request->baseUrl . '/uploads/vehicle_maintenance/' . Html::encode($it->symptom_photo) ?>" target="_blank" class="ml-1 text-info no-print" title="ดูรูปอาการ"><i class="fas fa-image"></i></a>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <?= Html::encode($it->work_done ?: '-') ?>
                                        <?php if (!empty($it->bill_photo)): ?>
                                            <a href="<?= Yii::$app->request->baseUrl . '/uploads/vehicle_maintenance/' . Html::encode($it->bill_photo) ?>" target="_blank" class="ml-1 text-success no-print" title="ดูรูปบิลค่าซ่อม"><i class="fas fa-receipt"></i></a>
                                        <?php endif; ?>
                                    </td>
                                    <td class="text-right"><?= number_format((float)$it->parts_cost, 2) ?></td>
                                    <td class="text-right"><?= number_format((float)$it->labor_cost, 2) ?></td>
                                    <td class="text-right font-weight-bold"><?= number_format((float)$it->total_cost, 2) ?></td>
                                    <td class="text-center">
                                        <?php if ((int)$it->status === VehicleMaintenance::STATUS_COMPLETED): ?>
                                            <span class="badge badge-success">ซ่อมเสร็จแล้ว</span>
                                        <?php else: ?>
                                            <span class="badge badge-warning">กำลังซ่อม</span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="text-center no-print">
                                        <a href="<?= Url::to(['quick-complete', 'id' => $it->id]) ?>" class="btn btn-xs <?= (int)$it->status === VehicleMaintenance::STATUS_COMPLETED ? 'btn-secondary' : 'btn-success' ?>" title="สลับสถานะซ่อมเสร็จ">
                                            <i class="fas fa-check"></i>
                                        </a>
                                        <a href="<?= Url::to(['form', 'id' => $it->id]) ?>" class="btn btn-xs btn-warning" title="แก้ไข">
                                            <i class="fas fa-edit"></i>
                                        </a>
                                        <a href="<?= Url::to(['delete', 'id' => $it->id, 'return' => 'dashboard']) ?>" onclick="return confirm('ยืนยันลบรายการแจ้งซ่อมนี้?')" class="btn btn-xs btn-danger" title="ลบ">
                                            <i class="fas fa-trash"></i>
                                        </a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                    <?php if (!empty($items)): ?>
                        <tfoot class="font-weight-bold bg-light">
                            <tr>
                                <td colspan="6" class="text-right">รวมทั้งหมด (<?= number_format($totalCount) ?> รายการ)</td>
                                <td class="text-right"><?= number_format($totalPartsCost, 2) ?></td>
                                <td class="text-right"><?= number_format($totalLaborCost, 2) ?></td>
                                <td class="text-right text-danger"><?= number_format($totalCost, 2) ?></td>
                                <td colspan="2"></td>
                            </tr>
                        </tfoot>
                    <?php endif; ?>
                </table>
            </div>
        </div>
    </div>
</div>
