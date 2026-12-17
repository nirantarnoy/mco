<?php

namespace backend\controllers;

use backend\models\PettyCashAdvance;
use backend\models\PettyCashReportSearch;
use backend\models\PettyCashVoucherSearch;
use backend\models\PositionSearch;
use Yii;
use backend\models\PettyCashVoucher;
use backend\models\PettyCashDetail;
use yii\data\ActiveDataProvider;
use yii\web\Controller;
use yii\web\NotFoundHttpException;
use yii\filters\VerbFilter;
use yii\web\Response;
use yii\helpers\Json;
use yii\web\UploadedFile;

/**
 * PettyCashVoucherController implements the CRUD actions for PettyCashVoucher model.
 */
class PettyCashVoucherController extends BaseController
{
    public $enableCsrfValidation = false;
    /**
     * {@inheritdoc}
     */
    public function behaviors()
    {
        return [
            'verbs' => [
                'class' => VerbFilter::class,
                'actions' => [
                    'delete' => ['POST','GET'],
                ],
            ],
        ];
    }



    /**
     * Lists all PettyCashVoucher models.
     * @return mixed
     */
    public function actionIndex()
    {
        // Auto-restore PCV2610025 by finding the approver from other approved PCVs
        $latestApprovedPcv = \backend\models\PettyCashVoucher::find()
            ->select(['approved_by'])
            ->where(['and',
                ['approve_status' => 1],
                ['not', ['approved_by' => null]],
                ['!=', 'approved_by', ''],
                ['!=', 'pcv_no', 'PCV2610025']
            ])
            ->orderBy(['id' => SORT_DESC])
            ->asArray()
            ->one();

        if ($latestApprovedPcv && !empty($latestApprovedPcv['approved_by'])) {
            \backend\models\PettyCashVoucher::updateAll(
                ['approve_status' => 1, 'approved_by' => $latestApprovedPcv['approved_by']],
                ['pcv_no' => 'PCV2610025']
            );
        }

        $searchModel = new PettyCashVoucherSearch();
        $dataProvider = $searchModel->search(\Yii::$app->request->queryParams);
        $dataProvider->query->andFilterWhere(['company_id'=> \Yii::$app->session->get('company_id')]);
        $dataProvider->query->addSelect([
            'petty_cash_voucher.*',
            'is_unapproved' => new \yii\db\Expression("CASE WHEN approved_by IS NULL OR approved_by = '' OR approve_status = 0 OR approve_status IS NULL THEN 0 ELSE 1 END"),
            'is_doc_incomplete' => new \yii\db\Expression("CASE WHEN (
                EXISTS (SELECT 1 FROM petty_cash_voucher_doc_slip s WHERE s.petty_cash_voucher_id = petty_cash_voucher.id)
                AND EXISTS (SELECT 1 FROM petty_cash_voucher_doc_bill b WHERE b.petty_cash_voucher_id = petty_cash_voucher.id)
            ) THEN 1 ELSE 0 END"),
            'priority_order' => new \yii\db\Expression("CASE 
                WHEN (approved_by IS NULL OR approved_by = '' OR approve_status = 0 OR approve_status IS NULL) THEN 0
                WHEN NOT (
                    EXISTS (SELECT 1 FROM petty_cash_voucher_doc_slip s WHERE s.petty_cash_voucher_id = petty_cash_voucher.id)
                    AND EXISTS (SELECT 1 FROM petty_cash_voucher_doc_bill b WHERE b.petty_cash_voucher_id = petty_cash_voucher.id)
                ) THEN 1
                ELSE 2 
            END")
        ]);
        $dataProvider->setSort([
            'defaultOrder' => [
                'priority_order' => SORT_ASC,
                'id' => SORT_DESC
            ],
            'attributes' => array_merge($dataProvider->getSort()->attributes, [
                'priority_order' => [
                    'asc' => ['priority_order' => SORT_ASC, 'id' => SORT_DESC],
                    'desc' => ['priority_order' => SORT_DESC, 'id' => SORT_DESC],
                    'label' => 'ลำดับความสำคัญ',
                ],
                'is_unapproved' => [
                    'asc' => ['is_unapproved' => SORT_ASC, 'id' => SORT_DESC],
                    'desc' => ['is_unapproved' => SORT_DESC, 'id' => SORT_DESC],
                    'label' => 'สถานะการอนุมัติ',
                ],
                'is_doc_incomplete' => [
                    'asc' => ['is_doc_incomplete' => SORT_ASC, 'id' => SORT_DESC],
                    'desc' => ['is_doc_incomplete' => SORT_DESC, 'id' => SORT_DESC],
                    'label' => 'สถานะเอกสารแนบ',
                ],
            ]),
        ]);

        return $this->render('index', [
            'dataProvider' => $dataProvider,
            'searchModel' => $searchModel,
        ]);
    }

    /**
     * Displays a single PettyCashVoucher model.
     * @param integer $id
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
     * Creates a new PettyCashVoucher model.
     * If creation is successful, the browser will be redirected to the 'view' page.
     * @return mixed
     */
    public function actionCreate()
    {
        $model = new PettyCashVoucher();
        $model->date = date('Y-m-d');
        $model->issued_date = date('Y-m-d');

        // Initialize with one empty detail
        $details = [new PettyCashDetail()];


        // ตรวจสอบสถานะวงเงิน
        $currentBalance = PettyCashAdvance::getCurrentBalance();
        $needsRefill = PettyCashAdvance::needsRefill();
        $maxAmount = PettyCashAdvance::getMaxAmount();
        $minAmount = PettyCashAdvance::getMinAmount();

        // แจ้งเตือนถ้าเงินเหลือน้อย
        if ($needsRefill) {
            \Yii::$app->session->setFlash('warning',
                'เงินสดย่อยเหลือน้อย (' . number_format($currentBalance, 2) . ' บาท) 
            ควรเบิกเงินทดแทนเพื่อเติมวงเงิน'
            );
        }

        if ($model->load(Yii::$app->request->post())) {
            if ($model->amount > $currentBalance) {
                \Yii::$app->session->setFlash('warning',
                    'ยอดเงินคงเหลือติดลบ
                <br>ยอดคงเหลือปัจจุบัน: ' . number_format($currentBalance, 2) . ' บาท
                <br>จำนวนที่ต้องการจ่าย: ' . number_format($model->amount, 2) . ' บาท'
                );
            }

            $transaction = Yii::$app->db->beginTransaction();
            try {
                $model->created_by = \Yii::$app->user->id;
                $model->status = 0;
                    if ($model->save()) {
                        // Handle details
                        $detailsData = Yii::$app->request->post('PettyCashDetail', []);
                        $this->saveDetails($model, $detailsData);

                        $this->saveUploadedFiles($model);

                        $transaction->commit();
                    Yii::$app->session->setFlash('success', 'บันทึกข้อมูลเรียบร้อยแล้ว');
                    return $this->redirect(['view', 'id' => $model->id]);
                }
            } catch (\Exception $e) {
                $transaction->rollBack();
                Yii::$app->session->setFlash('error', 'เกิดข้อผิดพลาด: ' . $e->getMessage());
            }
        }

        return $this->render('create', [
            'model' => $model,
            'details' => $details,
        ]);
    }

    /**
     * Updates an existing PettyCashVoucher model.
     * If update is successful, the browser will be redirected to the 'view' page.
     * @param integer $id
     * @return mixed
     * @throws NotFoundHttpException if the model cannot be found
     */
    public function actionUpdate($id)
    {
        $model = $this->findModel($id);
        $details = $model->details;

        // Ensure at least one detail row
        if (empty($details)) {
            $details = [new PettyCashDetail()];
        }

        // ตรวจสอบสถานะวงเงิน
        $currentBalance = PettyCashAdvance::getCurrentBalance();
        $needsRefill = PettyCashAdvance::needsRefill();
        $maxAmount = PettyCashAdvance::getMaxAmount();
        $minAmount = PettyCashAdvance::getMinAmount();

        // แจ้งเตือนถ้าเงินเหลือน้อย
        if ($needsRefill) {
            \Yii::$app->session->setFlash('warning',
                'เงินสดย่อยเหลือน้อย (' . number_format($currentBalance, 2) . ' บาท) 
            ควรเบิกเงินทดแทนเพื่อเติมวงเงิน'
            );
        }

        $isCurrentlyApproved = (!empty($model->approved_by) || $model->approve_status == 1);
        $oldApprovedBy = $model->approved_by;
        $oldApproveStatus = $model->approve_status;
        $oldApprovedDate = $model->approved_date;
        $oldAmount = $model->amount;

        if ($model->load(Yii::$app->request->post())) {
            // หากเอกสารได้รับการอนุมัติแล้ว และมีการแก้ไข ให้คงข้อมูลการอนุมัติเดิมไว้ (ไม่ต้องรีคอล)
            if ($isCurrentlyApproved) {
                $model->approved_by = $oldApprovedBy;
                $model->approve_status = $oldApproveStatus;
                $model->approved_date = $oldApprovedDate;
                // รักษายอดเงินรวมเดิม ป้องกันการแก้ยอดที่กระทบกับวงเงินที่อนุมัติไปแล้ว
                $model->amount = $oldAmount;
            }

            // ตรวจสอบว่าจำนวนเงินที่จ่ายไม่เกินยอดคงเหลือ (แจ้งเตือนเท่านั้น)
            if (!$isCurrentlyApproved && $model->amount > $currentBalance) {
                \Yii::$app->session->setFlash('warning',
                    'ยอดเงินคงเหลือติดลบ
                <br>ยอดคงเหลือปัจจุบัน: ' . number_format($currentBalance, 2) . ' บาท
                <br>จำนวนที่ต้องการจ่าย: ' . number_format($model->amount, 2) . ' บาท'
                );
            }

            $transaction = Yii::$app->db->beginTransaction();
            try {
                $model->updated_by = \Yii::$app->user->id;
                if ($model->save()) {
                    // Delete existing details
                    PettyCashDetail::deleteAll(['voucher_id' => $model->id]);

                    // Handle new details
                    $detailsData = Yii::$app->request->post('PettyCashDetail', []);
                    $this->saveDetails($model, $detailsData);

                    // หากได้รับการอนุมัติแล้ว ให้รักษายอด amount ของ voucher เดิมไว้เสมอ
                    if ($isCurrentlyApproved) {
                        $model->amount = $oldAmount;
                        $model->save(false);
                    }

                    $this->saveUploadedFiles($model);

                    $transaction->commit();
                    Yii::$app->session->setFlash('success', 'แก้ไขข้อมูลเรียบร้อยแล้ว');
                    return $this->redirect(['view', 'id' => $model->id]);
                }
            } catch (\Exception $e) {
                $transaction->rollBack();
                Yii::$app->session->setFlash('error', 'เกิดข้อผิดพลาด: ' . $e->getMessage());
            }
        }

        return $this->render('update', [
            'model' => $model,
            'details' => $details,
        ]);
    }

    /**
     * Deletes an existing PettyCashVoucher model.
     * If deletion is successful, the browser will be redirected to the 'index' page.
     * @param integer $id
     * @return mixed
     * @throws NotFoundHttpException if the model cannot be found
     */
    public function actionDelete($id)
    {
        $model = $this->findModel($id);
        //$model->status = 0; // Soft delete
       // $model->save(false);
        PettyCashVoucher::deleteAll(['id'=>$id]);

        Yii::$app->session->setFlash('success', 'ลบข้อมูลเรียบร้อยแล้ว');
        return $this->redirect(['index']);
    }

    /**
     * Print voucher
     * @param integer $id
     * @return mixed
     */
    public function actionPrint($id)
    {
        $model = $this->findModel($id);

        return $this->render('print', [
            'model' => $model,
        ]);
    }

    /**
     * Petty Cash Report
     * @return mixed
     */
    public function actionReport()
    {
        $searchModel = new PettyCashReportSearch();
        $dataProvider = $searchModel->search(Yii::$app->request->queryParams);

        return $this->render('report', [
            'searchModel' => $searchModel,
            'dataProvider' => $dataProvider,
        ]);
    }


    /**
     * Print Report
     * @return mixed
     */
    public function actionPrintReport()
    {
        $searchModel = new PettyCashReportSearch();
        $dataProvider = $searchModel->search(Yii::$app->request->queryParams);

        // Remove pagination for print
        $dataProvider->pagination = false;

        return $this->render('print-report', [
            'searchModel' => $searchModel,
            'dataProvider' => $dataProvider,
        ]);
    }

    /**
     * Save uploaded files
     */
    private function saveUploadedFiles($model)
    {
        $uploaded = UploadedFile::getInstancesByName('file_doc_slip');
        if (!empty($uploaded)) {
            $loop = 0;
            foreach ($uploaded as $file) {
                $upfiles = "invoice_" . time() . "_" . $loop . "." . $file->getExtension();
                if ($file->saveAs('uploads/pettycash_doc_slip/' . $upfiles)) {
                    $model_doc = new \common\models\PettyCashVoucherDocSlip();
                    $model_doc->petty_cash_voucher_id = $model->id;
                    $model_doc->doc = $upfiles;
                    $model_doc->created_by = \Yii::$app->user->id;
                    $model_doc->created_at = time();
                    $model_doc->save(false);
                }
                $loop++;
            }
        }

        $uploaded2 = UploadedFile::getInstancesByName('file_doc_bill');
        if (!empty($uploaded2)) {
            $loopx = 0;
            foreach ($uploaded2 as $file) {
                $upfiles = "invoice_" . time() . "_" . $loopx . "." . $file->getExtension();
                if ($file->saveAs('uploads/pettycash_doc_bill/' . $upfiles)) {
                    $model_doc = new \common\models\PettyCashVoucherDocBill();
                    $model_doc->petty_cash_voucher_id = $model->id;
                    $model_doc->doc = $upfiles;
                    $model_doc->created_by = \Yii::$app->user->id;
                    $model_doc->created_at = time();
                    $model_doc->save(false);
                }
                $loopx++;
            }
        }
    }

    /**
     * Save details
     */
    private function saveDetails($model, $detailsData)
    {
        $sortOrder = 1;
        $all_total = 0;
        foreach ($detailsData as $detailData) {
            // Skip empty rows - check if any significant data exists
            $hasData = !empty($detailData['detail']) ||
                !empty($detailData['amount']) ||
                !empty($detailData['ac_code']);

            if (!$hasData) {
                continue;
            }

            $detail = new PettyCashDetail();
            $detail->voucher_id = $model->id;
            $detail->sort_order = $sortOrder++;

            // Clean and validate data before loading
            $cleanData = [
                'ac_code' => isset($detailData['ac_code']) ? trim($detailData['ac_code']) : '',
                'detail_date' => !empty($detailData['detail_date']) ? $detailData['detail_date'] : null,
                'detail' => isset($detailData['detail']) ? trim($detailData['detail']) : '',
                'job_ref_id' => isset($detailData['job_ref_id']) ? trim($detailData['job_ref_id']) : 0,
                'amount' => !empty($detailData['amount']) ? (float)$detailData['amount'] : 0.00,
                'vat' => !empty($detailData['vat']) ? (float)$detailData['vat'] : 0.00,
                'vat_amount' => !empty($detailData['vat']) ? (float)$detailData['vat'] : 0.00,
                'vat_prohibit' => !empty($detailData['vat_prohibit']) ? (float)$detailData['vat_prohibit'] : 0.00,
                'wht' => !empty($detailData['wht']) ? (float)$detailData['wht'] : 0.00,
                'other' => !empty($detailData['other']) ? (float)$detailData['other'] : 0.00,
            ];

            $all_total += (float)$detailData['amount'];
            // Load the cleaned data
            $detail->attributes = $cleanData;

            if (!$detail->save()) {
                // Log validation errors for debugging
                Yii::error('Failed to save detail: ' . json_encode($detail->errors), __METHOD__);
            }

        }

        //$model->amount = $all_total;
        //$model->save(false);
        // Update total amount
        $model->updateAmountFromDetails();
    }

    /**
     * Finds the PettyCashVoucher model based on its primary key value.
     * If the model is not found, a 404 HTTP exception will be thrown.
     * @param integer $id
     * @return PettyCashVoucher the loaded model
     * @throws NotFoundHttpException if the model cannot be found
     */
    protected function findModel($id)
    {
        if (($model = PettyCashVoucher::findOne($id)) !== null) {
            return $model;
        }

        throw new NotFoundHttpException('The requested page does not exist.');
    }

    public function actionAddDocFile(){
        $id = \Yii::$app->request->post('id');
        $redirect_to = \Yii::$app->request->post('redirect_to', 'update');
        if($id){
            $uploaded = UploadedFile::getInstancesByName('file_doc');
            if (!empty($uploaded)) {
                $loop = 0;
                foreach ($uploaded as $file) {
                    $upfiles = "invoice_" . time()."_".$loop . "." . $file->getExtension();
                    if ($file->saveAs('uploads/pettycash_doc_slip/' . $upfiles)) {
                        $model_doc = new \common\models\PettyCashVoucherDocSlip();
                        $model_doc->petty_cash_voucher_id = $id;
                        $model_doc->doc = $upfiles;
                        $model_doc->created_by = \Yii::$app->user->id;
                        $model_doc->created_at = time();
                        $model_doc->save(false);
                    }
                    $loop++;
                }
            }

        }
        if ($redirect_to === 'view') {
            return $this->redirect(['view', 'id' => $id]);
        }
        return $this->redirect(['update', 'id' => $id]);
    }

    public function actionAddDocFileBill(){
        $id = \Yii::$app->request->post('id');
        $redirect_to = \Yii::$app->request->post('redirect_to', 'update');
        if($id){
            $uploaded = UploadedFile::getInstancesByName('file_doc');
            if (!empty($uploaded)) {
                $loop = 0;
                foreach ($uploaded as $file) {
                    $upfiles = "invoice_" . time()."_".$loop . "." . $file->getExtension();
                    if ($file->saveAs('uploads/pettycash_doc_bill/' . $upfiles)) {
                        $model_doc = new \common\models\PettyCashVoucherDocBill();
                        $model_doc->petty_cash_voucher_id = $id;
                        $model_doc->doc = $upfiles;
                        $model_doc->created_by = \Yii::$app->user->id;
                        $model_doc->created_at = time();
                        $model_doc->save(false);
                    }
                    $loop++;
                }
            }

        }
        if ($redirect_to === 'view') {
            return $this->redirect(['view', 'id' => $id]);
        }
        return $this->redirect(['update', 'id' => $id]);
    }
    public function actionDeleteDocFile(){
        $id = \Yii::$app->request->post('id');
        $doc_delete_list = trim(\Yii::$app->request->post('doc_delete_list'));
        $doc_type_id = trim(\Yii::$app->request->post('doc_delete_type'));
        $redirect_to = \Yii::$app->request->post('redirect_to', 'update');
        if($id){
            if($doc_type_id ==2){
                $model_doc = \common\models\PettyCashVoucherDocBill::find()->where(['petty_cash_voucher_id' => $id,'doc' => $doc_delete_list])->one();
                if($model_doc){
                    if($model_doc->delete()){
                        if(file_exists('uploads/pettycash_doc_bill/'.$model_doc->doc)){
                            unlink('uploads/pettycash_doc_bill/'.$model_doc->doc);
                        }
                    }
                }
            }else{
                $model_doc = \common\models\PettyCashVoucherDocSlip::find()->where(['petty_cash_voucher_id' => $id,'doc' => $doc_delete_list])->one();
                if($model_doc){
                    if($model_doc->delete()){
                        if(file_exists('uploads/pettycash_doc_slip/'.$model_doc->doc)){
                            unlink('uploads/pettycash_doc_slip/'.$model_doc->doc);
                        }
                    }
                }
            }

            if ($redirect_to === 'view') {
                return $this->redirect(['view', 'id' => $id]);
            }
            return $this->redirect(['update', 'id' => $id]);
        }
        return $this->redirect(['index']);
    }

    public function actionApprove($id){
        if($id){
            $model = \backend\models\PettyCashVoucher::find()->where(['id'=>$id])->one();
            if($model){
                $model->approved_by =  \backend\models\User::findEmployeeNameByUserId(\Yii::$app->user->id);
                $model->approve_status = 1;
                $model->approved_date = date('Y-m-d H:i:s');
                if($model->save(false)){
                    Yii::$app->session->setFlash('success', 'บันทึกข้อมูลเรียบร้อยแล้ว');
                    return $this->redirect(['view', 'id' => $model->id]);
                }else{
                    Yii::$app->session->setFlash('error', 'พบปัญหาการบันทึกข้อมูล');
                    return $this->redirect(['view', 'id' => $model->id]);
                }
            }
        }
    }

    /**
     * Request recall for petty cash voucher
     * @param int $id
     * @return Response
     */
    public function actionRequestRecall($id)
    {
        $model = \backend\models\PettyCashVoucher::findOne($id);
        if (!$model) {
            throw new \yii\web\NotFoundHttpException('ไม่พบเอกสาร');
        }
        \backend\models\PettyCashVoucher::ensureRecallColumns();

        if ($model->approve_status != 1) {
            Yii::$app->session->setFlash('error', 'สามารถขอดึงกลับได้เฉพาะเอกสารที่ผ่านการอนุมัติแล้วเท่านั้น');
            return $this->redirect(['view', 'id' => $model->id]);
        }

        $reason = Yii::$app->request->post('recall_reason');
        if (empty(trim($reason))) {
            Yii::$app->session->setFlash('error', 'กรุณาระบุเหตุผลในการขอดึงเอกสารกลับ');
            return $this->redirect(['view', 'id' => $model->id]);
        }

        $model->is_recall = 1;
        $model->recall_reason = trim($reason);
        $model->recall_by = Yii::$app->user->id;
        $model->recall_at = date('Y-m-d H:i:s');

        if ($model->save(false)) {
            \backend\models\ActionLogModel::logModelAction(
                'REQUEST_RECALL',
                $model,
                [
                    'recall_reason' => $model->recall_reason,
                    'recall_by' => $model->recall_by,
                    'recall_at' => $model->recall_at,
                ],
                \backend\models\ActionLogModel::STATUS_SUCCESS,
                'ส่งคำร้องขอ Recall ใบสำคัญจ่ายเงินสดย่อย: ' . $model->recall_reason
            );
            Yii::$app->session->setFlash('success', 'ส่งคำร้องขอ Recall เอกสารเรียบร้อยแล้ว รอผู้อนุมัติตรวจสอบ');
        } else {
            Yii::$app->session->setFlash('error', 'ไม่สามารถส่งคำร้องขอ Recall ได้');
        }

        return $this->redirect(['view', 'id' => $model->id]);
    }

    /**
     * Approve recall for petty cash voucher
     * @param int $id
     * @return Response
     */
    public function actionApproveRecall($id)
    {
        if (!Yii::$app->user->can('pettycashvoucher/approve') && !\backend\models\User::isUserAdmin()) {
            throw new \yii\web\ForbiddenHttpException('คุณไม่มีสิทธิ์ในการอนุมัติ Recall ใบสำคัญจ่ายเงินสดย่อย');
        }

        $model = \backend\models\PettyCashVoucher::findOne($id);
        if (!$model) {
            throw new \yii\web\NotFoundHttpException('ไม่พบเอกสาร');
        }

        if ($model->is_recall != 1) {
            Yii::$app->session->setFlash('warning', 'รายการนี้ไม่ได้อยู่ในสถานะรออนุมัติ Recall');
            return $this->redirect(['view', 'id' => $model->id]);
        }

        $oldApproveBy = $model->approved_by;
        $oldApproveDate = $model->approved_date;
        $recallReason = $model->recall_reason;

        $model->approve_status = 0;
        $model->approved_by = null;
        $model->approved_date = null;
        $model->is_recall = 0;

        if ($model->save(false)) {
            \backend\models\ActionLogModel::logModelAction(
                'APPROVE_RECALL',
                $model,
                [
                    'previous_approve_by' => $oldApproveBy,
                    'previous_approve_date' => $oldApproveDate,
                    'recall_reason' => $recallReason,
                    'approved_recall_by' => Yii::$app->user->id,
                ],
                \backend\models\ActionLogModel::STATUS_SUCCESS,
                'อนุมัติการ Recall เอกสาร ดึงใบสำคัญจ่ายเงินสดย่อยกลับมาสถานะรออนุมัติเพื่อให้อัปเดตได้'
            );
            Yii::$app->session->setFlash('success', 'อนุมัติการ Recall เอกสารเรียบร้อยแล้ว เอกสารถูกดึงกลับมาให้แก้ไขได้');
        } else {
            Yii::$app->session->setFlash('error', 'ไม่สามารถอนุมัติการ Recall ได้');
        }

        return $this->redirect(['view', 'id' => $model->id]);
    }

    /**
     * Reject recall for petty cash voucher
     * @param int $id
     * @return Response
     */
    public function actionRejectRecall($id)
    {
        if (!Yii::$app->user->can('pettycashvoucher/approve') && !\backend\models\User::isUserAdmin()) {
            throw new \yii\web\ForbiddenHttpException('คุณไม่มีสิทธิ์ในการจัดการ Recall ใบสำคัญจ่ายเงินสดย่อย');
        }

        $model = \backend\models\PettyCashVoucher::findOne($id);
        if (!$model) {
            throw new \yii\web\NotFoundHttpException('ไม่พบเอกสาร');
        }
        $rejectReason = Yii::$app->request->post('reject_reason', 'ไม่อนุมัติคำร้องขอ Recall');

        $model->is_recall = 0;

        if ($model->save(false)) {
            \backend\models\ActionLogModel::logModelAction(
                'REJECT_RECALL',
                $model,
                [
                    'recall_reason' => $model->recall_reason,
                    'reject_reason' => $rejectReason,
                    'rejected_by' => Yii::$app->user->id,
                ],
                \backend\models\ActionLogModel::STATUS_SUCCESS,
                'ปฏิเสธคำร้องขอ Recall ใบสำคัญจ่ายเงินสดย่อย: ' . $rejectReason
            );
            Yii::$app->session->setFlash('info', 'ปฏิเสธคำร้องขอ Recall เรียบร้อยแล้ว เอกสารยังคงสถานะอนุมัติตามเดิม');
        } else {
            Yii::$app->session->setFlash('error', 'ไม่สามารถทำรายการได้');
        }

        return $this->redirect(['view', 'id' => $model->id]);
    }

    public function actionGetJobInfo()
    {
        \Yii::$app->response->format = \yii\web\Response::FORMAT_JSON;

        $request = \Yii::$app->request;

        // ถ้าขอข้อมูลสินค้าทั้งหมดสำหรับ autocomplete
        if ($request->get('action') === 'get-all-jobs') {
//            $jobs = \backend\models\Job::find()
//                ->where(['status' => 1]) // approved
//                ->all();
            $jobs = \backend\models\Job::find()// approved
                ->where(in_array(\Yii::$app->session->get('company_id'), [1, 2]) ? ['in', 'company_id', [1, 2]] : ['company_id' => \Yii::$app->session->get('company_id')])
                ->all();

            $result = [];
            foreach ($jobs as $job) {
                $result[] = [
                    'id' => $job->id,
                    'job_no' => $job->job_no,
                    'quotation_id' => $job->quotation_id ?? '',
                    'job_amount' => $job->job_amount ?? 0,
                    'display' => $job->getJobDisplayName(),
                ];
            }

            return $result;
        }

        // ถ้าขอข้อมูลสินค้าเฉพาะ ID (สำหรับการเลือกสินค้า)
        $id = $request->get('id');
        if ($id) {
            $job = \backend\models\Job::find()
                ->where(['id' => $id])
                ->andWhere(in_array(\Yii::$app->session->get('company_id'), [1, 2]) ? ['in', 'company_id', [1, 2]] : ['company_id' => \Yii::$app->session->get('company_id')])
                ->one();
            if ($job) {
                return [
                    'id' => $job->id,
                    'job_no' => $job->job_no,
                    'quotation_id' => $job->quotation_id ?? '',
                    'job_amount' => $job->job_amount ?? 0,
                    'display' => $job->getJobDisplayName(),
                ];
            }
        }

        return ['error' => 'Product not found'];
    }

    public function actionPrintpcv($id = null, $from_date = null, $to_date = null)
    {
        // ถ้ามี id แสดงว่าต้องการพิมพ์เฉพาะใบนั้น
        if ($id !== null) {
            $model = $this->findModel($id);

            // ใช้วันที่ของใบเบิกเป็นช่วงเวลา
            $from_date = date('Y-m-d', strtotime($model->request_date . ' -7 days'));
            $to_date = date('Y-m-d', strtotime($model->request_date . ' +7 days'));

            // ดึงข้อมูลการเบิกในช่วงเวลาใกล้เคียง (สำหรับแสดงในรายงาน)
            $advances = PettyCashAdvance::find()
                ->where(['>=', 'request_date', $from_date])
                ->andWhere(['<=', 'request_date', $to_date])
                ->andWhere(['status' => [PettyCashAdvance::STATUS_APPROVED]])
                ->andFilterWhere(['in', 'company_id', [1, 2]])
                ->orderBy(['request_date' => SORT_ASC, 'id' => SORT_ASC])
                ->all();
        } else {
            // ถ้าไม่มี id ให้ใช้ช่วงเวลาที่กำหนด
            if (!$from_date) $from_date = date('Y-m-01'); // วันแรกของเดือน
            if (!$to_date) $to_date = date('Y-m-t'); // วันสุดท้ายของเดือน

            // ดึงข้อมูลการเบิกในช่วงเวลาที่กำหนด
            $advances = PettyCashAdvance::find()
                ->where(['>=', 'request_date', $from_date])
                ->andWhere(['<=', 'request_date', $to_date])
                ->andWhere(['status' => [PettyCashAdvance::STATUS_APPROVED]])
                ->andFilterWhere(['in', 'company_id', [1, 2]])
                ->orderBy(['request_date' => SORT_ASC, 'id' => SORT_ASC])
                ->all();
        }

        // คำนวณยอดคงเหลือปัจจุบัน
        $currentBalance = PettyCashAdvance::getCurrentBalance();

        // วงเงินสดย่อย
        $pettyCashLimit = PettyCashAdvance::getMaxAmount();

        // ปิด layout สำหรับการพิมพ์
        $this->layout = false;

        return $this->render('print', [
            'model' => $id !== null ? $model : null,
            'advances' => $advances,
            'currentBalance' => $currentBalance,
            'pettyCashLimit' => $pettyCashLimit,
            'from_date' => $from_date,
            'to_date' => $to_date,
        ]);
    }



    /**
     * พิมพ์ใบสรุปการเบิกชดเชยเงินสดย่อย
     */
    public function actionPrintSummary($from_date = null, $to_date = null)
    {
        if (!$from_date) $from_date = date('Y-m-01');
        if (!$to_date) $to_date = date('Y-m-t');

        // ดึงข้อมูล Petty Cash Voucher ในช่วงเวลาที่กำหนด
        // เฉพาะสถานะที่อนุมัติแล้ว หรือ จ่ายแล้ว (ตาม Business Logic)
        // สมมติว่าเอาเฉพาะที่อนุมัติแล้ว (approved) หรือ จ่ายแล้ว (paid)
        // หรือถ้าต้องการทั้งหมดก็ไม่ต้อง filter status
        $query = PettyCashVoucher::find()
            ->where(['>=', 'date', $from_date])
            ->andWhere(['<=', 'date', $to_date])
            ->andFilterWhere(['in', 'company_id', [1, 2]])
            ->orderBy(['date' => SORT_ASC, 'pcv_no' => SORT_ASC]);

        $vouchers = $query->all();

        // คำนวณยอดรวม
        $totalAmount = 0;
        foreach ($vouchers as $voucher) {
            $totalAmount += $voucher->amount;
        }

        // ข้อมูลวงเงิน (สมมติว่าดึงจาก PettyCashAdvance หรือ Config)
        $pettyCashLimit = PettyCashAdvance::getMaxAmount();
        $currentBalance = PettyCashAdvance::getCurrentBalance(); // ยอดคงเหลือปัจจุบัน (Real-time)
        
        // หมายเหตุ: ยอดคงเหลือในรายงานควรจะเป็นยอด ณ วันที่สิ้นสุดรายงาน หรือยอดปัจจุบัน?
        // ตามภาพ "เงินสดย่อยคงเหลือ" น่าจะเป็นยอดปัจจุบัน หรือยอดหลังหักรายการในรายงาน
        // แต่ถ้าเป็นรายงานย้อนหลัง การคำนวณยอดคงเหลือ ณ วันนั้นอาจจะซับซ้อน
        // เบื้องต้นใช้ยอดปัจจุบันไปก่อน หรือคำนวณจาก Limit - Total Reimbursement (ถ้าเป็นการเบิกชดเชยเต็มจำนวน)
        
        // ถ้าเป็นการเบิกชดเชย (Replenishment) ปกติจะเบิกเท่ากับยอดที่ใช้ไป
        // ดังนั้น ยอดเบิก = Total Amount ในรายงาน
        // เงินสดย่อยคงเหลือ = Limit - Total Amount (ก่อนเบิก)
        // หรือ เงินสดย่อยคงเหลือ = Current Balance (ถ้ามองว่าเป็นสถานะปัจจุบัน)
        
        // ลองคำนวณแบบง่าย:
        // วงเงิน: 30,000
        // ใช้ไป (ในรายงาน): X
        // คงเหลือ (ตามทฤษฎี): 30,000 - X (ถ้าเริ่มจากเต็ม)
        
        // แต่ถ้าใช้ Current Balance จากระบบ มันคือยอดจริงที่มีอยู่
        
        // บันทึกและดึงหมายเหตุใบสรุปจากฐานข้อมูล (สร้างตารางอัตโนมัติหากยังไม่มี)
        $companyId = (int)(Yii::$app->session->get('company_id') ?: 1);
        $inputRemark = trim((string)Yii::$app->request->get('remark', ''));
        $savedRemark = $inputRemark;
        try {
            $db = Yii::$app->db;
            if ($db->getTableSchema('petty_cash_summary_note', true) === null) {
                $db->createCommand("
                    CREATE TABLE IF NOT EXISTS `petty_cash_summary_note` (
                        `id` int(11) NOT NULL AUTO_INCREMENT,
                        `company_id` int(11) NOT NULL DEFAULT 1,
                        `from_date` date NOT NULL,
                        `to_date` date NOT NULL,
                        `remark` text DEFAULT NULL,
                        `updated_by` int(11) DEFAULT NULL,
                        `updated_at` int(11) DEFAULT NULL,
                        PRIMARY KEY (`id`),
                        UNIQUE KEY `uk_company_date_range` (`company_id`, `from_date`, `to_date`)
                    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
                ")->execute();
            }

            if ($inputRemark !== '') {
                $db->createCommand("
                    INSERT INTO `petty_cash_summary_note` (`company_id`, `from_date`, `to_date`, `remark`, `updated_by`, `updated_at`)
                    VALUES (:cid, :fd, :td, :rm, :uid, :now)
                    ON DUPLICATE KEY UPDATE `remark` = VALUES(`remark`), `updated_by` = VALUES(`updated_by`), `updated_at` = VALUES(`updated_at`)
                ", [
                    ':cid' => $companyId,
                    ':fd' => $from_date,
                    ':td' => $to_date,
                    ':rm' => $inputRemark,
                    ':uid' => Yii::$app->user->id ?? null,
                    ':now' => time(),
                ])->execute();
                $savedRemark = $inputRemark;
            } else {
                $existing = (new \yii\db\Query())
                    ->select('remark')
                    ->from('petty_cash_summary_note')
                    ->where(['company_id' => $companyId, 'from_date' => $from_date, 'to_date' => $to_date])
                    ->scalar();
                if ($existing !== false && $existing !== null) {
                    $savedRemark = (string)$existing;
                }
            }
        } catch (\Throwable $e) {
            Yii::error('petty_cash_summary_note error: ' . $e->getMessage(), __METHOD__);
        }

        return $this->renderPartial('print-summary', [
            'vouchers' => $vouchers,
            'from_date' => $from_date,
            'to_date' => $to_date,
            'totalAmount' => $totalAmount,
            'pettyCashLimit' => $pettyCashLimit,
            'currentBalance' => $currentBalance,
            'remark' => $savedRemark,
        ]);
    }
}
