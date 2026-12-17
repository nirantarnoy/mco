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
        return $this->redirect(['index']);
    }
}
