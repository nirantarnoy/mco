<?php

use backend\models\Vehicle;
use yii\helpers\Html;

/** @var \yii\web\View $this */
/** @var \backend\models\Vehicle[] $vehicles */

$this->title = 'ข้อมูลรถยนต์';
?>

<div class="space-y-4">
    <!-- Add / Edit Form Card -->
    <div class="bg-white rounded-2xl shadow-sm border border-slate-200/80 p-4 sm:p-5">
        <h2 class="text-sm font-bold text-slate-800 mb-3 flex items-center gap-2">
            <i class="fa-solid fa-car-side text-blue-600"></i>
            <span id="veh-form-title">เพิ่มข้อมูลรถยนต์</span>
        </h2>
        <form method="post" class="space-y-3">
            <input type="hidden" name="action_type" value="save">
            <input type="hidden" name="id" id="veh-id" value="">
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <div>
                    <label class="block text-xs font-medium text-slate-600 mb-1">เลขทะเบียน <span class="text-rose-500">*</span></label>
                    <input type="text" name="license_plate" id="veh-license-plate" required placeholder="เช่น กข 1234 ระยอง"
                           class="w-full h-11 px-3.5 rounded-xl border border-slate-300 bg-slate-50/50 focus:bg-white focus:border-blue-500 outline-none text-sm font-semibold">
                </div>
                <div>
                    <label class="block text-xs font-medium text-slate-600 mb-1">Fuel Rate (บาท/กม.) <span class="text-rose-500">*</span></label>
                    <input type="number" step="0.01" min="0" name="fuel_rate" id="veh-fuel-rate" required placeholder="เช่น 3.50"
                           class="w-full h-11 px-3.5 rounded-xl border border-slate-300 bg-slate-50/50 focus:bg-white focus:border-blue-500 outline-none text-sm font-semibold text-right">
                </div>
            </div>
            <div class="grid grid-cols-2 sm:grid-cols-3 gap-3">
                <div>
                    <label class="block text-xs font-medium text-slate-600 mb-1">ยี่ห้อ</label>
                    <input type="text" name="brand" id="veh-brand" placeholder="เช่น Toyota, Isuzu"
                           class="w-full h-11 px-3.5 rounded-xl border border-slate-300 bg-slate-50/50 focus:bg-white focus:border-blue-500 outline-none text-sm">
                </div>
                <div>
                    <label class="block text-xs font-medium text-slate-600 mb-1">รุ่น</label>
                    <input type="text" name="model" id="veh-model" placeholder="เช่น Revo, D-Max"
                           class="w-full h-11 px-3.5 rounded-xl border border-slate-300 bg-slate-50/50 focus:bg-white focus:border-blue-500 outline-none text-sm">
                </div>
                <div class="col-span-2 sm:col-span-1">
                    <label class="block text-xs font-medium text-slate-600 mb-1">สถานะ</label>
                    <select name="status" id="veh-status"
                            class="w-full h-11 px-3 rounded-xl border border-slate-300 bg-slate-50/50 focus:bg-white focus:border-blue-500 outline-none text-sm">
                        <option value="1">ใช้งาน</option>
                        <option value="0">ไม่ใช้งาน</option>
                    </select>
                </div>
            </div>
            <div class="flex items-center gap-2 pt-1">
                <button type="submit" class="flex-1 h-11 rounded-xl bg-blue-600 hover:bg-blue-700 text-white text-sm font-semibold flex items-center justify-center gap-1.5 transition">
                    <i class="fa-solid fa-save"></i> บันทึกข้อมูลรถ
                </button>
                <button type="button" id="btn-cancel-veh" onclick="resetVehForm()" class="hidden h-11 px-4 rounded-xl bg-slate-200 text-slate-700 text-sm font-medium">
                    ยกเลิก
                </button>
            </div>
        </form>
    </div>

    <!-- Vehicle List -->
    <div class="bg-white rounded-2xl shadow-sm border border-slate-200/80 overflow-hidden">
        <div class="px-4 py-3 border-b border-slate-100 flex items-center justify-between">
            <h3 class="text-sm font-bold text-slate-800">รายการรถยนต์ทั้งหมด</h3>
            <span class="text-xs text-slate-400"><?= count($vehicles) ?> คัน</span>
        </div>
        <?php if (empty($vehicles)): ?>
            <div class="p-8 text-center text-sm text-slate-400">ยังไม่มีข้อมูลรถยนต์</div>
        <?php else: ?>
            <div class="divide-y divide-slate-100">
                <?php foreach ($vehicles as $v): ?>
                    <div class="px-4 py-3 flex items-center justify-between gap-2 hover:bg-slate-50/60">
                        <div class="min-w-0">
                            <div class="flex items-center gap-2 flex-wrap">
                                <span class="text-sm font-bold text-slate-800"><?= Html::encode($v->license_plate) ?></span>
                                <?php if ($v->status != Vehicle::STATUS_ACTIVE): ?>
                                    <span class="px-1.5 py-0.5 rounded-full text-[10px] font-medium bg-slate-200 text-slate-600">ปิดใช้งาน</span>
                                <?php endif; ?>
                            </div>
                            <?php $sub = trim($v->brand . ' ' . $v->model); ?>
                            <?php if ($sub !== ''): ?>
                                <div class="text-xs text-slate-500 truncate"><?= Html::encode($sub) ?></div>
                            <?php endif; ?>
                            <?php
                            $vPlans = $plansByVehicle[$v->id] ?? [];
                            if (!empty($vPlans)):
                                $alertPlans = array_filter($vPlans, function ($p) { return $p['level'] !== 'ok'; });
                            ?>
                                <div class="mt-1.5 flex flex-wrap gap-1">
                                    <?php if (!empty($alertPlans)): ?>
                                        <?php foreach ($alertPlans as $ap): ?>
                                            <a href="<?= \yii\helpers\Url::to(['/vehicle-maintenance/dashboard', 'vehicle_id' => $v->id]) ?>"
                                               class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10px] font-semibold <?= $ap['level'] === 'overdue' ? 'bg-rose-100 text-rose-700 border border-rose-200' : 'bg-amber-100 text-amber-800 border border-amber-200' ?>">
                                                <i class="fa-solid fa-bell text-[9px]"></i>
                                                <?= Html::encode($ap['plan']->plan_name . ': ' . implode(', ', $ap['messages'])) ?>
                                            </a>
                                        <?php endforeach; ?>
                                    <?php else: ?>
                                        <a href="<?= \yii\helpers\Url::to(['/vehicle-maintenance/dashboard', 'vehicle_id' => $v->id]) ?>"
                                           class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10px] font-medium bg-emerald-50 text-emerald-700 border border-emerald-200">
                                            <i class="fa-solid fa-calendar-check text-[9px]"></i>
                                            แผนบำรุงรักษา <?= count($vPlans) ?> แผน (ปกติ)
                                        </a>
                                    <?php endif; ?>
                                </div>
                            <?php endif; ?>
                        </div>
                        <div class="flex items-center gap-2 flex-shrink-0">
                            <span class="text-xs sm:text-sm font-bold text-blue-700 bg-blue-50 px-2.5 py-1 rounded-lg">
                                <?= number_format((float)$v->fuel_rate, 2) ?> ฿/กม.
                            </span>
                            <button type="button"
                                    onclick="editVeh(<?= $v->id ?>, <?= htmlspecialchars(json_encode($v->license_plate), ENT_QUOTES, 'UTF-8') ?>, <?= htmlspecialchars(json_encode((string)$v->brand), ENT_QUOTES, 'UTF-8') ?>, <?= htmlspecialchars(json_encode((string)$v->model), ENT_QUOTES, 'UTF-8') ?>, <?= (float)$v->fuel_rate ?>, <?= (int)$v->status ?>)"
                                    class="w-8 h-8 rounded-lg bg-amber-50 text-amber-600 hover:bg-amber-100 flex items-center justify-center text-xs">
                                <i class="fa-solid fa-pen"></i>
                            </button>
                            <form method="post" onsubmit="var f=this; showAppConfirm({type:'error',title:'ยืนยันการลบรถยนต์',message:'ยืนยันลบรถยนต์คันนี้ใช่หรือไม่?',okText:'ลบรถยนต์',onConfirm:function(){f.submit();}}); return false;" class="inline">
                                <input type="hidden" name="action_type" value="delete">
                                <input type="hidden" name="id" value="<?= $v->id ?>">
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
function editVeh(id, plate, brand, model, fuelRate, status) {
    document.getElementById('veh-id').value = id;
    document.getElementById('veh-license-plate').value = plate;
    document.getElementById('veh-brand').value = brand;
    document.getElementById('veh-model').value = model;
    document.getElementById('veh-fuel-rate').value = fuelRate;
    document.getElementById('veh-status').value = status;
    document.getElementById('veh-form-title').textContent = 'แก้ไขข้อมูลรถ: ' + plate;
    document.getElementById('btn-cancel-veh').classList.remove('hidden');
    window.scrollTo({top: 0, behavior: 'smooth'});
}
function resetVehForm() {
    document.getElementById('veh-id').value = '';
    document.getElementById('veh-license-plate').value = '';
    document.getElementById('veh-brand').value = '';
    document.getElementById('veh-model').value = '';
    document.getElementById('veh-fuel-rate').value = '';
    document.getElementById('veh-status').value = '1';
    document.getElementById('veh-form-title').textContent = 'เพิ่มข้อมูลรถยนต์';
    document.getElementById('btn-cancel-veh').classList.add('hidden');
}
</script>
