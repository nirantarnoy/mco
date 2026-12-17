<?php

use yii\helpers\Html;
use yii\helpers\Url;
use backend\models\TeamJobLog;

/* @var $this yii\web\View */
/* @var $items TeamJobLog[] */
/* @var $date string|null */
/* @var $status int|null */
/* @var $member string|null */
/* @var $pendingCount int */
/* @var $disputedCount int */
/* @var $overlapCount int */

$this->title = 'ลงชั่วโมงหน้างานรายทีม (เมนู 02)';
?>

<div class="space-y-4 pb-6">
    <!-- Header -->
    <div class="flex items-center justify-between">
        <div>
            <h2 class="text-lg font-bold text-slate-800 flex items-center gap-2">
                <i class="fa-solid fa-users-gear text-blue-600"></i> ชั่วโมงหน้างานรายทีม
            </h2>
            <p class="text-xs text-slate-500">
                รอยืนยัน <?= $pendingCount ?> • ทักท้วง <?= $disputedCount ?> • เวลาซ้อน <?= $overlapCount ?>
            </p>
        </div>
        <a href="<?= Url::to(['team-job-log/form']) ?>"
           class="inline-flex items-center gap-1.5 px-3.5 py-2.5 rounded-xl bg-blue-600 hover:bg-blue-700 text-white text-xs font-semibold shadow-sm transition">
            <i class="fa-solid fa-plus"></i> ลงชั่วโมงทีม
        </a>
    </div>

    <!-- Filter -->
    <form method="get" action="<?= Url::to(['team-job-log/index']) ?>" class="bg-white rounded-2xl border border-slate-200 p-3 grid grid-cols-12 gap-2">
        <input type="hidden" name="r" value="team-job-log/index">
        <input type="date" name="date" value="<?= Html::encode($date) ?>" class="col-span-4 h-10 px-2 rounded-xl border border-slate-300 text-xs bg-slate-50">
        <input type="text" name="member" value="<?= Html::encode($member) ?>" placeholder="ชื่อพนักงาน..." class="col-span-4 h-10 px-2.5 rounded-xl border border-slate-300 text-xs bg-slate-50">
        <select name="status" class="col-span-2 h-10 px-1.5 rounded-xl border border-slate-300 text-xs bg-slate-50">
            <option value="">ทุกสถานะ</option>
            <option value="0" <?= (string)$status === '0' ? 'selected' : '' ?>>รอยืนยัน</option>
            <option value="1" <?= (string)$status === '1' ? 'selected' : '' ?>>ยืนยันแล้ว</option>
            <option value="2" <?= (string)$status === '2' ? 'selected' : '' ?>>ทักท้วง</option>
        </select>
        <button type="submit" class="col-span-2 h-10 rounded-xl bg-slate-800 text-white text-xs font-semibold">กรอง</button>
    </form>

    <!-- List -->
    <?php if (empty($items)): ?>
        <div class="bg-white rounded-2xl border border-slate-200 p-8 text-center text-slate-400 text-sm">
            <i class="fa-solid fa-clock text-3xl mb-2 block"></i>
            ยังไม่มีรายการลงชั่วโมงหน้างาน
        </div>
    <?php else: ?>
        <div class="space-y-3">
            <?php foreach ($items as $item): ?>
                <?php
                $badgeCls = 'bg-amber-100 text-amber-800';
                $badgeTxt = 'รอยืนยัน';
                if ((int)$item->confirm_status === TeamJobLog::CONFIRM_CONFIRMED) {
                    $badgeCls = 'bg-emerald-100 text-emerald-700';
                    $badgeTxt = 'ยืนยันแล้ว';
                } elseif ((int)$item->confirm_status === TeamJobLog::CONFIRM_DISPUTED) {
                    $badgeCls = 'bg-rose-100 text-rose-700';
                    $badgeTxt = 'ทักท้วง';
                }
                ?>
                <div class="bg-white rounded-2xl border <?= $item->is_overlap ? 'border-rose-300' : 'border-slate-200/90' ?> shadow-sm p-4 space-y-2">
                    <div class="flex items-start justify-between gap-2">
                        <div>
                            <div class="flex items-center gap-2 flex-wrap">
                                <span class="font-bold text-slate-800 text-sm"><?= Html::encode($item->member_name) ?></span>
                                <span class="text-[11px] px-2 py-0.5 rounded-full font-semibold <?= $badgeCls ?>"><?= $badgeTxt ?></span>
                                <?php if ($item->is_overlap): ?>
                                    <span class="text-[11px] px-2 py-0.5 rounded-full font-semibold bg-rose-600 text-white">⚠️ เวลาซ้อน</span>
                                <?php endif; ?>
                            </div>
                            <div class="text-[11px] text-slate-500 mt-0.5">
                                📅 <?= date('d/m/Y', strtotime($item->work_date)) ?> • ⏰ <?= Html::encode($item->start_time) ?> - <?= Html::encode($item->end_time) ?> • Job: <b><?= Html::encode($item->job_no) ?></b>
                            </div>
                        </div>
                        <div class="text-right">
                            <div class="text-xs font-bold text-blue-700">ปกติ <?= number_format((float)$item->normal_hours, 1) ?> ชม.</div>
                            <?php if ((float)$item->ot_hours > 0): ?>
                                <div class="text-xs font-bold text-amber-600">OT <?= number_format((float)$item->ot_hours, 1) ?> ชม.</div>
                            <?php endif; ?>
                        </div>
                    </div>

                    <?php if (!empty($item->dispute_reason)): ?>
                        <div class="text-xs bg-rose-50 text-rose-700 px-3 py-1.5 rounded-xl border border-rose-200">
                            <b>เหตุผลทักท้วง:</b> <?= Html::encode($item->dispute_reason) ?>
                        </div>
                    <?php endif; ?>

                    <div class="flex items-center justify-between pt-1.5 border-t border-slate-100">
                        <div class="text-[11px] text-slate-400">
                            <?= Html::encode($item->note ?: '') ?>
                        </div>
                        <div class="flex items-center gap-1.5">
                            <?php if ((int)$item->confirm_status !== TeamJobLog::CONFIRM_CONFIRMED): ?>
                                <a href="<?= Url::to(['team-job-log/confirm', 'id' => $item->id]) ?>"
                                   class="text-xs px-2.5 py-1 rounded-lg bg-emerald-600 text-white font-semibold">
                                    <i class="fa-solid fa-check mr-0.5"></i>ยืนยัน
                                </a>
                            <?php endif; ?>
                            <button type="button" onclick="disputeLog(<?= $item->id ?>, '<?= Html::encode($item->member_name) ?>')"
                                    class="text-xs px-2.5 py-1 rounded-lg bg-amber-100 text-amber-800 font-semibold">
                                <i class="fa-solid fa-flag mr-0.5"></i>ทักท้วง
                            </button>
                            <a href="<?= Url::to(['team-job-log/delete', 'id' => $item->id]) ?>"
                               onclick="return confirm('ยืนยันลบรายการนี้?')"
                               class="text-xs px-2 py-1 rounded-lg bg-rose-50 text-rose-600">
                                <i class="fa-solid fa-trash"></i>
                            </a>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>

<script>
function disputeLog(id, name) {
    const reason = prompt('ระบุเหตุผลการทักท้วงเวลาของ ' + name + ':');
    if (reason === null) return;
    const url = '<?= Url::to(['team-job-log/dispute']) ?>';
    const sep = url.includes('?') ? '&' : '?';
    window.location.href = url + sep + 'id=' + id + '&reason=' + encodeURIComponent(reason);
}
</script>
