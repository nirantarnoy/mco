<?php

namespace backend\controllers;

use Yii;
use backend\models\Vehicle;
use backend\models\VehicleDriverRate;
use backend\models\VehicleUsage;
use backend\models\VehicleUsagePhoto;
use yii\web\Controller;
use yii\web\NotFoundHttpException;
use yii\web\Response;
use yii\web\UploadedFile;
use yii\filters\AccessControl;
use yii\helpers\FileHelper;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

class VehicleUsageController extends Controller
{
    public $layout = 'tailwind_mobile';
    public $enableCsrfValidation = false;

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
                'actions' => ['create', 'update', 'delete', 'delete-photo'],
            ],
        ];
    }

    public function beforeAction($action)
    {
        VehicleUsage::ensureTables();
        return parent::beforeAction($action);
    }

    public function actionIndex()
    {
        return $this->redirect(['portal']);
    }

    /**
     * หน้าหลัก Portal แบบ Card Menu สำหรับมือถือ (MCO Field)
     */
    public function actionPortal()
    {
        $this->layout = 'tailwind_mobile';
        $today = date('Y-m-d');

        $openTripsCount = (int)VehicleUsage::find()
            ->where(['or', ['status' => VehicleUsage::STATUS_IN_USE], ['end_mileage' => null], ['end_mileage' => 0]])
            ->count();

        $todayTripsCount = (int)VehicleUsage::find()
            ->where(['usage_date' => $today])
            ->count();

        // นับแผนบำรุงรักษาที่เกินกำหนดหรือใกล้ครบกำหนดภายใน 7 วัน / 500 กม.
        \backend\models\VehicleMaintenancePlan::ensureTable();
        $vehicles = Vehicle::find()->all();
        $latestMileages = [];
        foreach ($vehicles as $v) {
            $latestMileages[$v->id] = VehicleUsage::getPreviousEndMileage($v->id) ?? 0;
        }
        $planAlertCount = 0;
        $plans = \backend\models\VehicleMaintenancePlan::find()->where(['status' => 1])->all();
        foreach ($plans as $pl) {
            $eval = $pl->evaluateStatus((float)($latestMileages[$pl->vehicle_id] ?? 0));
            if ($eval['level'] !== 'ok') {
                $planAlertCount++;
            }
        }

        \backend\models\VehicleMaintenance::ensureTable();
        $inProgressMaintCount = (int)\backend\models\VehicleMaintenance::find()
            ->where(['status' => \backend\models\VehicleMaintenance::STATUS_IN_PROGRESS])
            ->count();

        return $this->render('portal', [
            'openTripsCount' => $openTripsCount,
            'todayTripsCount' => $todayTripsCount,
            'planAlertCount' => $planAlertCount,
            'inProgressMaintCount' => $inProgressMaintCount,
        ]);
    }

    /**
     * ค้นหาอะไหล่ / อุปกรณ์ (Mobile Layout) แสดงรหัส ชื่อ จำนวนคงเหลือ และยอดใน PO ค้างรับ
     */
    public function actionPartsSearch($q = '', $filter = 'all')
    {
        $this->layout = 'tailwind_mobile';
        $q = trim((string)$q);
        $db = Yii::$app->db;

        $whereSql = "WHERE (p.status IS NULL OR p.status = 1)";
        $params = [];
        if ($q !== '') {
            $whereSql .= " AND (p.code LIKE :kw OR p.name LIKE :kw OR p.description LIKE :kw)";
            $params[':kw'] = '%' . $q . '%';
        }

        $products = $db->createCommand("
            SELECT p.id, p.code, p.name, p.description, u.name AS unit_name
            FROM product p
            LEFT JOIN unit u ON u.id = p.unit_id
            {$whereSql}
            ORDER BY p.code ASC, p.id DESC
            LIMIT 80
        ", $params)->queryAll();

        $stockMap = [];
        $poPendingMap = [];
        if (!empty($products)) {
            $ids = array_map(function ($r) { return (int)$r['id']; }, $products);
            $idList = implode(',', $ids);

            $stockRows = $db->createCommand("
                SELECT product_id, SUM(qty) AS stock_qty
                FROM stock_sum
                WHERE product_id IN ({$idList})
                GROUP BY product_id
            ")->queryAll();
            foreach ($stockRows as $sr) {
                $stockMap[(int)$sr['product_id']] = (float)$sr['stock_qty'];
            }

            $poRows = $db->createCommand("
                SELECT pl.product_id,
                       SUM(GREATEST(0, COALESCE(pl.qty, 0) - COALESCE(pl.qty_received, 0))) AS pending_qty,
                       GROUP_CONCAT(DISTINCT po.purch_no ORDER BY po.id DESC SEPARATOR ', ') AS po_nos
                FROM purch_line pl
                INNER JOIN purch po ON po.id = pl.purch_id
                WHERE pl.product_id IN ({$idList})
                  AND (po.status IS NULL OR po.status != 3)
                  AND (po.receive_status IS NULL OR po.receive_status != 2)
                  AND (COALESCE(pl.qty, 0) - COALESCE(pl.qty_received, 0)) > 0
                GROUP BY pl.product_id
            ")->queryAll();
            foreach ($poRows as $pr) {
                $poPendingMap[(int)$pr['product_id']] = [
                    'qty' => (float)$pr['pending_qty'],
                    'po_nos' => (string)($pr['po_nos'] ?? ''),
                ];
            }
        }

        $items = [];
        foreach ($products as $p) {
            $pid = (int)$p['id'];
            $stockQty = $stockMap[$pid] ?? 0.0;
            $poPendingQty = $poPendingMap[$pid]['qty'] ?? 0.0;
            $poNos = $poPendingMap[$pid]['po_nos'] ?? '';

            if ($filter === 'in_stock' && $stockQty <= 0) continue;
            if ($filter === 'po_pending' && $poPendingQty <= 0) continue;

            $items[] = [
                'id' => $pid,
                'code' => $p['code'] ?: '-',
                'name' => $p['name'] ?: '-',
                'unit' => $p['unit_name'] ?: '',
                'stock_qty' => $stockQty,
                'po_pending_qty' => $poPendingQty,
                'po_nos' => $poNos,
            ];
        }

        return $this->render('parts-search', [
            'items' => $items,
            'q' => $q,
            'filter' => $filter,
        ]);
    }

    /**
     * Mobile Google-Form-style create / update / return vehicle usage
     */
    public function actionForm($id = null)
    {
        if ($id) {
            $model = VehicleUsage::findOne($id);
            if (!$model) {
                throw new NotFoundHttpException('ไม่พบรายการบันทึกการใช้รถ');
            }
        } else {
            $model = new VehicleUsage();
            $model->usage_date = date('Y-m-d');
            $model->start_time = date('H:i');
            $model->status = VehicleUsage::STATUS_IN_USE;
        }

        $vehicles = Vehicle::find()->where(['status' => Vehicle::STATUS_ACTIVE])->orderBy(['license_plate' => SORT_ASC])->all();
        $driverRates = VehicleDriverRate::find()->where(['status' => VehicleDriverRate::STATUS_ACTIVE])->orderBy(['driver_name' => SORT_ASC])->all();
        $jobQuery = \backend\models\Job::find()
            ->where(['status' => \backend\models\Job::JOB_STATUS_OPEN]);
        if (!$model->isNewRecord && !empty($model->job_id)) {
            $jobQuery->orWhere(['id' => (int)$model->job_id]);
        }
        $jobs = $jobQuery->orderBy(['id' => SORT_DESC])->limit(300)->all();

        if (Yii::$app->request->isPost) {
            if ($model->load(Yii::$app->request->post())) {
                // ซิงค์ job_id กับ job_no เพื่อให้ผูกต้นทุน Job ได้แม่นยำ
                if (!empty($model->job_id)) {
                    $jobModel = \backend\models\Job::findOne($model->job_id);
                    if ($jobModel) {
                        $model->job_no = $jobModel->job_no;
                    }
                } elseif (!empty($model->job_no)) {
                    $jobModel = \backend\models\Job::find()->where(['job_no' => trim($model->job_no)])->one();
                    if ($jobModel) {
                        $model->job_id = $jobModel->id;
                    }
                }
                // ดึง fuel_rate จากรถที่เลือกหากยังไม่ได้ระบุ
                if (!empty($model->vehicle_id)) {
                    $veh = Vehicle::findOne($model->vehicle_id);
                    if ($veh && ($model->fuel_rate === null || $model->fuel_rate === '' || !$id)) {
                        $model->fuel_rate = (float)$veh->fuel_rate;
                    }
                }
                // ดึงชื่อและ daily_rate จากตาราง Rate พนักงานหากเลือกจาก dropdown
                if (!empty($model->driver_rate_id)) {
                    $dr = VehicleDriverRate::findOne($model->driver_rate_id);
                    if ($dr) {
                        if (empty(trim((string)$model->driver_name))) {
                            $model->driver_name = $dr->driver_name;
                        }
                        if ($model->daily_rate === null || $model->daily_rate === '') {
                            $model->daily_rate = (float)$dr->daily_rate;
                        }
                    }
                }

                // จัดการรายชื่อผู้ติดตาม (Companions)
                $companionIdsPost = Yii::$app->request->post('companion_ids', []);
                $companionExtra = trim((string)Yii::$app->request->post('companion_extra', ''));
                $companionNames = [];
                $cleanCompIds = [];
                if (is_array($companionIdsPost)) {
                    foreach ($companionIdsPost as $cid) {
                        $cidInt = (int)$cid;
                        if ($cidInt > 0 && $cidInt !== (int)$model->driver_rate_id) {
                            $cRate = VehicleDriverRate::findOne($cidInt);
                            if ($cRate) {
                                $cleanCompIds[] = $cidInt;
                                $companionNames[] = $cRate->driver_name;
                            }
                        }
                    }
                }
                if ($companionExtra !== '') {
                    $extraParts = array_filter(array_map('trim', explode(',', $companionExtra)));
                    foreach ($extraParts as $ep) {
                        if (!in_array($ep, $companionNames, true)) {
                            $companionNames[] = $ep;
                        }
                    }
                }
                $model->companion_ids = !empty($cleanCompIds) ? json_encode($cleanCompIds) : null;
                $model->companions = !empty($companionNames) ? implode(', ', $companionNames) : null;
                if (empty($model->passenger_count) || $model->passenger_count < (1 + count($companionNames))) {
                    $model->passenger_count = 1 + count($companionNames);
                }

                if ($model->save()) {
                    $this->saveUploadedPhotos($model);
                    // บันทึกการแบ่งระยะทางหลาย Job (ถ้ามี)
                    \backend\models\VehicleUsageJob::deleteAll(['vehicle_usage_id' => $model->id]);
                    $splitJobs = Yii::$app->request->post('job_splits', []);
                    if (is_array($splitJobs) && !empty($splitJobs)) {
                        foreach ($splitJobs as $sj) {
                            $jno = trim((string)($sj['job_no'] ?? ''));
                            $dkm = (float)($sj['distance_km'] ?? 0);
                            if ($jno === '' && $dkm <= 0) {
                                continue;
                            }
                            $vuj = new \backend\models\VehicleUsageJob();
                            $vuj->vehicle_usage_id = $model->id;
                            $vuj->job_no = $jno ?: 'ไม่ระบุ';
                            $vuj->distance_km = $dkm;
                            $vuj->fuel_cost = round($dkm * (float)$model->fuel_rate, 2);
                            $vuj->toll_cost = (float)($sj['toll_cost'] ?? 0);
                            $vuj->other_cost = (float)($sj['other_cost'] ?? 0);
                            $vuj->total_cost = round($vuj->fuel_cost + $vuj->toll_cost + $vuj->other_cost, 2);
                            $vuj->note = trim((string)($sj['note'] ?? ''));
                            $vuj->created_at = time();
                            $vuj->save(false);
                        }
                    }

                    $flashMsg = $id ? 'อัปเดตข้อมูลการใช้รถเรียบร้อยแล้ว' : 'บันทึกการใช้รถเรียบร้อยแล้ว';
                    if ($model->is_mileage_anomaly) {
                        $flashMsg .= ' (⚠️ พบความผิดปกติของเลขไมล์: ส่วนต่าง ' . $model->mileage_gap_km . ' กม.)';
                    }
                    if ($model->is_fuel_anomaly) {
                        $flashMsg .= ' (⚠️ ค่าน้ำมันจริง/กม. ต่างจากค่ากลาง ' . $model->fuel_variance_pct . '%)';
                    }
                    Yii::$app->session->setFlash('success', $flashMsg);
                    return $this->redirect(['history']);
                } else {
                    $errMsg = implode(', ', array_map(function ($errs) {
                        return implode(', ', $errs);
                    }, $model->getErrors()));
                    Yii::$app->session->setFlash('error', 'ไม่สามารถบันทึกได้: ' . $errMsg);
                }
            }
        }

        // ดึงเลขไมล์ล่าสุดของแต่ละรถเพื่อช่วยเติมอัตโนมัติ
        $lastMileages = [];
        foreach ($vehicles as $v) {
            $last = VehicleUsage::find()
                ->where(['vehicle_id' => $v->id])
                ->andWhere(['>', 'end_mileage', 0])
                ->orderBy(['usage_date' => SORT_DESC, 'id' => SORT_DESC])
                ->one();
            $lastMileages[$v->id] = $last ? (float)$last->end_mileage : 0;
        }

        return $this->render('form', [
            'model' => $model,
            'vehicles' => $vehicles,
            'driverRates' => $driverRates,
            'jobs' => $jobs,
            'lastMileages' => $lastMileages,
            'jobSplits' => $model->id ? $model->jobSplits : [],
        ]);
    }

    /**
     * Save uploaded photos (from standard file inputs or client-compressed base64 data)
     */
    private function saveUploadedPhotos(VehicleUsage $model)
    {
        $uploadDir = Yii::getAlias('@backend/web/uploads/vehicle_usage/');
        if (!is_dir($uploadDir)) {
            FileHelper::createDirectory($uploadDir, 0777, true);
        }
        $userId = (Yii::$app->user && !Yii::$app->user->isGuest) ? Yii::$app->user->id : 1;

        // 1. Compressed base64 images from mobile camera JS
        $compressedPhotos = Yii::$app->request->post('compressed_photos', []);
        $compressedTypes = Yii::$app->request->post('compressed_photo_types', []);
        if (is_array($compressedPhotos) && !empty($compressedPhotos)) {
            foreach ($compressedPhotos as $idx => $dataUrl) {
                if (empty($dataUrl) || strpos($dataUrl, 'data:image/') !== 0) {
                    continue;
                }
                if (preg_match('/^data:image\/(\w+);base64,/', $dataUrl, $matches)) {
                    $ext = strtolower($matches[1]);
                    if ($ext === 'jpeg') $ext = 'jpg';
                    if (!in_array($ext, ['jpg', 'png', 'webp', 'gif'], true)) $ext = 'jpg';
                    $raw = base64_decode(substr($dataUrl, strpos($dataUrl, ',') + 1));
                    if ($raw !== false) {
                        $fileName = 'vu_' . $model->id . '_' . time() . '_' . $idx . '_' . mt_rand(100, 999) . '.' . $ext;
                        if (file_put_contents($uploadDir . $fileName, $raw) !== false) {
                            $photo = new VehicleUsagePhoto();
                            $photo->vehicle_usage_id = $model->id;
                            $photo->photo_type = $compressedTypes[$idx] ?? VehicleUsagePhoto::TYPE_OTHER;
                            $photo->file_name = $fileName;
                            $photo->created_at = time();
                            $photo->created_by = $userId;
                            $photo->save(false);
                        }
                    }
                }
            }
        }

        // 2. Fallback: direct multipart file inputs
        $fileGroups = [
            'photo_start_mileage' => VehicleUsagePhoto::TYPE_START_MILEAGE,
            'photo_end_mileage' => VehicleUsagePhoto::TYPE_END_MILEAGE,
            'photo_receipt' => VehicleUsagePhoto::TYPE_RECEIPT,
            'photo_other' => VehicleUsagePhoto::TYPE_OTHER,
        ];
        foreach ($fileGroups as $inputName => $photoType) {
            $files = UploadedFile::getInstancesByName($inputName);
            foreach ($files as $idx => $file) {
                $ext = strtolower($file->extension ?: 'jpg');
                $fileName = 'vu_' . $model->id . '_' . $photoType . '_' . time() . '_' . $idx . '.' . $ext;
                if ($file->saveAs($uploadDir . $fileName)) {
                    $photo = new VehicleUsagePhoto();
                    $photo->vehicle_usage_id = $model->id;
                    $photo->photo_type = $photoType;
                    $photo->file_name = $fileName;
                    $photo->created_at = time();
                    $photo->created_by = $userId;
                    $photo->save(false);
                }
            }
        }
    }

    /**
     * History & Monthly Summary
     */
    public function actionHistory($month = null, $vehicle_id = null, $driver_name = null, $job_no = null)
    {
        if (empty($month)) {
            $month = date('Y-m');
        }
        $startDate = $month . '-01';
        $endDate = date('Y-m-t', strtotime($startDate));

        $query = VehicleUsage::find()
            ->with(['vehicle', 'photos'])
            ->where(['between', 'usage_date', $startDate, $endDate]);

        if (!empty($vehicle_id)) {
            $query->andWhere(['vehicle_id' => (int)$vehicle_id]);
        }
        if (!empty($driver_name)) {
            $query->andWhere(['like', 'driver_name', trim($driver_name)]);
        }
        if (!empty($job_no)) {
            $kw = trim($job_no);
            $query->andWhere(['or', ['like', 'job_no', $kw], ['like', 'job_description', $kw]]);
        }

        $items = $query->orderBy(['usage_date' => SORT_DESC, 'id' => SORT_DESC])->all();

        $summary = [
            'trips' => count($items),
            'distance' => 0,
            'fuel_cost' => 0,
            'daily_rate' => 0,
            'toll_other' => 0,
            'total_cost' => 0,
        ];
        $jobSummary = [];
        foreach ($items as $item) {
            $summary['distance'] += (float)$item->distance_km;
            $summary['fuel_cost'] += (float)$item->fuel_cost;
            $summary['daily_rate'] += (float)$item->daily_rate;
            $summary['toll_other'] += (float)$item->toll_cost + (float)$item->other_cost;
            $summary['total_cost'] += (float)$item->total_cost;

            $jobKey = trim((string)$item->job_no) ?: (trim((string)$item->job_description) ?: 'ไม่ระบุ Job');
            if (!isset($jobSummary[$jobKey])) {
                $jobSummary[$jobKey] = [
                    'job_no' => $jobKey,
                    'job_description' => $item->job_description,
                    'trips' => 0,
                    'distance' => 0,
                    'fuel_cost' => 0,
                    'daily_rate' => 0,
                    'total_cost' => 0,
                ];
            }
            $jobSummary[$jobKey]['trips']++;
            $jobSummary[$jobKey]['distance'] += (float)$item->distance_km;
            $jobSummary[$jobKey]['fuel_cost'] += (float)$item->fuel_cost;
            $jobSummary[$jobKey]['daily_rate'] += (float)$item->daily_rate;
            $jobSummary[$jobKey]['total_cost'] += (float)$item->total_cost;
        }
        uasort($jobSummary, function ($a, $b) {
            return $b['total_cost'] <=> $a['total_cost'];
        });

        $vehicles = Vehicle::find()->orderBy(['license_plate' => SORT_ASC])->all();

        return $this->render('history', [
            'items' => $items,
            'summary' => $summary,
            'jobSummary' => $jobSummary,
            'month' => $month,
            'vehicle_id' => $vehicle_id,
            'driver_name' => $driver_name,
            'job_no' => $job_no,
            'vehicles' => $vehicles,
        ]);
    }

    /**
     * Multi-tab Reports: by Date (Pivot style), by Job, by Vehicle, by Driver
     */
    public function actionReport($tab = 'date', $date_from = null, $date_to = null, $vehicle_id = null, $job_no = null)
    {
        $this->layout = 'main';
        if (empty($date_from)) {
            $date_from = date('Y-m-01');
        }
        if (empty($date_to)) {
            $date_to = date('Y-m-t');
        }

        $query = VehicleUsage::find()
            ->with(['vehicle', 'photos'])
            ->where(['between', 'usage_date', $date_from, $date_to]);

        if (!empty($vehicle_id)) {
            $query->andWhere(['vehicle_id' => (int)$vehicle_id]);
        }
        if (!empty($job_no)) {
            $kw = trim($job_no);
            $query->andWhere(['or', ['like', 'job_no', $kw], ['like', 'job_description', $kw]]);
        }

        $items = $query->orderBy(['usage_date' => SORT_ASC, 'id' => SORT_ASC])->all();

        $grandTotal = [
            'trips' => count($items),
            'distance' => 0,
            'fuel_cost' => 0,
            'passengers' => 0,
            'daily_rate' => 0,
            'toll_other' => 0,
            'actual_fuel' => 0,
            'fuel_liters' => 0,
            'total_cost' => 0,
        ];

        $byDate = [];
        $byJob = [];
        $byVehicle = [];
        $byDriver = [];
        $pivotByCar = [];

        foreach ($items as $item) {
            $dateKey = $item->usage_date;
            $monthKey = substr($dateKey, 0, 7);
            $jobLabel = trim((string)$item->job_no) ?: (trim((string)$item->job_description) ?: 'ไม่ระบุ Job');
            $plate = $item->vehicle ? $item->vehicle->license_plate : '-';
            $driver = trim((string)$item->driver_name) ?: 'ไม่ระบุ';
            $dist = (float)$item->distance_km;
            $fuelCost = (float)$item->fuel_cost;
            $passengers = (int)($item->passenger_count ?: 1);
            $dailyRate = (float)$item->daily_rate;
            $tollOther = (float)$item->toll_cost + (float)$item->other_cost;
            $actualFuel = (float)$item->actual_fuel_cost;
            $fuelLiters = (float)$item->fuel_liters;
            $totalCost = (float)$item->total_cost;

            $grandTotal['distance'] += $dist;
            $grandTotal['fuel_cost'] += $fuelCost;
            $grandTotal['passengers'] += $passengers;
            $grandTotal['daily_rate'] += $dailyRate;
            $grandTotal['toll_other'] += $tollOther;
            $grandTotal['actual_fuel'] += $actualFuel;
            $grandTotal['fuel_liters'] += $fuelLiters;
            $grandTotal['total_cost'] += $totalCost;

            // 0. Pivot by Car: Month -> Plate -> Job ID
            if (!isset($pivotByCar[$monthKey])) {
                $pivotByCar[$monthKey] = [
                    'month' => $monthKey,
                    'cars' => [],
                    'distance' => 0,
                    'actual_fuel' => 0,
                    'fuel_cost' => 0,
                    'trips' => 0,
                ];
            }
            if (!isset($pivotByCar[$monthKey]['cars'][$plate])) {
                $pivotByCar[$monthKey]['cars'][$plate] = [
                    'vehicle_id' => $item->vehicle_id,
                    'plate' => $plate,
                    'jobs' => [],
                    'distance' => 0,
                    'actual_fuel' => 0,
                    'fuel_cost' => 0,
                    'trips' => 0,
                ];
            }
            if (!isset($pivotByCar[$monthKey]['cars'][$plate]['jobs'][$jobLabel])) {
                $pivotByCar[$monthKey]['cars'][$plate]['jobs'][$jobLabel] = [
                    'job_no' => $jobLabel,
                    'distance' => 0,
                    'actual_fuel' => 0,
                    'fuel_cost' => 0,
                    'trips' => 0,
                ];
            }
            $pivotByCar[$monthKey]['cars'][$plate]['jobs'][$jobLabel]['distance'] += $dist;
            $pivotByCar[$monthKey]['cars'][$plate]['jobs'][$jobLabel]['actual_fuel'] += $actualFuel;
            $pivotByCar[$monthKey]['cars'][$plate]['jobs'][$jobLabel]['fuel_cost'] += $fuelCost;
            $pivotByCar[$monthKey]['cars'][$plate]['jobs'][$jobLabel]['trips']++;

            $pivotByCar[$monthKey]['cars'][$plate]['distance'] += $dist;
            $pivotByCar[$monthKey]['cars'][$plate]['actual_fuel'] += $actualFuel;
            $pivotByCar[$monthKey]['cars'][$plate]['fuel_cost'] += $fuelCost;
            $pivotByCar[$monthKey]['cars'][$plate]['trips']++;

            $pivotByCar[$monthKey]['distance'] += $dist;
            $pivotByCar[$monthKey]['actual_fuel'] += $actualFuel;
            $pivotByCar[$monthKey]['fuel_cost'] += $fuelCost;
            $pivotByCar[$monthKey]['trips']++;

            // 1. By Date (Pivot: Date -> Job + Plate)
            if (!isset($byDate[$dateKey])) {
                $byDate[$dateKey] = [
                    'date' => $dateKey,
                    'rows' => [],
                    'distance' => 0,
                    'fuel_cost' => 0,
                    'passengers' => 0,
                    'daily_rate' => 0,
                    'total_cost' => 0,
                ];
            }
            $byDate[$dateKey]['rows'][] = [
                'id' => $item->id,
                'job_no' => $jobLabel,
                'job_description' => $item->job_description,
                'plate' => $plate,
                'driver' => $driver,
                'companions' => $item->companions,
                'distance' => $dist,
                'fuel_cost' => $fuelCost,
                'passengers' => $passengers,
                'daily_rate' => $dailyRate,
                'total_cost' => $totalCost,
            ];
            $byDate[$dateKey]['distance'] += $dist;
            $byDate[$dateKey]['fuel_cost'] += $fuelCost;
            $byDate[$dateKey]['passengers'] += $passengers;
            $byDate[$dateKey]['daily_rate'] += $dailyRate;
            $byDate[$dateKey]['total_cost'] += $totalCost;

            // 2. By Job
            if (!isset($byJob[$jobLabel])) {
                $byJob[$jobLabel] = [
                    'job_no' => $jobLabel,
                    'job_description' => $item->job_description,
                    'trips' => 0,
                    'distance' => 0,
                    'fuel_cost' => 0,
                    'passengers' => 0,
                    'daily_rate' => 0,
                    'toll_other' => 0,
                    'total_cost' => 0,
                ];
            }
            $byJob[$jobLabel]['trips']++;
            $byJob[$jobLabel]['distance'] += $dist;
            $byJob[$jobLabel]['fuel_cost'] += $fuelCost;
            $byJob[$jobLabel]['passengers'] += $passengers;
            $byJob[$jobLabel]['daily_rate'] += $dailyRate;
            $byJob[$jobLabel]['toll_other'] += $tollOther;
            $byJob[$jobLabel]['total_cost'] += $totalCost;

            // 3. By Vehicle
            if (!isset($byVehicle[$plate])) {
                $byVehicle[$plate] = [
                    'plate' => $plate,
                    'brand_model' => $item->vehicle ? trim($item->vehicle->brand . ' ' . $item->vehicle->model) : '',
                    'trips' => 0,
                    'distance' => 0,
                    'fuel_cost' => 0,
                    'actual_fuel' => 0,
                    'fuel_liters' => 0,
                    'daily_rate' => 0,
                    'total_cost' => 0,
                ];
            }
            $byVehicle[$plate]['trips']++;
            $byVehicle[$plate]['distance'] += $dist;
            $byVehicle[$plate]['fuel_cost'] += $fuelCost;
            $byVehicle[$plate]['actual_fuel'] += $actualFuel;
            $byVehicle[$plate]['fuel_liters'] += $fuelLiters;
            $byVehicle[$plate]['daily_rate'] += $dailyRate;
            $byVehicle[$plate]['total_cost'] += $totalCost;

            // 4. By Driver
            if (!isset($byDriver[$driver])) {
                $byDriver[$driver] = [
                    'driver' => $driver,
                    'trips' => 0,
                    'distance' => 0,
                    'fuel_cost' => 0,
                    'daily_rate' => 0,
                    'total_cost' => 0,
                ];
            }
            $byDriver[$driver]['trips']++;
            $byDriver[$driver]['distance'] += $dist;
            $byDriver[$driver]['fuel_cost'] += $fuelCost;
            $byDriver[$driver]['daily_rate'] += $dailyRate;
            $byDriver[$driver]['total_cost'] += $totalCost;
        }

        uasort($byJob, function ($a, $b) { return $b['total_cost'] <=> $a['total_cost']; });
        uasort($byVehicle, function ($a, $b) { return $b['distance'] <=> $a['distance']; });
        uasort($byDriver, function ($a, $b) { return $b['total_cost'] <=> $a['total_cost']; });

        ksort($pivotByCar);
        foreach ($pivotByCar as &$mData) {
            ksort($mData['cars']);
            foreach ($mData['cars'] as &$cData) {
                ksort($cData['jobs']);
            }
        }
        unset($mData, $cData);

        $vehicles = Vehicle::find()->orderBy(['license_plate' => SORT_ASC])->all();

        return $this->render('report', [
            'tab' => $tab,
            'date_from' => $date_from,
            'date_to' => $date_to,
            'vehicle_id' => $vehicle_id,
            'job_no' => $job_no,
            'vehicles' => $vehicles,
            'grandTotal' => $grandTotal,
            'byDate' => $byDate,
            'byJob' => $byJob,
            'byVehicle' => $byVehicle,
            'byDriver' => $byDriver,
            'pivotByCar' => $pivotByCar,
            'items' => $items,
        ]);
    }

    /**
     * Manage Driver Daily Rates (Rate จ่ายพนักงาน/วัน)
     */
    public function actionRates()
    {
        $userRec = !Yii::$app->user->isGuest ? \backend\models\User::findOne(Yii::$app->user->id) : null;
        $isAdmin = \backend\models\User::isUserAdmin() || ($userRec && (int)$userRec->user_group_id === 1);
        if (!$isAdmin) {
            throw new \yii\web\ForbiddenHttpException('เฉพาะผู้ดูแลระบบ (Admin) เท่านั้นที่สามารถจัดการเรทค่าแรงพนักงานได้');
        }
        $this->layout = 'main';

        if (Yii::$app->request->isPost) {
            $actionType = Yii::$app->request->post('action_type', 'save');
            if ($actionType === 'delete') {
                $delId = (int)Yii::$app->request->post('id');
                $delModel = VehicleDriverRate::findOne($delId);
                if ($delModel) {
                    $delModel->delete();
                    Yii::$app->session->setFlash('success', 'ลบ Rate พนักงานเรียบร้อยแล้ว');
                }
                return $this->redirect(['rates']);
            }

            $editId = (int)Yii::$app->request->post('id');
            $rateModel = $editId ? VehicleDriverRate::findOne($editId) : new VehicleDriverRate();
            if (!$rateModel) {
                $rateModel = new VehicleDriverRate();
            }
            $rateModel->driver_name = trim((string)Yii::$app->request->post('driver_name'));
            $rateModel->daily_rate = (float)Yii::$app->request->post('daily_rate', 0);
            $rateModel->note = trim((string)Yii::$app->request->post('note', ''));
            $rateModel->status = VehicleDriverRate::STATUS_ACTIVE;

            if ($rateModel->save()) {
                Yii::$app->session->setFlash('success', 'บันทึก Rate พนักงานเรียบร้อยแล้ว');
            } else {
                Yii::$app->session->setFlash('error', 'กรุณากรอกชื่อพนักงานและ Rate ให้ถูกต้อง');
            }
            return $this->redirect(['rates']);
        }

        $q = trim((string)Yii::$app->request->get('q', ''));
        $query = VehicleDriverRate::find()->orderBy(['driver_name' => SORT_ASC]);
        if ($q !== '') {
            $query->andWhere(['or', ['like', 'driver_name', $q], ['like', 'note', $q]]);
        }

        $pagination = new \yii\data\Pagination([
            'totalCount' => $query->count(),
            'defaultPageSize' => 20,
            'pageSize' => 20,
        ]);

        $rates = $query->offset($pagination->offset)
            ->limit($pagination->limit)
            ->all();

        return $this->render('rates', [
            'rates' => $rates,
            'pagination' => $pagination,
            'q' => $q,
        ]);
    }

    /**
     * Manage Vehicles in the same simple Tailwind single-page style as Rates
     */
    public function actionVehicles()
    {
        if (Yii::$app->request->isPost) {
            $actionType = Yii::$app->request->post('action_type', 'save');
            if ($actionType === 'delete') {
                $delId = (int)Yii::$app->request->post('id');
                $delModel = Vehicle::findOne($delId);
                if ($delModel) {
                    $delModel->delete();
                    Yii::$app->session->setFlash('success', 'ลบข้อมูลรถยนต์เรียบร้อยแล้ว');
                }
                return $this->redirect(['vehicles']);
            }

            $editId = (int)Yii::$app->request->post('id');
            $vehModel = $editId ? Vehicle::findOne($editId) : new Vehicle();
            if (!$vehModel) {
                $vehModel = new Vehicle();
            }
            $vehModel->license_plate = trim((string)Yii::$app->request->post('license_plate'));
            $vehModel->brand = trim((string)Yii::$app->request->post('brand', ''));
            $vehModel->model = trim((string)Yii::$app->request->post('model', ''));
            $vehModel->fuel_rate = (float)Yii::$app->request->post('fuel_rate', 0);
            $vehModel->status = (int)Yii::$app->request->post('status', Vehicle::STATUS_ACTIVE);

            if ($vehModel->save()) {
                Yii::$app->session->setFlash('success', 'บันทึกข้อมูลรถยนต์เรียบร้อยแล้ว');
            } else {
                $errMsg = implode(', ', array_map(function ($errs) {
                    return implode(', ', $errs);
                }, $vehModel->getErrors()));
                Yii::$app->session->setFlash('error', 'ไม่สามารถบันทึกได้: ' . $errMsg);
            }
            return $this->redirect(['vehicles']);
        }

        $vehicles = Vehicle::find()->orderBy(['license_plate' => SORT_ASC])->all();

        // โหลดแผนบำรุงรักษาของรถแต่ละคันพร้อมประเมินสถานะแจ้งเตือนล่วงหน้า 7 วัน / 500 กม.
        \backend\models\VehicleMaintenancePlan::ensureTable();
        $allPlans = \backend\models\VehicleMaintenancePlan::find()
            ->where(['status' => 1])
            ->orderBy(['next_due_date' => SORT_ASC, 'id' => SORT_DESC])
            ->all();
        $plansByVehicle = [];
        $latestMileages = [];
        foreach ($vehicles as $v) {
            $latestMileages[$v->id] = VehicleUsage::getPreviousEndMileage($v->id) ?? 0;
        }
        foreach ($allPlans as $pl) {
            $vid = (int)$pl->vehicle_id;
            $eval = $pl->evaluateStatus((float)($latestMileages[$vid] ?? 0));
            $plansByVehicle[$vid][] = [
                'plan' => $pl,
                'level' => $eval['level'],
                'messages' => $eval['messages'],
            ];
        }

        return $this->render('vehicles', [
            'vehicles' => $vehicles,
            'plansByVehicle' => $plansByVehicle,
        ]);
    }

    public function actionDelete($id)
    {
        $model = VehicleUsage::findOne($id);
        if ($model) {
            $uploadDir = Yii::getAlias('@backend/web/uploads/vehicle_usage/');
            foreach ($model->photos as $p) {
                if (!empty($p->file_name) && file_exists($uploadDir . $p->file_name)) {
                    @unlink($uploadDir . $p->file_name);
                }
                $p->delete();
            }
            $model->delete();
            Yii::$app->session->setFlash('success', 'ลบรายการเรียบร้อยแล้ว');
        }
        return $this->redirect(['history']);
    }

    public function actionDeletePhoto($id)
    {
        Yii::$app->response->format = \yii\web\Response::FORMAT_JSON;
        $photo = VehicleUsagePhoto::findOne($id);
        if ($photo) {
            $uploadDir = Yii::getAlias('@backend/web/uploads/vehicle_usage/');
            if (!empty($photo->file_name) && file_exists($uploadDir . $photo->file_name)) {
                @unlink($uploadDir . $photo->file_name);
            }
            $photo->delete();
            return ['success' => true];
        }
        return ['success' => false];
    }

    /**
     * Export monthly vehicle usage to Excel
     */
    public function actionExportExcel($month = null, $vehicle_id = null, $driver_name = null)
    {
        if (empty($month)) {
            $month = date('Y-m');
        }
        $startDate = $month . '-01';
        $endDate = date('Y-m-t', strtotime($startDate));

        $query = VehicleUsage::find()
            ->with(['vehicle'])
            ->where(['between', 'usage_date', $startDate, $endDate]);
        if (!empty($vehicle_id)) {
            $query->andWhere(['vehicle_id' => (int)$vehicle_id]);
        }
        if (!empty($driver_name)) {
            $query->andWhere(['like', 'driver_name', trim($driver_name)]);
        }
        $items = $query->orderBy(['usage_date' => SORT_ASC, 'id' => SORT_ASC])->all();

        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Vehicle Usage ' . $month);

        $headers = [
            'วันที่', 'ทะเบียนรถ', 'ชื่อพนักงาน', 'Rate/วัน', 'เวลาออก', 'เวลาคืน',
            'ไมล์ก่อนออก', 'ไมล์หลังใช้', 'ระยะทาง (กม.)', 'Fuel Rate', 'ค่าน้ำมัน (ตาม Rate)',
            'ค่าน้ำมันเติมจริง', 'ค่าทางด่วน', 'ค่าใช้จ่ายอื่นๆ', 'รวมทั้งหมด', 'Job No.', 'จุดหมาย/งาน'
        ];
        foreach ($headers as $colIdx => $title) {
            $colLetter = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($colIdx + 1);
            $sheet->setCellValue($colLetter . '1', $title);
            $sheet->getStyle($colLetter . '1')->getFont()->setBold(true);
        }

        $row = 2;
        foreach ($items as $item) {
            $sheet->setCellValue('A' . $row, $item->usage_date);
            $sheet->setCellValue('B' . $row, $item->vehicle ? $item->vehicle->license_plate : '-');
            $sheet->setCellValue('C' . $row, $item->driver_name);
            $sheet->setCellValue('D' . $row, (float)$item->daily_rate);
            $sheet->setCellValue('E' . $row, $item->start_time);
            $sheet->setCellValue('F' . $row, $item->end_time);
            $sheet->setCellValue('G' . $row, (float)$item->start_mileage);
            $sheet->setCellValue('H' . $row, $item->end_mileage !== null ? (float)$item->end_mileage : '');
            $sheet->setCellValue('I' . $row, (float)$item->distance_km);
            $sheet->setCellValue('J' . $row, (float)$item->fuel_rate);
            $sheet->setCellValue('K' . $row, (float)$item->fuel_cost);
            $sheet->setCellValue('L' . $row, (float)$item->actual_fuel_cost);
            $sheet->setCellValue('M' . $row, (float)$item->toll_cost);
            $sheet->setCellValue('N' . $row, (float)$item->other_cost);
            $sheet->setCellValue('O' . $row, (float)$item->total_cost);
            $sheet->setCellValue('P' . $row, $item->job_no);
            $sheet->setCellValue('Q' . $row, trim($item->destination . ' ' . $item->purpose));
            $row++;
        }

        foreach (range('A', 'Q') as $col) {
            $sheet->getColumnDimension($col)->setAutoSize(true);
        }

        $filename = 'vehicle_usage_' . $month . '.xlsx';
        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment;filename="' . $filename . '"');
        header('Cache-Control: max-age=0');

        $writer = new Xlsx($spreadsheet);
        $writer->save('php://output');
        exit;
    }

    /**
     * ส่งสรุปยอดการใช้รถ คน และค่าแรง เข้า LINE OA
     */
    public function actionSendLineSummary($date_from = null, $date_to = null, $vehicle_id = null, $job_no = null)
    {
        Yii::$app->response->format = Response::FORMAT_JSON;

        $req = Yii::$app->request;
        $dateFrom = $req->post('date_from', $date_from ?: date('Y-m-d'));
        $dateTo = $req->post('date_to', $date_to ?: $dateFrom);
        $vehicleId = $req->post('vehicle_id', $vehicle_id);
        $jobNo = $req->post('job_no', $job_no);

        $service = new \backend\services\LineOaSummaryService();
        return $service->sendVehicleSummary($dateFrom, $dateTo, $vehicleId, $jobNo);
    }

    /**
     * ตรวจสอบอะไหล่/อุปกรณ์/เครื่องมือที่ต้องใช้สำหรับ Job ที่เลือก พร้อมสถานะสต๊อก และสถานะเปิด PO / รับของเข้า
     */
    public function actionJobEquipmentStatus($job_id = null, $job_no = null)
    {
        Yii::$app->response->format = Response::FORMAT_JSON;

        $job = null;
        if (!empty($job_id)) {
            $job = \backend\models\Job::findOne((int)$job_id);
        }
        if (!$job && !empty(trim((string)$job_no))) {
            $job = \backend\models\Job::find()->where(['job_no' => trim((string)$job_no)])->one();
        }
        if (!$job) {
            return ['success' => false, 'message' => 'ไม่พบข้อมูลใบงาน (Job) ในระบบ'];
        }

        $db = Yii::$app->db;
        $jobNoStr = (string)$job->job_no;

        // 1. ดึงรายการสินค้า/อะไหล่จากใบเสนอราคาที่ผูกกับ Job
        $qtItems = [];
        if (!empty($job->quotation_id)) {
            $qtItems = $db->createCommand("
                SELECT ql.product_id, ql.product_name, ql.qty, ql.line_price,
                       p.code AS product_code, p.name AS prod_master_name, u.name AS unit_name
                FROM quotation_line ql
                LEFT JOIN product p ON p.id = ql.product_id
                LEFT JOIN unit u ON u.id = p.unit_id
                WHERE ql.quotation_id = :qid
                ORDER BY ql.id ASC
            ", [':qid' => (int)$job->quotation_id])->queryAll();
        }

        // 2. ดึงรายการ PO ที่เปิดสำหรับ Job นี้
        $poRows = $db->createCommand("
            SELECT po.id AS po_id, po.purch_no, po.purch_date, po.status AS po_status, po.receive_status,
                   pl.product_id, pl.product_name, pl.qty AS po_qty, pl.qty_received
            FROM purch po
            LEFT JOIN purch_line pl ON pl.purch_id = po.id
            WHERE (po.job_id = :jid OR po.job_no = :jno)
              AND (po.status IS NULL OR po.status != 3)
            ORDER BY po.id DESC, pl.id ASC
        ", [':jid' => (int)$job->id, ':jno' => $jobNoStr])->queryAll();

        // สรุปรายการ PO และ map theo product_id
        $poSummaryMap = [];
        $poByProduct = [];
        foreach ($poRows as $pr) {
            $poId = (int)$pr['po_id'];
            if (!isset($poSummaryMap[$poId])) {
                $recStatus = (int)($pr['receive_status'] ?? 0);
                $poSummaryMap[$poId] = [
                    'purch_no' => $pr['purch_no'],
                    'purch_date' => $pr['purch_date'],
                    'receive_status' => $recStatus,
                    'receive_label' => $recStatus === 2 ? 'รับของครบแล้ว' : ($recStatus === 1 ? 'รับของบางส่วน' : 'รอรับของเข้า'),
                    'line_count' => 0,
                ];
            }
            if (!empty($pr['product_id']) || !empty($pr['product_name'])) {
                $poSummaryMap[$poId]['line_count']++;
                $pid = (int)($pr['product_id'] ?? 0);
                if ($pid > 0) {
                    $poByProduct[$pid][] = [
                        'purch_no' => $pr['purch_no'],
                        'po_qty' => (float)($pr['po_qty'] ?? 0),
                        'qty_received' => (float)($pr['qty_received'] ?? 0),
                        'receive_status' => (int)($pr['receive_status'] ?? 0),
                    ];
                }
            }
        }

        // 3. รวบรวม product_id ทั้งหมดเพื่อเช็คสต๊อกคงเหลือจริงใน stock_sum
        $productIds = [];
        foreach ($qtItems as $qi) {
            if (!empty($qi['product_id'])) $productIds[(int)$qi['product_id']] = true;
        }
        foreach ($poRows as $pr) {
            if (!empty($pr['product_id'])) $productIds[(int)$pr['product_id']] = true;
        }

        $stockByProduct = [];
        if (!empty($productIds)) {
            $idList = array_keys($productIds);
            $placeholders = implode(',', array_map('intval', $idList));
            $stockRows = $db->createCommand("
                SELECT product_id, SUM(qty) AS total_qty
                FROM stock_sum
                WHERE product_id IN ({$placeholders})
                GROUP BY product_id
            ")->queryAll();
            foreach ($stockRows as $sr) {
                $stockByProduct[(int)$sr['product_id']] = (float)$sr['total_qty'];
            }
        }

        // 4. สร้างรายการรวมพร้อมสถานะ (สต๊อก / PO / รับเข้า)
        $items = [];
        $readyCount = 0;
        $poPendingCount = 0;
        $missingCount = 0;
        $seenProductIds = [];

        foreach ($qtItems as $qi) {
            $pid = (int)($qi['product_id'] ?? 0);
            if ($pid > 0) $seenProductIds[$pid] = true;
            $reqQty = (float)($qi['qty'] ?? 0);
            $stockQty = $pid > 0 ? ($stockByProduct[$pid] ?? 0.0) : 0.0;
            $posForProd = $pid > 0 ? ($poByProduct[$pid] ?? []) : [];

            $poOrdered = 0.0;
            $poReceived = 0.0;
            $poNos = [];
            $anyFullyReceived = false;
            foreach ($posForProd as $pp) {
                $poNos[] = $pp['purch_no'];
                $poOrdered += $pp['po_qty'];
                $poReceived += $pp['qty_received'];
                if ($pp['receive_status'] === 2) $anyFullyReceived = true;
            }
            $poNos = array_values(array_unique(array_filter($poNos)));

            if ($stockQty >= $reqQty && $stockQty > 0) {
                $statusCode = 'in_stock';
                $statusLabel = 'มีสต๊อกพร้อมใช้';
                $readyCount++;
            } elseif ($anyFullyReceived || ($poReceived > 0 && $poReceived >= $poOrdered && $poOrdered > 0)) {
                $statusCode = 'po_received';
                $statusLabel = 'รับเข้าจาก PO แล้ว';
                $readyCount++;
            } elseif (!empty($poNos)) {
                $statusCode = 'po_pending';
                $statusLabel = $poReceived > 0 ? 'เปิด PO แล้ว (รับบางส่วน)' : 'เปิด PO แล้ว (รอรับของ)';
                $poPendingCount++;
            } else {
                $statusCode = 'missing';
                $statusLabel = $stockQty > 0 ? 'สต๊อกไม่พอ / ยังไม่เปิด PO' : 'ไม่มีสต๊อก / ยังไม่เปิด PO';
                $missingCount++;
            }

            $items[] = [
                'product_id' => $pid,
                'code' => $qi['product_code'] ?: '-',
                'name' => $qi['product_name'] ?: ($qi['prod_master_name'] ?: '-'),
                'req_qty' => $reqQty,
                'unit' => $qi['unit_name'] ?: '',
                'stock_qty' => $stockQty,
                'po_nos' => $poNos,
                'po_ordered' => $poOrdered,
                'po_received' => $poReceived,
                'status_code' => $statusCode,
                'status_label' => $statusLabel,
                'source' => 'Quotation/Job',
            ];
        }

        // เพิ่มรายการที่สั่งซื้อใน PO ของ Job นี้แต่ไม่ได้อยู่ใน Quotation (เช่น อะไหล่/เครื่องมือสั่งเพิ่ม)
        foreach ($poRows as $pr) {
            $pid = (int)($pr['product_id'] ?? 0);
            if ($pid > 0 && isset($seenProductIds[$pid])) continue;
            if (empty($pr['product_name']) && $pid === 0) continue;
            if ($pid > 0) $seenProductIds[$pid] = true;

            $stockQty = $pid > 0 ? ($stockByProduct[$pid] ?? 0.0) : 0.0;
            $recStatus = (int)($pr['receive_status'] ?? 0);
            $poQty = (float)($pr['po_qty'] ?? 0);
            $poRec = (float)($pr['qty_received'] ?? 0);

            if ($recStatus === 2 || ($poRec > 0 && $poRec >= $poQty && $poQty > 0)) {
                $statusCode = 'po_received';
                $statusLabel = 'รับเข้าจาก PO แล้ว';
                $readyCount++;
            } else {
                $statusCode = 'po_pending';
                $statusLabel = $recStatus === 1 ? 'เปิด PO แล้ว (รับบางส่วน)' : 'เปิด PO แล้ว (รอรับของ)';
                $poPendingCount++;
            }

            $items[] = [
                'product_id' => $pid,
                'code' => '-',
                'name' => $pr['product_name'] ?: ('Product #' . $pid),
                'req_qty' => $poQty,
                'unit' => '',
                'stock_qty' => $stockQty,
                'po_nos' => array_values(array_filter([$pr['purch_no']])),
                'po_ordered' => $poQty,
                'po_received' => $poRec,
                'status_code' => $statusCode,
                'status_label' => $statusLabel,
                'source' => 'PO',
            ];
        }

        return [
            'success' => true,
            'job_no' => $jobNoStr,
            'summary' => [
                'total_items' => count($items),
                'ready_count' => $readyCount,
                'po_pending_count' => $poPendingCount,
                'missing_count' => $missingCount,
                'po_count' => count($poSummaryMap),
            ],
            'items' => $items,
            'pos' => array_values($poSummaryMap),
        ];
    }

    /**
     * ดึงเลขไมล์ล่าสุดของรถคันที่เลือก (สำหรับตรวจสอบไมล์ถอยหลัง/ขาดช่วงแบบ Real-time)
     */
    public function actionGetLastMileage($vehicle_id, $exclude_id = null)
    {
        Yii::$app->response->format = Response::FORMAT_JSON;
        $prev = VehicleUsage::getPreviousEndMileage((int)$vehicle_id, $exclude_id ? (int)$exclude_id : null);
        return [
            'success' => true,
            'last_mileage' => $prev,
        ];
    }

    /**
     * OCR อ่านเลขไมล์หน้าปัดรถ หรือ บิลน้ำมัน ผ่าน Google Gemini Vision API
     * mode: 'mileage' | 'fuel_receipt'
     */
    public function actionOcrScan()
    {
        Yii::$app->response->format = Response::FORMAT_JSON;
        $mode = Yii::$app->request->post('mode', 'mileage');
        $file = UploadedFile::getInstanceByName('image');
        if (!$file) {
            return ['success' => false, 'error' => 'ไม่พบไฟล์รูปภาพ'];
        }

        $aiService = new \backend\services\OpenRouterAiService();
        $provider = $aiService->getProvider();
        $mime = $file->type ?: 'image/jpeg';
        $b64 = base64_encode(file_get_contents($file->tempName));

        if ($mode === 'fuel_receipt') {
            $prompt = 'อ่านข้อมูลจากบิลน้ำมันนี้แล้วตอบกลับเป็น JSON เท่านั้น ห้ามมีข้อความอื่น รูปแบบ: {"station":"ชื่อปั๊มน้ำมัน","liters":ตัวเลขจำนวนลิตรหรือnull,"amount":ตัวเลขยอดเงินบาทหรือnull,"date":"YYYY-MM-DDหรือnull"}';
        } else {
            $prompt = 'อ่านเลขไมล์รวม (Odometer) จากหน้าปัดรถยนต์ในภาพนี้ ตอบกลับเป็น JSON เท่านั้น ห้ามมีข้อความอื่น รูปแบบ: {"mileage":ตัวเลขไมล์หรือnull,"confidence":"high|medium|low"}';
        }

        if ($provider === 'openrouter' && $aiService->getApiKey() !== '') {
            $orKey = $aiService->getApiKey();
            $orModel = $aiService->getModel();
            $payload = [
                'model' => $orModel,
                'temperature' => 0.1,
                'messages' => [[
                    'role' => 'user',
                    'content' => [
                        ['type' => 'text', 'text' => $prompt],
                        ['type' => 'image_url', 'image_url' => ['url' => 'data:' . $mime . ';base64,' . $b64]],
                    ],
                ]],
            ];
            $ch = curl_init(\backend\services\OpenRouterAiService::API_URL);
            curl_setopt_array($ch, [
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_POST => true,
                CURLOPT_HTTPHEADER => [
                    'Content-Type: application/json',
                    'Authorization: Bearer ' . $orKey,
                    'HTTP-Referer: https://mco-erp.local',
                    'X-Title: MCO Vehicle OCR',
                ],
                CURLOPT_POSTFIELDS => json_encode($payload, JSON_UNESCAPED_UNICODE),
                CURLOPT_TIMEOUT => 45,
                CURLOPT_SSL_VERIFYPEER => false,
            ]);
            $raw = curl_exec($ch);
            $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
            $curlErr = curl_error($ch);
            curl_close($ch);

            if ($curlErr || $httpCode < 200 || $httpCode >= 300) {
                $dec = json_decode((string)$raw, true);
                $errMsg = $curlErr ?: ($dec['error']['message'] ?? ('HTTP ' . $httpCode));
                return ['success' => false, 'error' => 'OCR Error (OpenRouter): ' . $errMsg];
            }
            $dec = json_decode((string)$raw, true);
            $text = $dec['choices'][0]['message']['content'] ?? '';
        } else {
            $apiKey = $aiService->getGeminiApiKey();
            $model = $aiService->getGeminiModel();
            if (empty($apiKey)) {
                return ['success' => false, 'error' => 'ยังไม่ได้ตั้งค่า OpenRouter หรือ Gemini API Key'];
            }

            $url = 'https://generativelanguage.googleapis.com/v1beta/models/' . rawurlencode($model) . ':generateContent?key=' . rawurlencode($apiKey);
            $payload = [
                'contents' => [[
                    'role' => 'user',
                    'parts' => [
                        ['text' => $prompt],
                        ['inline_data' => ['mime_type' => $mime, 'data' => $b64]],
                    ],
                ]],
                'generationConfig' => ['temperature' => 0.1],
            ];

            $ch = curl_init($url);
            curl_setopt_array($ch, [
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_POST => true,
                CURLOPT_HTTPHEADER => ['Content-Type: application/json'],
                CURLOPT_POSTFIELDS => json_encode($payload, JSON_UNESCAPED_UNICODE),
                CURLOPT_TIMEOUT => 45,
                CURLOPT_SSL_VERIFYPEER => false,
            ]);
            $raw = curl_exec($ch);
            $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
            $curlErr = curl_error($ch);
            curl_close($ch);

            if ($curlErr || $httpCode < 200 || $httpCode >= 300) {
                $dec = json_decode((string)$raw, true);
                $errMsg = $curlErr ?: ($dec['error']['message'] ?? ('HTTP ' . $httpCode));
                return ['success' => false, 'error' => 'OCR Error: ' . $errMsg];
            }

            $dec = json_decode((string)$raw, true);
            $text = $dec['candidates'][0]['content']['parts'][0]['text'] ?? '';
        }
        // ดึง JSON ออกจาก markdown code fence ถ้ามี
        if (preg_match('/\{.*\}/s', $text, $m)) {
            $parsed = json_decode($m[0], true);
            if (is_array($parsed)) {
                return ['success' => true, 'data' => $parsed];
            }
        }

        return ['success' => false, 'error' => 'ไม่สามารถอ่านข้อมูลจากภาพได้ กรุณากรอกด้วยตนเองพร้อมระบุเหตุผล'];
    }

    /**
     * Phase 3: Vehicle Monitor Dashboard (รวมเที่ยวค้าง, ไมล์ขาดช่วง/ถอยหลัง, ค่าน้ำมันผิดปกติ ±25%, รถครบระยะซ่อม, และประวัติปรับ Rate รถ)
     */
    public function actionMonitor()
    {
        $this->layout = 'main';
        VehicleUsage::ensureTables();
        \backend\models\VehicleMaintenance::ensureTable();
        \backend\models\VehicleRateHistory::ensureTable();

        // บันทึกการปรับ Rate รถใหม่ (พร้อมวันที่เริ่มใช้และเหตุผล)
        if (Yii::$app->request->isPost && Yii::$app->request->post('action_type') === 'update_rate') {
            $vid = (int)Yii::$app->request->post('vehicle_id');
            $newRate = (float)Yii::$app->request->post('fuel_rate');
            $effDate = trim((string)Yii::$app->request->post('effective_date')) ?: date('Y-m-d');
            $reason = trim((string)Yii::$app->request->post('reason'));
            if ($vid > 0 && $newRate >= 0) {
                \backend\models\VehicleRateHistory::recordRateChange($vid, $newRate, $effDate, $reason);
                Yii::$app->session->setFlash('success', 'บันทึกอัตราต้นทุนรถใหม่และเก็บประวัติเรียบร้อยแล้ว (ไม่กระทบเที่ยวย้อนหลัง)');
            }
            return $this->redirect(['monitor']);
        }

        // 1. เที่ยวค้าง (กำลังใช้งาน / ยังไม่ลงเลขไมล์ปลายทาง)
        $openTrips = VehicleUsage::find()
            ->with(['vehicle'])
            ->where(['or', ['status' => VehicleUsage::STATUS_IN_USE], ['end_mileage' => null], ['end_mileage' => 0]])
            ->orderBy(['usage_date' => SORT_DESC, 'id' => SORT_DESC])
            ->limit(100)
            ->all();

        // 2. รายการไมล์ผิดปกติ (ถอยหลัง / ขาดช่วง)
        $mileageAnomalies = VehicleUsage::find()
            ->with(['vehicle'])
            ->where(['is_mileage_anomaly' => 1])
            ->orderBy(['usage_date' => SORT_DESC, 'id' => SORT_DESC])
            ->limit(100)
            ->all();

        // 3. รายการค่าน้ำมันจริง/กม. ผิดปกติเกิน ±25%
        $fuelAnomalies = VehicleUsage::find()
            ->with(['vehicle'])
            ->where(['is_fuel_anomaly' => 1])
            ->orderBy(['usage_date' => SORT_DESC, 'id' => SORT_DESC])
            ->limit(100)
            ->all();

        // 4. รถครบ/ใกล้ครบระยะซ่อม
        $vehicles = Vehicle::find()->orderBy(['license_plate' => SORT_ASC])->all();
        $latestMileages = [];
        foreach ($vehicles as $v) {
            $latestMileages[$v->id] = VehicleUsage::getPreviousEndMileage($v->id) ?? 0;
        }
        $allMaint = \backend\models\VehicleMaintenance::find()
            ->with(['vehicle'])
            ->where(['!=', 'reminder_type', \backend\models\VehicleMaintenance::REMINDER_NONE])
            ->orderBy(['report_date' => SORT_DESC])
            ->all();
        $dueMaint = [];
        foreach ($allMaint as $m) {
            $alert = $m->getDueReminderAlert($latestMileages[$m->vehicle_id] ?? 0);
            if ($alert !== null) {
                $dueMaint[] = ['model' => $m, 'alert' => $alert];
            }
        }

        // 5. ประวัติการปรับ Rate รถล่าสุด
        $rateHistories = \backend\models\VehicleRateHistory::find()
            ->with(['vehicle'])
            ->orderBy(['effective_date' => SORT_DESC, 'id' => SORT_DESC])
            ->limit(50)
            ->all();

        return $this->render('monitor', [
            'openTrips' => $openTrips,
            'mileageAnomalies' => $mileageAnomalies,
            'fuelAnomalies' => $fuelAnomalies,
            'dueMaint' => $dueMaint,
            'vehicles' => $vehicles,
            'rateHistories' => $rateHistories,
        ]);
    }

    /**
     * นำเข้าข้อมูล Master Data (รถยนต์ & พนักงานผู้ใช้รถ) จากไฟล์ backend/data/vehicle_master_import.json
     * ข้ามรายการที่มีอยู่แล้วอัตโนมัติ (ไม่สร้างข้อมูลซ้ำ)
     */
    public function actionImportMasterFromJson()
    {
        Vehicle::ensureTable();
        VehicleDriverRate::ensureTable();

        $jsonPath = Yii::getAlias('@backend/data/vehicle_master_import.json');
        if (!file_exists($jsonPath)) {
            Yii::$app->session->setFlash('error', 'ไม่พบไฟล์ backend/data/vehicle_master_import.json');
            return $this->redirect(['vehicles']);
        }

        $data = json_decode(file_get_contents($jsonPath), true);
        if (!is_array($data)) {
            Yii::$app->session->setFlash('error', 'ไฟล์ JSON ไม่ถูกต้อง');
            return $this->redirect(['vehicles']);
        }

        $addedVehicles = 0;
        foreach ($data['vehicles'] ?? [] as $vRow) {
            $plate = trim((string)($vRow['license_plate'] ?? ''));
            if ($plate === '') continue;
            if (!Vehicle::find()->where(['license_plate' => $plate])->exists()) {
                $v = new Vehicle();
                $v->license_plate = $plate;
                $v->fuel_rate = (float)($vRow['fuel_rate'] ?? 5.0);
                $v->status = 1;
                if ($v->save(false)) {
                    $addedVehicles++;
                }
            }
        }

        $addedDrivers = 0;
        foreach ($data['drivers'] ?? [] as $dRow) {
            $dName = trim((string)($dRow['driver_name'] ?? ''));
            if ($dName === '') continue;
            if (!VehicleDriverRate::find()->where(['driver_name' => $dName])->exists()) {
                $d = new VehicleDriverRate();
                $d->driver_name = $dName;
                $d->daily_rate = (float)($dRow['daily_rate'] ?? 0.0);
                $d->status = 1;
                if ($d->save(false)) {
                    $addedDrivers++;
                }
            }
        }

        Yii::$app->session->setFlash('success', "นำเข้า Master Data จาก JSON เรียบร้อยแล้ว: เพิ่มรถใหม่ {$addedVehicles} คัน, เพิ่มผู้ใช้รถใหม่ {$addedDrivers} คน (ข้ามรายการที่มีอยู่แล้วอัตโนมัติ)");
        return $this->redirect(['vehicles']);
    }
}
