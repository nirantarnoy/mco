<?php

use yii\helpers\Html;
use yii\helpers\Url;
use yii\bootstrap4\LinkPager;

/** @var \yii\web\View $this */
/** @var \backend\models\VehicleDriverRate[] $rates */
/** @var \yii\data\Pagination $pagination */
/** @var string $q */

$this->title = 'Rate จ่ายพนักงาน/วัน (เฉพาะ Admin)';
$this->params['breadcrumbs'][] = ['label' => 'การใช้รถยนต์', 'url' => ['report']];
$this->params['breadcrumbs'][] = $this->title;
?>

<div class="vehicle-driver-rates-index">
    <!-- Add / Edit Form Card -->
    <div class="card card-primary card-outline">
        <div class="card-header">
            <h3 class="card-title">
                <i class="fas fa-user-plus mr-1"></i>
                <span id="rate-form-title">เพิ่ม Rate จ่ายพนักงาน/วัน</span>
            </h3>
        </div>
        <div class="card-body">
            <form method="post">
                <input type="hidden" name="action_type" value="save">
                <input type="hidden" name="id" id="rate-id" value="">
                <div class="row">
                    <div class="col-md-5">
                        <div class="form-group">
                            <label>ชื่อพนักงาน <span class="text-danger">*</span></label>
                            <input type="text" name="driver_name" id="rate-driver-name" required
                                   placeholder="เช่น เจตริน, อนุจิตร" class="form-control">
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="form-group">
                            <label>Rate/วัน (บาท) <span class="text-danger">*</span></label>
                            <input type="number" step="0.01" min="0" name="daily_rate" id="rate-daily-rate" required
                                   placeholder="เช่น 2000" class="form-control text-right font-weight-bold">
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="form-group">
                            <label>หมายเหตุ</label>
                            <input type="text" name="note" id="rate-note" placeholder="หมายเหตุเพิ่มเติม (ถ้ามี)"
                                   class="form-control">
                        </div>
                    </div>
                </div>
                <div class="d-flex align-items-center">
                    <button type="submit" class="btn btn-primary mr-2">
                        <i class="fas fa-save mr-1"></i> บันทึก Rate
                    </button>
                    <button type="button" id="btn-cancel-edit" onclick="resetRateForm()"
                            class="btn btn-secondary d-none">
                        <i class="fas fa-times mr-1"></i> ยกเลิกการแก้ไข
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- Rate List Card -->
    <div class="card">
        <div class="card-header d-flex justify-content-between align-items-center flex-wrap">
            <h3 class="card-title mb-0">
                <i class="fas fa-coins text-warning mr-1"></i>
                รายชื่อพนักงานและ Rate/วัน
                <span class="badge badge-info ml-2"><?= $pagination->totalCount ?> รายการ</span>
            </h3>
            <form method="get" action="<?= Url::to(['rates']) ?>" class="form-inline ml-auto mt-2 mt-sm-0">
                <input type="hidden" name="r" value="vehicle-usage/rates">
                <div class="input-group input-group-sm" style="width: 260px;">
                    <input type="text" name="q" value="<?= Html::encode($q ?? '') ?>" class="form-control"
                           placeholder="ค้นหาชื่อพนักงาน...">
                    <div class="input-group-append">
                        <button type="submit" class="btn btn-primary"><i class="fas fa-search"></i></button>
                        <?php if (!empty($q)): ?>
                            <a href="<?= Url::to(['rates']) ?>" class="btn btn-default" title="ล้างค้นหา"><i class="fas fa-times"></i></a>
                        <?php endif; ?>
                    </div>
                </div>
            </form>
        </div>
        <div class="card-body p-0">
            <?php if (empty($rates)): ?>
                <div class="p-4 text-center text-muted">ยังไม่มีข้อมูล Rate พนักงาน</div>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table table-bordered table-striped table-hover mb-0" id="rate-table">
                        <thead class="thead-light">
                            <tr>
                                <th class="text-center" style="width: 60px;">#</th>
                                <th>ชื่อพนักงาน</th>
                                <th class="text-right" style="width: 180px;">Rate/วัน (บาท)</th>
                                <th>หมายเหตุ</th>
                                <th class="text-center" style="width: 130px;">จัดการ</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($rates as $idx => $r): ?>
                                <tr class="rate-row">
                                    <td class="text-center"><?= $pagination->offset + $idx + 1 ?></td>
                                    <td class="font-weight-bold"><?= Html::encode($r->driver_name) ?></td>
                                    <td class="text-right">
                                        <span class="badge badge-success" style="font-size: 0.95rem; padding: 6px 10px;">
                                            <?= number_format((float)$r->daily_rate, 2) ?> ฿
                                        </span>
                                    </td>
                                    <td class="text-muted"><?= Html::encode($r->note ?: '-') ?></td>
                                    <td class="text-center">
                                        <button type="button"
                                                onclick="editRate(<?= $r->id ?>, <?= htmlspecialchars(json_encode($r->driver_name), ENT_QUOTES, 'UTF-8') ?>, <?= (float)$r->daily_rate ?>, <?= htmlspecialchars(json_encode((string)$r->note), ENT_QUOTES, 'UTF-8') ?>)"
                                                class="btn btn-xs btn-warning mr-1" title="แก้ไข">
                                            <i class="fas fa-edit"></i>
                                        </button>
                                        <form method="post" onsubmit="return confirm('ยืนยันลบข้อมูล Rate ของ <?= Html::encode($r->driver_name) ?> ?')" class="d-inline">
                                            <input type="hidden" name="action_type" value="delete">
                                            <input type="hidden" name="id" value="<?= $r->id ?>">
                                            <button type="submit" class="btn btn-xs btn-danger" title="ลบ">
                                                <i class="fas fa-trash"></i>
                                            </button>
                                        </form>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
        <?php if ($pagination->pageCount > 1): ?>
            <div class="card-footer d-flex justify-content-between align-items-center flex-wrap">
                <div class="text-muted small">
                    แสดง <?= $pagination->offset + 1 ?> - <?= min($pagination->offset + $pagination->limit, $pagination->totalCount) ?> จากทั้งหมด <?= $pagination->totalCount ?> รายการ
                </div>
                <div>
                    <?= LinkPager::widget([
                        'pagination' => $pagination,
                        'options' => ['class' => 'pagination pagination-sm mb-0'],
                    ]) ?>
                </div>
            </div>
        <?php endif; ?>
    </div>
</div>

<script>
function editRate(id, name, rate, note) {
    document.getElementById('rate-id').value = id;
    document.getElementById('rate-driver-name').value = name;
    document.getElementById('rate-daily-rate').value = rate;
    document.getElementById('rate-note').value = note || '';
    document.getElementById('rate-form-title').textContent = 'แก้ไข Rate พนักงาน: ' + name;
    document.getElementById('btn-cancel-edit').classList.remove('d-none');
    window.scrollTo({top: 0, behavior: 'smooth'});
}
function resetRateForm() {
    document.getElementById('rate-id').value = '';
    document.getElementById('rate-driver-name').value = '';
    document.getElementById('rate-daily-rate').value = '';
    document.getElementById('rate-note').value = '';
    document.getElementById('rate-form-title').textContent = 'เพิ่ม Rate จ่ายพนักงาน/วัน';
    document.getElementById('btn-cancel-edit').classList.add('d-none');
}
function filterRateRows() {
    var q = (document.getElementById('rate-search-input').value || '').trim().toLowerCase();
    var rows = document.querySelectorAll('#rate-table .rate-row');
    rows.forEach(function(tr) {
        var name = tr.getAttribute('data-name') || '';
        tr.style.display = (!q || name.indexOf(q) !== -1) ? '' : 'none';
    });
}
</script>
