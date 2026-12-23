<?php

use yii\helpers\Html;
use yii\helpers\Url;

/** @var \yii\web\View $this */
/** @var array $items */
/** @var string $q */
/** @var string $filter */

$this->title = 'ค้นหาอะไหล่ / อุปกรณ์';
?>

<div class="space-y-4">
    <!-- Search Card -->
    <div class="bg-white rounded-2xl shadow-sm border border-slate-200/80 p-4 space-y-3">
        <div class="flex items-center gap-2 text-sm font-bold text-slate-800">
            <i class="fa-solid fa-boxes-stacked text-teal-600"></i>
            <span>ค้นหาอะไหล่ / อุปกรณ์ (สต๊อก & PO ค้างรับ)</span>
        </div>
        <form method="get" action="<?= Url::to(['parts-search']) ?>" class="space-y-2.5">
            <input type="hidden" name="r" value="vehicle-usage/parts-search">
            <input type="hidden" name="filter" value="<?= Html::encode($filter) ?>">
            <div class="flex gap-2">
                <input type="text" name="q" value="<?= Html::encode($q) ?>"
                       placeholder="พิมพ์รหัสสินค้า เช่น ELEC, CARM..."
                       class="flex-1 h-12 px-3.5 rounded-xl border border-slate-300 bg-slate-50/50 focus:bg-white focus:border-teal-500 outline-none text-sm">
                <button type="submit" class="h-12 px-4 rounded-xl bg-teal-600 hover:bg-teal-700 text-white font-semibold text-sm flex items-center gap-1.5 shrink-0">
                    <i class="fa-solid fa-magnifying-glass"></i> ค้นหา
                </button>
            </div>
            <div class="flex flex-wrap gap-1.5 text-xs">
                <a href="<?= Url::to(['parts-search', 'q' => $q, 'filter' => 'all']) ?>"
                   class="px-3 py-1 rounded-full font-semibold transition <?= $filter === 'all' ? 'bg-slate-800 text-white' : 'bg-slate-100 text-slate-600' ?>">
                    ทั้งหมด
                </a>
                <a href="<?= Url::to(['parts-search', 'q' => $q, 'filter' => 'in_stock']) ?>"
                   class="px-3 py-1 rounded-full font-semibold transition <?= $filter === 'in_stock' ? 'bg-emerald-600 text-white' : 'bg-emerald-50 text-emerald-700' ?>">
                    มีสต๊อก
                </a>
                <a href="<?= Url::to(['parts-search', 'q' => $q, 'filter' => 'po_pending']) ?>"
                   class="px-3 py-1 rounded-full font-semibold transition <?= $filter === 'po_pending' ? 'bg-amber-600 text-white' : 'bg-amber-50 text-amber-800' ?>">
                    มี PO ค้างรับ
                </a>
                <?php if ($q !== '' || $filter !== 'all'): ?>
                    <a href="<?= Url::to(['parts-search']) ?>" class="px-3 py-1 rounded-full bg-rose-50 text-rose-600 font-semibold">
                        ล้างค่า
                    </a>
                <?php endif; ?>
            </div>
        </form>
    </div>

    <!-- Result List -->
    <div class="bg-white rounded-2xl shadow-sm border border-slate-200/80 overflow-hidden">
        <div class="px-4 py-3 border-b border-slate-100 flex items-center justify-between">
            <h3 class="text-sm font-bold text-slate-800">รายการอะไหล่ / อุปกรณ์</h3>
            <span class="text-xs text-slate-500 font-medium">ทั้งหมด <?= number_format($totalCount ?? count($items)) ?> รายการ (หน้า <?= $page ?? 1 ?>/<?= $totalPages ?? 1 ?>)</span>
        </div>

        <?php if (empty($items)): ?>
            <div class="p-8 text-center text-sm text-slate-400">
                ไม่พบรายการอะไหล่/อุปกรณ์ที่ตรงกับเงื่อนไข
            </div>
        <?php else: ?>
            <div class="divide-y divide-slate-100">
                <?php foreach ($items as $it): ?>
                    <div class="p-4 hover:bg-slate-50/70 space-y-2">
                        <div class="flex items-start justify-between gap-2">
                            <div class="min-w-0">
                                <span class="inline-block px-2 py-0.5 rounded-md bg-slate-100 text-slate-700 font-mono text-[11px] font-bold mb-1">
                                    <?= Html::encode($it['code']) ?>
                                </span>
                                <div class="text-sm font-bold text-slate-900 leading-snug">
                                    <?= Html::encode($it['name']) ?>
                                </div>
                            </div>
                        </div>

                        <div class="grid grid-cols-2 gap-2 pt-1">
                            <!-- สต๊อกคงเหลือ -->
                            <div class="rounded-xl px-3 py-2 border <?= $it['stock_qty'] > 0 ? 'bg-emerald-50/70 border-emerald-200' : 'bg-rose-50/60 border-rose-200' ?>">
                                <div class="text-[11px] text-slate-500">จำนวนคงเหลือ</div>
                                <div class="text-base font-extrabold <?= $it['stock_qty'] > 0 ? 'text-emerald-700' : 'text-rose-600' ?>">
                                    <?= number_format($it['stock_qty'], fmod($it['stock_qty'], 1) == 0 ? 0 : 2) ?>
                                    <span class="text-xs font-normal"><?= Html::encode($it['unit']) ?></span>
                                </div>
                            </div>

                            <!-- ยอดใน PO ค้างรับ -->
                            <div class="rounded-xl px-3 py-2 border <?= $it['po_pending_qty'] > 0 ? 'bg-amber-50/80 border-amber-200' : 'bg-slate-50 border-slate-200' ?>">
                                <div class="text-[11px] text-slate-500">ยอดใน PO ค้างรับ</div>
                                <div class="text-base font-extrabold <?= $it['po_pending_qty'] > 0 ? 'text-amber-700' : 'text-slate-400' ?>">
                                    <?= number_format($it['po_pending_qty'], fmod($it['po_pending_qty'], 1) == 0 ? 0 : 2) ?>
                                    <span class="text-xs font-normal"><?= Html::encode($it['unit']) ?></span>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
            <?php if (($totalPages ?? 1) > 1): ?>
                <div class="px-4 py-3 border-t border-slate-100 bg-slate-50 flex items-center justify-between gap-2 text-xs">
                    <?php if (($page ?? 1) > 1): ?>
                        <a href="<?= Url::to(['parts-search', 'q' => $q, 'filter' => $filter, 'page' => $page - 1]) ?>"
                           class="px-3.5 py-2 rounded-xl bg-white border border-slate-300 text-slate-700 font-semibold">
                            <i class="fa-solid fa-chevron-left mr-1"></i> ก่อนหน้า
                        </a>
                    <?php else: ?>
                        <span class="px-3.5 py-2 rounded-xl bg-slate-100 text-slate-400">ก่อนหน้า</span>
                    <?php endif; ?>

                    <span class="font-semibold text-slate-600">หน้า <?= $page ?> / <?= $totalPages ?></span>

                    <?php if (($page ?? 1) < ($totalPages ?? 1)): ?>
                        <a href="<?= Url::to(['parts-search', 'q' => $q, 'filter' => $filter, 'page' => $page + 1]) ?>"
                           class="px-3.5 py-2 rounded-xl bg-teal-600 text-white font-semibold">
                            ถัดไป <i class="fa-solid fa-chevron-right ml-1"></i>
                        </a>
                    <?php else: ?>
                        <span class="px-3.5 py-2 rounded-xl bg-slate-100 text-slate-400">ถัดไป</span>
                    <?php endif; ?>
                </div>
            <?php endif; ?>
        <?php endif; ?>
    </div>
</div>
