<?php

use yii\helpers\Html;
use yii\helpers\Url;

/** @var \yii\web\View $this */
/** @var string $content */

$currentAction = Yii::$app->controller->action->id ?? 'form';
$username = (!Yii::$app->user->isGuest && Yii::$app->user->identity) ? Yii::$app->user->identity->username : '';
?>
<?php $this->beginPage() ?>
<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="<?= Yii::$app->charset ?>">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no, viewport-fit=cover">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">
    <meta name="theme-color" content="#0f172a">
    <?php $this->registerCsrfMetaTags() ?>
    <title><?= Html::encode($this->title ?: 'บันทึกการใช้รถยนต์') ?> | MCO</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Prompt:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    fontFamily: {
                        sans: ['Prompt', 'sans-serif'],
                    },
                }
            }
        }
    </script>
    <style>
        html {
            font-size: 18px;
        }
        @media (min-width: 768px) {
            html {
                font-size: 16px;
            }
        }
        body {
            font-family: 'Prompt', sans-serif;
            background-color: #f1f5f9;
            -webkit-tap-highlight-color: transparent;
        }
        input, select, textarea {
            font-size: 16px !important;
        }
        .pb-safe {
            padding-bottom: calc(6rem + env(safe-area-inset-bottom, 0px));
        }
        .bottom-nav {
            padding-bottom: env(safe-area-inset-bottom, 0px);
        }
    </style>
    <?php $this->head() ?>
</head>
<body class="min-h-screen text-slate-800 antialiased">
<?php $this->beginBody() ?>

<!-- Top App Bar -->
<header class="sticky top-0 z-40 bg-gradient-to-r from-slate-900 via-blue-950 to-slate-900 text-white shadow-md">
    <div class="max-w-2xl mx-auto px-4 h-14 flex items-center justify-between">
        <div class="flex items-center gap-2.5">
            <div class="w-9 h-9 rounded-xl bg-blue-500/20 border border-blue-400/30 flex items-center justify-center">
                <i class="fa-solid fa-car-side text-blue-300 text-lg"></i>
            </div>
            <div>
                <div class="text-sm font-semibold leading-tight">ระบบใช้รถยนต์ประจำวัน</div>
                <div class="text-[11px] text-slate-300 leading-tight"><?= Html::encode($this->title) ?></div>
            </div>
        </div>
        <div class="flex items-center gap-2">
            <?php if ($username): ?>
                <span class="hidden sm:inline-flex items-center gap-1 text-xs bg-white/10 px-2.5 py-1 rounded-full text-slate-200">
                    <i class="fa-regular fa-user text-[10px]"></i> <?= Html::encode($username) ?>
                </span>
            <?php endif; ?>
            <?php
            $_mobUserRec = !Yii::$app->user->isGuest ? \backend\models\User::findOne(Yii::$app->user->id) : null;
            $isAdminUser = !Yii::$app->user->isGuest && (\backend\models\User::isUserAdmin(Yii::$app->user->id) || ($_mobUserRec && (int)$_mobUserRec->user_group_id === 1));
            ?>
            <?php if ($isAdminUser): ?>
                <a href="<?= Url::to(['/site/index']) ?>" class="inline-flex items-center gap-1.5 text-xs bg-white/10 hover:bg-white/20 active:scale-95 transition px-3 py-1.5 rounded-lg text-white">
                    <i class="fa-solid fa-arrow-left text-[11px]"></i>
                    <span>ระบบหลัก</span>
                </a>
            <?php else: ?>
                <?= Html::beginForm(['/site/logout'], 'post', ['class' => 'inline']) ?>
                <button type="submit" class="inline-flex items-center gap-1.5 text-xs bg-rose-500/80 hover:bg-rose-600 active:scale-95 transition px-3 py-1.5 rounded-lg text-white">
                    <i class="fa-solid fa-right-from-bracket text-[11px]"></i>
                    <span>ออกจากระบบ</span>
                </button>
                <?= Html::endForm() ?>
                <script>
                (function() {
                    if (window.history && window.history.pushState) {
                        window.history.pushState(null, '', window.location.href);
                        window.addEventListener('popstate', function() {
                            window.history.pushState(null, '', window.location.href);
                        });
                    }
                })();
                </script>
            <?php endif; ?>
        </div>
    </div>
</header>

<!-- Main Content -->
<main class="max-w-2xl mx-auto px-3 sm:px-4 pt-4 pb-safe">
    <?php if (Yii::$app->session->hasFlash('success')): ?>
        <div class="mb-4 rounded-2xl bg-emerald-50 border border-emerald-200 p-3.5 flex items-start gap-3 shadow-sm">
            <i class="fa-solid fa-circle-check text-emerald-600 text-lg mt-0.5"></i>
            <div class="text-sm text-emerald-800 font-medium flex-1"><?= Yii::$app->session->getFlash('success') ?></div>
        </div>
    <?php endif; ?>

    <?php if (Yii::$app->session->hasFlash('error')): ?>
        <div class="mb-4 rounded-2xl bg-rose-50 border border-rose-200 p-3.5 flex items-start gap-3 shadow-sm">
            <i class="fa-solid fa-circle-exclamation text-rose-600 text-lg mt-0.5"></i>
            <div class="text-sm text-rose-800 font-medium flex-1"><?= Yii::$app->session->getFlash('error') ?></div>
        </div>
    <?php endif; ?>

    <?= $content ?>
</main>

<!-- Bottom Navigation Bar -->
<nav class="bottom-nav fixed bottom-0 left-0 right-0 z-40 bg-white/95 backdrop-blur-md border-t border-slate-200 shadow-[0_-4px_20px_rgba(0,0,0,0.06)]">
    <div class="max-w-2xl mx-auto grid grid-cols-6 h-16">
        <a href="<?= Url::to(['/vehicle-usage/form']) ?>"
           class="flex flex-col items-center justify-center gap-1 text-[11px] font-medium transition <?= $currentAction === 'form' ? 'text-blue-600' : 'text-slate-500 hover:text-slate-800' ?>">
            <i class="fa-solid fa-pen-to-square text-base"></i>
            <span>บันทึก</span>
        </a>
        <a href="<?= Url::to(['/vehicle-usage/history']) ?>"
           class="flex flex-col items-center justify-center gap-1 text-[11px] font-medium transition <?= $currentAction === 'history' ? 'text-blue-600' : 'text-slate-500 hover:text-slate-800' ?>">
            <i class="fa-solid fa-clock-rotate-left text-base"></i>
            <span>ประวัติ</span>
        </a>
        <a href="<?= Url::to(['/vehicle-usage/report']) ?>"
           class="flex flex-col items-center justify-center gap-1 text-[11px] font-medium transition <?= $currentAction === 'report' ? 'text-blue-600' : 'text-slate-500 hover:text-slate-800' ?>">
            <i class="fa-solid fa-chart-column text-base"></i>
            <span>รายงาน</span>
        </a>
        <a href="<?= Url::to(['/vehicle-usage/vehicles']) ?>"
           class="flex flex-col items-center justify-center gap-1 text-[11px] font-medium transition <?= $currentAction === 'vehicles' ? 'text-blue-600' : 'text-slate-500 hover:text-slate-800' ?>">
            <i class="fa-solid fa-car text-base"></i>
            <span>ข้อมูลรถ</span>
        </a>
        <a href="<?= Url::to(['/vehicle-maintenance/index']) ?>"
           class="flex flex-col items-center justify-center gap-1 text-[11px] font-medium transition <?= Yii::$app->controller->id === 'vehicle-maintenance' ? 'text-amber-600' : 'text-slate-500 hover:text-amber-600' ?>">
            <i class="fa-solid fa-wrench text-base"></i>
            <span>ซ่อมรถ</span>
        </a>
        <a href="<?= Url::to(['/ai-assistant/index']) ?>"
           class="flex flex-col items-center justify-center gap-1 text-[11px] font-medium transition <?= Yii::$app->controller->id === 'ai-assistant' ? 'text-indigo-600' : 'text-slate-500 hover:text-indigo-600' ?>">
            <i class="fa-solid fa-robot text-base"></i>
            <span>ถาม AI</span>
        </a>
    </div>
</nav>

<?php $this->endBody() ?>
</body>
</html>
<?php $this->endPage() ?>
