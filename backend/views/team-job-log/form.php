<?php

use yii\helpers\Html;
use yii\helpers\Url;

/* @var $this yii\web\View */
/* @var $driverRates backend\models\VehicleDriverRate[] */
/* @var $jobs backend\models\Job[] */
/* @var $vehicle_usage_id int|null */
/* @var $prefillDate string */
/* @var $prefillJob string */
/* @var $prefillStart string */
/* @var $prefillEnd string */
/* @var $prefillMembers array */

$this->title = 'บันทึกชั่วโมงหน้างานรายทีม (เมนู 02)';
$initialRows = !empty($prefillMembers) ? $prefillMembers : [''];
?>

<form method="post" class="space-y-4 pb-6">
    <input type="hidden" name="<?= Yii::$app->request->csrfParam ?>" value="<?= Yii::$app->request->csrfToken ?>">
    <input type="hidden" name="vehicle_usage_id" value="<?= Html::encode($vehicle_usage_id) ?>">

    <div class="flex items-center justify-between">
        <h2 class="text-lg font-bold text-slate-800 flex items-center gap-2">
            <i class="fa-solid fa-users-gear text-blue-600"></i> ลงชั่วโมงหน้างานรายทีม
        </h2>
        <a href="<?= Url::to(['team-job-log/index']) ?>" class="text-xs text-slate-600 font-medium">
            <i class="fa-solid fa-arrow-left mr-1"></i>กลับรายการ
        </a>
    </div>

    <div class="bg-white rounded-2xl border border-slate-200 p-4 space-y-3">
        <div>
            <label class="block text-xs font-medium text-slate-600 mb-1">วันที่ทำงาน *</label>
            <input type="date" name="work_date" required value="<?= Html::encode($prefillDate) ?>"
                   class="w-full h-11 px-3 rounded-xl border border-slate-300 bg-slate-50/50 text-sm">
        </div>
        <p class="text-[11px] text-slate-500">
            <i class="fa-solid fa-circle-info text-blue-500 mr-1"></i>
            บันทึกให้สมาชิกในทีมพร้อมกันครั้งเดียว ระบบจะคำนวณชั่วโมงปกติ/OT และตรวจช่วงเวลาซ้อนให้อัตโนมัติ จากนั้นแต่ละคนสามารถกดยืนยันหรือทักท้วงได้
        </p>
    </div>

    <!-- Dynamic Team Member Rows -->
    <div id="team-rows-container" class="space-y-3">
        <?php foreach ($initialRows as $idx => $mName): ?>
            <div class="team-row bg-white rounded-2xl border border-slate-200 p-3.5 space-y-2.5 shadow-sm">
                <div class="flex items-center justify-between">
                    <span class="text-xs font-bold text-blue-700">สมาชิกคนที่ <?= $idx + 1 ?></span>
                    <?php if ($idx > 0): ?>
                        <button type="button" onclick="this.closest('.team-row').remove()" class="text-xs text-rose-500"><i class="fa-solid fa-times"></i> ลบ</button>
                    <?php endif; ?>
                </div>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
                    <div>
                        <label class="block text-[11px] text-slate-500 mb-0.5">ชื่อพนักงาน *</label>
                        <input type="text" list="member-list" name="rows[<?= $idx ?>][member_name]" value="<?= Html::encode($mName) ?>" required placeholder="เลือกหรือพิมพ์ชื่อ..."
                               class="w-full h-10 px-3 rounded-xl border border-slate-300 text-xs">
                    </div>
                    <div>
                        <label class="block text-[11px] text-slate-500 mb-0.5">เลขที่ Job *</label>
                        <input type="text" list="job-list" name="rows[<?= $idx ?>][job_no]" value="<?= Html::encode($prefillJob) ?>" required placeholder="เช่น RY-QT26-000103"
                               class="w-full h-10 px-3 rounded-xl border border-slate-300 text-xs">
                    </div>
                </div>
                <div class="grid grid-cols-4 gap-2">
                    <div>
                        <label class="block text-[11px] text-slate-500 mb-0.5">เวลาเริ่ม</label>
                        <input type="time" name="rows[<?= $idx ?>][start_time]" value="<?= Html::encode($prefillStart) ?>" required class="w-full h-10 px-2 rounded-xl border border-slate-300 text-xs">
                    </div>
                    <div>
                        <label class="block text-[11px] text-slate-500 mb-0.5">เวลาสิ้นสุด</label>
                        <input type="time" name="rows[<?= $idx ?>][end_time]" value="<?= Html::encode($prefillEnd) ?>" required class="w-full h-10 px-2 rounded-xl border border-slate-300 text-xs">
                    </div>
                    <div>
                        <label class="block text-[11px] text-slate-500 mb-0.5">ชม.ปกติ (ว่าง=อัตโนมัติ)</label>
                        <input type="number" step="0.5" min="0" name="rows[<?= $idx ?>][normal_hours]" placeholder="auto" class="w-full h-10 px-2 rounded-xl border border-slate-300 text-xs text-right">
                    </div>
                    <div>
                        <label class="block text-[11px] text-slate-500 mb-0.5">OT (ชม.)</label>
                        <input type="number" step="0.5" min="0" name="rows[<?= $idx ?>][ot_hours]" placeholder="auto" class="w-full h-10 px-2 rounded-xl border border-slate-300 text-xs text-right">
                    </div>
                </div>
                <input type="text" name="rows[<?= $idx ?>][note]" placeholder="หมายเหตุ (ถ้ามี)" class="w-full h-9 px-3 rounded-xl border border-slate-200 text-xs">
            </div>
        <?php endforeach; ?>
    </div>

    <datalist id="member-list">
        <?php foreach ($driverRates as $dr): ?>
            <option value="<?= Html::encode($dr->driver_name) ?>">
        <?php endforeach; ?>
    </datalist>
    <datalist id="job-list">
        <?php foreach ($jobs as $j): ?>
            <option value="<?= Html::encode($j->job_no) ?>">
        <?php endforeach; ?>
    </datalist>

    <button type="button" onclick="addTeamRow()" class="w-full h-11 rounded-xl border-2 border-dashed border-blue-300 text-blue-700 font-semibold text-xs hover:bg-blue-50 transition">
        <i class="fa-solid fa-user-plus mr-1"></i> เพิ่มสมาชิกในทีมอีกคน
    </button>

    <button type="submit" class="w-full h-12 rounded-2xl bg-blue-600 hover:bg-blue-700 text-white font-bold text-sm shadow-md transition">
        <i class="fa-solid fa-save mr-1.5"></i> บันทึกชั่วโมงหน้างานทั้งหมด
    </button>
</form>

<script>
let teamRowIdx = <?= count($initialRows) ?>;
const defaultJob = <?= json_encode($prefillJob) ?>;
const defaultStart = <?= json_encode($prefillStart) ?>;
const defaultEnd = <?= json_encode($prefillEnd) ?>;

function addTeamRow() {
    const c = document.getElementById('team-rows-container');
    const div = document.createElement('div');
    div.className = 'team-row bg-white rounded-2xl border border-slate-200 p-3.5 space-y-2.5 shadow-sm';
    div.innerHTML =
        '<div class="flex items-center justify-between">' +
            '<span class="text-xs font-bold text-blue-700">สมาชิกคนที่ ' + (teamRowIdx + 1) + '</span>' +
            '<button type="button" onclick="this.closest(\'.team-row\').remove()" class="text-xs text-rose-500"><i class="fa-solid fa-times"></i> ลบ</button>' +
        '</div>' +
        '<div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">' +
            '<div><label class="block text-[11px] text-slate-500 mb-0.5">ชื่อพนักงาน *</label>' +
            '<input type="text" list="member-list" name="rows[' + teamRowIdx + '][member_name]" required placeholder="เลือกหรือพิมพ์ชื่อ..." class="w-full h-10 px-3 rounded-xl border border-slate-300 text-xs"></div>' +
            '<div><label class="block text-[11px] text-slate-500 mb-0.5">เลขที่ Job *</label>' +
            '<input type="text" list="job-list" name="rows[' + teamRowIdx + '][job_no]" value="' + defaultJob + '" required placeholder="เช่น RY-QT26-000103" class="w-full h-10 px-3 rounded-xl border border-slate-300 text-xs"></div>' +
        '</div>' +
        '<div class="grid grid-cols-4 gap-2">' +
            '<div><label class="block text-[11px] text-slate-500 mb-0.5">เวลาเริ่ม</label><input type="time" name="rows[' + teamRowIdx + '][start_time]" value="' + defaultStart + '" required class="w-full h-10 px-2 rounded-xl border border-slate-300 text-xs"></div>' +
            '<div><label class="block text-[11px] text-slate-500 mb-0.5">เวลาสิ้นสุด</label><input type="time" name="rows[' + teamRowIdx + '][end_time]" value="' + defaultEnd + '" required class="w-full h-10 px-2 rounded-xl border border-slate-300 text-xs"></div>' +
            '<div><label class="block text-[11px] text-slate-500 mb-0.5">ชม.ปกติ</label><input type="number" step="0.5" min="0" name="rows[' + teamRowIdx + '][normal_hours]" placeholder="auto" class="w-full h-10 px-2 rounded-xl border border-slate-300 text-xs text-right"></div>' +
            '<div><label class="block text-[11px] text-slate-500 mb-0.5">OT (ชม.)</label><input type="number" step="0.5" min="0" name="rows[' + teamRowIdx + '][ot_hours]" placeholder="auto" class="w-full h-10 px-2 rounded-xl border border-slate-300 text-xs text-right"></div>' +
        '</div>' +
        '<input type="text" name="rows[' + teamRowIdx + '][note]" placeholder="หมายเหตุ (ถ้ามี)" class="w-full h-9 px-3 rounded-xl border border-slate-200 text-xs">';
    c.appendChild(div);
    teamRowIdx++;
}
</script>
