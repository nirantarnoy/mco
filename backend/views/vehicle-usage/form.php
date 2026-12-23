<?php

use yii\helpers\Html;
use yii\helpers\Url;

/** @var \yii\web\View $this */
/** @var \backend\models\VehicleUsage $model */
/** @var \backend\models\Vehicle[] $vehicles */
/** @var \backend\models\VehicleDriverRate[] $driverRates */
/** @var array $lastMileages */

$this->title = $model->isNewRecord ? 'บันทึกการใช้รถใหม่' : 'แก้ไข / คืนรถ';

$vehicleDataJs = [];
foreach ($vehicles as $v) {
    $vehicleDataJs[$v->id] = [
        'fuel_rate' => (float)$v->fuel_rate,
        'last_mileage' => $lastMileages[$v->id] ?? 0,
        'label' => $v->getDisplayName(),
    ];
}
$driverDataJs = [];
foreach ($driverRates as $dr) {
    $driverDataJs[$dr->id] = [
        'name' => $dr->driver_name,
        'daily_rate' => (float)$dr->daily_rate,
    ];
}
$deletePhotoUrl = Url::to(['vehicle-usage/delete-photo']);
$_vuUserRec = !Yii::$app->user->isGuest ? \backend\models\User::findOne(Yii::$app->user->id) : null;
$isAdminUser = !Yii::$app->user->isGuest && (\backend\models\User::isUserAdmin(Yii::$app->user->id) || ($_vuUserRec && (int)$_vuUserRec->user_group_id === 1));
?>

<form id="vehicle-usage-form" method="post" enctype="multipart/form-data" class="space-y-4">
    <?php if ($model->hasErrors()): ?>
        <div class="rounded-2xl bg-rose-50 border border-rose-300 p-3.5 text-rose-800 text-xs space-y-1">
            <div class="font-bold flex items-center gap-1.5"><i class="fa-solid fa-circle-exclamation"></i> กรุณาตรวจสอบข้อมูลก่อนบันทึก:</div>
            <ul class="list-disc pl-5 space-y-0.5">
                <?php foreach ($model->getFirstErrors() as $err): ?>
                    <li><?= Html::encode($err) ?></li>
                <?php endforeach; ?>
            </ul>
        </div>
    <?php endif; ?>
    <!-- Top Banner Card (Google Form Style Accent) -->
    <div class="bg-white rounded-2xl shadow-sm border border-slate-200/80 overflow-hidden">
        <div class="h-2 bg-gradient-to-r from-blue-600 via-indigo-600 to-cyan-500"></div>
        <div class="p-4 sm:p-5">
            <h1 class="text-lg font-bold text-slate-900 flex items-center gap-2">
                <i class="fa-solid fa-clipboard-list text-blue-600"></i>
                <?= $model->isNewRecord ? 'แบบฟอร์มบันทึกการใช้รถยนต์ประจำวัน' : 'อัปเดต / บันทึกคืนรถยนต์' ?>
            </h1>
            <p class="text-xs text-slate-500 mt-1">กรอกข้อมูลการออกรถ ถ่ายรูปเลขไมล์หรือสลิปแนบได้ทันทีจากมือถือ</p>
        </div>
    </div>

    <!-- Section 1: วันที่ & รถยนต์ & พนักงาน -->
    <div class="bg-white rounded-2xl shadow-sm border border-slate-200/80 p-4 sm:p-5 space-y-4">
        <div class="flex items-center gap-2 text-sm font-semibold text-slate-800 border-b border-slate-100 pb-2.5">
            <span class="w-6 h-6 rounded-full bg-blue-100 text-blue-700 flex items-center justify-center text-xs font-bold">1</span>
            <span>ข้อมูลรถและผู้ใช้งาน</span>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
            <div>
                <label class="block text-xs font-medium text-slate-600 mb-1">วันที่ใช้รถ <span class="text-rose-500">*</span></label>
                <input type="date" name="VehicleUsage[usage_date]" value="<?= Html::encode($model->usage_date) ?>" required
                       class="w-full h-12 px-3.5 rounded-xl border border-slate-300 bg-slate-50/50 focus:bg-white focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 outline-none text-sm transition">
            </div>
            <div>
                <label class="block text-xs font-medium text-slate-600 mb-1">รถยนต์ <span class="text-rose-500">*</span></label>
                <select name="VehicleUsage[vehicle_id]" id="vu-vehicle-id" required
                        class="w-full h-12 px-3.5 rounded-xl border border-slate-300 bg-slate-50/50 focus:bg-white focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 outline-none text-sm transition">
                    <option value="">-- เลือกรถยนต์ --</option>
                    <?php foreach ($vehicles as $v): ?>
                        <option value="<?= $v->id ?>" <?= $model->vehicle_id == $v->id ? 'selected' : '' ?>>
                            <?= Html::encode($v->getDisplayName()) ?> (<?= number_format((float)$v->fuel_rate, 2) ?> บ./กม.)
                        </option>
                    <?php endforeach; ?>
                </select>
                <?php if (empty($vehicles)): ?>
                    <p class="text-[11px] text-amber-600 mt-1">
                        ยังไม่มีข้อมูลรถ <a href="<?= Url::to(['/vehicle-usage/vehicles']) ?>" class="underline font-semibold">คลิกเพิ่มรถยนต์</a>
                    </p>
                <?php endif; ?>
            </div>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
            <div>
                <label class="block text-xs font-medium text-slate-600 mb-1">คนขับรถ (เลือกจากรายชื่อ)</label>
                <select name="VehicleUsage[driver_rate_id]" id="vu-driver-rate-id"
                        class="w-full h-12 px-3.5 rounded-xl border border-slate-300 bg-slate-50/50 focus:bg-white focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 outline-none text-sm transition">
                    <option value="">-- เลือกคนขับรถ หรือพิมพ์ชื่อด้านล่าง --</option>
                    <?php foreach ($driverRates as $dr): ?>
                        <option value="<?= $dr->id ?>" <?= $model->driver_rate_id == $dr->id ? 'selected' : '' ?>>
                            <?= Html::encode($dr->driver_name) ?><?= $isAdminUser ? ' (' . number_format((float)$dr->daily_rate, 0) . ' บ./วัน)' : '' ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div>
                <label class="block text-xs font-medium text-slate-600 mb-1">ชื่อคนขับรถ <span class="text-rose-500">*</span></label>
                <input type="text" name="VehicleUsage[driver_name]" id="vu-driver-name" value="<?= Html::encode($model->driver_name) ?>" required
                       placeholder="ระบุชื่อคนขับรถ"
                       class="w-full h-12 px-3.5 rounded-xl border border-slate-300 bg-slate-50/50 focus:bg-white focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 outline-none text-sm transition">
            </div>
        </div>

        <!-- ผู้ติดตาม (เลือกได้หลายคน) -->
        <?php
        $selectedCompIds = [];
        if (!empty($model->companion_ids)) {
            $decoded = json_decode($model->companion_ids, true);
            if (is_array($decoded)) {
                $selectedCompIds = array_map('intval', $decoded);
            }
        }
        // แยกชื่อผู้ติดตามที่พิมพ์เพิ่มเอง (ไม่อยู่ในตาราง Rate)
        $knownNames = [];
        foreach ($driverRates as $dr) {
            if (in_array((int)$dr->id, $selectedCompIds, true)) {
                $knownNames[] = $dr->driver_name;
            }
        }
        $extraCompList = [];
        if (!empty($model->companions)) {
            foreach (array_map('trim', explode(',', $model->companions)) as $cn) {
                if ($cn !== '' && !in_array($cn, $knownNames, true)) {
                    $extraCompList[] = $cn;
                }
            }
        }
        $companionExtraVal = implode(', ', $extraCompList);
        ?>
        <div class="pt-1">
            <label class="block text-xs font-medium text-slate-600 mb-1.5">
                ผู้ติดตาม <span class="text-slate-400 font-normal">(แตะเลือกได้หลายคน)</span>
            </label>
            <?php if (!empty($driverRates)): ?>
                <div class="flex flex-wrap gap-2 mb-2" id="companion-pills">
                    <?php foreach ($driverRates as $dr): ?>
                        <?php $isChecked = in_array((int)$dr->id, $selectedCompIds, true); ?>
                        <label class="cursor-pointer select-none">
                            <input type="checkbox" name="companion_ids[]" value="<?= $dr->id ?>"
                                   data-rate="<?= (float)$dr->daily_rate ?>"
                                   class="peer hidden companion-checkbox" <?= $isChecked ? 'checked' : '' ?>>
                            <span class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-full text-xs font-medium border border-slate-300 bg-slate-50 text-slate-700 peer-checked:bg-blue-600 peer-checked:text-white peer-checked:border-blue-600 transition">
                                <i class="fa-solid fa-user-plus text-[10px]"></i>
                                <?= Html::encode($dr->driver_name) ?>
                            </span>
                        </label>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
            <input type="text" name="companion_extra" id="vu-companion-extra" value="<?= Html::encode($companionExtraVal) ?>"
                   placeholder="ผู้ติดตามอื่นๆ (ถ้าไม่มีในรายชื่อ คั่นด้วยเครื่องหมาย , )"
                   class="w-full h-11 px-3.5 rounded-xl border border-slate-300 bg-slate-50/50 focus:bg-white focus:border-blue-500 outline-none text-xs sm:text-sm transition">
        </div>

        <?php if ($isAdminUser): ?>
        <div class="grid grid-cols-2 gap-3.5">
            <div>
                <label class="block text-xs font-medium text-slate-600 mb-1">ค่าจ้างรวม / Rate (บาท/วัน)</label>
                <input type="number" step="0.01" min="0" name="VehicleUsage[daily_rate]" id="vu-daily-rate"
                       value="<?= Html::encode($model->daily_rate) ?>"
                       class="w-full h-12 px-3.5 rounded-xl border border-slate-300 bg-slate-50/50 focus:bg-white focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 outline-none text-sm font-semibold text-right transition">
            </div>
            <div>
                <label class="block text-xs font-medium text-slate-600 mb-1">Fuel Rate (บาท/กม.)</label>
                <input type="number" step="0.01" min="0" name="VehicleUsage[fuel_rate]" id="vu-fuel-rate"
                       value="<?= Html::encode($model->fuel_rate) ?>"
                       class="w-full h-12 px-3.5 rounded-xl border border-slate-300 bg-slate-50/50 focus:bg-white focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 outline-none text-sm font-semibold text-right transition">
            </div>
        </div>
        <?php else: ?>
            <input type="hidden" name="VehicleUsage[daily_rate]" id="vu-daily-rate" value="<?= Html::encode($model->daily_rate) ?>">
            <input type="hidden" name="VehicleUsage[fuel_rate]" id="vu-fuel-rate" value="<?= Html::encode($model->fuel_rate) ?>">
        <?php endif; ?>
    </div>

    <!-- Section 2: เวลา & เลขไมล์ (ลำดับ: ออกรถก่อน -> คืนรถทีหลัง) -->
    <div class="bg-white rounded-2xl shadow-sm border border-slate-200/80 p-4 sm:p-5 space-y-4">
        <div class="flex items-center justify-between border-b border-slate-100 pb-2.5">
            <div class="flex items-center gap-2 text-sm font-semibold text-slate-800">
                <span class="w-6 h-6 rounded-full bg-indigo-100 text-indigo-700 flex items-center justify-center text-xs font-bold">2</span>
                <span>เวลาเดินทางและเลขไมล์</span>
            </div>
            <span class="text-[11px] text-slate-400">กรอกข้อมูลออกรถก่อนคืนรถ</span>
        </div>

        <!-- 2.1 ตอนออกรถ (จำเป็นต้องกรอกก่อน) -->
        <div class="rounded-xl bg-blue-50/50 border border-blue-200/70 p-3 space-y-3">
            <div class="text-xs font-bold text-blue-800 flex items-center gap-1.5">
                <i class="fa-solid fa-play text-[10px]"></i> ขั้นตอนที่ 1: ข้อมูลตอนออกรถ <span class="text-rose-500">*</span>
            </div>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <div>
                    <div class="flex items-center justify-between mb-1">
                        <label class="block text-xs font-medium text-slate-700">เวลาออก <span class="text-rose-500">*</span></label>
                        <button type="button" onclick="setNowTime('vu-start-time')" class="text-[11px] text-blue-600 font-semibold hover:underline">
                            <i class="fa-regular fa-clock mr-0.5"></i>ตอนนี้
                        </button>
                    </div>
                    <input type="time" name="VehicleUsage[start_time]" id="vu-start-time" value="<?= Html::encode($model->start_time) ?>" required
                           oninput="syncFieldOrderLocks()" onchange="syncFieldOrderLocks()"
                           class="w-full h-12 px-3 rounded-xl border border-slate-300 bg-white focus:border-blue-500 outline-none text-sm font-semibold">
                </div>
                <div>
                    <div class="flex items-center justify-between mb-1">
                        <label class="block text-xs font-medium text-slate-700">เลขไมล์ก่อนออก (กม.) <span class="text-rose-500">*</span></label>
                        <label class="text-[11px] text-indigo-600 font-semibold cursor-pointer hover:underline">
                            <i class="fa-solid fa-camera mr-0.5"></i>ถ่ายรูป+OCR
                            <input type="file" accept="image/*" capture="environment" class="hidden" onchange="runMileageOcr(this, 'vu-start-mileage')">
                        </label>
                    </div>
                    <input type="number" inputmode="decimal" step="0.1" min="0.1" name="VehicleUsage[start_mileage]" id="vu-start-mileage" required
                           value="<?= Html::encode($model->start_mileage > 0 ? $model->start_mileage : '') ?>" placeholder="กรอกเลขไมล์ก่อนออก"
                           oninput="syncFieldOrderLocks()" onchange="syncFieldOrderLocks()"
                           class="w-full h-12 px-3 rounded-xl border border-slate-300 bg-white focus:border-blue-500 outline-none text-base font-bold text-right">
                </div>
            </div>
        </div>

        <!-- 2.2 ตอนคืนรถ (ปลดล็อกเมื่อกรอกข้อมูลออกรถแล้ว) -->
        <div class="rounded-xl bg-slate-50 border border-slate-200 p-3 space-y-3" id="return-section-box">
            <div class="flex items-center justify-between">
                <div class="text-xs font-bold text-slate-700 flex items-center gap-1.5">
                    <i class="fa-solid fa-flag-checkered text-[10px]"></i> ขั้นตอนที่ 2: ข้อมูลตอนคืนรถ <span class="font-normal text-slate-400">(กรอกเมื่อกลับมาแล้ว)</span>
                </div>
                <span id="return-lock-badge" class="hidden text-[10px] px-2 py-0.5 rounded-full bg-amber-100 text-amber-700 font-semibold">
                    <i class="fa-solid fa-lock mr-0.5"></i> กรอกข้อมูลออกรถก่อน
                </span>
            </div>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <div>
                    <div class="flex items-center justify-between mb-1">
                        <label class="block text-xs font-medium text-slate-600">เวลาคืนรถ</label>
                        <button type="button" onclick="setNowTime('vu-end-time')" class="text-[11px] text-blue-600 font-semibold hover:underline">
                            <i class="fa-regular fa-clock mr-0.5"></i>ตอนนี้
                        </button>
                    </div>
                    <input type="time" name="VehicleUsage[end_time]" id="vu-end-time" value="<?= Html::encode($model->end_time) ?>"
                           oninput="validateReturnOrder()" onchange="validateReturnOrder()"
                           class="w-full h-12 px-3 rounded-xl border border-slate-300 bg-white focus:border-blue-500 disabled:bg-slate-100 disabled:text-slate-400 disabled:cursor-not-allowed outline-none text-sm">
                </div>
                <div>
                    <div class="flex items-center justify-between mb-1">
                        <label class="block text-xs font-medium text-slate-600">เลขไมล์หลังใช้ (กม.)</label>
                        <label id="end-mileage-ocr-btn" class="text-[11px] text-indigo-600 font-semibold cursor-pointer hover:underline">
                            <i class="fa-solid fa-camera mr-0.5"></i>ถ่ายรูป+OCR
                            <input type="file" accept="image/*" capture="environment" class="hidden" onchange="runMileageOcr(this, 'vu-end-mileage')">
                        </label>
                    </div>
                    <input type="number" inputmode="decimal" step="0.1" min="0" name="VehicleUsage[end_mileage]" id="vu-end-mileage"
                           value="<?= Html::encode($model->end_mileage) ?>" placeholder="กรอกตอนคืนรถ"
                           oninput="validateReturnOrder()" onchange="validateReturnOrder()"
                           class="w-full h-12 px-3 rounded-xl border border-slate-300 bg-white focus:border-blue-500 disabled:bg-slate-100 disabled:text-slate-400 disabled:cursor-not-allowed outline-none text-base font-bold text-right">
                </div>
            </div>
            <div id="return-order-error" class="hidden text-xs px-3 py-2 rounded-lg bg-rose-100 text-rose-700 border border-rose-300 font-semibold"></div>
        </div>

        <!-- Mileage OCR status & anomaly alert -->
        <div id="mileage-ocr-status" class="hidden text-xs px-3 py-2 rounded-xl bg-indigo-50 text-indigo-700 border border-indigo-200"></div>
        <div id="mileage-anomaly-alert" class="hidden text-xs px-3 py-2 rounded-xl bg-rose-50 text-rose-700 border border-rose-200 font-medium"></div>
        <div id="mileage-ocr-note-wrap" class="<?= empty($model->mileage_ocr_note) ? 'hidden' : '' ?>">
            <label class="block text-xs font-medium text-slate-600 mb-1">เหตุผลกรณีกรอกเลขไมล์เอง / ไมล์ไม่ต่อเนื่อง</label>
            <input type="text" name="VehicleUsage[mileage_ocr_note]" id="vu-mileage-ocr-note"
                   value="<?= Html::encode($model->mileage_ocr_note) ?>" placeholder="เช่น หน้าปัดมืด OCR อ่านไม่ได้ หรือมีรถอีกเที่ยวแทรก"
                   class="w-full h-10 px-3 rounded-xl border border-amber-300 bg-amber-50/40 text-xs outline-none">
        </div>

        <!-- Live Distance & Fuel Cost Summary Box -->
        <div class="rounded-xl bg-gradient-to-r from-blue-50 to-indigo-50 border border-blue-100 p-3.5 grid grid-cols-2 gap-3 text-center">
            <div>
                <div class="text-[11px] text-slate-500">ระยะทางรวม</div>
                <div class="text-xl font-bold text-blue-700"><span id="calc-distance">0.0</span> <span class="text-xs font-normal">กม.</span></div>
            </div>
            <div class="border-l border-blue-200/70">
                <div class="text-[11px] text-slate-500">ค่าน้ำมัน (ตาม Rate)</div>
                <div class="text-xl font-bold text-emerald-700"><span id="calc-fuel-cost">0.00</span> <span class="text-xs font-normal">บาท</span></div>
            </div>
        </div>
    </div>

    <!-- Section 3: รายละเอียดงาน & ค่าใช้จ่ายเพิ่มเติม -->
    <div class="bg-white rounded-2xl shadow-sm border border-slate-200/80 p-4 sm:p-5 space-y-4">
        <div class="flex items-center gap-2 text-sm font-semibold text-slate-800 border-b border-slate-100 pb-2.5">
            <span class="w-6 h-6 rounded-full bg-emerald-100 text-emerald-700 flex items-center justify-center text-xs font-bold">3</span>
            <span>รายละเอียดงานและค่าใช้จ่าย</span>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
            <div>
                <label class="block text-xs font-medium text-slate-600 mb-1">เลขที่ Job (เลือกจากระบบเพื่อคิดต้นทุน Job)</label>
                <select name="VehicleUsage[job_id]" id="vu-job-id"
                        class="w-full h-12 px-3.5 rounded-xl border border-slate-300 bg-slate-50/50 focus:bg-white focus:border-blue-500 outline-none text-sm">
                    <option value="">-- เลือก Job No. (หรือพิมพ์เองด้านล่าง) --</option>
                    <?php foreach ($jobs as $j): ?>
                        <?php $custName = method_exists($j, 'getCustomerName') ? $j->getCustomerName() : ''; ?>
                        <option value="<?= $j->id ?>" data-job-no="<?= Html::encode($j->job_no) ?>" <?= $model->job_id == $j->id ? 'selected' : '' ?>>
                            <?= Html::encode($j->job_no . ($custName ? ' - ' . $custName : '')) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div>
                <label class="block text-xs font-medium text-slate-600 mb-1">Job No. / กรณีไม่มี Job</label>
                <input type="text" name="VehicleUsage[job_no]" id="vu-job-no" value="<?= Html::encode($model->job_no) ?>"
                       placeholder="เช่น RY-QT26-000103"
                       class="w-full h-12 px-3.5 rounded-xl border border-slate-300 bg-slate-50/50 focus:bg-white focus:border-blue-500 outline-none text-sm">
                <div class="flex flex-wrap gap-1.5 mt-1.5">
                    <?php foreach (['งานออฟฟิต', 'ไปดูหน้างาน', 'ใช้ส่วนตัว'] as $preset): ?>
                        <button type="button" onclick="setJobPreset('<?= $preset ?>')"
                                class="px-2.5 py-1 rounded-full text-[11px] bg-slate-100 hover:bg-blue-100 text-slate-700 hover:text-blue-700 font-medium transition">
                            + <?= $preset ?>
                        </button>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>

        <!-- Job Equipment / Parts / Stock & PO Status Box -->
        <div id="job-equipment-box" class="hidden rounded-xl border border-indigo-200 bg-indigo-50/60 p-3 space-y-2">
            <div class="flex items-center justify-between gap-2 flex-wrap">
                <div class="text-xs font-bold text-indigo-900 flex items-center gap-1.5">
                    <i class="fa-solid fa-toolbox text-indigo-600"></i>
                    <span>อุปกรณ์/อะไหล่ของ Job <span id="je-job-no"></span></span>
                </div>
                <button type="button" onclick="openJobEquipmentModal()"
                        class="px-3 py-1.5 rounded-lg bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-semibold flex items-center gap-1.5 shadow-sm transition">
                    <i class="fa-solid fa-list-check"></i> ดูรายละเอียดอุปกรณ์/เครื่องมือ
                </button>
            </div>
            <div id="je-summary-badges" class="flex flex-wrap gap-1.5 text-[11px]"></div>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
            <div>
                <label class="block text-xs font-medium text-slate-600 mb-1">Job Description / ประเภทงาน</label>
                <input type="text" name="VehicleUsage[job_description]" id="vu-job-desc" value="<?= Html::encode($model->job_description) ?>"
                       placeholder="เช่น งานออฟฟิต, Positive, ไปดูหน้างาน"
                       class="w-full h-12 px-3.5 rounded-xl border border-slate-300 bg-slate-50/50 focus:bg-white focus:border-blue-500 outline-none text-sm">
            </div>
            <div>
                <label class="block text-xs font-medium text-slate-600 mb-1">สถานที่ / รายละเอียดภาระกิจ</label>
                <input type="text" name="VehicleUsage[destination]" value="<?= Html::encode($model->destination) ?>"
                       placeholder="เช่น ไปรับบิล, ไปไทยวัสดุ ซื้อปูน, IRPC"
                       class="w-full h-12 px-3.5 rounded-xl border border-slate-300 bg-slate-50/50 focus:bg-white focus:border-blue-500 outline-none text-sm">
            </div>
        </div>

        <div>
            <label class="block text-xs font-medium text-slate-600 mb-1">หมายเหตุเพิ่มเติม (ถ้ามี)</label>
            <textarea name="VehicleUsage[purpose]" rows="2" placeholder="ระบุรายละเอียดเพิ่มเติม..."
                      class="w-full p-3.5 rounded-xl border border-slate-300 bg-slate-50/50 focus:bg-white focus:border-blue-500 outline-none text-sm"><?= Html::encode($model->purpose) ?></textarea>
        </div>

        <!-- แบ่งระยะทางหลาย Job (กรณี 1 เที่ยววิ่งหลายงาน) -->
        <div class="rounded-xl border border-slate-200 bg-slate-50/70 p-3 space-y-2">
            <div class="flex items-center justify-between">
                <span class="text-xs font-semibold text-slate-700">
                    <i class="fa-solid fa-code-branch text-indigo-600 mr-1"></i>แบ่งระยะทางหลาย Job (ถ้าวิ่งมากกว่า 1 งาน)
                </span>
                <button type="button" onclick="addJobSplitRow()" class="text-[11px] bg-indigo-600 hover:bg-indigo-700 text-white px-2.5 py-1 rounded-lg font-medium">
                    + เพิ่ม Job
                </button>
            </div>
            <div id="job-splits-container" class="space-y-2">
                <?php $jobSplits = $jobSplits ?? []; ?>
                <?php foreach ($jobSplits as $sIdx => $sp): ?>
                    <div class="job-split-row grid grid-cols-12 gap-1.5 items-center bg-white p-2 rounded-lg border border-slate-200">
                        <input type="text" name="job_splits[<?= $sIdx ?>][job_no]" value="<?= Html::encode($sp->job_no) ?>" placeholder="เลขที่ Job" class="col-span-5 h-9 px-2 rounded-lg border border-slate-300 text-xs">
                        <input type="number" step="0.1" min="0" name="job_splits[<?= $sIdx ?>][distance_km]" value="<?= Html::encode($sp->distance_km) ?>" placeholder="กม." oninput="checkJobSplitSum()" class="job-split-km col-span-3 h-9 px-2 rounded-lg border border-slate-300 text-xs text-right">
                        <input type="number" step="0.01" min="0" name="job_splits[<?= $sIdx ?>][toll_cost]" value="<?= Html::encode($sp->toll_cost) ?>" placeholder="ทางด่วน" class="col-span-3 h-9 px-2 rounded-lg border border-slate-300 text-xs text-right">
                        <button type="button" onclick="this.closest('.job-split-row').remove(); checkJobSplitSum();" class="col-span-1 text-rose-500 hover:text-rose-700 text-center"><i class="fa-solid fa-times"></i></button>
                    </div>
                <?php endforeach; ?>
            </div>
            <div id="job-split-summary" class="hidden text-[11px] font-medium px-2 py-1 rounded-lg"></div>
        </div>

        <!-- บิลน้ำมัน & OCR -->
        <div class="flex items-center justify-between pt-1">
            <span class="text-xs font-semibold text-slate-700"><i class="fa-solid fa-gas-pump text-amber-600 mr-1"></i>ข้อมูลการเติมน้ำมัน</span>
            <label class="text-[11px] bg-amber-100 hover:bg-amber-200 text-amber-800 font-semibold px-2.5 py-1 rounded-lg cursor-pointer transition">
                <i class="fa-solid fa-camera mr-1"></i>สแกน OCR บิลน้ำมัน
                <input type="file" accept="image/*" capture="environment" class="hidden" onchange="runFuelReceiptOcr(this)">
            </label>
        </div>
        <div id="fuel-ocr-status" class="hidden text-xs px-3 py-2 rounded-xl bg-amber-50 text-amber-800 border border-amber-200"></div>
        <div>
            <label class="block text-[11px] font-medium text-slate-600 mb-1">ชื่อปั๊มน้ำมัน (ถ้ามี)</label>
            <input type="text" name="VehicleUsage[fuel_station]" id="vu-fuel-station" value="<?= Html::encode($model->fuel_station) ?>"
                   placeholder="เช่น ปตท., บางจาก, เชลล์"
                   class="w-full h-10 px-3 rounded-xl border border-slate-300 bg-slate-50/50 focus:bg-white focus:border-blue-500 outline-none text-xs">
        </div>

        <div class="grid grid-cols-3 gap-2.5">
            <div>
                <label class="block text-[11px] font-medium text-slate-600 mb-1">จำนวนผู้ใช้รถ (คน)</label>
                <input type="number" step="1" min="1" name="VehicleUsage[passenger_count]"
                       value="<?= Html::encode($model->passenger_count ?: 1) ?>"
                       class="w-full h-11 px-2.5 rounded-xl border border-slate-300 bg-slate-50/50 focus:bg-white focus:border-blue-500 outline-none text-sm text-right">
            </div>
            <div>
                <label class="block text-[11px] font-medium text-slate-600 mb-1">น้ำมันที่เติม (ลิตร)</label>
                <input type="number" step="0.01" min="0" name="VehicleUsage[fuel_liters]" id="vu-fuel-liters"
                       value="<?= Html::encode($model->fuel_liters) ?>" placeholder="0.00"
                       class="w-full h-11 px-2.5 rounded-xl border border-slate-300 bg-slate-50/50 focus:bg-white focus:border-blue-500 outline-none text-sm text-right">
            </div>
            <div>
                <label class="block text-[11px] font-medium text-slate-600 mb-1">ไมล์ตอนเติมน้ำมัน</label>
                <input type="number" step="0.1" min="0" name="VehicleUsage[refuel_mileage]"
                       value="<?= Html::encode($model->refuel_mileage) ?>" placeholder="0"
                       class="w-full h-11 px-2.5 rounded-xl border border-slate-300 bg-slate-50/50 focus:bg-white focus:border-blue-500 outline-none text-sm text-right">
            </div>
        </div>

        <div id="fuel-anomaly-alert" class="hidden text-xs px-3 py-2 rounded-xl bg-rose-50 text-rose-700 border border-rose-200 font-medium"></div>

        <div class="grid grid-cols-3 gap-2.5">
            <div>
                <label class="block text-[11px] font-medium text-slate-600 mb-1">ค่าน้ำมันเติมจริง</label>
                <input type="number" step="0.01" min="0" name="VehicleUsage[actual_fuel_cost]" id="vu-actual-fuel"
                       value="<?= Html::encode($model->actual_fuel_cost) ?>" placeholder="0.00"
                       class="w-full h-11 px-2.5 rounded-xl border border-slate-300 bg-slate-50/50 focus:bg-white focus:border-blue-500 outline-none text-sm text-right">
            </div>
            <div>
                <label class="block text-[11px] font-medium text-slate-600 mb-1">ค่าทางด่วน</label>
                <input type="number" step="0.01" min="0" name="VehicleUsage[toll_cost]" id="vu-toll-cost"
                       value="<?= Html::encode($model->toll_cost) ?>" placeholder="0.00"
                       class="w-full h-11 px-2.5 rounded-xl border border-slate-300 bg-slate-50/50 focus:bg-white focus:border-blue-500 outline-none text-sm text-right">
            </div>
            <div>
                <label class="block text-[11px] font-medium text-slate-600 mb-1">ค่าใช้จ่ายอื่นๆ</label>
                <input type="number" step="0.01" min="0" name="VehicleUsage[other_cost]" id="vu-other-cost"
                       value="<?= Html::encode($model->other_cost) ?>" placeholder="0.00"
                       class="w-full h-11 px-2.5 rounded-xl border border-slate-300 bg-slate-50/50 focus:bg-white focus:border-blue-500 outline-none text-sm text-right">
            </div>
        </div>

        <div class="rounded-xl bg-slate-900 text-white p-3.5 flex items-center justify-between">
            <div>
                <div class="text-xs text-slate-300">ยอดรวมทั้งหมด (Rate + น้ำมัน + ทางด่วน/อื่นๆ)</div>
                <div class="text-[11px] text-slate-400">คำนวณอัตโนมัติแบบ Real-time</div>
            </div>
            <div class="text-2xl font-bold text-amber-400"><span id="calc-total-cost">0.00</span> <span class="text-xs font-normal text-white">฿</span></div>
        </div>
    </div>

    <!-- Section 4: ถ่ายรูปแนบจากมือถือ -->
    <div class="bg-white rounded-2xl shadow-sm border border-slate-200/80 p-4 sm:p-5 space-y-4">
        <div class="flex items-center gap-2 text-sm font-semibold text-slate-800 border-b border-slate-100 pb-2.5">
            <span class="w-6 h-6 rounded-full bg-amber-100 text-amber-700 flex items-center justify-center text-xs font-bold">4</span>
            <span>ถ่ายรูป / แนบรูปภาพ</span>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-3 gap-2.5">
            <label class="flex flex-col items-center justify-center gap-1.5 p-3.5 rounded-xl border-2 border-dashed border-blue-300 bg-blue-50/50 hover:bg-blue-50 active:scale-[0.98] cursor-pointer transition">
                <i class="fa-solid fa-camera text-blue-600 text-xl"></i>
                <span class="text-xs font-semibold text-blue-800">ถ่ายรูปไมล์ก่อนออก</span>
                <input type="file" accept="image/*" capture="environment" class="hidden photo-capture-input" data-photo-type="start_mileage" multiple>
            </label>

            <label class="flex flex-col items-center justify-center gap-1.5 p-3.5 rounded-xl border-2 border-dashed border-emerald-300 bg-emerald-50/50 hover:bg-emerald-50 active:scale-[0.98] cursor-pointer transition">
                <i class="fa-solid fa-gauge-high text-emerald-600 text-xl"></i>
                <span class="text-xs font-semibold text-emerald-800">ถ่ายรูปไมล์หลังใช้</span>
                <input type="file" accept="image/*" capture="environment" class="hidden photo-capture-input" data-photo-type="end_mileage" multiple>
            </label>

            <label class="flex flex-col items-center justify-center gap-1.5 p-3.5 rounded-xl border-2 border-dashed border-amber-300 bg-amber-50/50 hover:bg-amber-50 active:scale-[0.98] cursor-pointer transition">
                <i class="fa-solid fa-receipt text-amber-600 text-xl"></i>
                <span class="text-xs font-semibold text-amber-800">สลิป / สภาพรถ</span>
                <input type="file" accept="image/*" capture="environment" class="hidden photo-capture-input" data-photo-type="receipt" multiple>
            </label>
        </div>

        <!-- Preview container for newly captured/selected photos -->
        <div id="photo-preview-grid" class="grid grid-cols-3 sm:grid-cols-4 gap-2.5 empty:hidden"></div>
        <div id="compressed-hidden-inputs"></div>

        <!-- Existing photos (when editing) -->
        <?php if (!$model->isNewRecord && !empty($model->photos)): ?>
            <div class="pt-2 border-t border-slate-100">
                <div class="text-xs font-semibold text-slate-600 mb-2">รูปที่แนบไว้แล้ว (<?= count($model->photos) ?> รูป)</div>
                <div class="grid grid-cols-3 sm:grid-cols-4 gap-2.5">
                    <?php foreach ($model->photos as $p): ?>
                        <div class="relative group rounded-xl overflow-hidden border border-slate-200 aspect-square bg-slate-100" id="existing-photo-<?= $p->id ?>">
                            <a href="<?= Yii::$app->request->baseUrl . '/uploads/vehicle_usage/' . Html::encode($p->file_name) ?>" target="_blank">
                                <img src="<?= Yii::$app->request->baseUrl . '/uploads/vehicle_usage/' . Html::encode($p->file_name) ?>" class="w-full h-full object-cover">
                            </a>
                            <span class="absolute bottom-0 left-0 right-0 bg-black/60 text-white text-[10px] px-1.5 py-0.5 truncate"><?= Html::encode($p->getTypeLabel()) ?></span>
                            <button type="button" onclick="deleteExistingPhoto(<?= $p->id ?>)"
                                    class="absolute top-1 right-1 w-6 h-6 rounded-full bg-rose-600 text-white text-xs flex items-center justify-center shadow">
                                <i class="fa-solid fa-xmark"></i>
                            </button>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        <?php endif; ?>
    </div>

    <!-- Submit Button -->
    <div class="pt-1">
        <button type="submit" id="btn-submit-usage"
                class="w-full h-14 rounded-2xl bg-gradient-to-r from-blue-600 to-indigo-600 hover:from-blue-700 hover:to-indigo-700 active:scale-[0.99] text-white font-semibold text-base shadow-lg shadow-blue-600/25 flex items-center justify-center gap-2 transition">
            <i class="fa-solid fa-paper-plane"></i>
            <span><?= $model->isNewRecord ? 'บันทึกการใช้รถยนต์' : 'บันทึกการอัปเดต / คืนรถ' ?></span>
        </button>
    </div>
</form>

<script>
const vehicleData = <?= json_encode($vehicleDataJs) ?>;
const driverData = <?= json_encode($driverDataJs) ?>;
const isNewRecord = <?= $model->isNewRecord ? 'true' : 'false' ?>;
const deletePhotoUrl = '<?= $deletePhotoUrl ?>';
const photoTypeLabels = {
    start_mileage: 'ไมล์ก่อนออก',
    end_mileage: 'ไมล์หลังใช้',
    receipt: 'สลิป/สภาพรถ',
    other: 'อื่นๆ'
};

function recalcAll() {
    const startM = parseFloat(document.getElementById('vu-start-mileage').value) || 0;
    const endVal = document.getElementById('vu-end-mileage').value;
    const endM = endVal !== '' ? parseFloat(endVal) : null;
    const fuelRate = parseFloat(document.getElementById('vu-fuel-rate').value) || 0;
    const dailyRate = parseFloat(document.getElementById('vu-daily-rate').value) || 0;
    const toll = parseFloat(document.getElementById('vu-toll-cost').value) || 0;
    const other = parseFloat(document.getElementById('vu-other-cost').value) || 0;

    let dist = 0;
    if (endM !== null && endM >= startM) {
        dist = endM - startM;
    }
    const fuelCost = dist * fuelRate;
    const total = dailyRate + fuelCost + toll + other;

    document.getElementById('calc-distance').textContent = dist.toLocaleString('en-US', {minimumFractionDigits: 1, maximumFractionDigits: 1});
    document.getElementById('calc-fuel-cost').textContent = fuelCost.toLocaleString('en-US', {minimumFractionDigits: 2, maximumFractionDigits: 2});
    document.getElementById('calc-total-cost').textContent = total.toLocaleString('en-US', {minimumFractionDigits: 2, maximumFractionDigits: 2});
}

document.getElementById('vu-vehicle-id').addEventListener('change', function() {
    const v = vehicleData[this.value];
    if (v) {
        document.getElementById('vu-fuel-rate').value = v.fuel_rate.toFixed(2);
        const startInput = document.getElementById('vu-start-mileage');
        if (isNewRecord && (!startInput.value || parseFloat(startInput.value) === 0) && v.last_mileage > 0) {
            startInput.value = v.last_mileage;
        }
    }
    recalcAll();
});

function updatePeopleAndRate() {
    const driverId = document.getElementById('vu-driver-rate-id').value;
    let totalRate = 0;
    let count = 1; // คนขับ 1 คน

    if (driverId && driverData[driverId]) {
        totalRate += driverData[driverId].daily_rate;
    }

    document.querySelectorAll('.companion-checkbox:checked').forEach(cb => {
        if (cb.value === driverId) {
            cb.checked = false;
            return;
        }
        count++;
        totalRate += parseFloat(cb.dataset.rate) || 0;
    });

    const extraText = (document.getElementById('vu-companion-extra').value || '').trim();
    if (extraText !== '') {
        const parts = extraText.split(',').map(s => s.trim()).filter(Boolean);
        count += parts.length;
    }

    const passInput = document.querySelector('input[name="VehicleUsage[passenger_count]"]');
    if (passInput) passInput.value = count;
    if (driverId || document.querySelectorAll('.companion-checkbox:checked').length > 0) {
        document.getElementById('vu-daily-rate').value = totalRate.toFixed(2);
    }
    recalcAll();
}

document.getElementById('vu-driver-rate-id').addEventListener('change', function() {
    const d = driverData[this.value];
    if (d) {
        document.getElementById('vu-driver-name').value = d.name;
    }
    updatePeopleAndRate();
});

document.querySelectorAll('.companion-checkbox').forEach(cb => {
    cb.addEventListener('change', updatePeopleAndRate);
});
const compExtraEl = document.getElementById('vu-companion-extra');
if (compExtraEl) {
    compExtraEl.addEventListener('input', updatePeopleAndRate);
}

const jobSelectEl = document.getElementById('vu-job-id');
if (jobSelectEl) {
    jobSelectEl.addEventListener('change', function() {
        const opt = this.options[this.selectedIndex];
        if (opt && opt.dataset.jobNo) {
            document.getElementById('vu-job-no').value = opt.dataset.jobNo;
        }
    });
}

function setJobPreset(text) {
    document.getElementById('vu-job-desc').value = text;
    if (!document.getElementById('vu-job-no').value) {
        document.getElementById('vu-job-no').value = text;
    }
}

['vu-start-mileage', 'vu-end-mileage', 'vu-fuel-rate', 'vu-daily-rate', 'vu-toll-cost', 'vu-other-cost'].forEach(id => {
    const el = document.getElementById(id);
    if (el) el.addEventListener('input', recalcAll);
});

// Client-side image compression & preview
let photoCounter = 0;
function compressImage(file, maxDim, quality) {
    return new Promise((resolve, reject) => {
        const reader = new FileReader();
        reader.onload = e => {
            const img = new Image();
            img.onload = () => {
                let w = img.width, h = img.height;
                if (w > maxDim || h > maxDim) {
                    if (w > h) { h = Math.round(h * maxDim / w); w = maxDim; }
                    else { w = Math.round(w * maxDim / h); h = maxDim; }
                }
                const canvas = document.createElement('canvas');
                canvas.width = w;
                canvas.height = h;
                const ctx = canvas.getContext('2d');
                ctx.drawImage(img, 0, 0, w, h);
                resolve(canvas.toDataURL('image/jpeg', quality));
            };
            img.onerror = reject;
            img.src = e.target.result;
        };
        reader.onerror = reject;
        reader.readAsDataURL(file);
    });
}

document.querySelectorAll('.photo-capture-input').forEach(input => {
    input.addEventListener('change', async function() {
        const photoType = this.dataset.photoType || 'other';
        const files = Array.from(this.files || []);
        for (const file of files) {
            try {
                const dataUrl = await compressImage(file, 1280, 0.78);
                const idx = ++photoCounter;
                const card = document.createElement('div');
                card.id = 'preview-photo-' + idx;
                card.className = 'relative rounded-xl overflow-hidden border border-slate-200 aspect-square bg-slate-100 shadow-sm';
                card.innerHTML = `
                    <img src="${dataUrl}" class="w-full h-full object-cover">
                    <span class="absolute bottom-0 left-0 right-0 bg-black/60 text-white text-[10px] px-1.5 py-0.5 truncate">${photoTypeLabels[photoType] || 'รูปแนบ'}</span>
                    <button type="button" onclick="removeNewPhoto(${idx})" class="absolute top-1 right-1 w-6 h-6 rounded-full bg-rose-600 text-white text-xs flex items-center justify-center shadow">
                        <i class="fa-solid fa-xmark"></i>
                    </button>
                `;
                document.getElementById('photo-preview-grid').appendChild(card);

                const wrap = document.createElement('div');
                wrap.id = 'hidden-photo-' + idx;
                wrap.innerHTML = `
                    <input type="hidden" name="compressed_photos[]" value="${dataUrl}">
                    <input type="hidden" name="compressed_photo_types[]" value="${photoType}">
                `;
                document.getElementById('compressed-hidden-inputs').appendChild(wrap);
            } catch (err) {
                console.error('Image compress error:', err);
            }
        }
        this.value = '';
    });
});

function removeNewPhoto(idx) {
    const p = document.getElementById('preview-photo-' + idx);
    const h = document.getElementById('hidden-photo-' + idx);
    if (p) p.remove();
    if (h) h.remove();
}

function deleteExistingPhoto(photoId) {
    showAppConfirm({
        type: 'error',
        title: 'ยืนยันการลบรูปภาพ',
        message: 'ต้องการลบรูปนี้ใช่หรือไม่?',
        okText: 'ลบรูปภาพ',
        onConfirm: function() {
            fetch(deletePhotoUrl + (deletePhotoUrl.includes('?') ? '&' : '?') + 'id=' + photoId)
                .then(r => r.json())
                .then(res => {
                    if (res && res.success) {
                        const el = document.getElementById('existing-photo-' + photoId);
                        if (el) el.remove();
                    }
                });
        }
    });
}

recalcAll();

// ===== Phase 1: OCR Scan, Mileage & Fuel ±25% Anomaly Check, Multi-Job Split =====
const ocrScanUrl = '<?= Url::to(['vehicle-usage/ocr-scan']) ?>';
const csrfTokenVal = '<?= Yii::$app->request->getCsrfToken() ?>';
const lastMileagesMap = <?= json_encode($lastMileages ?? []) ?>;
let splitRowIdx = <?= count($jobSplits ?? []) ?>;

function addJobSplitRow() {
    const container = document.getElementById('job-splits-container');
    const div = document.createElement('div');
    div.className = 'job-split-row grid grid-cols-12 gap-1.5 items-center bg-white p-2 rounded-lg border border-slate-200';
    div.innerHTML =
        '<input type="text" name="job_splits[' + splitRowIdx + '][job_no]" placeholder="เลขที่ Job" class="col-span-5 h-9 px-2 rounded-lg border border-slate-300 text-xs">' +
        '<input type="number" step="0.1" min="0" name="job_splits[' + splitRowIdx + '][distance_km]" placeholder="กม." oninput="checkJobSplitSum()" class="job-split-km col-span-3 h-9 px-2 rounded-lg border border-slate-300 text-xs text-right">' +
        '<input type="number" step="0.01" min="0" name="job_splits[' + splitRowIdx + '][toll_cost]" placeholder="ทางด่วน" class="col-span-3 h-9 px-2 rounded-lg border border-slate-300 text-xs text-right">' +
        '<button type="button" onclick="this.closest(\'.job-split-row\').remove(); checkJobSplitSum();" class="col-span-1 text-rose-500 hover:text-rose-700 text-center"><i class="fa-solid fa-times"></i></button>';
    container.appendChild(div);
    splitRowIdx++;
    checkJobSplitSum();
}

function checkJobSplitSum() {
    const inputs = document.querySelectorAll('.job-split-km');
    const sumEl = document.getElementById('job-split-summary');
    if (inputs.length === 0) {
        sumEl.classList.add('hidden');
        return;
    }
    let splitTotal = 0;
    inputs.forEach(i => splitTotal += (parseFloat(i.value) || 0));
    const startM = parseFloat(document.getElementById('vu-start-mileage')?.value) || 0;
    const endM = parseFloat(document.getElementById('vu-end-mileage')?.value) || 0;
    const tripDist = endM > startM ? (endM - startM) : 0;

    sumEl.classList.remove('hidden', 'bg-emerald-50', 'text-emerald-700', 'bg-rose-50', 'text-rose-700');
    if (tripDist > 0 && Math.abs(splitTotal - tripDist) > 0.1) {
        sumEl.classList.add('bg-rose-50', 'text-rose-700');
        sumEl.innerHTML = '⚠️ ผลรวมระยะทางที่แบ่ง (' + splitTotal.toFixed(1) + ' กม.) ไม่เท่ากับระยะเที่ยว (' + tripDist.toFixed(1) + ' กม.)';
    } else {
        sumEl.classList.add('bg-emerald-50', 'text-emerald-700');
        sumEl.innerHTML = '✅ ผลรวมระยะทางที่แบ่ง: ' + splitTotal.toFixed(1) + ' กม.' + (tripDist > 0 ? ' (ตรงกับระยะเที่ยว)' : '');
    }
}

function checkAnomaliesLive() {
    const vehSel = document.getElementById('vu-vehicle-id');
    const vid = vehSel ? vehSel.value : '';
    const prevEnd = lastMileagesMap[vid] ? parseFloat(lastMileagesMap[vid]) : 0;
    const startM = parseFloat(document.getElementById('vu-start-mileage')?.value) || 0;
    const endM = parseFloat(document.getElementById('vu-end-mileage')?.value) || 0;
    const mAlert = document.getElementById('mileage-anomaly-alert');
    const noteWrap = document.getElementById('mileage-ocr-note-wrap');

    let mWarnings = [];
    if (prevEnd > 0 && startM > 0) {
        const gap = startM - prevEnd;
        if (gap < 0) {
            mWarnings.push('เลขไมล์ก่อนออก (' + startM + ') น้อยกว่าไมล์ล่าสุดของรถคันนี้ (' + prevEnd + ')');
        } else if (gap > 5) {
            mWarnings.push('พบไมล์ขาดช่วง +' + gap.toFixed(1) + ' กม. จากเที่ยวล่าสุด (' + prevEnd + ')');
        }
    }
    if (endM > 0 && endM < startM) {
        mWarnings.push('เลขไมล์หลังใช้ (' + endM + ') น้อยกว่าเลขไมล์ก่อนออก (' + startM + ')');
    }

    if (mWarnings.length > 0) {
        mAlert.innerHTML = '⚠️ ' + mWarnings.join(' | ');
        mAlert.classList.remove('hidden');
        noteWrap.classList.remove('hidden');
    } else {
        mAlert.classList.add('hidden');
    }

    // ตรวจค่าน้ำมันจริง/กม. ต่างจากค่ากลางเกิน ±25%
    const actualFuel = parseFloat(document.getElementById('vu-actual-fuel')?.value) || 0;
    const liters = parseFloat(document.getElementById('vu-fuel-liters')?.value) || 0;
    const rate = parseFloat(document.getElementById('vu-fuel-rate')?.value) || 0;
    const dist = endM > startM ? (endM - startM) : 0;
    const fAlert = document.getElementById('fuel-anomaly-alert');

    if (actualFuel > 0 && dist > 0 && rate > 0) {
        const actualPerKm = actualFuel / dist;
        const variancePct = ((actualPerKm - rate) / rate) * 100;
        const kmPerLiter = liters > 0 ? (dist / liters).toFixed(2) + ' กม./ลิตร' : '';
        if (Math.abs(variancePct) > 25) {
            fAlert.innerHTML = '⚠️ ค่าน้ำมันจริง ' + actualPerKm.toFixed(2) + ' บ./กม. ต่างจากค่ากลาง (' + rate.toFixed(2) + ' บ./กม.) ' + (variancePct > 0 ? '+' : '') + variancePct.toFixed(1) + '% (เกิน ±25%)' + (kmPerLiter ? ' | ' + kmPerLiter : '');
            fAlert.classList.remove('hidden');
        } else {
            fAlert.classList.add('hidden');
        }
    } else {
        fAlert.classList.add('hidden');
    }
    checkJobSplitSum();
}

['vu-vehicle-id', 'vu-start-mileage', 'vu-end-mileage', 'vu-actual-fuel', 'vu-fuel-liters', 'vu-fuel-rate'].forEach(id => {
    const el = document.getElementById(id);
    if (el) el.addEventListener('input', checkAnomaliesLive);
    if (el) el.addEventListener('change', checkAnomaliesLive);
});

async function attachCompressedPhoto(file, photoType) {
    try {
        const dataUrl = await compressImage(file, 1280, 0.78);
        const idx = ++photoCounter;
        const card = document.createElement('div');
        card.id = 'preview-photo-' + idx;
        card.className = 'relative rounded-xl overflow-hidden border border-slate-200 aspect-square bg-slate-100 shadow-sm';
        card.innerHTML = `
            <img src="${dataUrl}" class="w-full h-full object-cover">
            <span class="absolute bottom-0 left-0 right-0 bg-black/60 text-white text-[10px] px-1.5 py-0.5 truncate">${photoTypeLabels[photoType] || 'รูปแนบ'}</span>
            <button type="button" onclick="removeNewPhoto(${idx})" class="absolute top-1 right-1 w-6 h-6 rounded-full bg-rose-600 text-white text-xs flex items-center justify-center shadow">
                <i class="fa-solid fa-xmark"></i>
            </button>
        `;
        document.getElementById('photo-preview-grid').appendChild(card);

        const wrap = document.createElement('div');
        wrap.id = 'hidden-photo-' + idx;
        wrap.innerHTML = `
            <input type="hidden" name="compressed_photos[]" value="${dataUrl}">
            <input type="hidden" name="compressed_photo_types[]" value="${photoType}">
        `;
        document.getElementById('compressed-hidden-inputs').appendChild(wrap);
        return true;
    } catch (err) {
        console.error('Image compress error:', err);
        return false;
    }
}

async function runMileageOcr(inputEl, targetInputId) {
    if (!inputEl.files || !inputEl.files[0]) return;
    const file = inputEl.files[0];
    const photoType = (targetInputId === 'vu-end-mileage') ? 'end_mileage' : 'start_mileage';
    const statusEl = document.getElementById('mileage-ocr-status');
    statusEl.innerHTML = '<i class="fa-solid fa-spinner fa-spin mr-1"></i>กำลังแนบรูปหลักฐานและอ่านเลขไมล์ด้วย AI OCR...';
    statusEl.classList.remove('hidden');

    // แนบรูปหลักฐานเก็บลงรายการรูปแนบด้านล่างให้อัตโนมัติ (ถ่ายครั้งเดียวไม่ต้องถ่ายซ้ำ)
    const attached = await attachCompressedPhoto(file, photoType);

    const fd = new FormData();
    fd.append('mode', 'mileage');
    fd.append('image', file);
    fd.append('_csrf-backend', csrfTokenVal);

    try {
        const res = await fetch(ocrScanUrl, { method: 'POST', body: fd });
        const json = await res.json();
        if (json && json.success && json.data && json.data.mileage) {
            document.getElementById(targetInputId).value = json.data.mileage;
            statusEl.innerHTML = (attached ? '📎 แนบรูปหลักฐานแล้ว + ' : '') + '✅ OCR อ่านเลขไมล์ได้: <b>' + json.data.mileage + '</b> (กรุณาตรวจสอบความถูกต้อง)';
            syncFieldOrderLocks();
            recalcAll();
            checkAnomaliesLive();
        } else {
            statusEl.innerHTML = (attached ? '📎 แนบรูปหลักฐานแล้ว • ' : '') + '⚠️ ' + ((json && json.error) ? json.error : 'อ่านเลขไมล์ไม่ได้ กรุณากรอกเองพร้อมระบุเหตุผล');
            document.getElementById('mileage-ocr-note-wrap').classList.remove('hidden');
        }
    } catch (e) {
        statusEl.innerHTML = (attached ? '📎 แนบรูปหลักฐานแล้ว • ' : '') + '⚠️ เชื่อมต่อ OCR ไม่สำเร็จ กรุณากรอกเลขไมล์ด้วยตนเอง';
        document.getElementById('mileage-ocr-note-wrap').classList.remove('hidden');
    }
    inputEl.value = '';
}

async function runFuelReceiptOcr(inputEl) {
    if (!inputEl.files || !inputEl.files[0]) return;
    const file = inputEl.files[0];
    const statusEl = document.getElementById('fuel-ocr-status');
    statusEl.innerHTML = '<i class="fa-solid fa-spinner fa-spin mr-1"></i>กำลังแนบรูปบิลน้ำมันและอ่านข้อมูลด้วย AI OCR...';
    statusEl.classList.remove('hidden');

    // แนบรูปบิลน้ำมันเก็บลงรายการรูปแนบด้านล่างให้อัตโนมัติ
    const attached = await attachCompressedPhoto(file, 'fuel_receipt');

    const fd = new FormData();
    fd.append('mode', 'fuel_receipt');
    fd.append('image', file);
    fd.append('_csrf-backend', csrfTokenVal);

    try {
        const res = await fetch(ocrScanUrl, { method: 'POST', body: fd });
        const json = await res.json();
        if (json && json.success && json.data) {
            if (json.data.station) document.getElementById('vu-fuel-station').value = json.data.station;
            if (json.data.liters) document.getElementById('vu-fuel-liters').value = json.data.liters;
            if (json.data.amount) document.getElementById('vu-actual-fuel').value = json.data.amount;
            statusEl.innerHTML = (attached ? '📎 แนบรูปบิลน้ำมันแล้ว + ' : '') + '✅ OCR อ่านบิลน้ำมันสำเร็จ' + (json.data.station ? ' (' + json.data.station + ')' : '');
            recalcAll();
            checkAnomaliesLive();
        } else {
            statusEl.innerHTML = (attached ? '📎 แนบรูปบิลน้ำมันแล้ว • ' : '') + '⚠️ ' + ((json && json.error) ? json.error : 'อ่านบิลน้ำมันไม่ได้ กรุณากรอกด้วยตนเอง');
        }
    } catch (e) {
        statusEl.innerHTML = (attached ? '📎 แนบรูปบิลน้ำมันแล้ว • ' : '') + '⚠️ เชื่อมต่อ OCR ไม่สำเร็จ กรุณากรอกข้อมูลบิลน้ำมันด้วยตนเอง';
    }
    inputEl.value = '';
}

function setNowTime(inputId) {
    const el = document.getElementById(inputId);
    if (!el || el.disabled) return;
    const now = new Date();
    const hh = String(now.getHours()).padStart(2, '0');
    const mm = String(now.getMinutes()).padStart(2, '0');
    el.value = hh + ':' + mm;
    syncFieldOrderLocks();
    validateReturnOrder();
}

// ===== Professional Field Entry Order & Validation (Start -> Return) =====
function syncFieldOrderLocks() {
    const startTimeEl = document.getElementById('vu-start-time');
    const endTimeEl = document.getElementById('vu-end-time');
    const startMileageEl = document.getElementById('vu-start-mileage');
    const endMileageEl = document.getElementById('vu-end-mileage');
    const lockBadge = document.getElementById('return-lock-badge');
    const endOcrBtn = document.getElementById('end-mileage-ocr-btn');

    const hasStartTime = startTimeEl && startTimeEl.value.trim() !== '';
    const startVal = startMileageEl ? parseFloat(startMileageEl.value) : NaN;
    const hasStartMileage = !isNaN(startVal) && startVal > 0;

    if (endTimeEl) {
        endTimeEl.disabled = !hasStartTime;
        if (!hasStartTime) endTimeEl.value = '';
    }
    if (endMileageEl) {
        endMileageEl.disabled = !hasStartMileage;
        if (hasStartMileage) {
            endMileageEl.min = startVal;
            endMileageEl.placeholder = 'ต้อง >= ' + startVal;
        } else {
            endMileageEl.value = '';
            endMileageEl.placeholder = 'กรอกเลขไมล์ก่อนออกก่อน';
        }
    }
    if (endOcrBtn) {
        endOcrBtn.classList.toggle('opacity-40', !hasStartMileage);
        endOcrBtn.classList.toggle('pointer-events-none', !hasStartMileage);
    }
    if (lockBadge) {
        lockBadge.classList.toggle('hidden', hasStartTime && hasStartMileage);
    }
    validateReturnOrder();
}

function validateReturnOrder() {
    const startTimeEl = document.getElementById('vu-start-time');
    const endTimeEl = document.getElementById('vu-end-time');
    const startMileageEl = document.getElementById('vu-start-mileage');
    const endMileageEl = document.getElementById('vu-end-mileage');
    const errEl = document.getElementById('return-order-error');

    const errors = [];
    const sTime = startTimeEl ? startTimeEl.value.trim() : '';
    const eTime = endTimeEl ? endTimeEl.value.trim() : '';
    if (sTime && eTime && eTime < sTime) {
        errors.push('เวลาคืนรถ (' + eTime + ') ต้องไม่น้อยกว่าเวลาออกรถ (' + sTime + ')');
    }

    const sMile = startMileageEl && startMileageEl.value.trim() !== '' ? parseFloat(startMileageEl.value) : NaN;
    const eMile = endMileageEl && endMileageEl.value.trim() !== '' ? parseFloat(endMileageEl.value) : NaN;
    if (!isNaN(eMile) && (isNaN(sMile) || sMile <= 0)) {
        errors.push('กรุณากรอกเลขไมล์ก่อนออก (ต้องมากกว่า 0) ก่อนกรอกเลขไมล์หลังใช้');
    } else if (!isNaN(sMile) && !isNaN(eMile) && eMile < sMile) {
        errors.push('เลขไมล์หลังใช้ (' + eMile + ') ต้องมากกว่าหรือเท่ากับเลขไมล์ก่อนออก (' + sMile + ')');
    }

    if (errEl) {
        if (errors.length > 0) {
            errEl.innerHTML = '<i class="fa-solid fa-triangle-exclamation mr-1"></i>' + errors.join('<br>');
            errEl.classList.remove('hidden');
        } else {
            errEl.innerHTML = '';
            errEl.classList.add('hidden');
        }
    }
    return errors.length === 0;
}

document.getElementById('vehicle-usage-form').addEventListener('submit', function(e) {
    const checks = [
        { el: document.querySelector('input[name="VehicleUsage[usage_date]"]'), label: 'วันที่ใช้รถ', test: v => /^\d{4}-\d{2}-\d{2}$/.test(v) },
        { el: document.getElementById('vu-vehicle-id'), label: 'รถยนต์', test: v => v !== '' && parseInt(v, 10) > 0 },
        { el: document.getElementById('vu-driver-name'), label: 'ชื่อคนขับรถ (อย่างน้อย 2 ตัวอักษร)', test: v => v.trim().length >= 2 },
        { el: document.getElementById('vu-start-time'), label: 'เวลาออกรถ', test: v => /^([01]\d|2[0-3]):[0-5]\d/.test(v) },
        { el: document.getElementById('vu-start-mileage'), label: 'เลขไมล์ก่อนออก (ต้องมากกว่า 0)', test: v => v !== '' && !isNaN(parseFloat(v)) && parseFloat(v) > 0 }
    ];
    for (const c of checks) {
        const val = c.el ? String(c.el.value || '').trim() : '';
        if (!c.test(val)) {
            e.preventDefault();
            if (c.el) {
                c.el.focus();
                c.el.scrollIntoView({ behavior: 'smooth', block: 'center' });
            }
            showAppAlert({
                type: 'error',
                title: 'กรุณากรอกข้อมูลให้ครบถ้วน',
                message: 'กรุณาตรวจสอบช่อง "' + c.label + '"'
            });
            return false;
        }
    }
    if (!validateReturnOrder()) {
        e.preventDefault();
        const errEl = document.getElementById('return-order-error');
        if (errEl) errEl.scrollIntoView({ behavior: 'smooth', block: 'center' });
        showAppAlert({
            type: 'error',
            title: 'ข้อมูลไม่ถูกต้อง',
            message: 'กรุณาแก้ไขเวลาคืนรถหรือเลขไมล์หลังใช้ให้ถูกต้องก่อนบันทึก'
        });
        return false;
    }
    const submitBtn = this.querySelector('button[type="submit"]');
    if (submitBtn && !submitBtn.disabled) {
        submitBtn.disabled = true;
        submitBtn.innerHTML = '<i class="fa-solid fa-spinner fa-spin mr-1.5"></i> กำลังบันทึกข้อมูล...';
    }
});

// Trigger lock sync when vehicle auto-fills start mileage
const _origVehicleSelect = document.getElementById('vu-vehicle-id');
if (_origVehicleSelect) {
    _origVehicleSelect.addEventListener('change', function() {
        setTimeout(syncFieldOrderLocks, 50);
    });
}

syncFieldOrderLocks();
checkAnomaliesLive();

// ===== Job Equipment / Parts / Stock & PO Checker =====
const jobEquipmentUrl = '<?= Url::to(['vehicle-usage/job-equipment-status']) ?>';
let _currentJobEquipmentData = null;

async function fetchJobEquipmentStatus() {
    const jobIdEl = document.getElementById('vu-job-id');
    const jobNoEl = document.getElementById('vu-job-no');
    const box = document.getElementById('job-equipment-box');
    const badgesEl = document.getElementById('je-summary-badges');
    const jobNoSpan = document.getElementById('je-job-no');

    const jid = jobIdEl ? jobIdEl.value : '';
    const jno = jobNoEl ? jobNoEl.value.trim() : '';
    if (!jid && !jno) {
        if (box) box.classList.add('hidden');
        _currentJobEquipmentData = null;
        return;
    }

    if (box) box.classList.remove('hidden');
    if (jobNoSpan) jobNoSpan.textContent = jno || '';
    if (badgesEl) badgesEl.innerHTML = '<span class="text-indigo-600"><i class="fa-solid fa-spinner fa-spin mr-1"></i>กำลังตรวจสอบสต๊อกและ PO...</span>';

    try {
        const sep = jobEquipmentUrl.includes('?') ? '&' : '?';
        const url = jobEquipmentUrl + sep + 'job_id=' + encodeURIComponent(jid) + '&job_no=' + encodeURIComponent(jno);
        const res = await fetch(url);
        const json = await res.json();
        if (!json || !json.success) {
            _currentJobEquipmentData = null;
            if (badgesEl) badgesEl.innerHTML = '<span class="text-slate-500">ไม่พบรายการใบงานในระบบ ERP</span>';
            return;
        }
        _currentJobEquipmentData = json;
        if (jobNoSpan) jobNoSpan.textContent = json.job_no || jno;
        const s = json.summary || {};
        let html = '';
        html += '<span class="px-2 py-0.5 rounded-full bg-white border border-slate-200 text-slate-700 font-semibold">ทั้งหมด ' + (s.total_items || 0) + ' รายการ</span>';
        html += '<span class="px-2 py-0.5 rounded-full bg-emerald-100 text-emerald-800 font-semibold">✅ พร้อม/มีสต๊อก ' + (s.ready_count || 0) + '</span>';
        if ((s.po_pending_count || 0) > 0) {
            html += '<span class="px-2 py-0.5 rounded-full bg-amber-100 text-amber-800 font-semibold">🚚 เปิด PO รอรับ ' + s.po_pending_count + '</span>';
        }
        if ((s.missing_count || 0) > 0) {
            html += '<span class="px-2 py-0.5 rounded-full bg-rose-100 text-rose-800 font-semibold">⚠️ ไม่มีสต๊อก/PO ' + s.missing_count + '</span>';
        }
        html += '<span class="px-2 py-0.5 rounded-full bg-blue-100 text-blue-800 font-semibold">📄 PO ' + (s.po_count || 0) + ' ใบ</span>';
        if (badgesEl) badgesEl.innerHTML = html;
    } catch (e) {
        if (badgesEl) badgesEl.innerHTML = '<span class="text-rose-600">ตรวจสอบข้อมูลไม่สำเร็จ</span>';
    }
}

function openJobEquipmentModal() {
    let modal = document.getElementById('job-equipment-modal');
    if (!modal) {
        const div = document.createElement('div');
        div.id = 'job-equipment-modal';
        div.className = 'fixed inset-0 z-50 hidden items-end sm:items-center justify-center bg-slate-900/60 backdrop-blur-xs p-0 sm:p-4';
        div.innerHTML =
            '<div class="w-full max-w-lg max-h-[85vh] bg-white rounded-t-2xl sm:rounded-2xl shadow-2xl flex flex-col overflow-hidden">' +
            '  <div class="px-4 py-3.5 bg-indigo-700 text-white flex items-center justify-between">' +
            '    <div class="font-bold text-sm flex items-center gap-2"><i class="fa-solid fa-toolbox"></i> <span id="jem-title">รายละเอียดอุปกรณ์/เครื่องมือ</span></div>' +
            '    <button type="button" onclick="closeJobEquipmentModal()" class="w-8 h-8 rounded-full bg-white/15 hover:bg-white/25 flex items-center justify-center"><i class="fa-solid fa-times"></i></button>' +
            '  </div>' +
            '  <div id="jem-body" class="p-4 overflow-y-auto space-y-3 text-xs"></div>' +
            '  <div class="px-4 py-3 border-t border-slate-200 bg-slate-50">' +
            '    <button type="button" onclick="closeJobEquipmentModal()" class="w-full h-11 rounded-xl bg-slate-800 text-white font-semibold text-sm">ปิดหน้าต่าง</button>' +
            '  </div>' +
            '</div>';
        div.addEventListener('click', function(e) { if (e.target === div) closeJobEquipmentModal(); });
        document.body.appendChild(div);
        modal = div;
    }

    const titleEl = document.getElementById('jem-title');
    const bodyEl = document.getElementById('jem-body');
    const d = _currentJobEquipmentData;
    if (!d) {
        titleEl.textContent = 'รายละเอียดอุปกรณ์/เครื่องมือ';
        bodyEl.innerHTML = '<div class="text-center text-slate-500 py-6">กรุณาเลือกใบงาน (Job) ก่อนครับ</div>';
    } else {
        titleEl.textContent = 'อุปกรณ์/เครื่องมือ Job ' + d.job_no;
        let html = '';

        // PO Summary Section
        if (d.pos && d.pos.length > 0) {
            html += '<div class="rounded-xl bg-blue-50 border border-blue-200 p-3 space-y-1.5">';
            html += '<div class="font-bold text-blue-900"><i class="fa-solid fa-file-invoice mr-1"></i>ใบสั่งซื้อ (PO) ที่เปิดสำหรับ Job นี้ (' + d.pos.length + ' ใบ)</div>';
            d.pos.forEach(function(p) {
                const badgeCls = p.receive_status === 2 ? 'bg-emerald-100 text-emerald-800' : (p.receive_status === 1 ? 'bg-amber-100 text-amber-800' : 'bg-rose-100 text-rose-800');
                html += '<div class="flex items-center justify-between bg-white rounded-lg px-2.5 py-1.5 border border-blue-100">' +
                        '  <span class="font-semibold text-slate-800">' + p.purch_no + '</span>' +
                        '  <span class="px-2 py-0.5 rounded-full text-[10px] font-semibold ' + badgeCls + '">' + p.receive_label + '</span>' +
                        '</div>';
            });
            html += '</div>';
        } else {
            html += '<div class="rounded-xl bg-amber-50 border border-amber-200 p-2.5 text-amber-800 font-medium"><i class="fa-solid fa-circle-info mr-1"></i>ยังไม่มีการเปิดใบสั่งซื้อ (PO) สำหรับ Job นี้</div>';
        }

        // Items List
        if (!d.items || d.items.length === 0) {
            html += '<div class="text-center text-slate-500 py-6">ไม่พบรายการอะไหล่/อุปกรณ์ในใบเสนอราคาหรือ PO ของ Job นี้</div>';
        } else {
            html += '<div class="space-y-2">';
            d.items.forEach(function(it, idx) {
                let stCls = 'bg-rose-100 text-rose-800';
                if (it.status_code === 'in_stock' || it.status_code === 'po_received') stCls = 'bg-emerald-100 text-emerald-800';
                else if (it.status_code === 'po_pending') stCls = 'bg-amber-100 text-amber-800';

                html += '<div class="rounded-xl border border-slate-200 bg-white p-3 space-y-1.5 shadow-2xs">';
                html += '  <div class="flex items-start justify-between gap-2">';
                html += '    <div class="font-bold text-slate-800">' + (idx + 1) + '. ' + it.name + (it.code && it.code !== '-' ? ' <span class="text-slate-400 font-normal">(' + it.code + ')</span>' : '') + '</div>';
                html += '    <span class="shrink-0 px-2 py-0.5 rounded-full text-[10px] font-bold ' + stCls + '">' + it.status_label + '</span>';
                html += '  </div>';
                html += '  <div class="flex flex-wrap gap-2 text-[11px] text-slate-600">';
                html += '    <span>ต้องใช้: <b>' + it.req_qty + '</b> ' + (it.unit || '') + '</span>';
                html += '    <span>• สต๊อกคงเหลือ: <b class="' + (it.stock_qty > 0 ? 'text-emerald-700' : 'text-rose-600') + '">' + it.stock_qty + '</b></span>';
                if (it.po_nos && it.po_nos.length > 0) {
                    html += '    <span>• PO: <b class="text-blue-700">' + it.po_nos.join(', ') + '</b> (รับแล้ว ' + it.po_received + '/' + it.po_ordered + ')</span>';
                }
                html += '  </div>';
                html += '</div>';
            });
            html += '</div>';
        }
        bodyEl.innerHTML = html;
    }

    modal.classList.remove('hidden');
    modal.classList.add('flex');
}

function closeJobEquipmentModal() {
    const modal = document.getElementById('job-equipment-modal');
    if (modal) {
        modal.classList.add('hidden');
        modal.classList.remove('flex');
    }
}

const _jeJobSelect = document.getElementById('vu-job-id');
const _jeJobInput = document.getElementById('vu-job-no');
if (_jeJobSelect) {
    _jeJobSelect.addEventListener('change', function() {
        setTimeout(fetchJobEquipmentStatus, 60);
    });
}
if (_jeJobInput) {
    _jeJobInput.addEventListener('change', fetchJobEquipmentStatus);
}
if ((_jeJobSelect && _jeJobSelect.value) || (_jeJobInput && _jeJobInput.value.trim() !== '')) {
    fetchJobEquipmentStatus();
}
</script>
