<?php

use yii\helpers\Html;
use yii\helpers\Url;

/** @var \yii\web\View $this */
/** @var string $tab */
/** @var string $date_from */
/** @var string $date_to */
/** @var int|null $vehicle_id */
/** @var string|null $job_no */
/** @var \backend\models\Vehicle[] $vehicles */
/** @var array $grandTotal */
/** @var array $byDate */
/** @var array $byJob */
/** @var array $byVehicle */
/** @var array $byDriver */

$this->title = 'รายงานสรุปการใช้รถ';
$tabs = [
    'date' => ['label' => 'ตามวันที่', 'icon' => 'fa-calendar-days'],
    'job' => ['label' => 'ตาม Job', 'icon' => 'fa-briefcase'],
    'vehicle' => ['label' => 'ตามรถ', 'icon' => 'fa-car'],
    'driver' => ['label' => 'ตามพนักงาน', 'icon' => 'fa-users'],
];
?>

<div class="space-y-4">
    <!-- Report Type Tabs -->
    <div class="bg-white rounded-2xl shadow-sm border border-slate-200/80 p-1.5 grid grid-cols-4 gap-1">
        <?php foreach ($tabs as $tKey => $tInfo): ?>
            <a href="<?= Url::to(['vehicle-usage/report', 'tab' => $tKey, 'date_from' => $date_from, 'date_to' => $date_to, 'vehicle_id' => $vehicle_id, 'job_no' => $job_no]) ?>"
               class="flex flex-col sm:flex-row items-center justify-center gap-1 py-2 px-2 rounded-xl text-[11px] sm:text-xs font-semibold transition <?= $tab === $tKey ? 'bg-blue-600 text-white shadow-sm' : 'text-slate-600 hover:bg-slate-100' ?>">
                <i class="fa-solid <?= $tInfo['icon'] ?>"></i>
                <span><?= $tInfo['label'] ?></span>
            </a>
        <?php endforeach; ?>
    </div>

    <!-- Filter Card -->
    <form method="get" class="bg-white rounded-2xl shadow-sm border border-slate-200/80 p-3.5 space-y-2.5">
        <input type="hidden" name="r" value="vehicle-usage/report">
        <input type="hidden" name="tab" value="<?= Html::encode($tab) ?>">
        <div class="grid grid-cols-2 sm:grid-cols-4 gap-2.5">
            <div>
                <label class="block text-[11px] font-medium text-slate-500 mb-1">จากวันที่</label>
                <input type="date" name="date_from" value="<?= Html::encode($date_from) ?>"
                       class="w-full h-10 px-2.5 rounded-xl border border-slate-300 bg-slate-50 text-xs sm:text-sm outline-none focus:border-blue-500">
            </div>
            <div>
                <label class="block text-[11px] font-medium text-slate-500 mb-1">ถึงวันที่</label>
                <input type="date" name="date_to" value="<?= Html::encode($date_to) ?>"
                       class="w-full h-10 px-2.5 rounded-xl border border-slate-300 bg-slate-50 text-xs sm:text-sm outline-none focus:border-blue-500">
            </div>
            <div>
                <label class="block text-[11px] font-medium text-slate-500 mb-1">ทะเบียนรถ</label>
                <select name="vehicle_id" class="w-full h-10 px-2.5 rounded-xl border border-slate-300 bg-slate-50 text-xs sm:text-sm outline-none focus:border-blue-500">
                    <option value="">ทุกคัน</option>
                    <?php foreach ($vehicles as $v): ?>
                        <option value="<?= $v->id ?>" <?= $vehicle_id == $v->id ? 'selected' : '' ?>><?= Html::encode($v->license_plate) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div>
                <label class="block text-[11px] font-medium text-slate-500 mb-1">Job ID</label>
                <input type="text" name="job_no" value="<?= Html::encode($job_no ?? '') ?>" placeholder="เช่น RY-QT..."
                       class="w-full h-10 px-2.5 rounded-xl border border-slate-300 bg-slate-50 text-xs sm:text-sm outline-none focus:border-blue-500">
            </div>
        </div>
        <div class="flex items-center gap-2">
            <button type="submit" class="flex-1 h-10 rounded-xl bg-blue-600 hover:bg-blue-700 text-white text-xs sm:text-sm font-semibold flex items-center justify-center gap-1.5 transition">
                <i class="fa-solid fa-filter"></i> แสดงรายงาน
            </button>
            <button type="button" onclick="window.print()" class="h-10 px-3.5 rounded-xl bg-slate-800 hover:bg-slate-900 text-white text-xs sm:text-sm font-medium flex items-center gap-1.5 transition">
                <i class="fa-solid fa-print"></i> พิมพ์
            </button>
        </div>
    </form>

    <!-- KPI Summary Strip -->
    <div class="grid grid-cols-2 sm:grid-cols-4 gap-2.5">
        <div class="bg-white rounded-2xl p-3 border border-slate-200/80 shadow-sm">
            <div class="text-[11px] text-slate-500">ระยะทางรวม</div>
            <div class="text-lg font-bold text-blue-700"><?= number_format($grandTotal['distance'], 1) ?> <span class="text-xs font-normal text-slate-400">กม.</span></div>
        </div>
        <div class="bg-white rounded-2xl p-3 border border-slate-200/80 shadow-sm">
            <div class="text-[11px] text-slate-500">ค่าใช้จ่ายรถ</div>
            <div class="text-lg font-bold text-emerald-700"><?= number_format($grandTotal['fuel_cost'], 2) ?> <span class="text-xs font-normal text-slate-400">฿</span></div>
        </div>
        <div class="bg-white rounded-2xl p-3 border border-slate-200/80 shadow-sm">
            <div class="text-[11px] text-slate-500">ค่าจ้างรวม</div>
            <div class="text-lg font-bold text-indigo-700"><?= number_format($grandTotal['daily_rate'], 2) ?> <span class="text-xs font-normal text-slate-400">฿</span></div>
        </div>
        <div class="bg-gradient-to-br from-slate-900 to-blue-950 text-white rounded-2xl p-3 shadow-sm">
            <div class="text-[11px] text-slate-300">ค่าใช้จ่ายรวม</div>
            <div class="text-lg font-bold text-amber-400"><?= number_format($grandTotal['total_cost'], 2) ?> <span class="text-xs font-normal text-slate-300">฿</span></div>
        </div>
    </div>

    <!-- TAB 1: รายงานสรุปตามวันที่ (Pivot Style ตาม Google Sheet) -->
    <?php if ($tab === 'date'): ?>
        <div class="bg-white rounded-2xl shadow-sm border border-slate-200/80 overflow-hidden">
            <div class="px-4 py-3 border-b border-slate-100 flex items-center justify-between bg-slate-50">
                <h2 class="text-sm font-bold text-slate-800"><i class="fa-solid fa-calendar-days text-blue-600 mr-1.5"></i>รายงานสรุปการใช้รถตามวันที่</h2>
                <span class="text-xs text-slate-500"><?= count($byDate) ?> วัน / <?= $grandTotal['trips'] ?> เที่ยว</span>
            </div>
            <?php if (empty($byDate)): ?>
                <div class="p-8 text-center text-sm text-slate-400">ไม่พบข้อมูลในช่วงวันที่ที่เลือก</div>
            <?php else: ?>
                <div class="overflow-x-auto">
                    <table class="w-full text-xs text-left border-collapse">
                        <thead>
                            <tr class="bg-indigo-900 text-white text-[11px]">
                                <th class="py-2.5 px-3 whitespace-nowrap">วันที่</th>
                                <th class="py-2.5 px-3 whitespace-nowrap">Job ID</th>
                                <th class="py-2.5 px-3 whitespace-nowrap">ทะเบียนรถ</th>
                                <th class="py-2.5 px-2.5 text-right whitespace-nowrap">ระยะทางรวม</th>
                                <th class="py-2.5 px-2.5 text-right whitespace-nowrap">ค่าใช้จ่ายรถ</th>
                                <th class="py-2.5 px-2.5 text-center whitespace-nowrap">จำนวนผู้ใช้รถ</th>
                                <th class="py-2.5 px-2.5 text-right whitespace-nowrap">ค่าจ้างรวม</th>
                                <th class="py-2.5 px-3 text-right whitespace-nowrap">รวมทั้งหมด</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            <?php foreach ($byDate as $dKey => $dGroup): ?>
                                <?php $dateDisplay = date('j/n/Y', strtotime($dKey)); ?>
                                <?php foreach ($dGroup['rows'] as $rIdx => $r): ?>
                                    <tr class="hover:bg-blue-50/40 date-row-<?= Html::encode($dKey) ?>">
                                        <td class="py-2 px-3 font-semibold text-slate-700 whitespace-nowrap">
                                            <?php if ($rIdx === 0): ?>
                                                <button type="button" onclick="toggleDateGroup('<?= Html::encode($dKey) ?>')" class="inline-flex items-center gap-1 text-blue-700 hover:underline">
                                                    <i class="fa-solid fa-square-minus text-[11px]" id="icon-<?= Html::encode($dKey) ?>"></i>
                                                    <span><?= $dateDisplay ?></span>
                                                </button>
                                            <?php endif; ?>
                                        </td>
                                        <td class="py-2 px-3 whitespace-nowrap">
                                            <span class="font-medium text-slate-800"><?= Html::encode($r['job_no']) ?></span>
                                            <?php if (!empty($r['job_description']) && $r['job_description'] !== $r['job_no']): ?>
                                                <span class="text-[10px] text-slate-400 ml-1"><?= Html::encode($r['job_description']) ?></span>
                                            <?php endif; ?>
                                        </td>
                                        <td class="py-2 px-3 whitespace-nowrap text-slate-700"><?= Html::encode($r['plate']) ?></td>
                                        <td class="py-2 px-2.5 text-right font-medium text-blue-700"><?= number_format($r['distance'], 1) ?></td>
                                        <td class="py-2 px-2.5 text-right font-medium text-slate-800"><?= number_format($r['fuel_cost'], 2) ?></td>
                                        <td class="py-2 px-2.5 text-center text-slate-700"><?= $r['passengers'] ?></td>
                                        <td class="py-2 px-2.5 text-right text-slate-700"><?= number_format($r['daily_rate'], 2) ?></td>
                                        <td class="py-2 px-3 text-right font-bold text-emerald-700"><?= number_format($r['total_cost'], 2) ?></td>
                                    </tr>
                                <?php endforeach; ?>
                                <!-- Daily Subtotal Row -->
                                <tr class="bg-slate-100/90 font-bold text-slate-800 border-t border-slate-200">
                                    <td colspan="3" class="py-2 px-3"><?= $dateDisplay ?> รวม (<?= count($dGroup['rows']) ?> เที่ยว)</td>
                                    <td class="py-2 px-2.5 text-right text-blue-800"><?= number_format($dGroup['distance'], 1) ?></td>
                                    <td class="py-2 px-2.5 text-right"><?= number_format($dGroup['fuel_cost'], 2) ?></td>
                                    <td class="py-2 px-2.5 text-center"><?= $dGroup['passengers'] ?></td>
                                    <td class="py-2 px-2.5 text-right"><?= number_format($dGroup['daily_rate'], 2) ?></td>
                                    <td class="py-2 px-3 text-right text-emerald-800"><?= number_format($dGroup['total_cost'], 2) ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                        <tfoot>
                            <tr class="bg-slate-900 text-white font-bold text-xs">
                                <td colspan="3" class="py-2.5 px-3">รวมทั้งหมด (<?= $grandTotal['trips'] ?> เที่ยว)</td>
                                <td class="py-2.5 px-2.5 text-right"><?= number_format($grandTotal['distance'], 1) ?></td>
                                <td class="py-2.5 px-2.5 text-right"><?= number_format($grandTotal['fuel_cost'], 2) ?></td>
                                <td class="py-2.5 px-2.5 text-center"><?= $grandTotal['passengers'] ?></td>
                                <td class="py-2.5 px-2.5 text-right"><?= number_format($grandTotal['daily_rate'], 2) ?></td>
                                <td class="py-2.5 px-3 text-right text-amber-400"><?= number_format($grandTotal['total_cost'], 2) ?></td>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            <?php endif; ?>
        </div>

    <!-- TAB 2: รายงานสรุปตาม Job (ต้นทุน Job) -->
    <?php elseif ($tab === 'job'): ?>
        <div class="bg-white rounded-2xl shadow-sm border border-slate-200/80 overflow-hidden">
            <div class="px-4 py-3 border-b border-slate-100 bg-slate-50 flex items-center justify-between">
                <h2 class="text-sm font-bold text-slate-800"><i class="fa-solid fa-briefcase text-blue-600 mr-1.5"></i>รายงานสรุปต้นทุนการใช้รถตาม Job</h2>
                <span class="text-xs text-slate-500"><?= count($byJob) ?> Job</span>
            </div>
            <?php if (empty($byJob)): ?>
                <div class="p-8 text-center text-sm text-slate-400">ไม่พบข้อมูล</div>
            <?php else: ?>
                <div class="overflow-x-auto">
                    <table class="w-full text-xs text-left border-collapse">
                        <thead>
                            <tr class="bg-indigo-900 text-white text-[11px]">
                                <th class="py-2.5 px-3">Job ID</th>
                                <th class="py-2.5 px-2.5 text-center">เที่ยว</th>
                                <th class="py-2.5 px-2.5 text-right">ระยะทาง (กม.)</th>
                                <th class="py-2.5 px-2.5 text-right">ค่าใช้จ่ายรถ</th>
                                <th class="py-2.5 px-2.5 text-right">ค่าจ้างรวม</th>
                                <th class="py-2.5 px-3 text-right">ต้นทุนรวม</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            <?php foreach ($byJob as $j): ?>
                                <tr class="hover:bg-blue-50/40">
                                    <td class="py-2.5 px-3 font-semibold text-slate-800">
                                        <?= Html::encode($j['job_no']) ?>
                                        <?php if (!empty($j['job_description']) && $j['job_description'] !== $j['job_no']): ?>
                                            <div class="text-[10px] text-slate-400 font-normal"><?= Html::encode($j['job_description']) ?></div>
                                        <?php endif; ?>
                                    </td>
                                    <td class="py-2.5 px-2.5 text-center"><?= $j['trips'] ?></td>
                                    <td class="py-2.5 px-2.5 text-right text-blue-700 font-medium"><?= number_format($j['distance'], 1) ?></td>
                                    <td class="py-2.5 px-2.5 text-right"><?= number_format($j['fuel_cost'], 2) ?></td>
                                    <td class="py-2.5 px-2.5 text-right"><?= number_format($j['daily_rate'], 2) ?></td>
                                    <td class="py-2.5 px-3 text-right font-bold text-emerald-700"><?= number_format($j['total_cost'], 2) ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                        <tfoot>
                            <tr class="bg-slate-900 text-white font-bold">
                                <td class="py-2.5 px-3">รวมทั้งหมด</td>
                                <td class="py-2.5 px-2.5 text-center"><?= $grandTotal['trips'] ?></td>
                                <td class="py-2.5 px-2.5 text-right"><?= number_format($grandTotal['distance'], 1) ?></td>
                                <td class="py-2.5 px-2.5 text-right"><?= number_format($grandTotal['fuel_cost'], 2) ?></td>
                                <td class="py-2.5 px-2.5 text-right"><?= number_format($grandTotal['daily_rate'], 2) ?></td>
                                <td class="py-2.5 px-3 text-right text-amber-400"><?= number_format($grandTotal['total_cost'], 2) ?></td>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            <?php endif; ?>
        </div>

    <!-- TAB 3: รายงานสรุปตามรถยนต์ -->
    <?php elseif ($tab === 'vehicle'): ?>
        <div class="bg-white rounded-2xl shadow-sm border border-slate-200/80 overflow-hidden">
            <div class="px-4 py-3 border-b border-slate-100 bg-slate-50 flex items-center justify-between">
                <h2 class="text-sm font-bold text-slate-800"><i class="fa-solid fa-car text-blue-600 mr-1.5"></i>รายงานสรุปการใช้รถตามทะเบียนรถ</h2>
                <span class="text-xs text-slate-500"><?= count($byVehicle) ?> คัน</span>
            </div>
            <?php if (empty($byVehicle)): ?>
                <div class="p-8 text-center text-sm text-slate-400">ไม่พบข้อมูล</div>
            <?php else: ?>
                <div class="overflow-x-auto">
                    <table class="w-full text-xs text-left border-collapse">
                        <thead>
                            <tr class="bg-indigo-900 text-white text-[11px]">
                                <th class="py-2.5 px-3">ทะเบียนรถ</th>
                                <th class="py-2.5 px-2.5 text-center">เที่ยว</th>
                                <th class="py-2.5 px-2.5 text-right">ระยะทาง (กม.)</th>
                                <th class="py-2.5 px-2.5 text-right">เติมจริง (ลิตร)</th>
                                <th class="py-2.5 px-2.5 text-right">เติมจริง (฿)</th>
                                <th class="py-2.5 px-3 text-right">ค่ารถ (Rate)</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            <?php foreach ($byVehicle as $v): ?>
                                <tr class="hover:bg-blue-50/40">
                                    <td class="py-2.5 px-3 font-bold text-slate-800">
                                        <?= Html::encode($v['plate']) ?>
                                        <?php if (!empty($v['brand_model'])): ?>
                                            <div class="text-[10px] text-slate-400 font-normal"><?= Html::encode($v['brand_model']) ?></div>
                                        <?php endif; ?>
                                    </td>
                                    <td class="py-2.5 px-2.5 text-center"><?= $v['trips'] ?></td>
                                    <td class="py-2.5 px-2.5 text-right text-blue-700 font-semibold"><?= number_format($v['distance'], 1) ?></td>
                                    <td class="py-2.5 px-2.5 text-right"><?= number_format($v['fuel_liters'], 2) ?></td>
                                    <td class="py-2.5 px-2.5 text-right"><?= number_format($v['actual_fuel'], 2) ?></td>
                                    <td class="py-2.5 px-3 text-right font-bold text-emerald-700"><?= number_format($v['fuel_cost'], 2) ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                        <tfoot>
                            <tr class="bg-slate-900 text-white font-bold">
                                <td class="py-2.5 px-3">รวมทั้งหมด</td>
                                <td class="py-2.5 px-2.5 text-center"><?= $grandTotal['trips'] ?></td>
                                <td class="py-2.5 px-2.5 text-right"><?= number_format($grandTotal['distance'], 1) ?></td>
                                <td class="py-2.5 px-2.5 text-right"><?= number_format($grandTotal['fuel_liters'], 2) ?></td>
                                <td class="py-2.5 px-2.5 text-right"><?= number_format($grandTotal['actual_fuel'], 2) ?></td>
                                <td class="py-2.5 px-3 text-right text-amber-400"><?= number_format($grandTotal['fuel_cost'], 2) ?></td>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            <?php endif; ?>
        </div>

    <!-- TAB 4: รายงานสรุปตามพนักงาน -->
    <?php else: ?>
        <div class="bg-white rounded-2xl shadow-sm border border-slate-200/80 overflow-hidden">
            <div class="px-4 py-3 border-b border-slate-100 bg-slate-50 flex items-center justify-between">
                <h2 class="text-sm font-bold text-slate-800"><i class="fa-solid fa-users text-blue-600 mr-1.5"></i>รายงานสรุปการใช้รถตามพนักงาน</h2>
                <span class="text-xs text-slate-500"><?= count($byDriver) ?> คน</span>
            </div>
            <?php if (empty($byDriver)): ?>
                <div class="p-8 text-center text-sm text-slate-400">ไม่พบข้อมูล</div>
            <?php else: ?>
                <div class="overflow-x-auto">
                    <table class="w-full text-xs text-left border-collapse">
                        <thead>
                            <tr class="bg-indigo-900 text-white text-[11px]">
                                <th class="py-2.5 px-3">ชื่อพนักงาน (คนขับ)</th>
                                <th class="py-2.5 px-2.5 text-center">เที่ยว</th>
                                <th class="py-2.5 px-2.5 text-right">ระยะทาง (กม.)</th>
                                <th class="py-2.5 px-2.5 text-right">ค่าจ้างรวม</th>
                                <th class="py-2.5 px-2.5 text-right">ค่าใช้จ่ายรถ</th>
                                <th class="py-2.5 px-3 text-right">รวมทั้งหมด</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            <?php foreach ($byDriver as $d): ?>
                                <tr class="hover:bg-blue-50/40">
                                    <td class="py-2.5 px-3 font-semibold text-slate-800"><?= Html::encode($d['driver']) ?></td>
                                    <td class="py-2.5 px-2.5 text-center"><?= $d['trips'] ?></td>
                                    <td class="py-2.5 px-2.5 text-right text-blue-700 font-medium"><?= number_format($d['distance'], 1) ?></td>
                                    <td class="py-2.5 px-2.5 text-right"><?= number_format($d['daily_rate'], 2) ?></td>
                                    <td class="py-2.5 px-2.5 text-right"><?= number_format($d['fuel_cost'], 2) ?></td>
                                    <td class="py-2.5 px-3 text-right font-bold text-emerald-700"><?= number_format($d['total_cost'], 2) ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                        <tfoot>
                            <tr class="bg-slate-900 text-white font-bold">
                                <td class="py-2.5 px-3">รวมทั้งหมด</td>
                                <td class="py-2.5 px-2.5 text-center"><?= $grandTotal['trips'] ?></td>
                                <td class="py-2.5 px-2.5 text-right"><?= number_format($grandTotal['distance'], 1) ?></td>
                                <td class="py-2.5 px-2.5 text-right"><?= number_format($grandTotal['daily_rate'], 2) ?></td>
                                <td class="py-2.5 px-2.5 text-right"><?= number_format($grandTotal['fuel_cost'], 2) ?></td>
                                <td class="py-2.5 px-3 text-right text-amber-400"><?= number_format($grandTotal['total_cost'], 2) ?></td>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            <?php endif; ?>
        </div>
    <?php endif; ?>
</div>

<script>
function toggleDateGroup(dateKey) {
    const rows = document.querySelectorAll('.date-row-' + dateKey);
    const icon = document.getElementById('icon-' + dateKey);
    let hidden = false;
    rows.forEach((row, idx) => {
        if (idx === 0) return;
        row.classList.toggle('hidden');
        hidden = row.classList.contains('hidden');
    });
    if (icon) {
        icon.className = hidden ? 'fa-solid fa-square-plus text-[11px]' : 'fa-solid fa-square-minus text-[11px]';
    }
}
</script>
