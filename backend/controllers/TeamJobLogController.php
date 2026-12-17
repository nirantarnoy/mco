<?php

namespace backend\controllers;

use Yii;
use yii\web\Controller;
use yii\filters\AccessControl;
use backend\models\TeamJobLog;
use backend\models\VehicleDriverRate;
use backend\models\VehicleUsage;
use backend\models\Job;

/**
 * TeamJobLogController
 * เมนู 02: ลงชั่วโมงหน้างานรายทีม + ยืนยัน/ทักท้วงเวลา + ตรวจช่วงเวลาซ้อน (TOR Rev.04)
 */
class TeamJobLogController extends Controller
{
    public $layout = 'tailwind_mobile';

    public function behaviors()
    {
        return [
            'access' => [
                'class' => AccessControl::class,
                'rules' => [
                    [
                        'allow' => true,
                        'roles' => ['@'],
                    ],
                ],
            ],
            'actionLog' => [
                'class' => \app\behaviors\ActionLogBehavior::class,
                'actions' => ['form', 'confirm', 'dispute', 'delete'],
            ],
        ];
    }

    public function beforeAction($action)
    {
        TeamJobLog::ensureTable();
        VehicleUsage::ensureTables();
        return parent::beforeAction($action);
    }

    /**
     * รายการลงชั่วโมงหน้างานทั้งหมด (พร้อมปุ่มยืนยัน / ทักท้วง)
     */
    public function actionIndex($date = null, $status = null, $member = null)
    {
        $query = TeamJobLog::find()->orderBy(['work_date' => SORT_DESC, 'start_time' => SORT_ASC, 'id' => SORT_DESC]);
        if (!empty($date)) {
            $query->andWhere(['work_date' => $date]);
        }
        if ($status !== null && $status !== '') {
            $query->andWhere(['confirm_status' => (int)$status]);
        }
        if (!empty($member)) {
            $query->andWhere(['like', 'member_name', trim($member)]);
        }

        $items = $query->limit(200)->all();

        $pendingCount = TeamJobLog::find()->where(['confirm_status' => TeamJobLog::CONFIRM_PENDING])->count();
        $disputedCount = TeamJobLog::find()->where(['confirm_status' => TeamJobLog::CONFIRM_DISPUTED])->count();
        $overlapCount = TeamJobLog::find()->where(['is_overlap' => 1])->count();

        return $this->render('index', [
            'items' => $items,
            'date' => $date,
            'status' => $status,
            'member' => $member,
            'pendingCount' => $pendingCount,
            'disputedCount' => $disputedCount,
            'overlapCount' => $overlapCount,
        ]);
    }

    /**
     * ฟอร์มลงชั่วโมงหน้างานให้ทีมครั้งเดียว (รองรับหลายคนพร้อมกัน และผูกกับเที่ยวรถได้)
     */
    public function actionForm($vehicle_usage_id = null)
    {
        $driverRates = VehicleDriverRate::find()->where(['status' => 1])->orderBy(['driver_name' => SORT_ASC])->all();
        $jobs = Job::find()->orderBy(['id' => SORT_DESC])->limit(150)->all();

        $prefillDate = date('Y-m-d');
        $prefillJob = '';
        $prefillStart = '08:00';
        $prefillEnd = '17:00';
        $prefillMembers = [];

        if (!empty($vehicle_usage_id)) {
            $vu = VehicleUsage::findOne((int)$vehicle_usage_id);
            if ($vu) {
                $prefillDate = $vu->usage_date ?: $prefillDate;
                $prefillJob = $vu->job_no ?: '';
                $prefillStart = $vu->start_time ?: $prefillStart;
                $prefillEnd = $vu->end_time ?: $prefillEnd;
                if (!empty($vu->driver_name)) {
                    $prefillMembers[] = $vu->driver_name;
                }
                if (!empty($vu->companions)) {
                    foreach (array_filter(array_map('trim', explode(',', $vu->companions))) as $cn) {
                        if (!in_array($cn, $prefillMembers, true)) {
                            $prefillMembers[] = $cn;
                        }
                    }
                }
            }
        }

        if (Yii::$app->request->isPost) {
            $workDate = trim((string)Yii::$app->request->post('work_date', date('Y-m-d')));
            $vuId = Yii::$app->request->post('vehicle_usage_id') ? (int)Yii::$app->request->post('vehicle_usage_id') : null;
            $rows = Yii::$app->request->post('rows', []);

            $saved = 0;
            $overlapWarnings = [];
            if (is_array($rows)) {
                foreach ($rows as $r) {
                    $mName = trim((string)($r['member_name'] ?? ''));
                    $jNo = trim((string)($r['job_no'] ?? ''));
                    $st = trim((string)($r['start_time'] ?? ''));
                    $et = trim((string)($r['end_time'] ?? ''));
                    if ($mName === '' || $jNo === '' || $st === '' || $et === '') {
                        continue;
                    }
                    $log = new TeamJobLog();
                    $log->work_date = $workDate;
                    $log->vehicle_usage_id = $vuId;
                    $log->member_name = $mName;
                    $log->job_no = $jNo;
                    $log->start_time = $st;
                    $log->end_time = $et;
                    $log->normal_hours = (float)($r['normal_hours'] ?? 0);
                    $log->ot_hours = (float)($r['ot_hours'] ?? 0);
                    $log->note = trim((string)($r['note'] ?? ''));
                    if ($log->save()) {
                        $saved++;
                        if ($log->is_overlap) {
                            $overlapWarnings[] = "{$mName} ({$st}-{$et})";
                        }
                    }
                }
            }

            if ($saved > 0) {
                $msg = "บันทึกชั่วโมงหน้างานเรียบร้อยแล้ว ({$saved} รายการ)";
                if (!empty($overlapWarnings)) {
                    $msg .= ' ⚠️ พบช่วงเวลาซ้อน: ' . implode(', ', $overlapWarnings);
                }
                Yii::$app->session->setFlash('success', $msg);
                return $this->redirect(['index', 'date' => $workDate]);
            } else {
                Yii::$app->session->setFlash('error', 'กรุณากรอกข้อมูลอย่างน้อย 1 แถวให้ครบถ้วน');
            }
        }

        return $this->render('form', [
            'driverRates' => $driverRates,
            'jobs' => $jobs,
            'vehicle_usage_id' => $vehicle_usage_id,
            'prefillDate' => $prefillDate,
            'prefillJob' => $prefillJob,
            'prefillStart' => $prefillStart,
            'prefillEnd' => $prefillEnd,
            'prefillMembers' => $prefillMembers,
        ]);
    }

    /**
     * พนักงานกดยืนยันเวลาของตน
     */
    public function actionConfirm($id)
    {
        $model = TeamJobLog::findOne((int)$id);
        if ($model) {
            $model->confirm_status = TeamJobLog::CONFIRM_CONFIRMED;
            $model->dispute_reason = null;
            $model->confirmed_at = time();
            $model->confirmed_by = Yii::$app->user->id ?? 1;
            $model->save(false);
            Yii::$app->session->setFlash('success', 'ยืนยันชั่วโมงทำงานของ ' . $model->member_name . ' เรียบร้อยแล้ว');
        }
        return $this->redirect(Yii::$app->request->referrer ?: ['index']);
    }

    /**
     * พนักงานกดทักท้วงเวลาพร้อมระบุเหตุผล
     */
    public function actionDispute($id)
    {
        $model = TeamJobLog::findOne((int)$id);
        if ($model) {
            $reason = trim((string)Yii::$app->request->post('dispute_reason', Yii::$app->request->get('reason', '')));
            $model->confirm_status = TeamJobLog::CONFIRM_DISPUTED;
            $model->dispute_reason = $reason ?: 'เวลาไม่ตรงกับหน้างานจริง';
            $model->confirmed_at = time();
            $model->confirmed_by = Yii::$app->user->id ?? 1;
            $model->save(false);
            Yii::$app->session->setFlash('warning', 'บันทึกการทักท้วงเวลาของ ' . $model->member_name . ' เรียบร้อยแล้ว');
        }
        return $this->redirect(Yii::$app->request->referrer ?: ['index']);
    }

    public function actionDelete($id)
    {
        $model = TeamJobLog::findOne((int)$id);
        if ($model) {
            $model->delete();
            Yii::$app->session->setFlash('success', 'ลบรายการลงชั่วโมงหน้างานเรียบร้อยแล้ว');
        }
        return $this->redirect(['index']);
    }
}
