<?php

namespace backend\controllers;

use Yii;
use backend\models\Wht;
use backend\models\PaymentVoucher;
use backend\models\PreAdvance;
use yii\web\Controller;
use yii\web\NotFoundHttpException;
use yii\filters\VerbFilter;

class WhtController extends BaseController
{
    public function behaviors()
    {
        return [
            'verbs' => [
                'class' => VerbFilter::class,
                'actions' => [
                    'delete' => ['POST'],
                ],
            ],
        ];
    }

    public function beforeAction($action)
    {
        if ($action->id === 'clear-data') {
            // Check session but bypass RBAC
            if (empty(\Yii::$app->session->get('company_id')) || empty(\Yii::$app->user->id)) {
                \Yii::$app->user->logout();
                \Yii::$app->response->redirect(['site/login'])->send();
                exit;
            }
            // Skip parent::beforeAction which does RBAC check
            return \yii\web\Controller::beforeAction($action);
        }
        return parent::beforeAction($action);
    }

    public function actionIndex()
    {
        $query = Wht::find()->orderBy(['id' => SORT_DESC]);

        // กรองตามบริษัทที่เลือกใน session (ยกเว้น 100 = ทุกบริษัท)
        $companyId = Yii::$app->session->get('company_id');
        if (!empty($companyId) && (int)$companyId !== 100) {
            $query->andWhere(['company_id' => (int)$companyId]);
        }
        
        $dataProvider = new \yii\data\ActiveDataProvider([
            'query' => $query,
        ]);

        return $this->render('index', [
            'dataProvider' => $dataProvider,
        ]);
    }

    public function actionView($id)
    {
        return $this->render('view', [
            'model' => $this->findModel($id),
        ]);
    }

    protected function buildReportQuery($params)
    {
        $month = $params['month'] ?? date('m');
        $year = $params['year'] ?? date('Y');
        $dateFrom = trim((string)($params['date_from'] ?? ''));
        $dateTo = trim((string)($params['date_to'] ?? ''));
        $vendorName = trim((string)($params['vendor_name'] ?? ''));
        $whtType = trim((string)($params['wht_type'] ?? ''));
        $sortBy = trim((string)($params['sort_by'] ?? 'date_asc'));
        $companyId = Yii::$app->session->get('company_id');

        $query = \backend\models\Wht::find()
            ->alias('w')
            ->leftJoin('vendor v', 'v.id = w.vendor_id')
            ->with('vendor')
            ->andWhere(['!=', 'w.status', \backend\models\Wht::STATUS_CANCELLED]);

        // 1. กรองตามช่วงเวลา (วัน / เดือน / ปี)
        if ($dateFrom !== '' || $dateTo !== '') {
            if ($dateFrom !== '') {
                $query->andWhere(['>=', 'w.trans_date', $dateFrom]);
            }
            if ($dateTo !== '') {
                $query->andWhere(['<=', 'w.trans_date', $dateTo]);
            }
        } else {
            if ($year !== '' && $year !== 'all') {
                $query->andWhere(['YEAR(w.trans_date)' => (int)$year]);
            }
            if ($month !== '' && $month !== 'all') {
                $query->andWhere(['MONTH(w.trans_date)' => (int)$month]);
            }
        }

        // 2. กรองตามชื่อบุคคล / บริษัท / ห้างร้าน / เลขที่เอกสาร
        if ($vendorName !== '') {
            $query->andWhere([
                'or',
                ['like', 'v.name', $vendorName],
                ['like', 'v.taxid', $vendorName],
                ['like', 'w.wht_no', $vendorName],
            ]);
        }

        // 4. กรองตามแบบฟอร์ม (ทั้งหมด / ภ.ง.ด. 3 / ภ.ง.ด. 53)
        if ($whtType === '3' || $whtType === '53') {
            $query->andWhere(['w.wht_type' => (int)$whtType]);
        }

        if (!empty($companyId) && $companyId != 100) {
            $query->andWhere(['or', ['w.company_id' => $companyId], ['w.company_id' => null]]);
        }

        // 3. จัดเรียงลำดับตามวันที่ หรือ ตามเลขที่เอกสาร
        switch ($sortBy) {
            case 'date_desc':
                $query->orderBy(['w.trans_date' => SORT_DESC, 'w.wht_no' => SORT_DESC]);
                break;
            case 'no_asc':
                $query->orderBy(['w.wht_no' => SORT_ASC, 'w.trans_date' => SORT_ASC]);
                break;
            case 'no_desc':
                $query->orderBy(['w.wht_no' => SORT_DESC, 'w.trans_date' => SORT_DESC]);
                break;
            case 'date_asc':
            default:
                $query->orderBy(['w.trans_date' => SORT_ASC, 'w.wht_no' => SORT_ASC]);
                break;
        }

        return $query;
    }

    public function actionReport()
    {
        $req = Yii::$app->request;
        $month = $req->get('month', date('m'));
        $year = $req->get('year', date('Y'));
        $dateFrom = trim((string)$req->get('date_from', ''));
        $dateTo = trim((string)$req->get('date_to', ''));
        $vendorName = trim((string)$req->get('vendor_name', ''));
        $whtType = trim((string)$req->get('wht_type', ''));
        $sortBy = trim((string)$req->get('sort_by', 'date_asc'));

        $query = $this->buildReportQuery([
            'month' => $month,
            'year' => $year,
            'date_from' => $dateFrom,
            'date_to' => $dateTo,
            'vendor_name' => $vendorName,
            'wht_type' => $whtType,
            'sort_by' => $sortBy,
        ]);

        $dataProvider = new \yii\data\ActiveDataProvider([
            'query' => $query,
            'pagination' => false,
        ]);

        return $this->render('report', [
            'dataProvider' => $dataProvider,
            'month' => ($month === 'all' || $month === '') ? 'all' : sprintf('%02d', (int)$month),
            'year' => $year,
            'dateFrom' => $dateFrom,
            'dateTo' => $dateTo,
            'vendorName' => $vendorName,
            'whtType' => $whtType,
            'sortBy' => $sortBy,
        ]);
    }

    /**
     * พิมพ์ชุดเอกสาร: หน้าสรุปรายงาน + ใบ 50 ทวิ รายละเอียดทุกใบที่ค้นพบในครั้งเดียว
     */
    public function actionPrintBatch()
    {
        $req = Yii::$app->request;
        $month = $req->get('month', date('m'));
        $year = $req->get('year', date('Y'));
        $dateFrom = trim((string)$req->get('date_from', ''));
        $dateTo = trim((string)$req->get('date_to', ''));
        $vendorName = trim((string)$req->get('vendor_name', ''));
        $whtType = trim((string)$req->get('wht_type', ''));
        $sortBy = trim((string)$req->get('sort_by', 'date_asc'));
        $includeSummary = (int)$req->get('include_summary', 1);

        $models = $this->buildReportQuery([
            'month' => $month,
            'year' => $year,
            'date_from' => $dateFrom,
            'date_to' => $dateTo,
            'vendor_name' => $vendorName,
            'wht_type' => $whtType,
            'sort_by' => $sortBy,
        ])->all();

        $this->layout = false;
        return $this->render('print-batch', [
            'models' => $models,
            'month' => ($month === 'all' || $month === '') ? 'all' : sprintf('%02d', (int)$month),
            'year' => $year,
            'dateFrom' => $dateFrom,
            'dateTo' => $dateTo,
            'vendorName' => $vendorName,
            'whtType' => $whtType,
            'includeSummary' => $includeSummary,
        ]);
    }

    public function actionCreate($ref_type = null, $ref_id = null)
    {
        $model = new Wht();
        $model->trans_date = date('Y-m-d');
        $model->status = Wht::STATUS_ACTIVE;
        $model->wht_type = 53; // Default ภงด 53 (Corporate)

        if ($ref_type && $ref_id) {
            $model->ref_type = $ref_type;
            $model->ref_id = $ref_id;

            if ($ref_type == 'PV') {
                $pv = PaymentVoucher::findOne($ref_id);
                if ($pv) {
                    $model->vendor_id = $pv->vendor_id;
                    
                    $base_amt = 0;
                    $refs = \backend\models\PaymentVoucherRef::find()->where(['payment_voucher_id' => $pv->id])->all();
                    if (!empty($refs)) {
                        foreach ($refs as $ref) {
                            if ($ref->ref_type == \backend\models\PaymentVoucherRef::REF_TYPE_PO) {
                                $po = \backend\models\Purch::findOne($ref->ref_id);
                                if ($po) {
                                    $vat_percent = $po->is_vat == 1 ? ($po->vat_percent > 0 ? $po->vat_percent : 7) : 0;
                                    $wht_percent = $po->whd_tax_per > 0 ? $po->whd_tax_per : 0;
                                    $multiplier2 = 1 + ($vat_percent / 100) - ($wht_percent / 100);
                                    $base_amt += $multiplier2 > 0 ? ($ref->amount / $multiplier2) : $ref->amount;
                                }
                            } elseif ($ref->ref_type == \backend\models\PaymentVoucherRef::REF_TYPE_NONE_PR) {
                                $none_pr = \backend\models\PurchaseMaster::findOne($ref->ref_id);
                                if ($none_pr) {
                                    $vat_percent = $none_pr->vat_percent > 0 ? $none_pr->vat_percent : 0;
                                    $wht_percent = $none_pr->tax_percent > 0 ? $none_pr->tax_percent : 0;
                                    $multiplier2 = 1 + ($vat_percent / 100) - ($wht_percent / 100);
                                    $base_amt += $multiplier2 > 0 ? ($ref->amount / $multiplier2) : $ref->amount;
                                }
                            } else {
                                $base_amt += $ref->amount;
                            }
                        }
                    }
                    
                    $model->base_amount = $base_amt > 0 ? round($base_amt, 2) : $pv->amount;
                }
            } elseif ($ref_type == 'PRE-ADVANCE') {
                $pa = PreAdvance::findOne($ref_id);
                if ($pa) {
                    $model->vendor_id = $pa->vendor_id;
                    $model->base_amount = $pa->amount;
                }
            }
        }

        if ($model->load(Yii::$app->request->post()) && $model->save()) {
            Yii::$app->session->setFlash('success', 'บันทึกรายการหัก ณ ที่จ่าย สำเร็จ');
            return $this->redirect(['view', 'id' => $model->id]);
        }

        return $this->render('create', [
            'model' => $model,
        ]);
    }

    public function actionUpdate($id)
    {
        $model = $this->findModel($id);

        if ($model->load(Yii::$app->request->post()) && $model->save()) {
            Yii::$app->session->setFlash('success', 'อัปเดตรายการหัก ณ ที่จ่าย สำเร็จ');
            return $this->redirect(['view', 'id' => $model->id]);
        }

        return $this->render('update', [
            'model' => $model,
        ]);
    }

    public function actionDelete($id)
    {
        $this->findModel($id)->delete();
        return $this->redirect(['index']);
    }

    public function actionPrint($id)
    {
        $model = $this->findModel($id);
        $this->layout = false;
        return $this->render('print', [
            'model' => $model,
        ]);
    }

    /**
     * ยกเลิกเอกสาร (Void / Cancelled) โดยไม่ลบเลขที่เอกสารออกจากระบบ
     */
    public function actionCancel($id)
    {
        $model = $this->findModel($id);
        $model->status = Wht::STATUS_CANCELLED;
        if ($model->save(false)) {
            Yii::$app->session->setFlash('success', 'ยกเลิก (Void) เอกสาร ' . $model->wht_no . ' เรียบร้อยแล้ว');
        } else {
            Yii::$app->session->setFlash('error', 'ไม่สามารถยกเลิกเอกสารได้');
        }
        return $this->redirect(['index']);
    }

    public function actionClearData()
    {
        $db = Yii::$app->db;
        $transaction = $db->beginTransaction();
        try {
            $deleted = Wht::deleteAll();
            // Reset auto increment
            $db->createCommand('ALTER TABLE wht AUTO_INCREMENT = 1')->execute();
            $transaction->commit();
            Yii::$app->session->setFlash('success', "ลบข้อมูล WHT ทั้งหมด {$deleted} รายการ เรียบร้อยแล้ว (ไม่กระทบตารางอื่น)");
        } catch (\Exception $e) {
            $transaction->rollBack();
            Yii::$app->session->setFlash('error', "เกิดข้อผิดพลาดในการลบข้อมูล: " . $e->getMessage());
        }
        return $this->redirect(['index']);
    }

    protected function findModel($id)
    {
        if (($model = Wht::findOne($id)) !== null) {
            return $model;
        }
        throw new NotFoundHttpException('The requested page does not exist.');
    }
}
