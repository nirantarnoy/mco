<?php

namespace backend\controllers;

use Yii;
use yii\web\Controller;
use yii\web\UploadedFile;
use yii\filters\AccessControl;
use yii\helpers\FileHelper;
use backend\models\Vehicle;
use backend\models\VehicleUsage;
use backend\models\VehicleMaintenance;

/**
 * VehicleMaintenanceController
 * เมนู 23: ระบบแจ้งซ่อมรถ บันทึกค่าอะไหล่/ค่าแรง/บิล และเตือนเช็คระยะตามเลขไมล์หรือวันที่
 */
class VehicleMaintenanceController extends Controller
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
                'actions' => ['form', 'delete'],
            ],
        ];
    }

    public function beforeAction($action)
    {
        VehicleMaintenance::ensureTable();
        VehicleUsage::ensureTables();
        return parent::beforeAction($action);
    }

    /**
     * หน้ารายการประวัติซ่อมรถ & แจ้งเตือนรถครบระยะซ่อม
     */
    public function actionIndex($vehicle_id = null, $status = null)
    {
        $vehicles = Vehicle::find()->orderBy(['license_plate' => SORT_ASC])->all();

        $query = VehicleMaintenance::find()
            ->with(['vehicle'])
            ->orderBy(['report_date' => SORT_DESC, 'id' => SORT_DESC]);

        if (!empty($vehicle_id)) {
            $query->andWhere(['vehicle_id' => (int)$vehicle_id]);
        }
        if ($status !== null && $status !== '') {
            $query->andWhere(['status' => (int)$status]);
        }

        $items = $query->limit(200)->all();

        // ดึงเลขไมล์ล่าสุดของรถแต่ละคัน เพื่อคำนวณเตือนเช็คระยะ
        $latestMileages = [];
        foreach ($vehicles as $v) {
            $latestMileages[$v->id] = VehicleUsage::getPreviousEndMileage($v->id) ?? 0;
        }

        $dueAlerts = [];
        $totalCost = 0;
        foreach ($items as $it) {
            $totalCost += (float)$it->total_cost;
            $alert = $it->getDueReminderAlert($latestMileages[$it->vehicle_id] ?? 0);
            if ($alert !== null) {
                $dueAlerts[] = [
                    'item' => $it,
                    'message' => $alert,
                ];
            }
        }

        return $this->render('index', [
            'items' => $items,
            'vehicles' => $vehicles,
            'vehicle_id' => $vehicle_id,
            'status' => $status,
            'latestMileages' => $latestMileages,
            'dueAlerts' => $dueAlerts,
            'totalCost' => $totalCost,
        ]);
    }

    /**
     * ฟอร์มแจ้งซ่อม / บันทึกผลการซ่อมรถ
     */
    public function actionForm($id = null)
    {
        $model = $id ? VehicleMaintenance::findOne((int)$id) : new VehicleMaintenance();
        if (!$model) {
            $model = new VehicleMaintenance();
        }
        if ($model->isNewRecord) {
            $model->report_date = date('Y-m-d');
            $model->status = VehicleMaintenance::STATUS_IN_PROGRESS;
            $model->reminder_type = VehicleMaintenance::REMINDER_NONE;
        }

        $vehicles = Vehicle::find()->where(['status' => Vehicle::STATUS_ACTIVE])->orderBy(['license_plate' => SORT_ASC])->all();
        $latestMileages = [];
        foreach ($vehicles as $v) {
            $latestMileages[$v->id] = VehicleUsage::getPreviousEndMileage($v->id) ?? 0;
        }

        if (Yii::$app->request->isPost && $model->load(Yii::$app->request->post())) {
            $uploadDir = Yii::getAlias('@backend/web/uploads/vehicle_maintenance/');
            if (!is_dir($uploadDir)) {
                FileHelper::createDirectory($uploadDir, 0777, true);
            }

            $symptomFile = UploadedFile::getInstanceByName('symptom_photo_file');
            if ($symptomFile) {
                $fname = 'sym_' . time() . '_' . mt_rand(100, 999) . '.' . $symptomFile->extension;
                if ($symptomFile->saveAs($uploadDir . $fname)) {
                    $model->symptom_photo = $fname;
                }
            }

            $billFile = UploadedFile::getInstanceByName('bill_photo_file');
            if ($billFile) {
                $fname = 'bill_' . time() . '_' . mt_rand(100, 999) . '.' . $billFile->extension;
                if ($billFile->saveAs($uploadDir . $fname)) {
                    $model->bill_photo = $fname;
                }
            }

            if ($model->save()) {
                Yii::$app->session->setFlash('success', $id ? 'อัปเดตข้อมูลการซ่อมรถเรียบร้อยแล้ว' : 'บันทึกแจ้งซ่อมรถเรียบร้อยแล้ว');
                return $this->redirect(['index']);
            } else {
                $err = implode(', ', array_map(function ($e) { return implode(', ', $e); }, $model->getErrors()));
                Yii::$app->session->setFlash('error', 'ไม่สามารถบันทึกได้: ' . $err);
            }
        }

        return $this->render('form', [
            'model' => $model,
            'vehicles' => $vehicles,
            'latestMileages' => $latestMileages,
        ]);
    }

    public function actionDelete($id)
    {
        $model = VehicleMaintenance::findOne((int)$id);
        if ($model) {
            $model->delete();
            Yii::$app->session->setFlash('success', 'ลบรายการซ่อมรถเรียบร้อยแล้ว');
        }
        $returnTo = Yii::$app->request->get('return') === 'dashboard' ? ['dashboard'] : ['index'];
        return $this->redirect($returnTo);
    }

    /**
     * เปลี่ยนสถานะซ่อมเสร็จสิ้นแบบด่วนจากหน้า Dashboard หลังบ้าน
     */
    public function actionQuickComplete($id)
    {
        $model = VehicleMaintenance::findOne((int)$id);
        if ($model) {
            $model->status = ($model->status == VehicleMaintenance::STATUS_COMPLETED)
                ? VehicleMaintenance::STATUS_IN_PROGRESS
                : VehicleMaintenance::STATUS_COMPLETED;
            $model->save(false);
            Yii::$app->session->setFlash('success', 'อัปเดตสถานะการซ่อมเรียบร้อยแล้ว');
        }
        return $this->redirect(Yii::$app->request->referrer ?: ['dashboard']);
    }

    /**
     * หน้าจัดการและ Dashboard การแจ้งซ่อมรถหลังบ้าน (AdminLTE main layout)
     */
    public function actionDashboard($date_from = null, $date_to = null, $vehicle_id = null, $status = null, $q = null)
    {
        $this->layout = 'main';
        $vehicles = Vehicle::find()->orderBy(['license_plate' => SORT_ASC])->all();

        $query = VehicleMaintenance::find()
            ->with(['vehicle'])
            ->orderBy(['report_date' => SORT_DESC, 'id' => SORT_DESC]);

        if (!empty($date_from)) {
            $query->andWhere(['>=', 'report_date', $date_from]);
        }
        if (!empty($date_to)) {
            $query->andWhere(['<=', 'report_date', $date_to]);
        }
        if (!empty($vehicle_id)) {
            $query->andWhere(['vehicle_id' => (int)$vehicle_id]);
        }
        if ($status !== null && $status !== '') {
            $query->andWhere(['status' => (int)$status]);
        }
        if (!empty(trim((string)$q))) {
            $kw = trim((string)$q);
            $query->andWhere(['or', ['like', 'symptom', $kw], ['like', 'work_done', $kw]]);
        }

        $items = $query->all();

        // KPI & Analytics
        $totalCount = count($items);
        $inProgressCount = 0;
        $completedCount = 0;
        $totalPartsCost = 0.0;
        $totalLaborCost = 0.0;
        $totalCost = 0.0;

        $bySymptom = [];
        $byVehicle = [];

        foreach ($items as $it) {
            if ((int)$it->status === VehicleMaintenance::STATUS_COMPLETED) {
                $completedCount++;
            } else {
                $inProgressCount++;
            }
            $pCost = (float)$it->parts_cost;
            $lCost = (float)$it->labor_cost;
            $tCost = (float)$it->total_cost;
            $totalPartsCost += $pCost;
            $totalLaborCost += $lCost;
            $totalCost += $tCost;

            // Group by symptom
            $symKey = trim(preg_replace('/\s+/', ' ', (string)$it->symptom)) ?: 'ไม่ระบุอาการ';
            if (!isset($bySymptom[$symKey])) {
                $bySymptom[$symKey] = ['symptom' => $symKey, 'count' => 0, 'cost' => 0.0];
            }
            $bySymptom[$symKey]['count']++;
            $bySymptom[$symKey]['cost'] += $tCost;

            // Group by vehicle
            $vid = (int)$it->vehicle_id;
            $plate = $it->vehicle ? $it->vehicle->license_plate : ('รถ #' . $vid);
            if (!isset($byVehicle[$vid])) {
                $byVehicle[$vid] = [
                    'vehicle_id' => $vid,
                    'plate' => $plate,
                    'count' => 0,
                    'parts_cost' => 0.0,
                    'labor_cost' => 0.0,
                    'total_cost' => 0.0,
                ];
            }
            $byVehicle[$vid]['count']++;
            $byVehicle[$vid]['parts_cost'] += $pCost;
            $byVehicle[$vid]['labor_cost'] += $lCost;
            $byVehicle[$vid]['total_cost'] += $tCost;
        }

        usort($bySymptom, function ($a, $b) {
            return $b['count'] <=> $a['count'] ?: ($b['cost'] <=> $a['cost']);
        });
        usort($byVehicle, function ($a, $b) {
            return $b['count'] <=> $a['count'] ?: ($b['total_cost'] <=> $a['total_cost']);
        });

        // Due reminders (from maintenance records + preventive maintenance plans within 7 days / 500 km)
        \backend\models\VehicleMaintenancePlan::ensureTable();
        $latestMileages = [];
        foreach ($vehicles as $v) {
            $latestMileages[$v->id] = VehicleUsage::getPreviousEndMileage($v->id) ?? 0;
        }
        $dueAlerts = [];
        foreach ($items as $it) {
            $alert = $it->getDueReminderAlert($latestMileages[$it->vehicle_id] ?? 0);
            if ($alert !== null) {
                $dueAlerts[] = ['item' => $it, 'message' => $alert];
            }
        }

        $planQuery = \backend\models\VehicleMaintenancePlan::find()
            ->with(['vehicle'])
            ->where(['status' => 1])
            ->orderBy(['next_due_date' => SORT_ASC, 'id' => SORT_DESC]);
        if (!empty($vehicle_id)) {
            $planQuery->andWhere(['vehicle_id' => (int)$vehicle_id]);
        }
        $plans = $planQuery->all();
        $planAlerts = [];
        foreach ($plans as $pl) {
            $eval = $pl->evaluateStatus($latestMileages[$pl->vehicle_id] ?? 0);
            if ($eval['level'] !== 'ok') {
                $planAlerts[] = [
                    'plan' => $pl,
                    'level' => $eval['level'],
                    'message' => implode(' | ', $eval['messages']),
                ];
            }
        }

        return $this->render('dashboard', [
            'items' => $items,
            'vehicles' => $vehicles,
            'date_from' => $date_from,
            'date_to' => $date_to,
            'vehicle_id' => $vehicle_id,
            'status' => $status,
            'q' => $q,
            'totalCount' => $totalCount,
            'inProgressCount' => $inProgressCount,
            'completedCount' => $completedCount,
            'totalPartsCost' => $totalPartsCost,
            'totalLaborCost' => $totalLaborCost,
            'totalCost' => $totalCost,
            'topSymptoms' => array_slice($bySymptom, 0, 10),
            'topVehicles' => array_slice($byVehicle, 0, 10),
            'dueAlerts' => $dueAlerts,
            'plans' => $plans,
            'planAlerts' => $planAlerts,
            'latestMileages' => $latestMileages,
        ]);
    }

    /**
     * บันทึก/แก้ไขแผนบำรุงรักษารถ (Preventive Maintenance Plan)
     */
    public function actionSavePlan()
    {
        \backend\models\VehicleMaintenancePlan::ensureTable();
        if (Yii::$app->request->isPost) {
            $req = Yii::$app->request;
            $planId = (int)$req->post('plan_id');
            $plan = $planId ? \backend\models\VehicleMaintenancePlan::findOne($planId) : new \backend\models\VehicleMaintenancePlan();
            if (!$plan) $plan = new \backend\models\VehicleMaintenancePlan();

            $plan->vehicle_id = (int)$req->post('vehicle_id');
            $plan->plan_name = trim((string)$req->post('plan_name'));
            $plan->plan_type = trim((string)$req->post('plan_type', 'both'));
            $plan->interval_days = $req->post('interval_days') !== '' ? (int)$req->post('interval_days') : null;
            $plan->interval_km = $req->post('interval_km') !== '' ? (float)$req->post('interval_km') : null;
            $plan->last_done_date = trim((string)$req->post('last_done_date')) ?: null;
            $plan->last_done_mileage = $req->post('last_done_mileage') !== '' ? (float)$req->post('last_done_mileage') : null;
            $plan->next_due_date = trim((string)$req->post('next_due_date')) ?: null;
            $plan->next_due_mileage = $req->post('next_due_mileage') !== '' ? (float)$req->post('next_due_mileage') : null;
            $plan->alert_before_days = $req->post('alert_before_days') !== '' ? (int)$req->post('alert_before_days') : 7;
            $plan->alert_before_km = $req->post('alert_before_km') !== '' ? (float)$req->post('alert_before_km') : 500;
            $plan->note = trim((string)$req->post('note', '')) ?: null;

            // คำนวณวัน/ไมล์ครบกำหนดถัดไปอัตโนมัติหากไม่ได้กรอกตรง
            if (empty($plan->next_due_date) && !empty($plan->last_done_date) && $plan->interval_days > 0) {
                $plan->next_due_date = date('Y-m-d', strtotime($plan->last_done_date . ' +' . $plan->interval_days . ' days'));
            }
            if (empty($plan->next_due_mileage) && $plan->last_done_mileage !== null && $plan->interval_km > 0) {
                $plan->next_due_mileage = (float)$plan->last_done_mileage + (float)$plan->interval_km;
            }

            if ($plan->save()) {
                Yii::$app->session->setFlash('success', 'บันทึกแผนบำรุงรักษารถเรียบร้อยแล้ว');
            } else {
                Yii::$app->session->setFlash('error', 'ไม่สามารถบันทึกแผนได้: ' . implode(', ', $plan->getFirstErrors()));
            }
        }
        return $this->redirect(['dashboard']);
    }

    /**
     * บันทึกว่าทำบำรุงรักษาตามแผนแล้ว และเลื่อนรอบถัดไปอัตโนมัติ
     */
    public function actionCompletePlan($id)
    {
        \backend\models\VehicleMaintenancePlan::ensureTable();
        $plan = \backend\models\VehicleMaintenancePlan::findOne((int)$id);
        if ($plan) {
            $today = date('Y-m-d');
            $curMileage = VehicleUsage::getPreviousEndMileage($plan->vehicle_id) ?? 0;
            $plan->last_done_date = $today;
            if ($curMileage > 0) {
                $plan->last_done_mileage = $curMileage;
            }
            if ($plan->interval_days > 0) {
                $plan->next_due_date = date('Y-m-d', strtotime($today . ' +' . $plan->interval_days . ' days'));
            }
            if ($plan->interval_km > 0 && $curMileage > 0) {
                $plan->next_due_mileage = $curMileage + (float)$plan->interval_km;
            }
            $plan->save(false);
            Yii::$app->session->setFlash('success', 'อัปเดตทำบำรุงรักษาแล้ว และคำนวณรอบถัดไปให้อัตโนมัติเรียบร้อยแล้ว');
        }
        return $this->redirect(['dashboard']);
    }

    public function actionDeletePlan($id)
    {
        \backend\models\VehicleMaintenancePlan::ensureTable();
        $plan = \backend\models\VehicleMaintenancePlan::findOne((int)$id);
        if ($plan) {
            $plan->delete();
            Yii::$app->session->setFlash('success', 'ลบแผนบำรุงรักษาเรียบร้อยแล้ว');
        }
        return $this->redirect(['dashboard']);
    }

    /**
     * Export รายงานการแจ้งซ่อมรถเป็น Excel (.xlsx) ตามตัวกรอง
     */
    public function actionExportExcel($date_from = null, $date_to = null, $vehicle_id = null, $status = null, $q = null)
    {
        $query = VehicleMaintenance::find()
            ->with(['vehicle'])
            ->orderBy(['report_date' => SORT_DESC, 'id' => SORT_DESC]);

        if (!empty($date_from)) $query->andWhere(['>=', 'report_date', $date_from]);
        if (!empty($date_to)) $query->andWhere(['<=', 'report_date', $date_to]);
        if (!empty($vehicle_id)) $query->andWhere(['vehicle_id' => (int)$vehicle_id]);
        if ($status !== null && $status !== '') $query->andWhere(['status' => (int)$status]);
        if (!empty(trim((string)$q))) {
            $kw = trim((string)$q);
            $query->andWhere(['or', ['like', 'symptom', $kw], ['like', 'work_done', $kw]]);
        }

        $items = $query->all();

        $spreadsheet = new \PhpOffice\PhpSpreadsheet\Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Vehicle Maintenance');

        $headers = [
            'ลำดับ', 'วันที่แจ้ง/ส่งซ่อม', 'ทะเบียนรถ', 'เลขไมล์ขณะซ่อม',
            'อาการ / ปัญหาที่แจ้ง', 'งานที่ทำ / อู่ซ่อม', 'ค่าอะไหล่ (บาท)',
            'ค่าแรงซ่อม (บาท)', 'รวมค่าซ่อม (บาท)', 'สถานะ', 'เตือนครั้งถัดไป'
        ];
        foreach ($headers as $colIdx => $title) {
            $colLetter = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($colIdx + 1);
            $sheet->setCellValue($colLetter . '1', $title);
            $sheet->getStyle($colLetter . '1')->getFont()->setBold(true);
        }

        $row = 2;
        $sumParts = 0;
        $sumLabor = 0;
        $sumTotal = 0;
        foreach ($items as $idx => $it) {
            $sumParts += (float)$it->parts_cost;
            $sumLabor += (float)$it->labor_cost;
            $sumTotal += (float)$it->total_cost;

            $remText = '-';
            if ($it->reminder_type === VehicleMaintenance::REMINDER_MILEAGE && $it->next_reminder_mileage) {
                $remText = 'ไมล์ ' . number_format((float)$it->next_reminder_mileage, 0) . ' กม.';
            } elseif ($it->reminder_type === VehicleMaintenance::REMINDER_DATE && $it->next_reminder_date) {
                $remText = 'วันที่ ' . $it->next_reminder_date;
            }

            $sheet->setCellValue('A' . $row, $idx + 1);
            $sheet->setCellValue('B' . $row, $it->report_date);
            $sheet->setCellValue('C' . $row, $it->vehicle ? $it->vehicle->license_plate : '-');
            $sheet->setCellValue('D' . $row, $it->current_mileage !== null ? (float)$it->current_mileage : '');
            $sheet->setCellValue('E' . $row, $it->symptom);
            $sheet->setCellValue('F' . $row, $it->work_done);
            $sheet->setCellValue('G' . $row, (float)$it->parts_cost);
            $sheet->setCellValue('H' . $row, (float)$it->labor_cost);
            $sheet->setCellValue('I' . $row, (float)$it->total_cost);
            $sheet->setCellValue('J' . $row, (int)$it->status === VehicleMaintenance::STATUS_COMPLETED ? 'ซ่อมเสร็จแล้ว' : 'กำลังซ่อม');
            $sheet->setCellValue('K' . $row, $remText);
            $row++;
        }

        // Summary row
        $sheet->setCellValue('F' . $row, 'รวมทั้งหมด (' . count($items) . ' รายการ)');
        $sheet->setCellValue('G' . $row, $sumParts);
        $sheet->setCellValue('H' . $row, $sumLabor);
        $sheet->setCellValue('I' . $row, $sumTotal);
        $sheet->getStyle("F{$row}:I{$row}")->getFont()->setBold(true);

        foreach (range('A', 'K') as $col) {
            $sheet->getColumnDimension($col)->setAutoSize(true);
        }

        $filename = 'vehicle_maintenance_' . date('Ymd_His') . '.xlsx';
        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment;filename="' . $filename . '"');
        header('Cache-Control: max-age=0');

        $writer = new \PhpOffice\PhpSpreadsheet\Writer\Xlsx($spreadsheet);
        $writer->save('php://output');
        exit;
    }
}
