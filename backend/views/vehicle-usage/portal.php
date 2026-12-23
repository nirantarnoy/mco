<?php

use yii\helpers\Html;
use yii\helpers\Url;

/** @var \yii\web\View $this */
/** @var int $openTripsCount */
/** @var int $todayTripsCount */
/** @var int $planAlertCount */
/** @var int $inProgressMaintCount */

$this->title = 'หน้าหลัก';
$totalActionItems = $openTripsCount + $planAlertCount + $inProgressMaintCount;

$thaiMonths = ['', 'ม.ค.', 'ก.พ.', 'มี.ค.', 'เม.ย.', 'พ.ค.', 'มิ.ย.', 'ก.ค.', 'ส.ค.', 'ก.ย.', 'ต.ค.', 'พ.ย.', 'ธ.ค.'];
$todayLabel = date('j') . ' ' . $thaiMonths[(int)date('n')] . ' ' . (date('Y') + 543);
?>

<div class="space-y-4">
    <!-- Overview Header & Live Metrics -->
    <section class="bg-gradient-to-br from-emerald-50/90 via-white to-white rounded-2xl border border-emerald-200/70 p-4 sm:p-5 space-y-4 shadow-2xs">
        <div class="flex items-center justify-between gap-3">
            <div>
                <div class="text-[11px] font-medium text-slate-400 uppercase tracking-wider">MCO AUTOMATION · <?= $todayLabel ?></div>
                <h1 class="text-lg font-bold text-slate-900 mt-0.5">สรุปงานภาคสนามวันนี้</h1>
            </div>
            <a href="<?= Url::to(['/vehicle-usage/history']) ?>"
               class="relative w-10 h-10 rounded-xl bg-slate-50 hover:bg-slate-100 border border-slate-200/80 text-slate-700 flex items-center justify-center transition"
               title="รายการที่ต้องติดตาม">
                <i class="fa-regular fa-bell text-base"></i>
                <?php if ($totalActionItems > 0): ?>
                    <span class="absolute -top-1 -right-1 min-w-[18px] h-[18px] px-1 rounded-full bg-rose-600 text-white text-[10px] font-bold flex items-center justify-center">
                        <?= $totalActionItems ?>
                    </span>
                <?php endif; ?>
            </a>
        </div>

        <!-- 3-Column Clean Metric Strip -->
        <div class="grid grid-cols-3 gap-2.5">
            <a href="<?= Url::to(['/vehicle-usage/history']) ?>" class="rounded-xl bg-emerald-50/70 border border-emerald-200/70 p-3 hover:bg-emerald-50 transition">
                <div class="text-[11px] font-medium text-emerald-800/80">เที่ยววันนี้</div>
                <div class="text-2xl font-bold text-emerald-900 tabular-nums mt-0.5"><?= $todayTripsCount ?></div>
            </a>
            <a href="<?= Url::to(['/vehicle-usage/history']) ?>" class="rounded-xl bg-amber-50/70 border border-amber-200/70 p-3 hover:bg-amber-50 transition">
                <div class="text-[11px] font-medium text-amber-800/80">ค้างคืนรถ</div>
                <div class="text-2xl font-bold text-amber-900 tabular-nums mt-0.5"><?= $openTripsCount ?></div>
            </a>
            <a href="<?= Url::to(['/vehicle-maintenance/index']) ?>" class="rounded-xl bg-slate-50 border border-slate-200/80 p-3 hover:bg-slate-100/70 transition">
                <div class="text-[11px] font-medium text-slate-500">ซ่อม / ครบระยะ</div>
                <div class="text-2xl font-bold <?= ($inProgressMaintCount + $planAlertCount) > 0 ? 'text-rose-600' : 'text-slate-800' ?> tabular-nums mt-0.5">
                    <?= $inProgressMaintCount + $planAlertCount ?>
                </div>
            </a>
        </div>
    </section>

    <!-- Bespoke Modern AI Command Launcher (Fresh Green-to-White Gradient) -->
    <a href="<?= Url::to(['/ai-assistant/index']) ?>"
       class="group block rounded-2xl bg-gradient-to-r from-emerald-100/85 via-teal-50/60 to-white hover:from-emerald-100 hover:border-emerald-400 active:scale-[0.99] transition border border-emerald-200/90 p-4 shadow-xs">
        <div class="flex items-center justify-between gap-3">
            <div class="flex items-center gap-3.5 min-w-0">
                <!-- Custom Minimalist AI Prism/Spark Icon (Light Badge) -->
                <div class="relative w-11 h-11 rounded-xl bg-emerald-50 border border-emerald-200/80 flex items-center justify-center shrink-0">
                    <svg viewBox="0 0 24 24" class="w-6 h-6 text-emerald-600" fill="none" xmlns="http://www.w3.org/2000/svg">
                        <path d="M12 2.5L14.3 9.2L21 11.5L14.3 13.8L12 20.5L9.7 13.8L3 11.5L9.7 9.2L12 2.5Z" fill="currentColor"/>
                        <circle cx="18.5" cy="5.5" r="1.5" fill="#0284C7"/>
                        <circle cx="5.5" cy="18" r="1.2" fill="#059669" opacity="0.7"/>
                    </svg>
                    <span class="absolute -bottom-0.5 -right-0.5 w-2.5 h-2.5 rounded-full bg-emerald-500 ring-2 ring-white"></span>
                </div>
                <div class="min-w-0">
                    <div class="flex items-center gap-2">
                        <span class="text-sm font-bold text-slate-900 tracking-tight">MCO Smart Assistant</span>
                        <span class="px-1.5 py-0.5 rounded bg-emerald-50 text-emerald-700 border border-emerald-200 text-[10px] font-semibold tracking-wide">AI</span>
                    </div>
                    <div class="text-xs text-slate-500 truncate mt-0.5">ถามสต๊อก · เช็คอะไหล่ใบงาน · ตรวจสอบ PO</div>
                </div>
            </div>
            <div class="w-8 h-8 rounded-lg bg-slate-100 group-hover:bg-emerald-600 group-hover:text-white text-slate-600 flex items-center justify-center transition shrink-0">
                <i class="fa-solid fa-arrow-right text-xs"></i>
            </div>
        </div>
    </a>

    <!-- Section Label -->
    <div class="px-1 pt-1 flex items-center justify-between">
        <span class="text-xs font-semibold text-slate-500">เมนูการทำงาน</span>
        <span class="text-[11px] text-slate-400">6 รายการ</span>
    </div>

    <!-- 2-Column Editorial Action Grid (Left-aligned, Crisp Hairline Cards) -->
    <div class="grid grid-cols-2 gap-3">
        <!-- 1. บันทึกใช้รถ -->
        <a href="<?= Url::to(['/vehicle-usage/form']) ?>"
           class="group bg-white hover:border-emerald-400 active:scale-[0.98] transition rounded-2xl border border-slate-200/90 p-4 flex flex-col justify-between min-h-[126px]">
            <div class="flex items-start justify-between">
                <div class="w-10 h-10 rounded-xl bg-emerald-50 text-emerald-700 border border-emerald-100 flex items-center justify-center text-base">
                    <i class="fa-solid fa-pen-to-square"></i>
                </div>
                <i class="fa-solid fa-chevron-right text-[10px] text-slate-300 group-hover:text-emerald-600 mt-1 transition"></i>
            </div>
            <div class="mt-3">
                <div class="text-sm font-bold text-slate-900 leading-snug">บันทึกใช้รถ</div>
                <div class="text-[11px] text-slate-500 mt-0.5 leading-snug">ออกรถ · คืนรถ · OCR ไมล์</div>
            </div>
        </a>

        <!-- 2. ค้นหาอะไหล่ -->
        <a href="<?= Url::to(['/vehicle-usage/parts-search']) ?>"
           class="group bg-white hover:border-teal-400 active:scale-[0.98] transition rounded-2xl border border-slate-200/90 p-4 flex flex-col justify-between min-h-[126px]">
            <div class="flex items-start justify-between">
                <div class="w-10 h-10 rounded-xl bg-teal-50 text-teal-700 border border-teal-100 flex items-center justify-center text-base">
                    <i class="fa-solid fa-boxes-stacked"></i>
                </div>
                <i class="fa-solid fa-chevron-right text-[10px] text-slate-300 group-hover:text-teal-600 mt-1 transition"></i>
            </div>
            <div class="mt-3">
                <div class="text-sm font-bold text-slate-900 leading-snug">ค้นหาอะไหล่</div>
                <div class="text-[11px] text-slate-500 mt-0.5 leading-snug">เช็คคงเหลือ · PO ค้างรับ</div>
            </div>
        </a>

        <!-- 3. ประวัติการใช้รถ -->
        <a href="<?= Url::to(['/vehicle-usage/history']) ?>"
           class="group bg-white hover:border-slate-400 active:scale-[0.98] transition rounded-2xl border border-slate-200/90 p-4 flex flex-col justify-between min-h-[126px]">
            <div class="flex items-start justify-between">
                <div class="w-10 h-10 rounded-xl bg-slate-100 text-slate-700 border border-slate-200/70 flex items-center justify-center text-base">
                    <i class="fa-solid fa-clock-rotate-left"></i>
                </div>
                <?php if ($openTripsCount > 0): ?>
                    <span class="px-2 py-0.5 rounded-md bg-amber-100 text-amber-800 text-[10px] font-bold">ค้าง <?= $openTripsCount ?></span>
                <?php else: ?>
                    <i class="fa-solid fa-chevron-right text-[10px] text-slate-300 mt-1"></i>
                <?php endif; ?>
            </div>
            <div class="mt-3">
                <div class="text-sm font-bold text-slate-900 leading-snug">ประวัติใช้รถ</div>
                <div class="text-[11px] text-slate-500 mt-0.5 leading-snug">ดูย้อนหลัง · บันทึกคืนรถ</div>
            </div>
        </a>

        <!-- 4. แจ้งซ่อมรถ -->
        <a href="<?= Url::to(['/vehicle-maintenance/index']) ?>"
           class="group bg-white hover:border-amber-400 active:scale-[0.98] transition rounded-2xl border border-slate-200/90 p-4 flex flex-col justify-between min-h-[126px]">
            <div class="flex items-start justify-between">
                <div class="w-10 h-10 rounded-xl bg-amber-50 text-amber-700 border border-amber-100 flex items-center justify-center text-base">
                    <i class="fa-solid fa-wrench"></i>
                </div>
                <?php if ($inProgressMaintCount > 0): ?>
                    <span class="px-2 py-0.5 rounded-md bg-rose-100 text-rose-700 text-[10px] font-bold">ซ่อม <?= $inProgressMaintCount ?></span>
                <?php else: ?>
                    <i class="fa-solid fa-chevron-right text-[10px] text-slate-300 mt-1"></i>
                <?php endif; ?>
            </div>
            <div class="mt-3">
                <div class="text-sm font-bold text-slate-900 leading-snug">แจ้งซ่อมรถ</div>
                <div class="text-[11px] text-slate-500 mt-0.5 leading-snug">แจ้งอาการ · แนบบิลซ่อม</div>
            </div>
        </a>

        <!-- 5. ข้อมูลรถยนต์ -->
        <a href="<?= Url::to(['/vehicle-usage/vehicles']) ?>"
           class="group bg-white hover:border-sky-400 active:scale-[0.98] transition rounded-2xl border border-slate-200/90 p-4 flex flex-col justify-between min-h-[126px]">
            <div class="flex items-start justify-between">
                <div class="w-10 h-10 rounded-xl bg-sky-50 text-sky-700 border border-sky-100 flex items-center justify-center text-base">
                    <i class="fa-solid fa-car"></i>
                </div>
                <?php if ($planAlertCount > 0): ?>
                    <span class="px-2 py-0.5 rounded-md bg-rose-100 text-rose-700 text-[10px] font-bold">เตือน <?= $planAlertCount ?></span>
                <?php else: ?>
                    <i class="fa-solid fa-chevron-right text-[10px] text-slate-300 mt-1"></i>
                <?php endif; ?>
            </div>
            <div class="mt-3">
                <div class="text-sm font-bold text-slate-900 leading-snug">ข้อมูลรถยนต์</div>
                <div class="text-[11px] text-slate-500 mt-0.5 leading-snug">ทะเบียน · แผนบำรุงรักษา</div>
            </div>
        </a>

        <!-- 6. รายงานใช้รถ -->
        <a href="<?= Url::to(['/vehicle-usage/report']) ?>"
           class="group bg-white hover:border-slate-400 active:scale-[0.98] transition rounded-2xl border border-slate-200/90 p-4 flex flex-col justify-between min-h-[126px]">
            <div class="flex items-start justify-between">
                <div class="w-10 h-10 rounded-xl bg-slate-100 text-slate-700 border border-slate-200/70 flex items-center justify-center text-base">
                    <i class="fa-solid fa-chart-simple"></i>
                </div>
                <i class="fa-solid fa-chevron-right text-[10px] text-slate-300 group-hover:text-slate-600 mt-1 transition"></i>
            </div>
            <div class="mt-3">
                <div class="text-sm font-bold text-slate-900 leading-snug">รายงานใช้รถ</div>
                <div class="text-[11px] text-slate-500 mt-0.5 leading-snug">สรุปรายวัน · ส่ง LINE OA</div>
            </div>
        </a>
    </div>
</div>
