<?php

namespace backend\controllers;

use Yii;
use backend\models\PaymentVoucher;
use backend\models\PaymentVoucherSearch;
use backend\models\PaymentVoucherLine;
use backend\models\PurchReq;
use backend\models\Purch;
use backend\models\PaymentVoucherDoc;
use yii\web\Controller;
use yii\web\NotFoundHttpException;
use yii\filters\VerbFilter;
use yii\web\Response;
use yii\web\UploadedFile;
use yii\helpers\FileHelper;

/**
 * PaymentVoucherController implements the CRUD actions for PaymentVoucher model.
 */
class PaymentvoucherController extends BaseController
{
    /**
     * {@inheritdoc}
     */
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

    /**
     * Lists all PaymentVoucher models.
     * @return mixed
     */
    public function actionIndex()
    {
        $searchModel = new PaymentVoucherSearch();
        $dataProvider = $searchModel->search(Yii::$app->request->queryParams);

        // ดึงรายการ Advance ที่ถึงกำหนดจ่าย (PO และ None PR)
        $today = date('Y-m-d');
        
        // 1. PO ที่เป็น Advance และยังไม่ปิดยอดชำระ
        $pendingAdvancePos = Purch::find()
            ->where(['is_advance' => 1])
            ->andWhere(['approve_status' => Purch::APPROVE_STATUS_APPROVED])
            ->andWhere(['status' => Purch::STATUS_ACTIVE])
            ->andWhere(['>', 'net_amount', 0])
            ->orderBy(['payment_due_date' => SORT_ASC, 'id' => SORT_DESC])
            ->all();

        $advancePos = [];
        foreach ($pendingAdvancePos as $po) {
            $paid = $this->getPaidAmount(\backend\models\PaymentVoucherRef::REF_TYPE_PO, $po->id);
            // หากมีการออก PV โอนเงินมัดจำ/ล่วงหน้าไปแล้ว ($paid > 0) ให้เคลียร์ออกจากกล่องแจ้งเตือนรอโอนมัดจำ
            // (ยอดคงเหลือที่ยังไม่ครบ 100% ยังสามารถดึงไปทำ PV รอบถัดไปได้ตามปกติ)
            if ($paid > 0) {
                continue;
            }
            $rem = $po->net_amount - $paid;
            if ($rem > 0) {
                $advancePos[] = [
                    'model' => $po,
                    'remaining' => $rem,
                    'paid' => $paid,
                    'is_due' => (!empty($po->payment_due_date) && $po->payment_due_date <= $today)
                ];
            }
        }

        // 2. None PR ที่เป็น Advance (1=มัดจำบางส่วน, 2=โอนก่อน 100%) และยังไม่ปิดยอดชำระ
        $pendingAdvanceNprs = \backend\models\PurchaseMaster::find()
            ->where(['>', 'is_advance', 0])
            ->andWhere(['approve_status' => \backend\models\PurchaseMaster::APPROVE_STATUS_APPROVED])
            ->andWhere(['status' => \backend\models\PurchaseMaster::STATUS_ACTIVE])
            ->andWhere(['>', 'total_amount', 0])
            ->orderBy(['payment_due_date' => SORT_ASC, 'id' => SORT_DESC])
            ->all();

        $advanceNprs = [];
        foreach ($pendingAdvanceNprs as $npr) {
            $paid = $this->getPaidAmount(\backend\models\PaymentVoucherRef::REF_TYPE_NONE_PR, $npr->id);
            // หากมีการออก PV โอนเงินมัดจำ/ล่วงหน้าไปแล้ว ($paid > 0) ให้เคลียร์ออกจากกล่องแจ้งเตือนรอโอนมัดจำ
            if ($paid > 0) {
                continue;
            }
            $rem = $npr->total_amount - $paid;
            if ($rem > 0) {
                $advanceNprs[] = [
                    'model' => $npr,
                    'remaining' => $rem,
                    'paid' => $paid,
                    'is_due' => (!empty($npr->payment_due_date) && $npr->payment_due_date <= $today)
                ];
            }
        }

        return $this->render('index', [
            'searchModel' => $searchModel,
            'dataProvider' => $dataProvider,
            'advancePos' => $advancePos,
            'advanceNprs' => $advanceNprs,
        ]);
    }

    /**
     * Displays a single PaymentVoucher model.
     * @param int $id ID
     * @return mixed
     * @throws NotFoundHttpException if the model cannot be found
     */
    public function actionView($id)
    {
        return $this->render('view', [
            'model' => $this->findModel($id),
        ]);
    }

    /**
     * Creates a new PaymentVoucher model.
     * If creation is successful, the browser will be redirected to the 'view' page.
     * @return mixed
     */
    public function actionCreate($ref_type = null, $ref_id = null)
    {
        $model = new PaymentVoucher();
        $model->trans_date = date('Y-m-d');
        $model->status = PaymentVoucher::STATUS_ACTIVE;

        // Auto-fill ข้อมูลกรณีส่ง ref_type และ ref_id มาจากหน้าแจ้งเตือน Advance
        if ($ref_type !== null && $ref_id !== null) {
            if ($ref_type == \backend\models\PaymentVoucherRef::REF_TYPE_PO) {
                $po = Purch::findOne($ref_id);
                if ($po) {
                    $model->vendor_id = $po->vendor_id;
                    $model->recipient_name = $po->vendor_name;
                    $model->remark = 'จ่ายเงินมัดจำล่วงหน้า PO: ' . $po->purch_no . (!empty($po->invoice_no) ? ' (บิล/ใบแจ้งหนี้: ' . $po->invoice_no . ')' : '');
                }
            } elseif ($ref_type == \backend\models\PaymentVoucherRef::REF_TYPE_NONE_PR) {
                $npr = \backend\models\PurchaseMaster::findOne($ref_id);
                if ($npr) {
                    $vendorModel = \backend\models\Vendor::find()->where(['code' => $npr->supcod])->one();
                    if ($vendorModel) {
                        $model->vendor_id = $vendorModel->id;
                    }
                    $model->recipient_name = $npr->supnam;
                    $model->remark = 'จ่ายเงินมัดจำล่วงหน้า None PR: ' . $npr->docnum . (!empty($npr->invoice_no) ? ' (บิล/ใบแจ้งหนี้: ' . $npr->invoice_no . ')' : '');
                }
            }
        }

        if ($model->load(Yii::$app->request->post())) {
            $transaction = Yii::$app->db->beginTransaction();
            try {
                if ($model->save()) {
                    // บันทึก Lines
                    $this->saveVoucherLines($model);
                    
                    // บันทึก Refs (PR/PO ที่เลือก)
                    $this->saveVoucherRefs($model);
                    
                    // อัปโหลดไฟล์แนบ
                    $this->uploadAttachments($model);

                    $transaction->commit();
                    Yii::$app->session->setFlash('success', 'บันทึก Payment Voucher สำเร็จ');
                    return $this->redirect(['view', 'id' => $model->id]);
                }
            } catch (\Exception $e) {
                $transaction->rollBack();
                Yii::$app->session->setFlash('error', 'เกิดข้อผิดพลาด: ' . $e->getMessage());
            }
        }

        return $this->render('create', [
            'model' => $model,
        ]);
    }

    /**
     * Updates an existing PaymentVoucher model.
     * If update is successful, the browser will be redirected to the 'view' page.
     * @param int $id ID
     * @return mixed
     * @throws NotFoundHttpException if the model cannot be found
     */
    public function actionUpdate($id)
    {
        $model = $this->findModel($id);

        if ($model->load(Yii::$app->request->post())) {
            $transaction = Yii::$app->db->beginTransaction();
            try {
                if ($model->save()) {
                    // บันทึก Lines
                    $this->saveVoucherLines($model);
                    
                    // บันทึก Refs (PR/PO ที่เลือก)
                    $this->saveVoucherRefs($model);
                    
                    // อัปโหลดไฟล์แนบ
                    $this->uploadAttachments($model);

                    $transaction->commit();
                    Yii::$app->session->setFlash('success', 'อัปเดต Payment Voucher สำเร็จ');
                    return $this->redirect(['view', 'id' => $model->id]);
                }
            } catch (\Exception $e) {
                $transaction->rollBack();
                Yii::$app->session->setFlash('error', 'เกิดข้อผิดพลาด: ' . $e->getMessage());
            }
        }

        return $this->render('update', [
            'model' => $model,
        ]);
    }

    /**
     * Deletes an existing PaymentVoucher model.
     * If deletion is successful, the browser will be redirected to the 'index' page.
     * @param int $id ID
     * @return mixed
     * @throws NotFoundHttpException if the model cannot be found
     */
    public function actionDelete($id)
    {
        $this->findModel($id)->delete();

        return $this->redirect(['index']);
    }

    /**
     * Pull PR data
     */
    public function actionPullPr($id)
    {
        Yii::$app->response->format = Response::FORMAT_JSON;
        $pr = PurchReq::findOne($id);
        if ($pr) {
            $lines = [];
            foreach ($pr->getPurchReqLines()->all() as $line) {
                $lines[] = [
                    'account_code' => '',
                    'bill_code' => $pr->purch_req_no,
                    'description' => $line->product_name . ($line->product_description ? ' (' . $line->product_description . ')' : ''),
                    'debit' => $line->line_total,
                    'credit' => 0,
                ];
            }
            return [
                'success' => true,
                'recipient_name' => $pr->vendor_name,
                'amount' => $pr->net_amount,
                'paid_for' => $pr->purch_req_no,
                'lines' => $lines,
            ];
        }
        return ['success' => false];
    }

    /**
     * Pull PO data
     */
    public function actionPullPo($id)
    {
        Yii::$app->response->format = Response::FORMAT_JSON;
        $po = Purch::findOne($id);
        if ($po) {
            $lines = [];
            foreach ($po->getPurchLines()->all() as $line) {
                $lines[] = [
                    'account_code' => '',
                    'bill_code' => $po->purch_no,
                    'description' => $line->product_name . ($line->product_description ? ' (' . $line->product_description . ')' : ''),
                    'debit' => $line->line_total,
                    'credit' => 0,
                ];
            }
            return [
                'success' => true,
                'recipient_name' => $po->vendor_name,
                'amount' => $po->net_amount,
                'paid_for' => $po->purch_no,
                'lines' => $lines,
            ];
        }
        return ['success' => false];
    }

    private function getPaidAmount($refType, $refId, $excludeVoucherId = null)
    {
        $query = \backend\models\PaymentVoucherRef::find()
            ->alias('ref')
            ->innerJoin('payment_voucher pv', 'ref.payment_voucher_id = pv.id')
            ->where(['ref.ref_type' => $refType, 'ref.ref_id' => $refId])
            ->andWhere(['!=', 'pv.status', \backend\models\PaymentVoucher::STATUS_CANCELLED]);
            
        if ($excludeVoucherId) {
            $query->andWhere(['!=', 'ref.payment_voucher_id', $excludeVoucherId]);
        }
        
        return $query->sum('ref.amount') ?: 0;
    }

    /**
     * ดึงรายการ Pre-Advance ตาม Vendor (ที่ยังไม่จ่ายครบ)
     */
    public function actionGetPreAdvanceByVendor($vendor_id = null, $q = null, $pv_id = null)
    {
        Yii::$app->response->format = Response::FORMAT_JSON;
        $excludePvId = (!empty($pv_id) && is_numeric($pv_id)) ? (int)$pv_id : null;
        
        $query = \backend\models\PreAdvance::find()
            ->where(['!=', 'status', \backend\models\PreAdvance::STATUS_CANCELLED])
            ->andWhere(['>', 'amount', 0]);
            
        if ($vendor_id && $vendor_id !== 'null' && $vendor_id !== '') {
            $query->andWhere([
                'or',
                ['vendor_id' => $vendor_id],
                ['vendor_id' => null],
                ['vendor_id' => 0]
            ]);
        }
        
        if ($q) {
            $query->andWhere(['like', 'pre_advance_no', $q]);
        }
        
        $prs = $query->limit(20)->all();
        
        $result = [];
        foreach ($prs as $pr) {
            // คำนวณยอดที่จ่ายไปแล้ว
            $paidAmount = $this->getPaidAmount(\backend\models\PaymentVoucher::REF_TYPE_PRE_ADVANCE, $pr->id, $excludePvId);
            
            $remaining = $pr->amount - $paidAmount;
            
            // แสดงเฉพาะที่ยังมียอดคงเหลือ
            if ($remaining > 0) {
                $has_draft_pv = \backend\models\PaymentVoucherRef::find()
                    ->alias('r')
                    ->innerJoin('payment_voucher pv', 'r.payment_voucher_id = pv.id')
                    ->where(['r.ref_type' => \backend\models\PaymentVoucher::REF_TYPE_PRE_ADVANCE, 'r.ref_id' => $pr->id])
                    ->andWhere(['pv.status' => \backend\models\PaymentVoucher::STATUS_DRAFT])
                    ->exists();
                $pv_suffix = $has_draft_pv ? ' [สร้าง PV แล้ว - ยังไม่จ่าย]' : '';
                
                $result[] = [
                    'id' => $pr->id,
                    'text' => $pr->pre_advance_no . ' (คงเหลือ: ' . number_format($remaining, 2) . ( !empty($pr->recipient_name) ? ' - ' . $pr->recipient_name : '' ) . ')' . $pv_suffix,
                    'total_amount' => $pr->amount,
                    'paid_amount' => $paidAmount,
                    'remaining' => $remaining,
                ];
            }
        }
        
        return ['results' => $result];
    }

    /**
     * ดึงรายการ PO ตาม Vendor (ที่ยังไม่จ่ายครบ)
     */
    public function actionGetPoByVendor($vendor_id = null, $q = null, $pv_id = null)
    {
        Yii::$app->response->format = Response::FORMAT_JSON;
        $excludePvId = (!empty($pv_id) && is_numeric($pv_id)) ? (int)$pv_id : null;
        
        $query = Purch::find()
            ->where(['approve_status' => 1])
            ->andWhere(['>', 'net_amount', 0]);
            
        if ($vendor_id && $vendor_id !== 'null' && $vendor_id !== '') {
            $query->andWhere(['vendor_id' => $vendor_id]);
        }
        
        if ($q !== null && trim($q) !== '') {
            $searchTerm = trim($q);
            $query->andWhere([
                'or',
                ['like', 'purch_no', $searchTerm],
                ['like', 'ref_no', $searchTerm],
                ['like', 'vendor_name', $searchTerm],
            ]);
        }
        
        $pos = $query->limit(20)->all();
        
        $result = [];
        foreach ($pos as $po) {
            $vat_percent = 0;
            $wht_percent = 0;
            if ($po->is_vat == 1) {
                $vat_percent = $po->vat_percent > 0 ? $po->vat_percent : 7;
            }
            if ($po->whd_tax_per > 0) {
                $wht_percent = $po->whd_tax_per;
            }
            $po_target_payment = $po->net_amount;
            
            // คำนวณยอดที่จ่ายไปแล้ว
            $paidAmount = $this->getPaidAmount(\backend\models\PaymentVoucherRef::REF_TYPE_PO, $po->id, $excludePvId);
            
            $remaining = $po_target_payment - $paidAmount;
            
            // แสดงเฉพาะที่ยังมียอดคงเหลือ
            if ($remaining > 0) {
                $has_draft_pv = \backend\models\PaymentVoucherRef::find()
                    ->alias('r')
                    ->innerJoin('payment_voucher pv', 'r.payment_voucher_id = pv.id')
                    ->where(['r.ref_type' => \backend\models\PaymentVoucherRef::REF_TYPE_PO, 'r.ref_id' => $po->id])
                    ->andWhere(['pv.status' => \backend\models\PaymentVoucher::STATUS_DRAFT])
                    ->exists();
                $pv_suffix = $has_draft_pv ? ' [สร้าง PV แล้ว - ยังไม่จ่าย]' : '';
                
                $curr_code = 'THB';
                if ($po->currency_id) {
                    $curr = \backend\models\Currency::findOne($po->currency_id);
                    if ($curr && !empty($curr->code)) {
                        $curr_code = strtoupper(trim($curr->code));
                    }
                }
                $is_foreign = ($curr_code !== 'THB');
                $curr_suffix = $is_foreign ? ' ' . $curr_code : '';

                $result[] = [
                    'id' => $po->id,
                    'text' => $po->purch_no . ' (คงเหลือ: ' . number_format($remaining, 2) . $curr_suffix . ( !empty($po->vendor_name) ? ' - ' . $po->vendor_name : '' ) . ')' . $pv_suffix,
                    'total_amount' => $po->net_amount,
                    'paid_amount' => $paidAmount,
                    'remaining' => $remaining,
                    'currency_code' => $curr_code,
                    'is_foreign' => $is_foreign,
                ];
            }
        }
        
        return ['results' => $result];
    }

    /**
     * ดึงรายการ None PR ตาม Vendor (ที่ยังไม่จ่ายครบ)
     */
    public function actionGetNonePrByVendor($vendor_id = null, $q = null, $pv_id = null)
    {
        Yii::$app->response->format = Response::FORMAT_JSON;
        $excludePvId = (!empty($pv_id) && is_numeric($pv_id)) ? (int)$pv_id : null;
        
        $vendorCode = null;
        $vendorIdInt = null;
        $vendorName = null;
        $vendorTaxId = null;
        if ($vendor_id && $vendor_id !== 'null' && $vendor_id !== '') {
            if (is_numeric($vendor_id)) {
                $vModel = \backend\models\Vendor::findOne($vendor_id);
                if ($vModel) {
                    $vendorIdInt = (int)$vModel->id;
                    $vendorCode = $vModel->code;
                    $vendorName = trim((string)$vModel->name);
                    $vendorTaxId = trim((string)$vModel->taxid);
                } else {
                    $vendorIdInt = (int)$vendor_id;
                    $vendorCode = (string)$vendor_id;
                }
            } else {
                $vModel = \backend\models\Vendor::find()->where(['code' => $vendor_id])->one();
                if ($vModel) {
                    $vendorIdInt = (int)$vModel->id;
                    $vendorCode = $vModel->code;
                    $vendorName = trim((string)$vModel->name);
                    $vendorTaxId = trim((string)$vModel->taxid);
                } else {
                    $vendorCode = (string)$vendor_id;
                }
            }
        }

        $query = \backend\models\PurchaseMaster::find()
            ->where(['approve_status' => \backend\models\PurchaseMaster::APPROVE_STATUS_APPROVED])
            ->andWhere(['status' => \backend\models\PurchaseMaster::STATUS_ACTIVE])
            ->andWhere(['>', 'total_amount', 0]);
            
        if ($vendorCode || $vendorIdInt || $vendorName) {
            $conds = ['or'];
            if ($vendorCode) $conds[] = ['supcod' => $vendorCode];
            if ($vendorIdInt) $conds[] = ['supcod' => (string)$vendorIdInt];
            if ($vendorName) {
                $conds[] = ['supnam' => $vendorName];
                $conds[] = ['like', 'supnam', $vendorName];
            }
            if ($vendorTaxId) {
                $conds[] = [
                    'and',
                    ['or', ['supcod' => ''], ['supcod' => null]],
                    ['taxid' => $vendorTaxId],
                ];
            }
            $query->andWhere($conds);
        }
        
        if ($q !== null && trim($q) !== '') {
            $searchTerm = trim($q);
            $query->andWhere([
                'or',
                ['like', 'docnum', $searchTerm],
                ['like', 'refnum', $searchTerm],
                ['like', 'job_no', $searchTerm],
                ['like', 'supnam', $searchTerm],
            ]);
        }
        
        $none_prs = $query->orderBy(['id' => SORT_DESC])->limit(50)->all();
        
        $result = [];
        foreach ($none_prs as $none_pr) {
            $none_pr_target_payment = $none_pr->total_amount;
            
            // คำนวณยอดที่จ่ายไปแล้ว
            $paidAmount = $this->getPaidAmount(\backend\models\PaymentVoucherRef::REF_TYPE_NONE_PR, $none_pr->id, $excludePvId);
            
            $remaining = $none_pr_target_payment - $paidAmount;
            
            // แสดงเฉพาะที่ยังมียอดคงเหลือ
            if ($remaining > 0) {
                $has_draft_pv = \backend\models\PaymentVoucherRef::find()
                    ->alias('r')
                    ->innerJoin('payment_voucher pv', 'r.payment_voucher_id = pv.id')
                    ->where(['r.ref_type' => \backend\models\PaymentVoucherRef::REF_TYPE_NONE_PR, 'r.ref_id' => $none_pr->id])
                    ->andWhere(['pv.status' => \backend\models\PaymentVoucher::STATUS_DRAFT])
                    ->exists();
                $pv_suffix = $has_draft_pv ? ' [สร้าง PV แล้ว - ยังไม่จ่าย]' : '';
                $rev_suffix = (!empty($none_pr->rev) && (int)$none_pr->rev > 0) ? ' rev.' . (int)$none_pr->rev : '';
                $displayVendorName = $none_pr->supnam;
                if (empty($displayVendorName)) {
                    $v = $none_pr->getVendor();
                    if ($v) {
                        $displayVendorName = $v->name;
                    }
                }
                
                $result[] = [
                    'id' => $none_pr->id,
                    'text' => $none_pr->docnum . $rev_suffix . ' (คงเหลือ: ' . number_format($remaining, 2) . ( !empty($displayVendorName) ? ' - ' . $displayVendorName : '' ) . ')' . $pv_suffix,
                    'total_amount' => $none_pr->total_amount,
                    'paid_amount' => $paidAmount,
                    'remaining' => $remaining,
                ];
            }
        }
        
        return ['results' => $result];
    }

    /**
     * ดึงข้อมูลจาก PR/PO หลายรายการ
     */
    public function actionPullMultiple()
    {
        Yii::$app->response->format = Response::FORMAT_JSON;
        
        $pr_ids_raw = Yii::$app->request->post('pr_ids', []);
        $po_ids_raw = Yii::$app->request->post('po_ids', []);
        $none_pr_ids_raw = Yii::$app->request->post('none_pr_ids', []);
        $pv_id_raw = Yii::$app->request->post('pv_id', null);
        $excludePvId = (!empty($pv_id_raw) && is_numeric($pv_id_raw)) ? (int)$pv_id_raw : null;
        
        $pr_ids = is_string($pr_ids_raw) ? (json_decode($pr_ids_raw, true) ?: []) : $pr_ids_raw;
        $po_ids = is_string($po_ids_raw) ? (json_decode($po_ids_raw, true) ?: []) : $po_ids_raw;
        $none_pr_ids = is_string($none_pr_ids_raw) ? (json_decode($none_pr_ids_raw, true) ?: []) : $none_pr_ids_raw;
        
        $lines = [];
        $total_amount = 0;
        $total_before_vat = 0;
        $total_vat = 0;
        $total_wht = 0;
        $paid_for_items = [];
        $vendor_id = null;
        $vendor_name = null;
        $foreign_pos = [];
        
        // ดึงข้อมูลจาก Pre-Advance
        foreach ($pr_ids as $pr_id) {
            $pr = \backend\models\PreAdvance::findOne($pr_id);
            if ($pr) {
                $paidAmount = $this->getPaidAmount(\backend\models\PaymentVoucher::REF_TYPE_PRE_ADVANCE, $pr->id, $excludePvId);
                
                $remaining = $pr->amount - $paidAmount;
                $total_amount += $remaining;
                $paid_for_items[] = 'Pre-Advance: ' . $pr->pre_advance_no;
                if (!$vendor_id) {
                    $vendor_id = $pr->vendor_id;
                    $vendor_name = $pr->recipient_name;
                }

                // Add lines from Pre-Advance
                if ($pr->preAdvanceLines) {
                    foreach ($pr->preAdvanceLines as $paLine) {
                        $lines[] = [
                            'account_code' => '',
                            'bill_code' => $pr->pre_advance_no,
                            'description1' => $paLine->displayDescription,
                            'description2' => $paLine->remark,
                            'debit' => $paLine->amount,
                            'credit' => 0,
                        ];
                    }
                }
            }
        }
        
        // ดึงข้อมูลจาก PO และคำนวณยอดรวมก่อน VAT และ VAT
        foreach ($po_ids as $po_id) {
            $po = Purch::findOne($po_id);
            if ($po) {
                $paid_for_items[] = 'PO: ' . $po->purch_no;
                if (!$vendor_id) {
                    $vendor_id = $po->vendor_id;
                    $vendor_name = $po->vendor_name;
                }
                $vat_percent = 0;
                $wht_percent = 0;
                if ($po->is_vat == 1) {
                    $vat_percent = $po->vat_percent > 0 ? $po->vat_percent : 7;
                }
                if ($po->whd_tax_per > 0) {
                    $wht_percent = $po->whd_tax_per;
                }
                
                $po_target_payment = $po->net_amount;
                
                $paidAmount = $this->getPaidAmount(\backend\models\PaymentVoucherRef::REF_TYPE_PO, $po->id, $excludePvId);
                
                $remaining = $po_target_payment - $paidAmount;
                
                if ($remaining > 0) {
                    $curr_code = 'THB';
                    if ($po->currency_id) {
                        $curr = \backend\models\Currency::findOne($po->currency_id);
                        if ($curr && !empty($curr->code)) {
                            $curr_code = strtoupper(trim($curr->code));
                        }
                    }
                    if ($curr_code !== 'THB') {
                        $foreign_pos[] = [
                            'id' => $po->id,
                            'purch_no' => $po->purch_no,
                            'currency_code' => $curr_code,
                            'remaining' => $remaining,
                        ];
                    }

                    $total_amount += $remaining;
                    
                    // คำนวณแยกกลับเป็นก่อนภาษี จากยอดที่ต้องจ่าย
                    $multiplier2 = 1 + ($vat_percent / 100) - ($wht_percent / 100);
                    if ($multiplier2 > 0) {
                        $po_before_vat = $remaining / $multiplier2;
                    } else {
                        $po_before_vat = $remaining;
                    }
                    $po_vat = $po_before_vat * ($vat_percent / 100);
                    $po_wht = $po_before_vat * ($wht_percent / 100);
                    if ($po_wht <= 0 && (float)$po->whd_tax_amount > 0 && $po_target_payment > 0) {
                        $ratioPo = $remaining / $po_target_payment;
                        $po_wht = (float)$po->whd_tax_amount * $ratioPo;
                        $po_before_vat = $remaining - $po_vat + $po_wht;
                    }
                    
                    $total_before_vat += $po_before_vat;
                    $total_vat += $po_vat;
                    $total_wht += $po_wht;
                }
            }
        }

        // ดึงข้อมูลจาก None PR
        foreach ($none_pr_ids as $none_pr_id) {
            $none_pr = \backend\models\PurchaseMaster::findOne($none_pr_id);
            if ($none_pr) {
                $rev_label = (!empty($none_pr->rev) && (int)$none_pr->rev > 0) ? ' rev.' . (int)$none_pr->rev : '';
                $paid_for_items[] = 'None PR: ' . $none_pr->docnum . $rev_label;
                if (!$vendor_id) {
                    $resolvedVendor = $none_pr->getVendor();
                    $vendor_id = $resolvedVendor ? $resolvedVendor->id : $none_pr->supcod;
                    $vendor_name = $none_pr->supnam ?: ($resolvedVendor ? $resolvedVendor->name : null);
                }
                $vat_percent = 0;
                $wht_percent = 0;
                if ($none_pr->vat_percent > 0) {
                    $vat_percent = $none_pr->vat_percent;
                }
                if ($none_pr->tax_percent > 0) {
                    $wht_percent = $none_pr->tax_percent;
                }
                
                $none_pr_target_payment = (float)$none_pr->total_amount;
                
                $paidAmount = $this->getPaidAmount(\backend\models\PaymentVoucherRef::REF_TYPE_NONE_PR, $none_pr->id, $excludePvId);
                
                $remaining = $none_pr_target_payment - $paidAmount;
                
                if ($remaining > 0) {
                    $total_amount += $remaining;

                    // ใช้ยอดจริงที่บันทึกไว้ใน None PR ก่อน (รองรับทั้งกรณีหัก ณ ที่จ่ายรายบรรทัด / ยกเว้น VAT บางรายการ / กรอกยอดเอง)
                    $stored_before_vat = (float)$none_pr->vatpr0;
                    $stored_vat = (float)$none_pr->vat_amount;
                    $stored_wht = (float)$none_pr->tax_amount;
                    $ratio = ($none_pr_target_payment > 0) ? ($remaining / $none_pr_target_payment) : 1;

                    if ($stored_before_vat > 0 && abs(($stored_before_vat + $stored_vat - $stored_wht) - $none_pr_target_payment) < 0.1) {
                        $none_pr_before_vat = $stored_before_vat * $ratio;
                        $none_pr_vat = $stored_vat * $ratio;
                        $none_pr_wht = $stored_wht * $ratio;
                    } else {
                        $multiplier2 = 1 + ($vat_percent / 100) - ($wht_percent / 100);
                        if ($multiplier2 > 0) {
                            $none_pr_before_vat = $remaining / $multiplier2;
                        } else {
                            $none_pr_before_vat = $remaining;
                        }
                        $none_pr_vat = $none_pr_before_vat * ($vat_percent / 100);
                        $none_pr_wht = $none_pr_before_vat * ($wht_percent / 100);
                    }
                    
                    $total_before_vat += $none_pr_before_vat;
                    $total_vat += $none_pr_vat;
                    $total_wht += $none_pr_wht;
                }
            }
        }
        
        // สร้างแถวบัญชีอัตโนมัติ (เฉพาะเมื่อมี PO หรือ None PR)
        if (count($po_ids) > 0 || count($none_pr_ids) > 0) {
            // แถวที่ 1: สินค้า (Debit)
            $lines[] = [
                'account_code' => '',
                'bill_code' => '',
                'description1' => 'สินค้า/บริการ',
                'description2' => '',
                'debit' => round($total_before_vat, 2),
                'credit' => 0,
            ];
            
            // แถวที่ 2: ภาษีซื้อ (Debit)
            if ($total_vat > 0) {
                $lines[] = [
                    'account_code' => '',
                    'bill_code' => '',
                    'description1' => 'ภาษีซื้อ',
                    'description2' => '',
                    'debit' => round($total_vat, 2),
                    'credit' => 0,
                ];
            }
            
            // แถวที่ 3: ธนาคาร (Credit)
            $lines[] = [
                'account_code' => '',
                'bill_code' => '',
                'description1' => '',
                'description2' => 'ธนาคารเงินฝากกระแสรายวัน',
                'debit' => 0,
                'credit' => round($total_before_vat + $total_vat - $total_wht, 2),
            ];

            // แถวที่ 4: ภาษีหัก ณ ที่จ่าย (Credit)
            if ($total_wht > 0) {
                $lines[] = [
                    'account_code' => '',
                    'bill_code' => '',
                    'description1' => '',
                    'description2' => 'ภาษีหัก ณ ที่จ่ายค้างจ่าย',
                    'debit' => 0,
                    'credit' => round($total_wht, 2),
                ];
            }
        }
        
        $has_foreign = count($foreign_pos) > 0;
        $foreign_total = 0;
        $foreign_currency = '';
        if ($has_foreign) {
            foreach ($foreign_pos as $fp) {
                $foreign_total += $fp['remaining'];
            }
            $foreign_currency = $foreign_pos[0]['currency_code'];
        }

        return [
            'success' => true,
            'amount' => $total_amount,
            'paid_for' => implode(', ', $paid_for_items),
            'lines' => $lines,
            'pr_ids' => $pr_ids,
            'po_ids' => $po_ids,
            'none_pr_ids' => $none_pr_ids,
            'vendor_id' => $vendor_id ?? null,
            'vendor_name' => $vendor_name ?? null,
            'has_foreign' => $has_foreign,
            'foreign_total' => round($foreign_total, 2),
            'foreign_currency' => $foreign_currency,
            'foreign_pos' => $foreign_pos,
        ];
    }

    public function actionPrint($id, $step = 1)
    {
        $model = $this->findModel($id);
        $this->layout = false;
        return $this->render('print', [
            'model' => $model,
            'step' => $step,
        ]);
    }

    public function actionPrintCheque($id)
    {
        $model = $this->findModel($id);
        $this->layout = false;
        return $this->render('print-cheque', [
            'model' => $model,
        ]);
    }

    /**
     * บันทึก Voucher Lines
     */
    private function saveVoucherLines($model)
    {
        // ลบ lines เดิม
        PaymentVoucherLine::deleteAll(['payment_voucher_id' => $model->id]);
        
        $account_codes = Yii::$app->request->post('line_account_code', []);
        $bill_codes = Yii::$app->request->post('line_bill_code', []);
        $descriptions1 = Yii::$app->request->post('line_description1', []);
        $descriptions2 = Yii::$app->request->post('line_description2', []);
        $debits = Yii::$app->request->post('line_debit', []);
        $credits = Yii::$app->request->post('line_credit', []);
        
        // ใช้ array ใด array หนึ่งเป็น base สำหรับ loop
        $count = max(count($account_codes), count($descriptions1), count($debits));
        for ($i = 0; $i < $count; $i++) {
            $desc1 = $descriptions1[$i] ?? '';
            $desc2 = $descriptions2[$i] ?? '';
            $accCode = $account_codes[$i] ?? '';
            $billCode = $bill_codes[$i] ?? '';
            $debit = floatval($debits[$i] ?? 0);
            $credit = floatval($credits[$i] ?? 0);
            
            // ข้ามถ้าข้อมูลสำคัญทั้งหมดว่างเปล่า
            if (empty($desc1) && empty($desc2) && empty($accCode) && $debit == 0 && $credit == 0) {
                continue;
            }
            
            $line = new PaymentVoucherLine();
            $line->payment_voucher_id = $model->id;
            $line->account_code = $accCode;
            $line->bill_code = $billCode;
            
            // รวม description 2 ช่องด้วย |||
            $desc2 = $descriptions2[$i] ?? '';
            $line->description = $desc1 . '|||' . $desc2;
            
            $line->debit = $debits[$i] ?? 0;
            $line->credit = $credits[$i] ?? 0;
            $line->save(false);
        }
    }

    /**
     * บันทึก Voucher Refs (PR/PO ที่เลือก)
     */
    private function saveVoucherRefs($model)
    {
        $pr_ids_raw = Yii::$app->request->post('pr_ids', []);
        $po_ids_raw = Yii::$app->request->post('po_ids', []);
        $none_pr_ids_raw = Yii::$app->request->post('none_pr_ids', []);
        
        // รองรับทั้ง array และ JSON string
        if (is_string($pr_ids_raw)) {
            $pr_ids = json_decode($pr_ids_raw, true) ?: [];
        } else {
            $pr_ids = $pr_ids_raw;
        }
        
        if (is_string($po_ids_raw)) {
            $po_ids = json_decode($po_ids_raw, true) ?: [];
        } else {
            $po_ids = $po_ids_raw;
        }

        if (is_string($none_pr_ids_raw)) {
            $none_pr_ids = json_decode($none_pr_ids_raw, true) ?: [];
        } else {
            $none_pr_ids = $none_pr_ids_raw;
        }
        
        // Debug log
        Yii::info("PR IDs: " . print_r($pr_ids, true), 'payment_voucher');
        Yii::info("PO IDs: " . print_r($po_ids, true), 'payment_voucher');
        Yii::info("None PR IDs: " . print_r($none_pr_ids, true), 'payment_voucher');
        
        // ลบ refs เดิม (กรณี update)
        \backend\models\PaymentVoucherRef::deleteAll(['payment_voucher_id' => $model->id]);
        
        $available_amount = $model->amount;

        // บันทึก Pre-Advance refs
        foreach ($pr_ids as $pr_id) {
            if ($available_amount <= 0) break;
            $pr = \backend\models\PreAdvance::findOne($pr_id);
            if ($pr) {
                $paidAmount = $this->getPaidAmount(\backend\models\PaymentVoucher::REF_TYPE_PRE_ADVANCE, $pr->id, $model->id);
                
                $remaining = $pr->amount - $paidAmount;
                
                if ($remaining > 0) {
                    $allocate = min($remaining, $available_amount);
                    $ref = new \backend\models\PaymentVoucherRef();
                    $ref->payment_voucher_id = $model->id;
                    $ref->ref_type = \backend\models\PaymentVoucher::REF_TYPE_PRE_ADVANCE;
                    $ref->ref_id = $pr->id;
                    $ref->ref_no = $pr->pre_advance_no;
                    $ref->amount = $allocate;
                    $ref->created_at = time();
                    $ref->save(false);
                    
                    $available_amount -= $allocate;
                }
            }
        }
        
        // บันทึก PO refs
        foreach ($po_ids as $po_id) {
            if ($available_amount <= 0) break;
            $po = Purch::findOne($po_id);
            if ($po) {
                $vat_percent = 0;
                $wht_percent = 0;
                if ($po->is_vat == 1) {
                    $vat_percent = $po->vat_percent > 0 ? $po->vat_percent : 7;
                }
                if ($po->whd_tax_per > 0) {
                    $wht_percent = $po->whd_tax_per;
                }
                
                $po_target_payment = $po->net_amount;

                $paidAmount = $this->getPaidAmount(\backend\models\PaymentVoucherRef::REF_TYPE_PO, $po->id, $model->id);
                
                $remaining = $po_target_payment - $paidAmount;
                
                if ($remaining > 0) {
                    $allocate = min($remaining, $available_amount);
                    $ref = new \backend\models\PaymentVoucherRef();
                    $ref->payment_voucher_id = $model->id;
                    $ref->ref_type = \backend\models\PaymentVoucherRef::REF_TYPE_PO;
                    $ref->ref_id = $po->id;
                    $ref->ref_no = $po->purch_no;
                    $ref->amount = $allocate;
                    $ref->created_at = time();
                    $ref->save(false);
                    
                    $available_amount -= $allocate;
                }
            }
        }

        // บันทึก None PR refs
        foreach ($none_pr_ids as $none_pr_id) {
            if ($available_amount <= 0) break;
            $none_pr = \backend\models\PurchaseMaster::findOne($none_pr_id);
            if ($none_pr) {
                $vat_percent = 0;
                $wht_percent = 0;
                if ($none_pr->vat_percent > 0) {
                    $vat_percent = $none_pr->vat_percent;
                }
                if ($none_pr->tax_percent > 0) {
                    $wht_percent = $none_pr->tax_percent;
                }
                
                $none_pr_target_payment = $none_pr->total_amount;

                $paidAmount = $this->getPaidAmount(\backend\models\PaymentVoucherRef::REF_TYPE_NONE_PR, $none_pr->id, $model->id);
                
                $remaining = $none_pr_target_payment - $paidAmount;
                
                if ($remaining > 0) {
                    $allocate = min($remaining, $available_amount);
                    $ref = new \backend\models\PaymentVoucherRef();
                    $ref->payment_voucher_id = $model->id;
                    $ref->ref_type = \backend\models\PaymentVoucherRef::REF_TYPE_NONE_PR;
                    $ref->ref_id = $none_pr->id;
                    $ref->ref_no = $none_pr->docnum;
                    $ref->amount = $allocate;
                    $ref->created_at = time();
                    $ref->save(false);
                    
                    $available_amount -= $allocate;
                }
            }
        }
        
        // ปลดล็อคไม่ throw exception เมื่อยอดรวมใน Voucher มากกว่า PO
        // เพื่อรองรับกรณีมีค่าธรรมเนียมธนาคาร หรือแปลงสกุลเงินต่างประเทศเป็นเงินบาท
        // $has_refs = (count($pr_ids) + count($po_ids) + count($none_pr_ids)) > 0;
        // if ($has_refs && round($available_amount, 2) > 0) {
        //     throw new \Exception('ยอดรวมใน Voucher มากกว่ายอดคงเหลือรวมของ PR/PO ที่เลือก (เกินมา ' . number_format($available_amount, 2) . ' บาท)');
        // }
    }

    /**
     * Finds the PaymentVoucher model based on its primary key value.
     * If the model is not found, a 404 HTTP exception will be thrown.
     * @param int $id ID
     * @return PaymentVoucher the loaded model
     * @throws NotFoundHttpException if the model cannot be found
     */
    protected function findModel($id)
    {
        if (($model = PaymentVoucher::findOne($id)) !== null) {
            return $model;
        }

        throw new NotFoundHttpException('The requested page does not exist.');
    }

    /**
     * จัดการอัปโหลดไฟล์แนบ
     */
    private function uploadAttachments($model)
    {
        $files = UploadedFile::getInstancesByName('upload_files');
        if ($files) {
            $uploadPath = Yii::getAlias('@backend/web/uploads/payment_voucher/');
            if (!file_exists($uploadPath)) {
                FileHelper::createDirectory($uploadPath, 0777);
            }

            foreach ($files as $file) {
                $newName = time() . '_' . Yii::$app->security->generateRandomString(10) . '.' . $file->extension;
                if ($file->saveAs($uploadPath . $newName)) {
                    $doc = new PaymentVoucherDoc();
                    $doc->payment_voucher_id = $model->id;
                    $doc->file_name = $file->baseName . '.' . $file->extension;
                    $doc->file_path = $newName;
                    $doc->file_size = $file->size;
                    $doc->uploaded_at = time();
                    $doc->uploaded_by = Yii::$app->user->id;
                    $doc->save(false);
                }
            }
        }
    }

    /**
     * ลบไฟล์แนบ (AJAX)
     */
    public function actionRemoveAttachment($id)
    {
        Yii::$app->response->format = Response::FORMAT_JSON;
        $doc = PaymentVoucherDoc::findOne($id);
        if ($doc && $doc->delete()) {
            return ['success' => true];
        }
        return ['success' => false];
    }
}
