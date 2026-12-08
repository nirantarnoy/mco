<?php

use yii\helpers\Html;

/** @var \yii\web\View $this */
/** @var \backend\models\VehicleDriverRate[] $rates */

$this->title = 'Rate จ่ายพนักงาน/วัน';
?>

<div class="space-y-4">
    <!-- Add / Edit Form Card -->
    <div class="bg-white rounded-2xl shadow-sm border border-slate-200/80 p-4 sm:p-5">
        <h2 class="text-sm font-bold text-slate-800 mb-3 flex items-center gap-2">
            <i class="fa-solid fa-user-plus text-blue-600"></i>
            <span id="rate-form-title">เพิ่ม Rate จ่ายพนักงาน/วัน</span>
        </h2>
        <form method="post" class="space-y-3">
            <input type="hidden" name="action_type" value="save">
            <input type="hidden" name="id" id="rate-id" value="">
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <div>
                    <label class="block text-xs font-medium text-slate-600 mb-1">ชื่อพนักงาน <span class="text-rose-500">*</span></label>
                    <input type="text" name="driver_name" id="rate-driver-name" required placeholder="เช่น เจตริน, อนุจิตร"
                           class="w-full h-11 px-3.5 rounded-xl border border-slate-300 bg-slate-50/50 focus:bg-white focus:border-blue-500 outline-none text-sm">
                </div>
                <div>
                    <label class="block text-xs font-medium text-slate-600 mb-1">Rate/วัน (บาท) <span class="text-rose-500">*</span></label>
                    <input type="number" step="0.01" min="0" name="daily_rate" id="rate-daily-rate" required placeholder="เช่น 2000"
                           class="w-full h-11 px-3.5 rounded-xl border border-slate-300 bg-slate-50/50 focus:bg-white focus:border-blue-500 outline-none text-sm font-semibold text-right">
                </div>
            </div>
            <div class="flex items-center gap-2">
                <button type="submit" class="flex-1 h-11 rounded-xl bg-blue-600 hover:bg-blue-700 text-white text-sm font-semibold flex items-center justify-center gap-1.5 transition">
                    <i class="fa-solid fa-save"></i> บันทึก Rate
                </button>
                <button type="button" id="btn-cancel-edit" onclick="resetRateForm()" class="hidden h-11 px-4 rounded-xl bg-slate-200 text-slate-700 text-sm font-medium">
                    ยกเลิก
                </button>
            </div>
        </form>
    </div>

    <!-- Rate List -->
    <div class="bg-white rounded-2xl shadow-sm border border-slate-200/80 overflow-hidden">
        <div class="px-4 py-3 border-b border-slate-100 flex items-center justify-between">
            <h3 class="text-sm font-bold text-slate-800">รายชื่อพนักงานและ Rate/วัน</h3>
            <span class="text-xs text-slate-400"><?= count($rates) ?> รายการ</span>
        </div>
        <?php if (empty($rates)): ?>
            <div class="p-8 text-center text-sm text-slate-400">ยังไม่มีข้อมูล Rate พนักงาน</div>
        <?php else: ?>
            <div class="divide-y divide-slate-100">
                <?php foreach ($rates as $r): ?>
                    <div class="px-4 py-3 flex items-center justify-between gap-2 hover:bg-slate-50/60">
                        <div>
                            <div class="text-sm font-semibold text-slate-800"><?= Html::encode($r->driver_name) ?></div>
                            <?php if (!empty($r->note)): ?>
                                <div class="text-[11px] text-slate-400"><?= Html::encode($r->note) ?></div>
                            <?php endif; ?>
                        </div>
                        <div class="flex items-center gap-2.5">
                            <span class="text-sm font-bold text-emerald-700 bg-emerald-50 px-2.5 py-1 rounded-lg">
                                <?= number_format((float)$r->daily_rate, 0) ?> ฿/วัน
                            </span>
                            <button type="button"
                                    onclick="editRate(<?= $r->id ?>, <?= htmlspecialchars(json_encode($r->driver_name), ENT_QUOTES, 'UTF-8') ?>, <?= (float)$r->daily_rate ?>)"
                                    class="w-8 h-8 rounded-lg bg-amber-50 text-amber-600 hover:bg-amber-100 flex items-center justify-center text-xs">
                                <i class="fa-solid fa-pen"></i>
                            </button>
                            <form method="post" onsubmit="return confirm('ยืนยันลบข้อมูลนี้?')" class="inline">
                                <input type="hidden" name="action_type" value="delete">
                                <input type="hidden" name="id" value="<?= $r->id ?>">
                                <button type="submit" class="w-8 h-8 rounded-lg bg-rose-50 text-rose-600 hover:bg-rose-100 flex items-center justify-center text-xs">
                                    <i class="fa-solid fa-trash"></i>
                                </button>
                            </form>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</div>

<script>
function editRate(id, name, rate) {
    document.getElementById('rate-id').value = id;
    document.getElementById('rate-driver-name').value = name;
    document.getElementById('rate-daily-rate').value = rate;
    document.getElementById('rate-form-title').textContent = 'แก้ไข Rate พนักงาน: ' + name;
    document.getElementById('btn-cancel-edit').classList.remove('hidden');
    window.scrollTo({top: 0, behavior: 'smooth'});
}
function resetRateForm() {
    document.getElementById('rate-id').value = '';
    document.getElementById('rate-driver-name').value = '';
    document.getElementById('rate-daily-rate').value = '';
    document.getElementById('rate-form-title').textContent = 'เพิ่ม Rate จ่ายพนักงาน/วัน';
    document.getElementById('btn-cancel-edit').classList.add('hidden');
}
</script>
