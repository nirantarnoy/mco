<?php

use yii\helpers\Html;
use yii\helpers\Url;

/** @var \yii\web\View $this */
/** @var int $openTripsCount */
/** @var int $todayTripsCount */
/** @var int $planAlertCount */
/** @var int $inProgressMaintCount */

$this->title = 'MCO Field Portal';
$totalActionItems = $openTripsCount + $planAlertCount + $inProgressMaintCount;
?>

<div class="space-y-4">
    <!-- Brand Header Card (MCO Field Style) -->
    <div class="bg-white rounded-3xl shadow-sm border border-slate-200/80 p-5 space-y-4">
        <div class="flex items-center justify-between gap-3">
            <div class="flex items-center gap-3.5">
                <div class="w-12 h-12 rounded-2xl bg-emerald-700 text-white flex items-center justify-center shadow-md shadow-emerald-700/20">
                    <i class="fa-solid fa-car-side text-xl"></i>
                </div>
                <div>
                    <div class="text-xl font-bold text-slate-900 leading-tight">MCO Field</div>
                    <div class="text-xs font-medium text-slate-500 tracking-wide">MCO AUTOMATION</div>
                </div>
            </div>
            <a href="<?= Url::to(['/vehicle-usage/history']) ?>" class="relative w-10 h-10 rounded-full bg-slate-100 hover:bg-slate-200 text-slate-600 flex items-center justify-center transition">
                <i class="fa-regular fa-bell text-base"></i>
                <?php if ($totalActionItems > 0): ?>
                    <span class="absolute -top-0.5 -right-0.5 min-w-[20px] h-5 px-1 rounded-full bg-rose-600 text-white text-[10px] font-bold flex items-center justify-center">
                        <?= $totalActionItems ?>
                    </span>
                <?php endif; ?>
            </a>
        </div>

        <!-- Today's Summary Highlight Card -->
        <div class="rounded-2xl bg-emerald-50 border border-emerald-200/80 p-4 space-y-2">
            <div class="text-base font-bold text-emerald-900">งานของฉันวันนี้</div>
            <div class="flex items-center gap-3">
                <div class="text-4xl font-extrabold text-emerald-700 leading-none"><?= $totalActionItems ?></div>
                <div class="text-xs sm:text-sm text-emerald-800 leading-snug">
                    <div class="font-semibold">รายการที่ต้องดำเนินการ / ติดตาม</div>
                    <div class="text-[11px] text-emerald-700/90 mt-0.5">
                        เที่ยววันนี้ <?= $todayTripsCount ?> • ค้างคืนรถ <?= $openTripsCount ?> • ซ่อม/ครบระยะ <?= $inProgressMaintCount + $planAlertCount ?>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- 2-Column Card Menu Grid (Replaces Bottom Nav) -->
    <div class="grid grid-cols-2 gap-3.5">
        <!-- 1. บันทึกใช้รถ -->
        <a href="<?= Url::to(['/vehicle-usage/form']) ?>"
           class="group bg-white hover:bg-emerald-50/40 active:scale-[0.98] transition rounded-3xl border border-slate-200/80 shadow-sm p-5 flex flex-col items-center text-center gap-2">
            <div class="w-12 h-12 rounded-2xl bg-emerald-100 text-emerald-700 flex items-center justify-center text-xl group-hover:scale-105 transition">
                <i class="fa-solid fa-pen-to-square"></i>
            </div>
            <div class="text-base font-bold text-slate-900 leading-tight mt-1">บันทึกใช้รถ</div>
            <div class="text-xs text-slate-500 leading-snug">ออกรถ / คืนรถ<br>ถ่ายรูป OCR ไมล์</div>
        </a>

        <!-- 2. ประวัติการใช้รถ -->
        <a href="<?= Url::to(['/vehicle-usage/history']) ?>"
           class="relative group bg-white hover:bg-blue-50/40 active:scale-[0.98] transition rounded-3xl border border-slate-200/80 shadow-sm p-5 flex flex-col items-center text-center gap-2">
            <?php if ($openTripsCount > 0): ?>
                <span class="absolute top-3 right-3 px-2 py-0.5 rounded-full bg-amber-100 text-amber-800 text-[10px] font-bold">
                    ค้าง <?= $openTripsCount ?>
                </span>
            <?php endif; ?>
            <div class="w-12 h-12 rounded-2xl bg-blue-100 text-blue-700 flex items-center justify-center text-xl group-hover:scale-105 transition">
                <i class="fa-solid fa-clock-rotate-left"></i>
            </div>
            <div class="text-base font-bold text-slate-900 leading-tight mt-1">ประวัติใช้รถ</div>
            <div class="text-xs text-slate-500 leading-snug">ดูรายการย้อนหลัง<br>อัปเดตคืนรถ</div>
        </a>

        <!-- 3. แจ้งซ่อมรถ -->
        <a href="<?= Url::to(['/vehicle-maintenance/index']) ?>"
           class="relative group bg-white hover:bg-amber-50/40 active:scale-[0.98] transition rounded-3xl border border-slate-200/80 shadow-sm p-5 flex flex-col items-center text-center gap-2">
            <?php if ($inProgressMaintCount > 0): ?>
                <span class="absolute top-3 right-3 px-2 py-0.5 rounded-full bg-rose-100 text-rose-700 text-[10px] font-bold">
                    ซ่อม <?= $inProgressMaintCount ?>
                </span>
            <?php endif; ?>
            <div class="w-12 h-12 rounded-2xl bg-amber-100 text-amber-700 flex items-center justify-center text-xl group-hover:scale-105 transition">
                <i class="fa-solid fa-wrench"></i>
            </div>
            <div class="text-base font-bold text-slate-900 leading-tight mt-1">แจ้งซ่อมรถ</div>
            <div class="text-xs text-slate-500 leading-snug">แจ้งอาการเสีย<br>แนบรูป / บิลซ่อม</div>
        </a>

        <!-- 4. ข้อมูลรถยนต์ & แผนบำรุงรักษา -->
        <a href="<?= Url::to(['/vehicle-usage/vehicles']) ?>"
           class="relative group bg-white hover:bg-cyan-50/40 active:scale-[0.98] transition rounded-3xl border border-slate-200/80 shadow-sm p-5 flex flex-col items-center text-center gap-2">
            <?php if ($planAlertCount > 0): ?>
                <span class="absolute top-3 right-3 px-2 py-0.5 rounded-full bg-rose-100 text-rose-700 text-[10px] font-bold">
                    เตือน <?= $planAlertCount ?>
                </span>
            <?php endif; ?>
            <div class="w-12 h-12 rounded-2xl bg-cyan-100 text-cyan-700 flex items-center justify-center text-xl group-hover:scale-105 transition">
                <i class="fa-solid fa-car"></i>
            </div>
            <div class="text-base font-bold text-slate-900 leading-tight mt-1">ข้อมูลรถยนต์</div>
            <div class="text-xs text-slate-500 leading-snug">ทะเบียน / Fuel Rate<br>แผนบำรุงรักษา</div>
        </a>

        <!-- 5. รายงานสรุปการใช้รถ -->
        <a href="<?= Url::to(['/vehicle-usage/report']) ?>"
           class="group bg-white hover:bg-violet-50/40 active:scale-[0.98] transition rounded-3xl border border-slate-200/80 shadow-sm p-5 flex flex-col items-center text-center gap-2">
            <div class="w-12 h-12 rounded-2xl bg-violet-100 text-violet-700 flex items-center justify-center text-xl group-hover:scale-105 transition">
                <i class="fa-solid fa-chart-column"></i>
            </div>
            <div class="text-base font-bold text-slate-900 leading-tight mt-1">รายงานใช้รถ</div>
            <div class="text-xs text-slate-500 leading-snug">สรุปรายวัน / Pivot<br>ส่งเข้า LINE OA</div>
        </a>

        <!-- 6. ค้นหาอะไหล่ / อุปกรณ์ -->
        <a href="<?= Url::to(['/vehicle-usage/parts-search']) ?>"
           class="group bg-white hover:bg-teal-50/40 active:scale-[0.98] transition rounded-3xl border border-slate-200/80 shadow-sm p-5 flex flex-col items-center text-center gap-2">
            <div class="w-12 h-12 rounded-2xl bg-teal-100 text-teal-700 flex items-center justify-center text-xl group-hover:scale-105 transition">
                <i class="fa-solid fa-boxes-stacked"></i>
            </div>
            <div class="text-base font-bold text-slate-900 leading-tight mt-1">ค้นหาอะไหล่</div>
            <div class="text-xs text-slate-500 leading-snug">ตรวจของคงเหลือ<br>ยอด PO ค้างรับ</div>
        </a>

        <!-- 7. ถาม AI ผู้ช่วย -->
        <a href="<?= Url::to(['/ai-assistant/index']) ?>"
           class="col-span-2 group bg-gradient-to-r from-indigo-600 to-blue-600 hover:from-indigo-700 hover:to-blue-700 active:scale-[0.99] transition rounded-3xl shadow-sm p-4 flex items-center justify-center gap-3 text-white">
            <div class="w-11 h-11 rounded-2xl bg-white/15 flex items-center justify-center text-xl">
                <i class="fa-solid fa-robot"></i>
            </div>
            <div class="text-left">
                <div class="text-base font-bold leading-tight">ถาม AI ผู้ช่วย MCO ERP</div>
                <div class="text-xs text-indigo-100">เช็คอะไหล่ Job / สต๊อก / สถานะ PO / ส่ง LINE</div>
            </div>
        </a>
    </div>
</div>
