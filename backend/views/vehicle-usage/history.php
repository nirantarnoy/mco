<?php

use backend\models\VehicleUsage;
use yii\helpers\Html;
use yii\helpers\Url;

/** @var \yii\web\View $this */
/** @var \backend\models\VehicleUsage[] $items */
/** @var array $summary */
/** @var string $month */
/** @var int|null $vehicle_id */
/** @var string|null $driver_name */
/** @var \backend\models\Vehicle[] $vehicles */

$this->title = 'ประวัติและสรุปการใช้รถ';
?>

<div class="space-y-4">
    <!-- Filter Bar -->
    <form method="get" class="bg-white rounded-2xl shadow-sm border border-slate-200/80 p-3.5 space-y-2.5">
        <input type="hidden" name="r" value="vehicle-usage/history">
        <div class="grid grid-cols-2 sm:grid-cols-4 gap-2.5">
            <div>
                <label class="block text-[11px] font-medium text-slate-500 mb-1">เดือน</label>
                <input type="month" name="month" value="<?= Html::encode($month) ?>"
                       class="w-full h-10 px-3 rounded-xl border border-slate-300 bg-slate-50 text-xs sm:text-sm outline-none focus:border-blue-500">
            </div>
            <div>
                <label class="block text-[11px] font-medium text-slate-500 mb-1">รถยนต์</label>
                <select name="vehicle_id" class="w-full h-10 px-2.5 rounded-xl border border-slate-300 bg-slate-50 text-xs sm:text-sm outline-none focus:border-blue-500">
                    <option value="">ทุกคัน</option>
                    <?php foreach ($vehicles as $v): ?>
                        <option value="<?= $v->id ?>" <?= $vehicle_id == $v->id ? 'selected' : '' ?>><?= Html::encode($v->license_plate) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div>
                <label class="block text-[11px] font-medium text-slate-500 mb-1">ชื่อพนักงาน</label>
                <input type="text" name="driver_name" value="<?= Html::encode($driver_name) ?>" placeholder="ค้นหาชื่อ..."
                       class="w-full h-10 px-3 rounded-xl border border-slate-300 bg-slate-50 text-xs sm:text-sm outline-none focus:border-blue-500">
            </div>
            <div>
                <label class="block text-[11px] font-medium text-slate-500 mb-1">Job No.</label>
                <input type="text" name="job_no" value="<?= Html::encode($job_no ?? '') ?>" placeholder="ค้นหา Job..."
                       class="w-full h-10 px-3 rounded-xl border border-slate-300 bg-slate-50 text-xs sm:text-sm outline-none focus:border-blue-500">
            </div>
        </div>
        <div class="flex items-center gap-2">
            <button type="submit" class="flex-1 h-10 rounded-xl bg-blue-600 hover:bg-blue-700 text-white text-xs sm:text-sm font-medium flex items-center justify-center gap-1.5 transition">
                <i class="fa-solid fa-magnifying-glass"></i> ค้นหา
            </button>
            <a href="<?= Url::to(['vehicle-usage/export-excel', 'month' => $month, 'vehicle_id' => $vehicle_id, 'driver_name' => $driver_name]) ?>"
               class="h-10 px-3.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs sm:text-sm font-medium flex items-center gap-1.5 transition">
                <i class="fa-solid fa-file-excel"></i> Export
            </a>
        </div>
    </form>

    <!-- Summary Cards -->
    <div class="grid grid-cols-2 sm:grid-cols-4 gap-2.5">
        <div class="bg-white rounded-2xl p-3.5 border border-slate-200/80 shadow-sm">
            <div class="text-[11px] text-slate-500">จำนวนเที่ยว</div>
            <div class="text-xl font-bold text-slate-800 mt-0.5"><?= number_format($summary['trips']) ?> <span class="text-xs font-normal text-slate-400">ครั้ง</span></div>
        </div>
        <div class="bg-white rounded-2xl p-3.5 border border-slate-200/80 shadow-sm">
            <div class="text-[11px] text-slate-500">ระยะทางรวม</div>
            <div class="text-xl font-bold text-blue-600 mt-0.5"><?= number_format($summary['distance'], 1) ?> <span class="text-xs font-normal text-slate-400">กม.</span></div>
        </div>
        <div class="bg-white rounded-2xl p-3.5 border border-slate-200/80 shadow-sm">
            <div class="text-[11px] text-slate-500">ค่าน้ำมัน (Rate)</div>
            <div class="text-xl font-bold text-emerald-600 mt-0.5"><?= number_format($summary['fuel_cost'], 2) ?> <span class="text-xs font-normal text-slate-400">฿</span></div>
        </div>
        <div class="bg-gradient-to-br from-slate-900 to-blue-950 text-white rounded-2xl p-3.5 shadow-sm">
            <div class="text-[11px] text-slate-300">ยอดรวมทั้งหมด</div>
            <div class="text-xl font-bold text-amber-400 mt-0.5"><?= number_format($summary['total_cost'], 2) ?> <span class="text-xs font-normal text-slate-300">฿</span></div>
        </div>
    </div>

    <!-- Summary by Job Cost -->
    <?php if (!empty($jobSummary)): ?>
        <div class="bg-white rounded-2xl shadow-sm border border-slate-200/80 overflow-hidden">
            <div class="px-4 py-2.5 border-b border-slate-100 flex items-center justify-between bg-slate-50/60">
                <h3 class="text-xs font-bold text-slate-700"><i class="fa-solid fa-briefcase text-blue-600 mr-1.5"></i>สรุปต้นทุนการใช้รถแยกตาม Job</h3>
                <span class="text-[11px] text-slate-400"><?= count($jobSummary) ?> Job</span>
            </div>
            <div class="divide-y divide-slate-100">
                <?php foreach ($jobSummary as $js): ?>
                    <div class="px-4 py-2.5 flex items-center justify-between text-xs">
                        <div class="min-w-0">
                            <span class="font-bold text-slate-800"><?= Html::encode($js['job_no']) ?></span>
                            <?php if (!empty($js['job_description']) && $js['job_description'] !== $js['job_no']): ?>
                                <span class="text-slate-500 ml-1">(<?= Html::encode($js['job_description']) ?>)</span>
                            <?php endif; ?>
                            <div class="text-[11px] text-slate-400"><?= $js['trips'] ?> เที่ยว · <?= number_format($js['distance'], 1) ?> กม.</div>
                        </div>
                        <div class="text-right flex-shrink-0">
                            <div class="font-bold text-emerald-700"><?= number_format($js['total_cost'], 2) ?> ฿</div>
                            <div class="text-[10px] text-slate-400">รถ <?= number_format($js['fuel_cost'], 0) ?> + แรง <?= number_format($js['daily_rate'], 0) ?></div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    <?php endif; ?>

    <!-- Usage Cards -->
    <?php if (empty($items)): ?>
        <div class="bg-white rounded-2xl border border-slate-200 p-10 text-center">
            <i class="fa-solid fa-car-burst text-slate-300 text-4xl mb-3"></i>
            <div class="text-sm font-medium text-slate-500">ยังไม่มีรายการใช้รถในเดือนนี้</div>
            <a href="<?= Url::to(['vehicle-usage/form']) ?>" class="mt-3 inline-flex items-center gap-1.5 px-4 py-2 rounded-xl bg-blue-600 text-white text-xs font-medium">
                <i class="fa-solid fa-plus"></i> บันทึกการใช้รถใหม่
            </a>
        </div>
    <?php else: ?>
        <div class="space-y-3">
            <?php foreach ($items as $item): ?>
                <?php $isCompleted = ($item->status == VehicleUsage::STATUS_COMPLETED); ?>
                <div class="bg-white rounded-2xl shadow-sm border border-slate-200/80 overflow-hidden">
                    <div class="p-4">
                        <div class="flex items-start justify-between gap-2">
                            <div>
                                <div class="flex items-center gap-2 flex-wrap">
                                    <span class="text-sm font-bold text-slate-900">
                                        <i class="fa-solid fa-car text-blue-600 mr-1"></i>
                                        <?= Html::encode($item->vehicle ? $item->vehicle->license_plate : '-') ?>
                                    </span>
                                    <?php if ($isCompleted): ?>
                                        <span class="px-2 py-0.5 rounded-full text-[10px] font-semibold bg-emerald-100 text-emerald-700">เสร็จสิ้น</span>
                                    <?php else: ?>
                                        <span class="px-2 py-0.5 rounded-full text-[10px] font-semibold bg-amber-100 text-amber-800">กำลังใช้รถ</span>
                                    <?php endif; ?>
                                </div>
                                <div class="text-xs text-slate-500 mt-1">
                                    <i class="fa-regular fa-calendar mr-1"></i><?= date('d/m/Y', strtotime($item->usage_date)) ?>
                                    <?php if ($item->start_time): ?>
                                        <span class="ml-1.5"><i class="fa-regular fa-clock mr-0.5"></i><?= Html::encode($item->start_time) ?><?= $item->end_time ? ' - ' . Html::encode($item->end_time) : '' ?></span>
                                    <?php endif; ?>
                                </div>
                            </div>
                            <div class="text-right">
                                <div class="text-base font-bold text-slate-900"><?= number_format((float)$item->total_cost, 2) ?> ฿</div>
                                <div class="text-[11px] text-slate-600 font-medium"><i class="fa-solid fa-steering-wheel text-[10px] mr-0.5"></i>คนขับ: <?= Html::encode($item->driver_name) ?></div>
                                <?php if (!empty($item->companions)): ?>
                                    <div class="text-[10px] text-slate-500">ผู้ติดตาม: <?= Html::encode($item->companions) ?></div>
                                <?php endif; ?>
                            </div>
                        </div>

                        <div class="mt-3 grid grid-cols-3 gap-2 bg-slate-50 rounded-xl p-2.5 text-center text-xs">
                            <div>
                                <div class="text-[10px] text-slate-400">เลขไมล์</div>
                                <div class="font-semibold text-slate-700"><?= number_format((float)$item->start_mileage, 0) ?> → <?= $item->end_mileage !== null ? number_format((float)$item->end_mileage, 0) : '?' ?></div>
                            </div>
                            <div class="border-x border-slate-200">
                                <div class="text-[10px] text-slate-400">ระยะทาง</div>
                                <div class="font-bold text-blue-700"><?= number_format((float)$item->distance_km, 1) ?> กม.</div>
                            </div>
                            <div>
                                <div class="text-[10px] text-slate-400">Rate + น้ำมัน</div>
                                <div class="font-semibold text-emerald-700"><?= number_format((float)$item->daily_rate, 0) ?> + <?= number_format((float)$item->fuel_cost, 0) ?></div>
                            </div>
                        </div>

                        <?php if (!empty($item->job_no) || !empty($item->destination) || !empty($item->purpose)): ?>
                            <div class="mt-2.5 text-xs text-slate-600 space-y-0.5">
                                <?php if (!empty($item->job_no)): ?>
                                    <div><span class="font-semibold text-slate-700">Job:</span> <?= Html::encode($item->job_no) ?></div>
                                <?php endif; ?>
                                <?php if (!empty($item->destination)): ?>
                                    <div><i class="fa-solid fa-location-dot text-rose-500 mr-1"></i><?= Html::encode($item->destination) ?></div>
                                <?php endif; ?>
                                <?php if (!empty($item->purpose)): ?>
                                    <div class="text-slate-500"><?= Html::encode($item->purpose) ?></div>
                                <?php endif; ?>
                            </div>
                        <?php endif; ?>

                        <?php if (!empty($item->photos)): ?>
                            <div class="mt-3 flex items-center gap-2 overflow-x-auto pb-1">
                                <?php foreach ($item->photos as $p): ?>
                                    <a href="<?= Yii::$app->request->baseUrl . '/uploads/vehicle_usage/' . Html::encode($p->file_name) ?>" target="_blank"
                                       class="relative flex-shrink-0 w-16 h-16 rounded-xl overflow-hidden border border-slate-200 bg-slate-100">
                                        <img src="<?= Yii::$app->request->baseUrl . '/uploads/vehicle_usage/' . Html::encode($p->file_name) ?>" class="w-full h-full object-cover">
                                        <span class="absolute bottom-0 inset-x-0 bg-black/55 text-white text-[9px] text-center truncate px-0.5"><?= Html::encode($p->getTypeLabel()) ?></span>
                                    </a>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>

                        <div class="mt-3 pt-2.5 border-t border-slate-100 flex items-center justify-end gap-2">
                            <a href="<?= Url::to(['vehicle-usage/form', 'id' => $item->id]) ?>"
                               class="px-3 py-1.5 rounded-lg text-xs font-medium <?= $isCompleted ? 'bg-slate-100 text-slate-700 hover:bg-slate-200' : 'bg-amber-500 text-white hover:bg-amber-600' ?> transition">
                                <i class="fa-solid <?= $isCompleted ? 'fa-pen' : 'fa-flag-checkered' ?> mr-1"></i>
                                <?= $isCompleted ? 'แก้ไข' : 'บันทึกคืนรถ' ?>
                            </a>
                            <a href="<?= Url::to(['vehicle-usage/delete', 'id' => $item->id]) ?>"
                               onclick="var a=this; showAppConfirm({type:'error',title:'ยืนยันการลบ',message:'ยืนยันการลบรายการนี้ใช่หรือไม่?',okText:'ลบรายการ',onConfirm:function(){window.location.href=a.href;}}); return false;"
                               class="px-3 py-1.5 rounded-lg text-xs font-medium bg-rose-50 text-rose-600 hover:bg-rose-100 transition">
                                <i class="fa-solid fa-trash"></i>
                            </a>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>
