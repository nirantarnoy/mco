<?php

use yii\helpers\Html;
use yii\helpers\Url;
use backend\models\VehicleMaintenance;

/* @var $this yii\web\View */
/* @var $model VehicleMaintenance */
/* @var $vehicles backend\models\Vehicle[] */
/* @var $latestMileages array */

$this->title = $model->isNewRecord ? 'แจ้งซ่อมรถ / บันทึกเช็คระยะ' : 'แก้ไขข้อมูลการซ่อมรถ';
?>

<form method="post" enctype="multipart/form-data" class="space-y-4 pb-6">
    <input type="hidden" name="<?= Yii::$app->request->csrfParam ?>" value="<?= Yii::$app->request->csrfToken ?>">

    <div class="flex items-center justify-between">
        <h2 class="text-lg font-bold text-slate-800 flex items-center gap-2">
            <i class="fa-solid fa-wrench text-amber-600"></i> <?= Html::encode($this->title) ?>
        </h2>
        <a href="<?= Url::to(['vehicle-maintenance/index']) ?>" class="text-xs text-slate-600 hover:text-slate-900 font-medium">
            <i class="fa-solid fa-arrow-left mr-1"></i>กลับรายการ
        </a>
    </div>

    <!-- Section 1: รถ & อาการ -->
    <div class="bg-white rounded-2xl shadow-sm border border-slate-200/80 p-4 space-y-3.5">
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
            <div>
                <label class="block text-xs font-medium text-slate-600 mb-1">ทะเบียนรถ *</label>
                <select name="VehicleMaintenance[vehicle_id]" id="vm-vehicle-id" required
                        class="w-full h-11 px-3 rounded-xl border border-slate-300 bg-slate-50/50 text-sm">
                    <option value="">-- เลือกรถ --</option>
                    <?php foreach ($vehicles as $v): ?>
                        <option value="<?= $v->id ?>" <?= $model->vehicle_id == $v->id ? 'selected' : '' ?>>
                            <?= Html::encode($v->license_plate . ($v->brand ? ' (' . $v->brand . ')' : '')) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div>
                <label class="block text-xs font-medium text-slate-600 mb-1">วันที่แจ้ง / ส่งซ่อม *</label>
                <input type="date" name="VehicleMaintenance[report_date]" required value="<?= Html::encode($model->report_date) ?>"
                       class="w-full h-11 px-3 rounded-xl border border-slate-300 bg-slate-50/50 text-sm">
            </div>
        </div>

        <div class="grid grid-cols-2 gap-3">
            <div>
                <label class="block text-xs font-medium text-slate-600 mb-1">เลขไมล์ขณะส่งซ่อม (กม.)</label>
                <input type="number" step="0.1" min="0" name="VehicleMaintenance[current_mileage]" id="vm-current-mileage"
                       value="<?= Html::encode($model->current_mileage) ?>" placeholder="เช่น 310000"
                       class="w-full h-11 px-3 rounded-xl border border-slate-300 bg-slate-50/50 text-sm text-right">
            </div>
            <div>
                <label class="block text-xs font-medium text-slate-600 mb-1">สถานะการซ่อม</label>
                <select name="VehicleMaintenance[status]" class="w-full h-11 px-3 rounded-xl border border-slate-300 bg-slate-50/50 text-sm">
                    <option value="1" <?= (int)$model->status === 1 ? 'selected' : '' ?>>กำลังซ่อม / แจ้งซ่อม</option>
                    <option value="2" <?= (int)$model->status === 2 ? 'selected' : '' ?>>ซ่อมเสร็จแล้ว</option>
                </select>
            </div>
        </div>

        <div>
            <label class="block text-xs font-medium text-slate-600 mb-1">อาการ / สาเหตุที่แจ้งซ่อม *</label>
            <textarea name="VehicleMaintenance[symptom]" rows="2" required placeholder="เช่น เปลี่ยนถ่ายน้ำมันเครื่อง, เบรคดัง, แอร์ไม่เย็น..."
                      class="w-full p-3 rounded-xl border border-slate-300 bg-slate-50/50 text-sm"><?= Html::encode($model->symptom) ?></textarea>
        </div>

        <div>
            <label class="block text-xs font-medium text-slate-600 mb-1">รายละเอียดงานที่ทำ / ชื่ออู่หรือศูนย์บริการ</label>
            <textarea name="VehicleMaintenance[work_done]" rows="2" placeholder="ระบุรายการซ่อมหรือชื่ออู่..."
                      class="w-full p-3 rounded-xl border border-slate-300 bg-slate-50/50 text-sm"><?= Html::encode($model->work_done) ?></textarea>
        </div>
    </div>

    <!-- Section 2: ค่าใช้จ่าย & รูปถ่าย -->
    <div class="bg-white rounded-2xl shadow-sm border border-slate-200/80 p-4 space-y-3.5">
        <div class="grid grid-cols-3 gap-2.5">
            <div>
                <label class="block text-[11px] font-medium text-slate-600 mb-1">ค่าอะไหล่ (บาท)</label>
                <input type="number" step="0.01" min="0" name="VehicleMaintenance[parts_cost]" id="vm-parts-cost"
                       value="<?= Html::encode($model->parts_cost) ?>" oninput="recalcVmTotal()"
                       class="w-full h-11 px-2.5 rounded-xl border border-slate-300 text-sm text-right">
            </div>
            <div>
                <label class="block text-[11px] font-medium text-slate-600 mb-1">ค่าแรงซ่อม (บาท)</label>
                <input type="number" step="0.01" min="0" name="VehicleMaintenance[labor_cost]" id="vm-labor-cost"
                       value="<?= Html::encode($model->labor_cost) ?>" oninput="recalcVmTotal()"
                       class="w-full h-11 px-2.5 rounded-xl border border-slate-300 text-sm text-right">
            </div>
            <div>
                <label class="block text-[11px] font-medium text-slate-600 mb-1">รวมค่าซ่อม</label>
                <input type="text" id="vm-total-display" readonly value="<?= number_format((float)$model->total_cost, 2) ?>"
                       class="w-full h-11 px-2.5 rounded-xl border border-slate-200 bg-slate-100 text-sm font-bold text-right text-amber-700">
            </div>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
            <div>
                <label class="block text-xs font-medium text-slate-600 mb-1"><i class="fa-solid fa-camera mr-1"></i>รูปภาพอาการ / จุดที่เสีย</label>
                <input type="file" name="symptom_photo_file" accept="image/*" capture="environment"
                       class="w-full text-xs file:mr-2 file:py-2 file:px-3 file:rounded-lg file:border-0 file:bg-blue-50 file:text-blue-700 file:font-semibold">
            </div>
            <div>
                <label class="block text-xs font-medium text-slate-600 mb-1"><i class="fa-solid fa-receipt mr-1"></i>รูปถ่ายบิลค่าซ่อม</label>
                <input type="file" name="bill_photo_file" accept="image/*" capture="environment"
                       class="w-full text-xs file:mr-2 file:py-2 file:px-3 file:rounded-lg file:border-0 file:bg-emerald-50 file:text-emerald-700 file:font-semibold">
            </div>
        </div>
    </div>

    <!-- Section 3: ตั้งเตือนเช็คระยะครั้งถัดไป -->
    <div class="bg-white rounded-2xl shadow-sm border border-slate-200/80 p-4 space-y-3">
        <div class="text-xs font-bold text-slate-700"><i class="fa-solid fa-bell text-blue-600 mr-1"></i>ตั้งเตือนซ่อม / เช็คระยะครั้งถัดไป</div>
        <div class="grid grid-cols-3 gap-2">
            <label class="flex items-center gap-1.5 text-xs bg-slate-50 p-2.5 rounded-xl border border-slate-200 cursor-pointer">
                <input type="radio" name="VehicleMaintenance[reminder_type]" value="none" onchange="toggleReminderFields()" <?= $model->reminder_type === 'none' ? 'checked' : '' ?>>
                <span>ไม่เตือน</span>
            </label>
            <label class="flex items-center gap-1.5 text-xs bg-slate-50 p-2.5 rounded-xl border border-slate-200 cursor-pointer">
                <input type="radio" name="VehicleMaintenance[reminder_type]" value="mileage" onchange="toggleReminderFields()" <?= $model->reminder_type === 'mileage' ? 'checked' : '' ?>>
                <span>ตามเลขไมล์</span>
            </label>
            <label class="flex items-center gap-1.5 text-xs bg-slate-50 p-2.5 rounded-xl border border-slate-200 cursor-pointer">
                <input type="radio" name="VehicleMaintenance[reminder_type]" value="date" onchange="toggleReminderFields()" <?= $model->reminder_type === 'date' ? 'checked' : '' ?>>
                <span>ตามวันที่</span>
            </label>
        </div>

        <div id="rem-mileage-wrap" class="<?= $model->reminder_type === 'mileage' ? '' : 'hidden' ?>">
            <label class="block text-xs font-medium text-slate-600 mb-1">เตือนเมื่อถึงเลขไมล์ (กม.)</label>
            <input type="number" step="1" min="0" name="VehicleMaintenance[next_reminder_mileage]" value="<?= Html::encode($model->next_reminder_mileage) ?>"
                   placeholder="เช่น 320000" class="w-full h-11 px-3 rounded-xl border border-blue-300 text-sm text-right">
        </div>

        <div id="rem-date-wrap" class="<?= $model->reminder_type === 'date' ? '' : 'hidden' ?>">
            <label class="block text-xs font-medium text-slate-600 mb-1">เตือนเมื่อถึงวันที่</label>
            <input type="date" name="VehicleMaintenance[next_reminder_date]" value="<?= Html::encode($model->next_reminder_date) ?>"
                   class="w-full h-11 px-3 rounded-xl border border-blue-300 text-sm">
        </div>
    </div>

    <button type="submit" class="w-full h-12 rounded-2xl bg-amber-600 hover:bg-amber-700 text-white font-bold text-sm shadow-md transition">
        <i class="fa-solid fa-save mr-1.5"></i> บันทึกข้อมูลการซ่อมรถ
    </button>
</form>

<script>
const vmLatestMileages = <?= json_encode($latestMileages) ?>;
document.getElementById('vm-vehicle-id').addEventListener('change', function() {
    const mInp = document.getElementById('vm-current-mileage');
    if (mInp && !mInp.value && vmLatestMileages[this.value]) {
        mInp.value = vmLatestMileages[this.value];
    }
});

function recalcVmTotal() {
    const p = parseFloat(document.getElementById('vm-parts-cost').value) || 0;
    const l = parseFloat(document.getElementById('vm-labor-cost').value) || 0;
    document.getElementById('vm-total-display').value = (p + l).toLocaleString('en-US', {minimumFractionDigits: 2, maximumFractionDigits: 2});
}

function toggleReminderFields() {
    const val = document.querySelector('input[name="VehicleMaintenance[reminder_type]"]:checked')?.value || 'none';
    document.getElementById('rem-mileage-wrap').classList.toggle('hidden', val !== 'mileage');
    document.getElementById('rem-date-wrap').classList.toggle('hidden', val !== 'date');
}
</script>
