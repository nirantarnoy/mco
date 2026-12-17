<?php

use yii\helpers\Html;
use yii\helpers\Url;
use backend\models\VehicleMaintenance;

/* @var $this yii\web\View */
/* @var $items VehicleMaintenance[] */
/* @var $vehicles backend\models\Vehicle[] */
/* @var $vehicle_id int|null */
/* @var $status int|null */
/* @var $latestMileages array */
/* @var $dueAlerts array */
/* @var $totalCost float */

$this->title = 'แจ้งซ่อมรถ & เช็คระยะ';
$uploadBase = Yii::$app->request->baseUrl . '/uploads/vehicle_maintenance/';
?>

<div class="space-y-4 pb-6">
    <!-- Header + Add Button -->
    <div class="flex items-center justify-between">
        <div>
            <h2 class="text-lg font-bold text-slate-800 flex items-center gap-2">
                <i class="fa-solid fa-wrench text-amber-600"></i> ซ่อมรถ & เช็คระยะ
            </h2>
            <p class="text-xs text-slate-500">รวม <?= count($items) ?> รายการ • ค่าซ่อมรวม <?= number_format($totalCost, 2) ?> บ.</p>
        </div>
        <a href="<?= Url::to(['vehicle-maintenance/form']) ?>"
           class="inline-flex items-center gap-1.5 px-3.5 py-2.5 rounded-xl bg-amber-600 hover:bg-amber-700 text-white text-xs font-semibold shadow-sm transition">
            <i class="fa-solid fa-plus"></i> แจ้งซ่อม / บันทึกซ่อม
        </a>
    </div>

    <!-- Due Maintenance Alerts -->
    <?php if (!empty($dueAlerts)): ?>
        <div class="rounded-2xl bg-rose-50 border border-rose-200 p-3.5 space-y-2">
            <div class="text-xs font-bold text-rose-700 flex items-center gap-1.5">
                <i class="fa-solid fa-bell animate-bounce"></i> แจ้งเตือนรถครบ/ใกล้ครบระยะซ่อม (<?= count($dueAlerts) ?> รายการ)
            </div>
            <?php foreach ($dueAlerts as $da): ?>
                <?php $it = $da['item']; ?>
                <div class="flex items-center justify-between gap-2 bg-white rounded-xl p-2.5 border border-rose-100 text-xs">
                    <div>
                        <span class="font-bold text-slate-800"><?= Html::encode($it->vehicle ? $it->vehicle->license_plate : ('รถ #' . $it->vehicle_id)) ?></span>
                        <span class="text-rose-600 ml-1"><?= Html::encode($da['message']) ?></span>
                        <div class="text-[11px] text-slate-500"><?= Html::encode($it->symptom) ?></div>
                    </div>
                    <a href="<?= Url::to(['vehicle-maintenance/form', 'id' => $it->id]) ?>" class="shrink-0 text-blue-600 font-semibold hover:underline">ดู/แก้</a>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

    <!-- Filter Bar -->
    <form method="get" action="<?= Url::to(['vehicle-maintenance/index']) ?>" class="bg-white rounded-2xl border border-slate-200 p-3 grid grid-cols-12 gap-2">
        <input type="hidden" name="r" value="vehicle-maintenance/index">
        <select name="vehicle_id" class="col-span-5 h-10 px-2.5 rounded-xl border border-slate-300 text-xs bg-slate-50">
            <option value="">-- รถทุกคัน --</option>
            <?php foreach ($vehicles as $v): ?>
                <option value="<?= $v->id ?>" <?= (string)$vehicle_id === (string)$v->id ? 'selected' : '' ?>>
                    <?= Html::encode($v->license_plate) ?>
                </option>
            <?php endforeach; ?>
        </select>
        <select name="status" class="col-span-4 h-10 px-2.5 rounded-xl border border-slate-300 text-xs bg-slate-50">
            <option value="">-- ทุกสถานะ --</option>
            <option value="1" <?= (string)$status === '1' ? 'selected' : '' ?>>กำลังซ่อม</option>
            <option value="2" <?= (string)$status === '2' ? 'selected' : '' ?>>ซ่อมเสร็จแล้ว</option>
        </select>
        <button type="submit" class="col-span-3 h-10 rounded-xl bg-slate-800 text-white text-xs font-semibold">กรอง</button>
    </form>

    <!-- Maintenance Cards -->
    <?php if (empty($items)): ?>
        <div class="bg-white rounded-2xl border border-slate-200 p-8 text-center text-slate-400 text-sm">
            <i class="fa-solid fa-wrench text-3xl mb-2 block"></i>
            ยังไม่มีประวัติการซ่อมรถ
        </div>
    <?php else: ?>
        <div class="space-y-3">
            <?php foreach ($items as $item): ?>
                <?php
                $isDone = ((int)$item->status === VehicleMaintenance::STATUS_COMPLETED);
                $dueMsg = $item->getDueReminderAlert($latestMileages[$item->vehicle_id] ?? 0);
                ?>
                <div class="bg-white rounded-2xl border border-slate-200/90 shadow-sm p-4 space-y-2.5">
                    <div class="flex items-start justify-between gap-2">
                        <div>
                            <div class="flex items-center gap-2 flex-wrap">
                                <span class="font-bold text-slate-800 text-sm">
                                    <?= Html::encode($item->vehicle ? $item->vehicle->license_plate : ('รถ #' . $item->vehicle_id)) ?>
                                </span>
                                <span class="text-[11px] px-2 py-0.5 rounded-full font-semibold <?= $isDone ? 'bg-emerald-100 text-emerald-700' : 'bg-amber-100 text-amber-800' ?>">
                                    <?= $isDone ? 'ซ่อมเสร็จแล้ว' : 'กำลังซ่อม' ?>
                                </span>
                            </div>
                            <div class="text-[11px] text-slate-500 mt-0.5">
                                วันที่ <?= date('d/m/Y', strtotime($item->report_date)) ?>
                                <?php if ($item->current_mileage): ?>
                                    • ไมล์ <?= number_format($item->current_mileage, 0) ?> กม.
                                <?php endif; ?>
                            </div>
                        </div>
                        <div class="text-right">
                            <div class="text-sm font-bold text-slate-800"><?= number_format($item->total_cost, 2) ?> บ.</div>
                            <div class="text-[10px] text-slate-400">อะไหล่ <?= number_format($item->parts_cost, 0) ?> / แรง <?= number_format($item->labor_cost, 0) ?></div>
                        </div>
                    </div>

                    <div class="text-xs text-slate-700 bg-slate-50 rounded-xl p-2.5 space-y-1">
                        <div><span class="font-semibold text-slate-500">อาการ:</span> <?= Html::encode($item->symptom) ?></div>
                        <?php if (!empty($item->work_done)): ?>
                            <div><span class="font-semibold text-slate-500">งานที่ทำ/อู่:</span> <?= Html::encode($item->work_done) ?></div>
                        <?php endif; ?>
                    </div>

                    <?php if ($item->reminder_type !== VehicleMaintenance::REMINDER_NONE): ?>
                        <div class="text-[11px] px-2.5 py-1.5 rounded-lg <?= $dueMsg ? 'bg-rose-50 text-rose-700 font-semibold' : 'bg-blue-50 text-blue-700' ?>">
                            <i class="fa-solid fa-bell mr-1"></i>
                            <?php if ($dueMsg): ?>
                                <?= Html::encode($dueMsg) ?>
                            <?php elseif ($item->reminder_type === VehicleMaintenance::REMINDER_MILEAGE): ?>
                                เตือนครั้งถัดไปเมื่อถึงไมล์ <?= number_format($item->next_reminder_mileage, 0) ?> กม.
                            <?php elseif ($item->reminder_type === VehicleMaintenance::REMINDER_DATE && $item->next_reminder_date): ?>
                                เตือนครั้งถัดไปวันที่ <?= date('d/m/Y', strtotime($item->next_reminder_date)) ?>
                            <?php endif; ?>
                        </div>
                    <?php endif; ?>

                    <!-- Photos & Actions -->
                    <div class="flex items-center justify-between pt-1 border-t border-slate-100">
                        <div class="flex items-center gap-2 text-xs">
                            <?php if (!empty($item->symptom_photo)): ?>
                                <a href="<?= $uploadBase . Html::encode($item->symptom_photo) ?>" target="_blank" class="text-blue-600 hover:underline">
                                    <i class="fa-solid fa-image mr-0.5"></i>รูปอาการ
                                </a>
                            <?php endif; ?>
                            <?php if (!empty($item->bill_photo)): ?>
                                <a href="<?= $uploadBase . Html::encode($item->bill_photo) ?>" target="_blank" class="text-emerald-600 hover:underline">
                                    <i class="fa-solid fa-receipt mr-0.5"></i>รูปบิลซ่อม
                                </a>
                            <?php endif; ?>
                        </div>
                        <div class="flex items-center gap-2">
                            <a href="<?= Url::to(['vehicle-maintenance/form', 'id' => $item->id]) ?>" class="text-xs px-2.5 py-1 rounded-lg bg-blue-50 text-blue-700 font-medium">
                                <i class="fa-solid fa-pen mr-0.5"></i>แก้ไข
                            </a>
                            <a href="<?= Url::to(['vehicle-maintenance/delete', 'id' => $item->id]) ?>"
                               onclick="return confirm('ยืนยันลบรายการซ่อมนี้?')"
                               class="text-xs px-2.5 py-1 rounded-lg bg-rose-50 text-rose-600 font-medium">
                                <i class="fa-solid fa-trash"></i>
                            </a>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>
