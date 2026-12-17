<?php

use yii\helpers\Html;
use yii\helpers\Url;

/* @var $this yii\web\View */
/* @var $openTrips backend\models\VehicleUsage[] */
/* @var $mileageAnomalies backend\models\VehicleUsage[] */
/* @var $fuelAnomalies backend\models\VehicleUsage[] */
/* @var $dueMaint array */
/* @var $vehicles backend\models\Vehicle[] */
/* @var $rateHistories backend\models\VehicleRateHistory[] */

$this->title = 'Vehicle Monitor — คุมความครบถ้วนการใช้รถ & ประวัติ Rate';
$this->params['breadcrumbs'][] = ['label' => 'รายงานการใช้รถ', 'url' => ['report']];
$this->params['breadcrumbs'][] = $this->title;
?>

<div class="vehicle-monitor">
    <!-- Top Actions -->
    <div class="d-flex justify-content-between align-items-center flex-wrap mb-3">
        <h4 class="mb-0 font-weight-bold"><i class="fas fa-shield-alt text-primary mr-1"></i> Vehicle Monitor (ติดตามความครบถ้วนรายวัน)</h4>
        <div class="mt-2 mt-md-0">
            <a href="<?= Url::to(['vehicle-usage/report']) ?>" class="btn btn-outline-secondary btn-sm mr-1">
                <i class="fas fa-chart-bar mr-1"></i> หน้ารายงานการใช้รถ
            </a>
            <a href="<?= Url::to(['vehicle-maintenance/index']) ?>" class="btn btn-warning btn-sm mr-1">
                <i class="fas fa-wrench mr-1"></i> แจ้งซ่อมรถ
            </a>
            <a href="<?= Url::to(['team-job-log/index']) ?>" class="btn btn-info btn-sm mr-1">
                <i class="fas fa-users-gear mr-1"></i> ลงชั่วโมงทีม (เมนู 02)
            </a>
            <a href="<?= Url::to(['vehicle-usage/form']) ?>" class="btn btn-primary btn-sm">
                <i class="fas fa-mobile-alt mr-1"></i> บันทึกใช้รถ (Mobile)
            </a>
        </div>
    </div>

    <!-- 4 KPI Cards -->
    <div class="row mb-3">
        <div class="col-md-3 col-6 mb-2">
            <div class="small-box bg-warning">
                <div class="inner">
                    <h3><?= count($openTrips) ?></h3>
                    <p>เที่ยวค้าง / ยังไม่ลงไมล์ปลายทาง</p>
                </div>
                <div class="icon"><i class="fas fa-clock"></i></div>
            </div>
        </div>
        <div class="col-md-3 col-6 mb-2">
            <div class="small-box bg-danger">
                <div class="inner">
                    <h3><?= count($mileageAnomalies) ?></h3>
                    <p>ไมล์ถอยหลัง / ไมล์ขาดช่วง</p>
                </div>
                <div class="icon"><i class="fas fa-tachometer-alt"></i></div>
            </div>
        </div>
        <div class="col-md-3 col-6 mb-2">
            <div class="small-box bg-purple" style="background-color: #6f42c1 !important; color: #fff;">
                <div class="inner">
                    <h3><?= count($fuelAnomalies) ?></h3>
                    <p>ค่าน้ำมันจริงผิดปกติ (> ±25%)</p>
                </div>
                <div class="icon"><i class="fas fa-gas-pump"></i></div>
            </div>
        </div>
        <div class="col-md-3 col-6 mb-2">
            <div class="small-box bg-info">
                <div class="inner">
                    <h3><?= count($dueMaint) ?></h3>
                    <p>รถครบ / ใกล้ครบระยะซ่อม</p>
                </div>
                <div class="icon"><i class="fas fa-wrench"></i></div>
            </div>
        </div>
    </div>

    <!-- 1. เที่ยวค้าง -->
    <div class="card card-outline card-warning mb-3">
        <div class="card-header">
            <h5 class="card-title mb-0 font-weight-bold"><i class="fas fa-clock mr-1"></i> เที่ยวค้าง / ยังไม่คืนรถ (<?= count($openTrips) ?> รายการ)</h5>
        </div>
        <div class="card-body p-0 table-responsive">
            <table class="table table-sm table-striped table-bordered mb-0">
                <thead class="thead-light">
                    <tr>
                        <th>วันที่</th>
                        <th>ทะเบียนรถ</th>
                        <th>คนขับ</th>
                        <th>Job No.</th>
                        <th class="text-right">ไมล์ก่อนออก</th>
                        <th>ปลายทาง</th>
                        <th class="text-center">จัดการ</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($openTrips)): ?>
                        <tr><td colspan="7" class="text-center text-muted py-3">ไม่มีเที่ยวค้าง</td></tr>
                    <?php else: ?>
                        <?php foreach ($openTrips as $t): ?>
                            <tr>
                                <td><?= date('d/m/Y', strtotime($t->usage_date)) ?></td>
                                <td><strong><?= Html::encode($t->vehicle ? $t->vehicle->license_plate : '-') ?></strong></td>
                                <td><?= Html::encode($t->driver_name) ?></td>
                                <td><?= Html::encode($t->job_no ?: '-') ?></td>
                                <td class="text-right"><?= number_format((float)$t->start_mileage, 1) ?></td>
                                <td><?= Html::encode($t->destination ?: '-') ?></td>
                                <td class="text-center">
                                    <a href="<?= Url::to(['vehicle-usage/form', 'id' => $t->id]) ?>" class="btn btn-xs btn-primary">ลงไมล์คืนรถ</a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- 2. ไมล์ผิดปกติ & 3. ค่าน้ำมันผิดปกติ ±25% -->
    <div class="row">
        <div class="col-lg-6 mb-3">
            <div class="card card-outline card-danger h-100">
                <div class="card-header">
                    <h5 class="card-title mb-0 font-weight-bold"><i class="fas fa-tachometer-alt mr-1"></i> ไมล์ถอยหลัง / ขาดช่วง (<?= count($mileageAnomalies) ?>)</h5>
                </div>
                <div class="card-body p-0 table-responsive">
                    <table class="table table-sm table-striped table-bordered mb-0">
                        <thead class="thead-light">
                            <tr>
                                <th>วันที่</th>
                                <th>ทะเบียน</th>
                                <th>คนขับ</th>
                                <th class="text-right">ส่วนต่างไมล์</th>
                                <th>เหตุผล</th>
                                <th></th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($mileageAnomalies)): ?>
                                <tr><td colspan="6" class="text-center text-muted py-3">ไม่พบความผิดปกติของเลขไมล์</td></tr>
                            <?php else: ?>
                                <?php foreach ($mileageAnomalies as $m): ?>
                                    <tr>
                                        <td><?= date('d/m/Y', strtotime($m->usage_date)) ?></td>
                                        <td><strong><?= Html::encode($m->vehicle ? $m->vehicle->license_plate : '-') ?></strong></td>
                                        <td><?= Html::encode($m->driver_name) ?></td>
                                        <td class="text-right text-danger font-weight-bold"><?= ($m->mileage_gap_km > 0 ? '+' : '') . number_format((float)$m->mileage_gap_km, 1) ?> กม.</td>
                                        <td><?= Html::encode($m->mileage_ocr_note ?: '-') ?></td>
                                        <td><a href="<?= Url::to(['vehicle-usage/form', 'id' => $m->id]) ?>" class="btn btn-xs btn-outline-primary">ตรวจ</a></td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <div class="col-lg-6 mb-3">
            <div class="card card-outline card-primary h-100">
                <div class="card-header">
                    <h5 class="card-title mb-0 font-weight-bold"><i class="fas fa-gas-pump mr-1"></i> ค่าน้ำมันจริงผิดปกติเกิน ±25% (<?= count($fuelAnomalies) ?>)</h5>
                </div>
                <div class="card-body p-0 table-responsive">
                    <table class="table table-sm table-striped table-bordered mb-0">
                        <thead class="thead-light">
                            <tr>
                                <th>วันที่</th>
                                <th>ทะเบียน</th>
                                <th>คนขับ</th>
                                <th class="text-right">เติมจริง (บ.)</th>
                                <th class="text-right">ต่างจาก Rate</th>
                                <th></th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($fuelAnomalies)): ?>
                                <tr><td colspan="6" class="text-center text-muted py-3">ไม่พบค่าน้ำมันผิดปกติ</td></tr>
                            <?php else: ?>
                                <?php foreach ($fuelAnomalies as $f): ?>
                                    <tr>
                                        <td><?= date('d/m/Y', strtotime($f->usage_date)) ?></td>
                                        <td><strong><?= Html::encode($f->vehicle ? $f->vehicle->license_plate : '-') ?></strong></td>
                                        <td><?= Html::encode($f->driver_name) ?></td>
                                        <td class="text-right"><?= number_format((float)$f->actual_fuel_cost, 2) ?></td>
                                        <td class="text-right text-danger font-weight-bold"><?= ($f->fuel_variance_pct > 0 ? '+' : '') . number_format((float)$f->fuel_variance_pct, 1) ?>%</td>
                                        <td><a href="<?= Url::to(['vehicle-usage/form', 'id' => $f->id]) ?>" class="btn btn-xs btn-outline-primary">ตรวจ</a></td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <!-- 4. รถครบระยะซ่อม -->
    <div class="card card-outline card-info mb-3">
        <div class="card-header">
            <h5 class="card-title mb-0 font-weight-bold"><i class="fas fa-wrench mr-1"></i> รถครบ / ใกล้ครบระยะซ่อม (<?= count($dueMaint) ?> รายการ)</h5>
        </div>
        <div class="card-body p-0 table-responsive">
            <table class="table table-sm table-striped table-bordered mb-0">
                <thead class="thead-light">
                    <tr>
                        <th>ทะเบียนรถ</th>
                        <th>รายการซ่อมล่าสุด</th>
                        <th>การแจ้งเตือน</th>
                        <th class="text-center">จัดการ</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($dueMaint)): ?>
                        <tr><td colspan="4" class="text-center text-muted py-3">ไม่มีรถที่ครบกำหนดซ่อมในขณะนี้</td></tr>
                    <?php else: ?>
                        <?php foreach ($dueMaint as $dm): ?>
                            <?php $mm = $dm['model']; ?>
                            <tr>
                                <td><strong><?= Html::encode($mm->vehicle ? $mm->vehicle->license_plate : '-') ?></strong></td>
                                <td><?= Html::encode($mm->symptom) ?></td>
                                <td class="text-danger font-weight-bold"><?= Html::encode($dm['alert']) ?></td>
                                <td class="text-center">
                                    <a href="<?= Url::to(['vehicle-maintenance/form', 'id' => $mm->id]) ?>" class="btn btn-xs btn-info">ดูรายละเอียด</a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- 5. ปรับอัตราต้นทุนรถ (Fuel Rate) พร้อมเก็บประวัติ -->
    <div class="card card-outline card-success">
        <div class="card-header">
            <h5 class="card-title mb-0 font-weight-bold"><i class="fas fa-coins mr-1"></i> ปรับอัตราต้นทุนรถรายคัน (บาท/กม.) & ประวัติการเปลี่ยน Rate</h5>
        </div>
        <div class="card-body">
            <form method="post" action="<?= Url::to(['vehicle-usage/monitor']) ?>" class="row align-items-end mb-3">
                <input type="hidden" name="<?= Yii::$app->request->csrfParam ?>" value="<?= Yii::$app->request->csrfToken ?>">
                <input type="hidden" name="action_type" value="update_rate">
                <div class="col-md-3 mb-2">
                    <label class="small font-weight-bold mb-1">เลือกรถ</label>
                    <select name="vehicle_id" required class="form-control form-control-sm">
                        <option value="">-- เลือกรถ --</option>
                        <?php foreach ($vehicles as $v): ?>
                            <option value="<?= $v->id ?>"><?= Html::encode($v->license_plate . ' (ปัจจุบัน ' . number_format((float)$v->fuel_rate, 2) . ' บ./กม.)') ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-2 mb-2">
                    <label class="small font-weight-bold mb-1">อัตราใหม่ (บาท/กม.)</label>
                    <input type="number" step="0.01" min="0" name="fuel_rate" required class="form-control form-control-sm" placeholder="เช่น 6.50">
                </div>
                <div class="col-md-2 mb-2">
                    <label class="small font-weight-bold mb-1">วันที่เริ่มใช้</label>
                    <input type="date" name="effective_date" value="<?= date('Y-m-d') ?>" required class="form-control form-control-sm">
                </div>
                <div class="col-md-3 mb-2">
                    <label class="small font-weight-bold mb-1">เหตุผลการปรับอัตรา</label>
                    <input type="text" name="reason" class="form-control form-control-sm" placeholder="เช่น ราคาน้ำมันดีเซลปรับขึ้น">
                </div>
                <div class="col-md-2 mb-2">
                    <button type="submit" class="btn btn-success btn-sm btn-block"><i class="fas fa-save mr-1"></i>บันทึก Rate ใหม่</button>
                </div>
            </form>

            <div class="table-responsive">
                <table class="table table-sm table-bordered table-striped mb-0">
                    <thead class="thead-light">
                        <tr>
                            <th>วันที่เริ่มใช้</th>
                            <th>ทะเบียนรถ</th>
                            <th class="text-right">อัตรา (บาท/กม.)</th>
                            <th>เหตุผล</th>
                            <th>บันทึกเมื่อ</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($rateHistories)): ?>
                            <tr><td colspan="5" class="text-center text-muted py-2">ยังไม่มีประวัติการปรับอัตรา</td></tr>
                        <?php else: ?>
                            <?php foreach ($rateHistories as $rh): ?>
                                <tr>
                                    <td><?= date('d/m/Y', strtotime($rh->effective_date)) ?></td>
                                    <td><strong><?= Html::encode($rh->vehicle ? $rh->vehicle->license_plate : '-') ?></strong></td>
                                    <td class="text-right font-weight-bold text-success"><?= number_format((float)$rh->fuel_rate, 2) ?></td>
                                    <td><?= Html::encode($rh->reason ?: '-') ?></td>
                                    <td><?= $rh->created_at ? date('d/m/Y H:i', $rh->created_at) : '-' ?></td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
