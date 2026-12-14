<?php

namespace backend\controllers;

use backend\models\PurchaseMaster;
use backend\models\PurchaseDetail;
use backend\models\PurchaseMasterSearch;
use yii\web\Controller;
use yii\web\NotFoundHttpException;
use yii\filters\VerbFilter;
use yii\filters\AccessControl;
use Yii;
use yii\db\Exception;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use yii\web\UploadedFile;

/**
 * PurchaseMasterController implements the CRUD actions for PurchaseMaster model.
 */
class PurchasemasterController extends BaseController
{
    public $enableCsrfValidation = false;
    /**
     * @inheritDoc
     */
    public function behaviors()
    {
        return array_merge(
            parent::behaviors(),
            [
                'access' => [
                    'class' => AccessControl::class,
                    'rules' => [
                        [
                            'allow' => true,
                            'roles' => ['@'],
                        ],
                    ],
                ],
                'verbs' => [
                    'class' => VerbFilter::class,
                    'actions' => [
                        'delete' => ['POST'],
                        'approve' => ['GET', 'POST'],
                        'reject' => ['POST'],
                        'return' => ['POST'],
                    ],
                ],
            ]
        );
    }

    public function beforeAction($action)
    {
        \backend\models\PurchaseMaster::ensureRecallColumns();
        \backend\models\PurchaseMaster::ensureRejectColumns();
        return parent::beforeAction($action);
    }

    public function actionApprove($id)
    {
        \backend\models\PurchaseMaster::ensureRecallColumns();
        $model = $this->findModel($id);
        $model->approve_status = \backend\models\PurchaseMaster::APPROVE_STATUS_APPROVED;
        $model->approve_by = Yii::$app->user->id;
        $model->approve_date = date('Y-m-d H:i:s');
        if ($model->save(false)) {
            \backend\models\ActionLogModel::logModelAction(
                'APPROVE',
                $model,
                [
                    'approve_by' => $model->approve_by,
                    'approve_date' => $model->approve_date,
                ],
                \backend\models\ActionLogModel::STATUS_SUCCESS,
                'อนุมัติบันทึกการซื้อ (None PR)'
            );
            Yii::$app->session->setFlash('success', 'อนุมัติใบซื้อเรียบร้อยแล้ว');
        } else {
            Yii::$app->session->setFlash('error', 'ไม่สามารถอนุมัติได้');
        }
        return $this->redirect(['view', 'id' => $id]);
    }

    /**
     * Reject purchase master (none-pr) - ไม่อนุมัติเลย
     * @param int $id
     * @return Response
     */
    public function actionReject($id)
    {
        if (!\Yii::$app->user->can('purchasemaster/reject') && !\Yii::$app->user->can('purchasemaster/approve') && !\backend\models\User::isUserAdmin()) {
            throw new \yii\web\ForbiddenHttpException('คุณไม่ได้รับอนุญาตให้ใช้ส่วนนี้ (purchasemaster/reject)');
        }
        \backend\models\PurchaseMaster::ensureRejectColumns();
        $model = $this->findModel($id);

        $rejectReason = trim(Yii::$app->request->post('reject_reason', ''));
        if (empty($rejectReason)) {
            Yii::$app->session->setFlash('error', 'กรุณาระบุเหตุผลที่ไม่อนุมัติ');
            return $this->redirect(['view', 'id' => $model->id]);
        }

        $model->approve_status = \backend\models\PurchaseMaster::APPROVE_STATUS_REJECTED;
        $model->status = \backend\models\PurchaseMaster::STATUS_CANCELLED;
        $model->reject_reason = $rejectReason;
        $model->rejected_by = Yii::$app->user->id;
        $model->rejected_at = date('Y-m-d H:i:s');

        if ($model->save(false)) {
            \backend\models\ActionLogModel::logModelAction(
                'REJECT',
                $model,
                [
                    'reject_reason' => $rejectReason,
                    'rejected_by' => Yii::$app->user->id,
                    'rejected_at' => $model->rejected_at,
                ],
                \backend\models\ActionLogModel::STATUS_SUCCESS,
                'ไม่อนุมัติบันทึกซื้อ (None PR): ' . $rejectReason
            );
            Yii::$app->session->setFlash('success', 'ไม่อนุมัติบันทึกการซื้อเรียบร้อยแล้ว');
        } else {
            Yii::$app->session->setFlash('error', 'ไม่สามารถบันทึกการไม่อนุมัติได้');
        }

        return $this->redirect(['view', 'id' => $model->id]);
    }

    /**
     * Return purchase master for revision (none-pr) - ส่งกลับแก้ไข
     * @param int $id
     * @return Response
     */
    public function actionReturn($id)
    {
        if (!\Yii::$app->user->can('purchasemaster/reject') && !\Yii::$app->user->can('purchasemaster/approve') && !\backend\models\User::isUserAdmin()) {
            throw new \yii\web\ForbiddenHttpException('คุณไม่ได้รับอนุญาตให้ใช้ส่วนนี้ (purchasemaster/return)');
        }
        \backend\models\PurchaseMaster::ensureRejectColumns();
        $model = $this->findModel($id);

        $rejectReason = trim(Yii::$app->request->post('reject_reason', ''));
        if (empty($rejectReason)) {
            Yii::$app->session->setFlash('error', 'กรุณาระบุรายละเอียดที่ต้องการให้ปรับหรือแก้ไข');
            return $this->redirect(['view', 'id' => $model->id]);
        }

        $model->approve_status = \backend\models\PurchaseMaster::APPROVE_STATUS_RETURNED;
        $model->status = \backend\models\PurchaseMaster::STATUS_ACTIVE;
        $model->reject_reason = $rejectReason;
        $model->rejected_by = Yii::$app->user->id;
        $model->rejected_at = date('Y-m-d H:i:s');

        if ($model->save(false)) {
            \backend\models\ActionLogModel::logModelAction(
                'RETURN_FOR_EDIT',
                $model,
                [
                    'reject_reason' => $rejectReason,
                    'rejected_by' => Yii::$app->user->id,
                    'rejected_at' => $model->rejected_at,
                ],
                \backend\models\ActionLogModel::STATUS_SUCCESS,
                'ส่งกลับแก้ไขบันทึกซื้อ (None PR): ' . $rejectReason
            );
            Yii::$app->session->setFlash('success', 'ส่งกลับเพื่อแก้ไขบันทึกการซื้อเรียบร้อยแล้ว');
        } else {
            Yii::$app->session->setFlash('error', 'ไม่สามารถส่งกลับเพื่อแก้ไขบันทึกการซื้อได้');
        }

        return $this->redirect(['view', 'id' => $model->id]);
    }

    public function actionViewDiff($id)
    {
        $log = \backend\models\ActionLogModel::findOne($id);
        if ($log === null) {
            throw new \yii\web\NotFoundHttpException('ไม่พบข้อมูล Log');
        }
        return $this->renderAjax('_view_diff', [
            'model' => $log,
        ]);
    }

    /**
     * Request recall for purchase master (none-pr)
     * @param int $id
     * @return Response
     */
    public function actionRequestRecall($id)
    {
        $model = $this->findModel($id);
        \backend\models\PurchaseMaster::ensureRecallColumns();

        if ($model->approve_status != \backend\models\PurchaseMaster::APPROVE_STATUS_APPROVED) {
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
                'ส่งคำร้องขอ Recall บันทึกการซื้อ (None PR): ' . $model->recall_reason
            );
            Yii::$app->session->setFlash('success', 'ส่งคำร้องขอ Recall เอกสารเรียบร้อยแล้ว รอผู้อนุมัติตรวจสอบ');
        } else {
            Yii::$app->session->setFlash('error', 'ไม่สามารถส่งคำร้องขอ Recall ได้');
        }

        return $this->redirect(['view', 'id' => $model->id]);
    }

    /**
     * Approve recall for purchase master
     * @param int $id
     * @return Response
     */
    public function actionApproveRecall($id)
    {
        if (!Yii::$app->user->can('purchasemaster/approve') && !\backend\models\User::isUserAdmin()) {
            throw new \yii\web\ForbiddenHttpException('คุณไม่มีสิทธิ์ในการอนุมัติ Recall บันทึกการซื้อ');
        }

        $model = $this->findModel($id);

        if ($model->is_recall != 1) {
            Yii::$app->session->setFlash('warning', 'รายการนี้ไม่ได้อยู่ในสถานะรออนุมัติ Recall');
            return $this->redirect(['view', 'id' => $model->id]);
        }

        $recallReason = $model->recall_reason;

        $model->approve_status = \backend\models\PurchaseMaster::APPROVE_STATUS_PENDING;
        $model->is_recall = 0;

        if ($model->save(false)) {
            \backend\models\ActionLogModel::logModelAction(
                'APPROVE_RECALL',
                $model,
                [
                    'recall_reason' => $recallReason,
                    'approved_recall_by' => Yii::$app->user->id,
                ],
                \backend\models\ActionLogModel::STATUS_SUCCESS,
                'อนุมัติการ Recall เอกสาร ดึงบันทึกการซื้อกลับมาสถานะรออนุมัติเพื่อให้อัปเดตได้'
            );
            Yii::$app->session->setFlash('success', 'อนุมัติการ Recall เอกสารเรียบร้อยแล้ว เอกสารถูกดึงกลับมาให้แก้ไขได้');
        } else {
            Yii::$app->session->setFlash('error', 'ไม่สามารถอนุมัติการ Recall ได้');
        }

        return $this->redirect(['view', 'id' => $model->id]);
    }

    /**
     * Reject recall for purchase master
     * @param int $id
     * @return Response
     */
    public function actionRejectRecall($id)
    {
        if (!Yii::$app->user->can('purchasemaster/approve') && !\backend\models\User::isUserAdmin()) {
            throw new \yii\web\ForbiddenHttpException('คุณไม่มีสิทธิ์ในการจัดการ Recall บันทึกการซื้อ');
        }

        $model = $this->findModel($id);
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
                'ปฏิเสธคำร้องขอ Recall บันทึกการซื้อ: ' . $rejectReason
            );
            Yii::$app->session->setFlash('info', 'ปฏิเสธคำร้องขอ Recall เรียบร้อยแล้ว เอกสารยังคงสถานะอนุมัติตามเดิม');
        } else {
            Yii::$app->session->setFlash('error', 'ไม่สามารถทำรายการได้');
        }

        return $this->redirect(['view', 'id' => $model->id]);
    }

    /**
     * Lists all PurchaseMaster models.
     *
     * @return string
     */
    public function actionIndex()
    {
        $searchModel = new PurchaseMasterSearch();
        $dataProvider = $searchModel->search($this->request->queryParams);

        return $this->render('index', [
            'searchModel' => $searchModel,
            'dataProvider' => $dataProvider,
        ]);
    }

    /**
     * Displays a single PurchaseMaster model.
     * @param int $id ID
     * @return string
     * @throws NotFoundHttpException if the model cannot be found
     */
    public function actionView($id)
    {
        return $this->render('view', [
            'model' => $this->findModel($id),
        ]);
    }

    /**
     * Prints a single PurchaseMaster model.
     * @param int $id ID
     * @return string
     * @throws NotFoundHttpException if the model cannot be found
     */
    public function actionPrint($id)
    {
        $model = $this->findModel($id);
        $this->layout = false;
        
        return $this->render('print', [
            'model' => $model,
        ]);
    }

    /**
     * Creates a new PurchaseMaster model.
     * If creation is successful, the browser will be redirected to the 'view' page.
     * @return string|\yii\web\Response
     */
    public function actionCreate()
    {
        $model = new PurchaseMaster();
        $model->docnum = PurchaseMaster::generateDocnum();
        $model->docdat = date('Y-m-d');
        $model->vatdat = date('Y-m-d');
        $model->vat_percent = 7;
        $model->tax_percent = 0;

        if ($this->request->isPost) {
            $transaction = Yii::$app->db->beginTransaction();
            try {
                $oldSupcod = $model->supcod;
                if ($model->load($this->request->post())) {
                    // ป้องกัน supcod หายกรณีแก้ไข/Revise เอกสารเก่าที่ผู้ขายไม่ได้อยู่ในลิสต์บริษัทปัจจุบัน
                    if (empty($model->supcod) && !empty($model->supnam)) {
                        if (!empty($oldSupcod)) {
                            $model->supcod = $oldSupcod;
                        } else {
                            $resolvedVendor = $model->getVendor();
                            if ($resolvedVendor) {
                                $model->supcod = (string)$resolvedVendor->id;
                            }
                        }
                    }

                    // บันทึก Master
                    if ($model->save()) {

                        // บันทึก Details
                        $details = Yii::$app->request->post('PurchaseDetail', []);

                        if (!empty($details)) {
                            foreach ($details as $index => $detailData) {
                                if (!empty($detailData['stkcod']) || !empty($detailData['stkdes'])) {
                                    $detail = new PurchaseDetail();
                                    $detail->purchase_master_id = $model->id;
                                    $detail->line_no = $index + 1;
                                    $detail->stkcod = $detailData['stkcod'] ?? null;
                                    $detail->stkdes = $detailData['stkdes'] ?? null;
                                    $detail->uqnty = $detailData['uqnty'] ?? 0;
                                    $detail->unitpr = $detailData['unitpr'] ?? 0;
                                    $detail->disc = $detailData['disc'] ?? null;
                                    $detail->remark = $detailData['remark'] ?? null;
                                    $detail->has_vat = isset($detailData['has_vat']) ? (int)$detailData['has_vat'] : 1;
                                    $detail->tax_percent = isset($detailData['tax_percent']) ? (float)$detailData['tax_percent'] : 0;

                                    // คำนวณยอดเงิน
                                    $detail->calculateAmount();

                                    if (!$detail->save()) {
                                        throw new Exception('ไม่สามารถบันทึกรายละเอียดสินค้าได้');
                                    }
                                }
                            }
                        }

                        // Explicitly capture tax_amount, vat_amount, and duedat from post
                        $postData = Yii::$app->request->post('PurchaseMaster');
                        if (isset($postData['tax_amount']) && $postData['tax_amount'] !== '') {
                            $model->tax_amount = max(0, (float)$postData['tax_amount']);
                        }
                        if (isset($postData['vat_amount']) && $postData['vat_amount'] !== '') {
                            $model->vat_amount = max(0, (float)$postData['vat_amount']);
                        }
                        if (isset($postData['duedat'])) {
                            $model->duedat = $postData['duedat'];
                        }

                        // คำนวณยอดรวม
                        $model->calculateTotals();

                        $model->save(false);

                        // upload
                        $uploadPathPurch = 'uploads/purch_doc/';
                        if (!file_exists($uploadPathPurch)) {
                            \yii\helpers\FileHelper::createDirectory($uploadPathPurch, 0777, true);
                        }
                        
                        $doc_type_id = \Yii::$app->request->post('doc_type_id', 3);
                        $other_doc_type_detail = \Yii::$app->request->post('other_doc_type_detail', '');
                        $uploaded = UploadedFile::getInstancesByName('file_doc');
                        if (!empty($uploaded)) {
                            $loop = 0;
                            foreach ($uploaded as $file) {
                                $upfiles = "purch_none_pr" . time()."_".$loop . "." . $file->getExtension();
                                if ($file->saveAs('uploads/purch_doc/' . $upfiles)) {
                                    $model_doc = new \common\models\PurchNonePrDoc();
                                    $model_doc->purchase_master_id = $model->id;
                                    $model_doc->doc_name = $upfiles;
                                    $model_doc->doc_type_id = $doc_type_id;
                                    if ($doc_type_id == 3) {
                                        $model_doc->type_description = $other_doc_type_detail;
                                    }
                                    $model_doc->created_by = \Yii::$app->user->id;
                                    $model_doc->created_at = time();
                                    $model_doc->save(false);
                                } else {
                                    Yii::$app->session->addFlash('error', 'ไม่สามารถบันทึกไฟล์ ' . $file->name . ' ได้');
                                }
                                $loop++;
                            }
                        }

                        $deposit_date = \Yii::$app->request->post('deposit_date');
                        $receive_date = \Yii::$app->request->post('deposit_receive_date');
                        $deposit_amount = \Yii::$app->request->post('deposit_amount');
                        $deposit_doc = UploadedFile::getInstanceByName('deposit_doc');

                        if($model->is_deposit ==1){ // มีมัดจำ
                            if($deposit_amount >= 0){
                                $model_purch_deposit = new \backend\models\PurchNonePrDeposit();
                                $model_purch_deposit->trans_date = date('Y-m-d H:i:s',strtotime($deposit_date));
                                $model_purch_deposit->purchase_master_id = $model->id;
                                $model_purch_deposit->status = 0;
                                $model_purch_deposit->created_by = \Yii::$app->user->id;
                                $model_purch_deposit->created_at = time();
                                if($model_purch_deposit->save(false)){
                                    if(!empty($deposit_doc)){
                                        $file = 'purch_none_pr_deposit_'.time().'_'.($deposit_doc->getExtension());
                                        if ($deposit_doc->saveAs('uploads/purch_doc/' .$file)) {
                                            $model_purch_deposit_line = new \backend\models\PurchNonePrDepositLine();
                                            $model_purch_deposit_line->purch_none_pr_deposit_id = $model_purch_deposit->id;
                                            $model_purch_deposit_line->deposit_date = date('Y-m-d H:i:s',strtotime($deposit_date));
                                            $model_purch_deposit_line->deposit_amount = (double)$deposit_amount;
                                            $model_purch_deposit_line->deposit_doc = $file;
                                        } else {
                                            Yii::$app->session->addFlash('error', 'ไม่สามารถบันทึกไฟล์ ' . $deposit_doc->name . ' ได้');
                                        }
                                        
                                        $receive_amount = \Yii::$app->request->post('deposit_receive_amount');
                                        $receive_doc = UploadedFile::getInstanceByName('deposit_receive_doc');
                                        
                                        if($receive_amount > 0){
                                            $model_purch_deposit_line->receive_date = date('Y-m-d H:i:s',strtotime($receive_date));
                                            if(!empty($receive_doc)){
                                                $rec_file = 'purch_none_pr_receive_'.time().'_'.($receive_doc->getExtension());
                                                if ($receive_doc->saveAs('uploads/purch_doc/' .$rec_file)) {
                                                    $model_purch_deposit_line->receive_doc = $rec_file;
                                                } else {
                                                    Yii::$app->session->addFlash('error', 'ไม่สามารถบันทึกไฟล์ ' . $receive_doc->name . ' ได้');
                                                }
                                            }
                                        }

                                        $model_purch_deposit_line->save(false);
                                    }else {
                                        $model_purch_deposit_line = new \backend\models\PurchNonePrDepositLine();
                                        $model_purch_deposit_line->purch_none_pr_deposit_id = $model_purch_deposit->id;
                                        $model_purch_deposit_line->deposit_date = date('Y-m-d H:i:s',strtotime($deposit_date));
                                        $model_purch_deposit_line->deposit_amount = (double)$deposit_amount;
                                        
                                        $receive_amount = \Yii::$app->request->post('deposit_receive_amount');
                                        $receive_doc = UploadedFile::getInstanceByName('deposit_receive_doc');
                                        
                                        if($receive_amount > 0){
                                            $model_purch_deposit_line->receive_date = date('Y-m-d H:i:s',strtotime($receive_date));
                                            if(!empty($receive_doc)){
                                                $rec_file = 'purch_none_pr_receive_'.time().'_'.($receive_doc->getExtension());
                                                if ($receive_doc->saveAs('uploads/purch_doc/' .$rec_file)) {
                                                    $model_purch_deposit_line->receive_doc = $rec_file;
                                                } else {
                                                    Yii::$app->session->addFlash('error', 'ไม่สามารถบันทึกไฟล์ ' . $receive_doc->name . ' ได้');
                                                }
                                            }
                                        }

                                        $model_purch_deposit_line->save(false);
                                    }
                                }
                            }
                        }

                        $transaction->commit();

                        Yii::$app->session->setFlash('success', 'บันทึกข้อมูลเรียบร้อยแล้ว');
                        return $this->redirect(['view', 'id' => $model->id]);
                    }
                }
            } catch (\Exception $e) {
                $transaction->rollBack();
                Yii::$app->session->setFlash('error', 'เกิดข้อผิดพลาด: ' . $e->getMessage());
            }
        } else {
            $model->loadDefaultValues();
        }

        return $this->render('create', [
            'model' => $model,
        ]);
    }

    /**
     * Updates an existing PurchaseMaster model.
     * If update is successful, the browser will be redirected to the 'view' page.
     * @param int $id ID
     * @return string|\yii\web\Response
     * @throws NotFoundHttpException if the model cannot be found
     */
    public function actionUpdate($id)
    {
        $model = $this->findModel($id);
        if ($model->approve_status == \backend\models\PurchaseMaster::APPROVE_STATUS_REJECTED && !\backend\models\User::isUserAdmin()) {
            Yii::$app->session->setFlash('error', 'ไม่อนุญาตให้แก้ไขบันทึกการซื้อที่ถูกไม่อนุมัติแล้ว');
            return $this->redirect(['view', 'id' => $model->id]);
        }
        $model_deposit_all = \backend\models\PurchNonePrDeposit::find()->where(['purchase_master_id'=>$id])->one();
        $model_deposit_line_all = null;
        if($model_deposit_all){
            $model_deposit_line_all = \backend\models\PurchNonePrDepositLine::find()->where(['purch_none_pr_deposit_id'=>$model_deposit_all->id])->one();
        }

        if ($this->request->isPost) {
            $transaction = Yii::$app->db->beginTransaction();
            try {
                $oldSupcod = $model->supcod;
                if ($model->load($this->request->post())) {
                    // ป้องกัน supcod หายกรณีแก้ไข/Revise เอกสารเก่าที่ผู้ขายไม่ได้อยู่ในลิสต์บริษัทปัจจุบัน
                    if (empty($model->supcod) && !empty($model->supnam)) {
                        if (!empty($oldSupcod)) {
                            $model->supcod = $oldSupcod;
                        } else {
                            $resolvedVendor = $model->getVendor();
                            if ($resolvedVendor) {
                                $model->supcod = (string)$resolvedVendor->id;
                            }
                        }
                    }
                    $deposit_date = \Yii::$app->request->post('deposit_date');
                    $receive_date = \Yii::$app->request->post('deposit_receive_date');
                    $deposit_amount = \Yii::$app->request->post('deposit_amount');
                    $deposit_doc = UploadedFile::getInstanceByName('deposit_doc');

                    $is_revise = \Yii::$app->request->post('save_revise') == '1';
                    if ($is_revise) {
                        $oldModel = $this->findModel($id);
                        $current_rev = $oldModel->rev ?? 0;
                        $next_rev = $current_rev + 1;
                        \backend\models\DocumentRevision::createNprRevision($oldModel, $current_rev);
                        $model->rev = $next_rev;
                    }

                    if ($model->approve_status == \backend\models\PurchaseMaster::APPROVE_STATUS_RETURNED) {
                        $model->approve_status = \backend\models\PurchaseMaster::APPROVE_STATUS_PENDING;
                    }

                    // บันทึก Master
                    if ($model->save()) {

                        // ลบรายละเอียดเก่า
                        PurchaseDetail::deleteAll(['purchase_master_id' => $model->id]);

                        // บันทึก Details ใหม่
                        $details = Yii::$app->request->post('PurchaseDetail', []);

                        if (!empty($details)) {
                            foreach ($details as $index => $detailData) {
                                if (!empty($detailData['stkcod']) || !empty($detailData['stkdes'])) {
                                    $detail = new PurchaseDetail();
                                    $detail->purchase_master_id = $model->id;
                                    $detail->line_no = $index + 1;
                                    $detail->stkcod = $detailData['stkcod'] ?? null;
                                    $detail->stkdes = $detailData['stkdes'] ?? null;
                                    $detail->uqnty = $detailData['uqnty'] ?? 0;
                                    $detail->unitpr = $detailData['unitpr'] ?? 0;
                                    $detail->disc = $detailData['disc'] ?? null;
                                    $detail->remark = $detailData['remark'] ?? null;
                                    $detail->has_vat = isset($detailData['has_vat']) ? (int)$detailData['has_vat'] : 1;
                                    $detail->tax_percent = isset($detailData['tax_percent']) ? (float)$detailData['tax_percent'] : 0;

                                    // คำนวณยอดเงิน
                                    $detail->calculateAmount();

                                    if (!$detail->save()) {
                                        throw new Exception('ไม่สามารถบันทึกรายละเอียดสินค้าได้');
                                    }
                                }
                            }
                        }

                        $isCancelled = ($model->status == \backend\models\PurchaseMaster::STATUS_CANCELLED);
                        $canEditTax = !$isCancelled;

                        // Explicitly capture tax_amount, vat_amount, and duedat from post
                        $postData = Yii::$app->request->post('PurchaseMaster');
                        if ($canEditTax && isset($postData['tax_amount']) && $postData['tax_amount'] !== '') {
                            $model->tax_amount = max(0, (float)$postData['tax_amount']);
                        }
                        if (isset($postData['vat_amount']) && $postData['vat_amount'] !== '') {
                            $model->vat_amount = max(0, (float)$postData['vat_amount']);
                        }
                        if (isset($postData['duedat'])) {
                            $model->duedat = $postData['duedat'];
                        }

                        // คำนวณยอดรวม
                        $model->calculateTotals();

                        $model->save(false);

                        // upload
                        $uploadPathPurch = 'uploads/purch_doc/';
                        if (!file_exists($uploadPathPurch)) {
                            \yii\helpers\FileHelper::createDirectory($uploadPathPurch, 0777, true);
                        }

                        $doc_type_id = \Yii::$app->request->post('doc_type_id', 3);
                        $other_doc_type_detail = \Yii::$app->request->post('other_doc_type_detail', '');
                        $uploaded = UploadedFile::getInstancesByName('file_doc');
                        if (!empty($uploaded)) {
                            $loop = 0;
                            foreach ($uploaded as $file) {
                                $upfiles = "purch_none_pr" . time()."_".$loop . "." . $file->getExtension();
                                if ($file->saveAs('uploads/purch_doc/' . $upfiles)) {
                                    $model_doc = new \common\models\PurchNonePrDoc();
                                    $model_doc->purchase_master_id = $id;
                                    $model_doc->doc_name = $upfiles;
                                    $model_doc->doc_type_id = $doc_type_id;
                                    if ($doc_type_id == 3) {
                                        $model_doc->type_description = $other_doc_type_detail;
                                    }
                                    $model_doc->created_by = \Yii::$app->user->id;
                                    $model_doc->created_at = time();
                                    $model_doc->save(false);
                                } else {
                                    Yii::$app->session->addFlash('error', 'ไม่สามารถบันทึกไฟล์ ' . $file->name . ' ได้');
                                }
                                $loop++;
                            }
                        }

                        if($model->is_deposit ==1){ // มีมัดจำ
                            if($deposit_amount > 0){
                                $ch = \backend\models\PurchNonePrDeposit::find()->where(['purchase_master_id'=>$model->id])->one();
                                if($ch){
                                    \backend\models\PurchNonePrDepositLine::deleteAll(['purch_none_pr_deposit_id'=>$ch->id]);
                                    $ch->delete();
                                }

                                $model_purch_deposit = new \backend\models\PurchNonePrDeposit();
                                $model_purch_deposit->trans_date = date('Y-m-d H:i:s',strtotime($deposit_date));
                                $model_purch_deposit->purchase_master_id = $model->id;
                                $model_purch_deposit->status = 0;
                                $model_purch_deposit->created_by = \Yii::$app->user->id;
                                $model_purch_deposit->created_at = time();
                                if($model_purch_deposit->save(false)){
                                    if(!empty($deposit_doc)){
                                        $file = 'purch_none_pr_deposit_'.time().'_'.($deposit_doc->getExtension());
                                        if ($deposit_doc->saveAs('uploads/purch_doc/' .$file)) {
                                            $model_purch_deposit_line = new \backend\models\PurchNonePrDepositLine();
                                            $model_purch_deposit_line->purch_none_pr_deposit_id = $model_purch_deposit->id;
                                            $model_purch_deposit_line->deposit_date = date('Y-m-d H:i:s',strtotime($deposit_date));
                                            $model_purch_deposit_line->deposit_amount = (double)$deposit_amount;
                                            $model_purch_deposit_line->deposit_doc = $file;
                                        } else {
                                            Yii::$app->session->addFlash('error', 'ไม่สามารถบันทึกไฟล์ ' . $deposit_doc->name . ' ได้');
                                        }
                                        
                                        $receive_amount = \Yii::$app->request->post('deposit_receive_amount');
                                        $receive_doc = UploadedFile::getInstanceByName('deposit_receive_doc');
                                        
                                        if($receive_amount > 0){
                                            $model_purch_deposit_line->receive_date = date('Y-m-d H:i:s',strtotime($receive_date));
                                            if(!empty($receive_doc)){
                                                $rec_file = 'purch_none_pr_receive_'.time().'_'.($receive_doc->getExtension());
                                                if ($receive_doc->saveAs('uploads/purch_doc/' .$rec_file)) {
                                                    $model_purch_deposit_line->receive_doc = $rec_file;
                                                } else {
                                                    Yii::$app->session->addFlash('error', 'ไม่สามารถบันทึกไฟล์ ' . $receive_doc->name . ' ได้');
                                                }
                                            }
                                        }

                                        $model_purch_deposit_line->save(false);
                                    }else {
                                        $model_purch_deposit_line = new \backend\models\PurchNonePrDepositLine();
                                        $model_purch_deposit_line->purch_none_pr_deposit_id = $model_purch_deposit->id;
                                        $model_purch_deposit_line->deposit_date = date('Y-m-d H:i:s',strtotime($deposit_date));
                                        $model_purch_deposit_line->deposit_amount = (double)$deposit_amount;
                                        
                                        $receive_amount = \Yii::$app->request->post('deposit_receive_amount');
                                        $receive_doc = UploadedFile::getInstanceByName('deposit_receive_doc');
                                        
                                        if($receive_amount > 0){
                                            $model_purch_deposit_line->receive_date = date('Y-m-d H:i:s',strtotime($receive_date));
                                            if(!empty($receive_doc)){
                                                $rec_file = 'purch_none_pr_receive_'.time().'_'.($receive_doc->getExtension());
                                                if ($receive_doc->saveAs('uploads/purch_doc/' .$rec_file)) {
                                                    $model_purch_deposit_line->receive_doc = $rec_file;
                                                } else {
                                                    Yii::$app->session->addFlash('error', 'ไม่สามารถบันทึกไฟล์ ' . $receive_doc->name . ' ได้');
                                                }
                                            }
                                        }

                                        $model_purch_deposit_line->save(false);
                                    }
                                }
                            }
                        }else{ // ไม่มีมัดจำให้เคลียร์
                            $model_deposit = \backend\models\PurchNonePrDeposit::find()->where(['purchase_master_id'=>$id])->one();
                            if($model_deposit){
                                $model_deposit_line = \backend\models\PurchNonePrDepositLine::find()->where(['purch_none_pr_deposit_id'=>$model_deposit->id])->all();
                                if(!empty($model_deposit_line)){
                                    foreach($model_deposit_line as $model_deposit_line){
                                        if(file_exists('uploads/purch_doc/'.$model_deposit_line->deposit_doc)){
                                            unlink('uploads/purch_doc/'.$model_deposit_line->deposit_doc);
                                        }
                                        $model_deposit_line->delete();
                                    }
                                }
                                $model_deposit->delete();
                            }
                        }

                        // ซิงค์ราคาเงินบาท (THB) ไปยังรายการรับเข้าสต็อกที่อ้างอิง None PR นี้ (ถ้ามี)
                        \backend\models\StockSum::syncReceivePricesForDocument(\backend\models\JournalTrans::TRANS_TYPE_NONE_PR_RECEIVE, $model->id);

                        $transaction->commit();

                        Yii::$app->session->setFlash('success', 'แก้ไขข้อมูลเรียบร้อยแล้ว');
                        return $this->redirect(['view', 'id' => $model->id]);
                    }
                }
            } catch (\Exception $e) {
                $transaction->rollBack();
                Yii::$app->session->setFlash('error', 'เกิดข้อผิดพลาด: ' . $e->getMessage());
            }
        }

        return $this->render('update', [
            'model' => $model,
            'model_deposit_all'=> $model_deposit_all,
            'model_deposit_line_all'=> $model_deposit_line_all,
        ]);
    }

    /**
     * Deletes an existing PurchaseMaster model.
     * If deletion is successful, the browser will be redirected to the 'index' page.
     * @param int $id ID
     * @return \yii\web\Response
     * @throws NotFoundHttpException if the model cannot be found
     */
    public function actionDelete($id)
    {
        $transaction = Yii::$app->db->beginTransaction();
        try {
            $model = $this->findModel($id);

            // ลบรายละเอียด
            PurchaseDetail::deleteAll(['purchase_master_id' => $model->id]);

            // ลบหลัก
            $model->delete();

            $transaction->commit();
            Yii::$app->session->setFlash('success', 'ลบข้อมูลเรียบร้อยแล้ว');
        } catch (\Exception $e) {
            $transaction->rollBack();
            Yii::$app->session->setFlash('error', 'เกิดข้อผิดพลาด: ' . $e->getMessage());
        }

        return $this->redirect(['index']);
    }

    /**
     * Export to Excel for EXPRESS
     */
    public function actionExport()
    {
        $date_from = Yii::$app->request->get('date_from');
        $date_to = Yii::$app->request->get('date_to');

        $query = PurchaseMaster::find()
            ->with('purchaseDetails')
            ->orderBy(['docdat' => SORT_ASC, 'docnum' => SORT_ASC]);

        if ($date_from) {
            $query->andWhere(['>=', 'docdat', $date_from]);
        }

        if ($date_to) {
            $query->andWhere(['<=', 'docdat', $date_to]);
        }

        $models = $query->all();

        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();

        // Define columns
        $columns = [
            'Master ID',
            'DOCNUM',
            'DOCDAT',
            'SUPCOD',
            'SUPNAM',
            'JOB No',
            'Credit Term',
            'Due Date',
            'Tax ID',
            'Discount Code',
            'Address 1',
            'Address 2',
            'Address 3',
            'Zip Code',
            'Tel Num',
            'Branch Num',
            'Bill No',
            'Vat Date',
            'Vat Pr0',
            'Master Amount',
            'Master Unit Price',
            'Master Discount',
            'Vat %',
            'Vat Amount',
            'Tax %',
            'Tax Amount',
            'Total Amount',
            'Master Remark',
            'Status',
            'Master Created At',
            'Master Updated At',
            'Master Created By',
            'Master Updated By',
            'Department ID',
            'Invoice No',
            'Vat Period',
            'Additional Note',
            'Is Deposit',
            'Detail ID',
            'Line No',
            'STKCOD',
            'STKDES',
            'UQNTY',
            'Detail UNITPR',
            'Detail Discount',
            'Detail Amount',
            'Detail Remark',
        ];

        // Set Headers
        $colIndex = 1;
        foreach ($columns as $header) {
            $sheet->setCellValueByColumnAndRow($colIndex, 3, $header);
            $colIndex++;
        }

        // Set Data
        $row = 4;
        foreach ($models as $model) {
            foreach ($model->purchaseDetails as $detail) {
                $colIndex = 1;

                // Master Data
                $sheet->setCellValueByColumnAndRow($colIndex++, $row, $model->id);
                $sheet->setCellValueByColumnAndRow($colIndex++, $row, $model->docnum);
                $sheet->setCellValueByColumnAndRow($colIndex++, $row, $model->docdat);
                $sheet->setCellValueByColumnAndRow($colIndex++, $row, $model->supcod);
                $sheet->setCellValueByColumnAndRow($colIndex++, $row, $model->supnam);
                $sheet->setCellValueByColumnAndRow($colIndex++, $row, $model->job_no);
                $sheet->setCellValueByColumnAndRow($colIndex++, $row, $model->paytrm);
                $sheet->setCellValueByColumnAndRow($colIndex++, $row, $model->duedat);
                $sheet->setCellValueByColumnAndRow($colIndex++, $row, $model->taxid);
                $sheet->setCellValueByColumnAndRow($colIndex++, $row, $model->discod);
                $sheet->setCellValueByColumnAndRow($colIndex++, $row, $model->addr01);
                $sheet->setCellValueByColumnAndRow($colIndex++, $row, $model->addr02);
                $sheet->setCellValueByColumnAndRow($colIndex++, $row, $model->addr03);
                $sheet->setCellValueByColumnAndRow($colIndex++, $row, $model->zipcod);
                $sheet->setCellValueByColumnAndRow($colIndex++, $row, $model->telnum);
                $sheet->setCellValueByColumnAndRow($colIndex++, $row, $model->orgnum);
                $sheet->setCellValueByColumnAndRow($colIndex++, $row, $model->refnum);
                $sheet->setCellValueByColumnAndRow($colIndex++, $row, $model->vatdat);
                $sheet->setCellValueByColumnAndRow($colIndex++, $row, $model->vatpr0);
                $sheet->setCellValueByColumnAndRow($colIndex++, $row, $model->amount);
                $sheet->setCellValueByColumnAndRow($colIndex++, $row, $model->unitpr);
                $sheet->setCellValueByColumnAndRow($colIndex++, $row, $model->disc);
                $sheet->setCellValueByColumnAndRow($colIndex++, $row, $model->vat_percent);
                $sheet->setCellValueByColumnAndRow($colIndex++, $row, $model->vat_amount);
                $sheet->setCellValueByColumnAndRow($colIndex++, $row, $model->tax_percent);
                $sheet->setCellValueByColumnAndRow($colIndex++, $row, $model->tax_amount);
                $sheet->setCellValueByColumnAndRow($colIndex++, $row, $model->total_amount);
                $sheet->setCellValueByColumnAndRow($colIndex++, $row, $model->remark);
                $sheet->setCellValueByColumnAndRow($colIndex++, $row, $model->status);
                $sheet->setCellValueByColumnAndRow($colIndex++, $row, $model->created_at ? date('Y-m-d H:i:s', $model->created_at) : '');
                $sheet->setCellValueByColumnAndRow($colIndex++, $row, $model->updated_at ? date('Y-m-d H:i:s', $model->updated_at) : '');
                $sheet->setCellValueByColumnAndRow($colIndex++, $row, $model->created_by);
                $sheet->setCellValueByColumnAndRow($colIndex++, $row, $model->updated_by);
                $sheet->setCellValueByColumnAndRow($colIndex++, $row, $model->department_id);
                $sheet->setCellValueByColumnAndRow($colIndex++, $row, $model->invoice_no);
                $sheet->setCellValueByColumnAndRow($colIndex++, $row, $model->vat_period);
                $sheet->setCellValueByColumnAndRow($colIndex++, $row, $model->additional_note);
                $sheet->setCellValueByColumnAndRow($colIndex++, $row, $model->is_deposit);

                // Detail Data
                $sheet->setCellValueByColumnAndRow($colIndex++, $row, $detail->id);
                $sheet->setCellValueByColumnAndRow($colIndex++, $row, $detail->line_no);
                $sheet->setCellValueByColumnAndRow($colIndex++, $row, $detail->stkcod);
                $sheet->setCellValueByColumnAndRow($colIndex++, $row, $detail->stkdes);
                $sheet->setCellValueByColumnAndRow($colIndex++, $row, $detail->uqnty);
                $sheet->setCellValueByColumnAndRow($colIndex++, $row, $detail->unitpr);
                $sheet->setCellValueByColumnAndRow($colIndex++, $row, $detail->disc);
                $sheet->setCellValueByColumnAndRow($colIndex++, $row, $detail->amount);
                $sheet->setCellValueByColumnAndRow($colIndex++, $row, $detail->remark);

                $row++;
            }
        }

        // ตั้งชื่อไฟล์
        $filename = 'purchase_export_' . date('Ymd_His') . '.xlsx';

        // ส่งออกไฟล์
        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment;filename="' . $filename . '"');
        header('Cache-Control: max-age=0');

        $writer = new Xlsx($spreadsheet);
        $writer->save('php://output');
        exit;
    }

    public function actionExportExpress()
    {
        $date_from = Yii::$app->request->get('date_from');
        $date_to = Yii::$app->request->get('date_to');

        $query = PurchaseMaster::find()
            ->with('purchaseDetails')
            ->orderBy(['docdat' => SORT_ASC, 'docnum' => SORT_ASC]);

        if ($date_from) {
            $query->andWhere(['>=', 'docdat', $date_from]);
        }

        if ($date_to) {
            $query->andWhere(['<=', 'docdat', $date_to]);
        }

        $models = $query->all();

        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();

        // Express Columns Mapping from Image
        $columns = [
            'DEPCOD', 'DOCNUM', 'DOCDAT', 'SUPCOD', 'SUPNAM', 'STKCOD', 'STKDES',
            'TRNQTY', 'UNITPR', 'DISC', 'AMOUNT', 'PAYTRM', 'DUEDAT', 'TAXID',
            'DISCOUNT', 'ADDR01', 'ADDR02', 'ADDR03', 'ZIPCOD', 'TELNUM', 'ORGNUM',
            'REFNUM', 'VATDAT', 'VATPRD', 'LATE'
        ];

        // Set Headers (Row 1)
        $colIndex = 1;
        foreach ($columns as $header) {
            $sheet->setCellValueByColumnAndRow($colIndex, 1, $header);
            $colIndex++;
        }

        // Set Thai Labels (Row 2 - as in image)
        $labels = [
            'แผนก', 'เลขที่บิล', 'วันที่บิล', 'รหัสผู้จำหน่าย', 'ชื่อผู้จำหน่าย', 'รหัสสินค้า', 'ชื่อสินค้า',
            'จำนวน', 'ราคาต่อหน่วย', 'ส่วนลดแต่ละรายการ', 'จำนวนเงิน', 'เครดิต', 'วันครบกำหนด', 'เลขประจำตัวผู้เสียภาษี',
            'ส่วนลดท้ายบิล', 'ที่อยู่บรรทัดที่ 1', 'ที่อยู่บรรทัดที่ 2', 'ที่อยู่บรรทัดที่ 3', 'รหัสไปรษณีย์', 'เบอร์โทร', 'ลำดับสาขา',
            'เลขที่ใบกำกับ', 'ลวท.', 'ยื่นภาษีรวมในงวด', 'ยื่นเพิ่มเติม'
        ];
        $colIndex = 1;
        foreach ($labels as $label) {
            $sheet->setCellValueByColumnAndRow($colIndex, 2, $label);
            $colIndex++;
        }

        // Set Comments/Constraints (Row 3 - as in image)
        $constraints = [
            'ห้ามเกิน 4 ตัว', 'ห้ามเกิน 30 ตัว', 'DD/MM/YYYY', 'ห้ามเกิน 10 ตัว ห้ามเว้นวรรค,ห้ามใช้เครื่องหมาย /,",\' **กรณีรหัสเป็นภาษาอังกฤษ จะต้องใช้อักษรตัวใหญ่', 'ห้ามเกิน 60 ตัว **ห้ามใส่เครื่องหมาย " ', 'ห้ามเกิน 20 ตัว ห้ามเว้นวรรค,ห้ามใช้เครื่องหมาย /,",\'', 'ห้ามเกิน 50 ตัว **ห้ามใส่เครื่องหมาย "',
            'ตัวเลข', 'ตัวเลข', 'ห้ามเกิน 10 ตัว', 'ตัวเลข', 'ห้ามเกิน 3 ตัว', 'DD/MM/YYYY', 'ห้ามเกิน 15 ตัว',
            'ห้ามเกิน 10 ตัว', 'ห้ามเกิน 50 ตัว', 'ห้ามเกิน 50 ตัว', 'ห้ามเกิน 30 ตัว', 'ห้ามเกิน 5 ตัว', 'ห้ามเกิน 50 ตัว', 'สำนักงานใหญ่ กรอก 0 สาขา เช่น สาขาที่ 00011 ให้กรอก 11 เท่านั้น',
            'ห้ามเกิน 15 ตัว', 'DD/MM/YYYY', 'MM/YYYY', 'ถ้ายื่นเพิ่มเติม กรอก Y , ถ้าไม่ยื่นเพิ่มเติม ปล่อยว่าง'
        ];
        $colIndex = 1;
        foreach ($constraints as $constraint) {
            $sheet->setCellValueByColumnAndRow($colIndex, 3, $constraint);
            $sheet->getStyleByColumnAndRow($colIndex, 3)->getFont()->getColor()->setARGB('FFFF0000'); // Red color
            $colIndex++;
        }

        // Row 6 Message in image
        $sheet->mergeCells('A6:Y6');
        $sheet->setCellValue('A6', 'ถ้าใส่ข้อมูลครบแล้วให้ลบบรรทัดที่ 2 ถึง บรรทัดที่ 6 ออก แล้วนำไฟล์นี้ไปใช้ใน EXPRESS PLATFORM');
        $sheet->getStyle('A6')->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setARGB('FFFFFF00'); // Yellow background
        $sheet->getStyle('A6')->getFont()->setBold(true);

        // Data starts at Row 7
        $row = 7;
        foreach ($models as $model) {
            $details = $model->purchaseDetails ?: [];
            foreach ($details as $detail) {
                $colIndex = 1;

                // DEPCOD - Truncate to 4
                $depcod = '';
                if ($model->department_id) {
                    $dep = \backend\models\Department::findOne($model->department_id);
                    $depcod = $dep ? mb_substr($dep->name, 0, 4) : '';
                }
                $sheet->setCellValueByColumnAndRow($colIndex++, $row, $depcod);

                // DOCNUM - Truncate to 30
                $sheet->setCellValueByColumnAndRow($colIndex++, $row, mb_substr($model->docnum, 0, 30));

                // DOCDAT - DD/MM/YYYY
                $sheet->setCellValueByColumnAndRow($colIndex++, $row, $model->docdat ? date('d/m/Y', strtotime($model->docdat)) : '');

                // SUPCOD - Max 10, Uppercase, No space, No /, ", '
                $supcod = strtoupper(preg_replace('/[\s\/\x22\x27]/', '', $model->supcod));
                $sheet->setCellValueByColumnAndRow($colIndex++, $row, mb_substr($supcod, 0, 10));

                // SUPNAM - Max 60, No "
                $supnam = str_replace('"', '', $model->supnam);
                $sheet->setCellValueByColumnAndRow($colIndex++, $row, mb_substr($supnam, 0, 60));

                // STKCOD - Max 20, Uppercase, No space, No /, ", '
                $stkcod = strtoupper(preg_replace('/[\s\/\x22\x27]/', '', $detail->stkcod));
                $sheet->setCellValueByColumnAndRow($colIndex++, $row, mb_substr($stkcod, 0, 20));

                // STKDES - Max 50, No "
                $stkdes = str_replace('"', '', $detail->stkdes);
                $sheet->setCellValueByColumnAndRow($colIndex++, $row, mb_substr($stkdes, 0, 50));

                // TRNQTY
                $sheet->setCellValueByColumnAndRow($colIndex++, $row, $detail->uqnty);

                // UNITPR
                $sheet->setCellValueByColumnAndRow($colIndex++, $row, $detail->unitpr);

                // DISC (Item Discount) - Max 10
                $sheet->setCellValueByColumnAndRow($colIndex++, $row, mb_substr($detail->disc, 0, 10));

                // AMOUNT
                $sheet->setCellValueByColumnAndRow($colIndex++, $row, $detail->amount);

                // PAYTRM - Max 3
                $paytrm_val = '';
                if ($model->paytrm) {
                    $term = \backend\models\Paymentterm::findOne($model->paytrm);
                    $paytrm_val = $term ? $term->day_count : preg_replace('/[^0-9]/', '', $model->paytrm);
                }
                $sheet->setCellValueByColumnAndRow($colIndex++, $row, mb_substr($paytrm_val, 0, 3));

                // DUEDAT - DD/MM/YYYY
                $sheet->setCellValueByColumnAndRow($colIndex++, $row, $model->duedat ? date('d/m/Y', strtotime($model->duedat)) : '');

                // TAXID - Max 15
                $sheet->setCellValueByColumnAndRow($colIndex++, $row, mb_substr($model->taxid, 0, 15));

                // DISCOUNT (Header Discount) - Max 10
                $sheet->setCellValueByColumnAndRow($colIndex++, $row, mb_substr($model->disc, 0, 10));

                // ADDR01 - Max 50
                $sheet->setCellValueByColumnAndRow($colIndex++, $row, mb_substr($model->addr01, 0, 50));

                // ADDR02 - Max 50
                $sheet->setCellValueByColumnAndRow($colIndex++, $row, mb_substr($model->addr02, 0, 50));

                // ADDR03 - Max 30
                $sheet->setCellValueByColumnAndRow($colIndex++, $row, mb_substr($model->addr03, 0, 30));

                // ZIPCOD - Max 5
                $sheet->setCellValueByColumnAndRow($colIndex++, $row, mb_substr($model->zipcod, 0, 5));

                // TELNUM - Max 50
                $sheet->setCellValueByColumnAndRow($colIndex++, $row, mb_substr($model->telnum, 0, 50));

                // ORGNUM - Head = 0, Branch = number
                $orgnum = $model->orgnum;
                if ($orgnum == '00000' || strtolower($orgnum) == 'head' || $orgnum == '') {
                    $orgnum = '0';
                } else {
                    $orgnum = ltrim($orgnum, '0');
                    if ($orgnum == '') $orgnum = '0';
                }
                $sheet->setCellValueByColumnAndRow($colIndex++, $row, $orgnum);

                // REFNUM (Invoice No) - Max 15
                $sheet->setCellValueByColumnAndRow($colIndex++, $row, mb_substr($model->invoice_no, 0, 15));

                // VATDAT - DD/MM/YYYY
                $sheet->setCellValueByColumnAndRow($colIndex++, $row, $model->vatdat ? date('d/m/Y', strtotime($model->vatdat)) : '');

                // VATPRD - MM/YYYY
                $vatprd = $model->vat_period; 
                if (strtotime($vatprd)) {
                    $vatprd = date('m/Y', strtotime($vatprd));
                }
                $sheet->setCellValueByColumnAndRow($colIndex++, $row, mb_substr($vatprd, 0, 7));

                // LATE - Y or empty
                $late = (strpos($model->additional_note, 'ยื่นเพิ่มเติม') !== false || $model->additional_note == 'Y') ? 'Y' : '';
                $sheet->setCellValueByColumnAndRow($colIndex++, $row, $late);

                $row++;
            }
        }

        // Auto size columns
        foreach (range(1, count($columns)) as $col) {
            $sheet->getColumnDimensionByColumn($col)->setAutoSize(true);
        }

        // ตั้งชื่อไฟล์
        $filename = 'PO_EXPRESS_' . date('Ymd_His') . '.xlsx';

        // ส่งออกไฟล์
        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment;filename="' . $filename . '"');
        header('Cache-Control: max-age=0');

        $writer = new Xlsx($spreadsheet);
        $writer->save('php://output');
        exit;
    }


    /**
     * Search product by autocomplete
     */
    public function actionSearchProduct($q = '')
    {
        Yii::$app->response->format = \yii\web\Response::FORMAT_JSON;

        // สมมติว่ามีตาราง product อยู่แล้ว
        // ถ้ายังไม่มี ให้แก้ไขตามชื่อตารางที่มีจริง
        $companyId = \Yii::$app->session->get('company_id');
        $query = \backend\models\Product::getAllowedProducts($companyId)
            ->select(['code as value', 'name as label', 'code', 'name', 'cost_price as price'])
            ->andWhere([
                'or',
                ['like', 'code', $q],
                ['like', 'name', $q]
            ])
            ->limit(20);

        $products = $query->asArray()->all();

        return $products;
    }

    /**
     * Finds the PurchaseMaster model based on its primary key value.
     * If the model is not found, a 404 HTTP exception will be thrown.
     * @param int $id ID
     * @return PurchaseMaster the loaded model
     * @throws NotFoundHttpException if the model cannot be found
     */
    protected function findModel($id)
    {
        if (($model = PurchaseMaster::findOne(['id' => $id])) !== null) {
            return $model;
        }

        throw new NotFoundHttpException('The requested page does not exist.');
    }

    public function actionDeleteDoc(){
        $id = Yii::$app->request->post('id');
        $photo_name = Yii::$app->request->post('doc_name');
        if($id && $photo_name!=''){
            if(file_exists('uploads/purch_doc/'.$photo_name)){
                unlink('uploads/purch_doc/'.$photo_name);
            }
            \common\models\PurchNonePrDoc::deleteAll(['id' => $id]);
        }
        echo "OK";
    }

    public function actionAddDocFile()
    {
        $id = Yii::$app->request->post('id');
        if ($id) {
            $model = $this->findModel($id);
            if ($model) {
                $uploadPathPurch = 'uploads/purch_doc/';
                if (!file_exists($uploadPathPurch)) {
                    \yii\helpers\FileHelper::createDirectory($uploadPathPurch, 0777, true);
                }

                $doc_type_id = \Yii::$app->request->post('doc_type_id', 3);
                $other_doc_type_detail = \Yii::$app->request->post('other_doc_type_detail', '');
                $uploaded = UploadedFile::getInstancesByName('file_doc');
                if (!empty($uploaded)) {
                    $loop = 0;
                    $successCount = 0;
                    foreach ($uploaded as $file) {
                        $upfiles = "purch_none_pr" . time() . "_" . $loop . "." . $file->getExtension();
                        if ($file->saveAs('uploads/purch_doc/' . $upfiles)) {
                            $model_doc = new \common\models\PurchNonePrDoc();
                            $model_doc->purchase_master_id = $model->id;
                            $model_doc->doc_name = $upfiles;
                            $model_doc->doc_type_id = $doc_type_id;
                            if ($doc_type_id == 3) {
                                $model_doc->type_description = $other_doc_type_detail;
                            }
                            $model_doc->created_by = \Yii::$app->user->id;
                            $model_doc->created_at = time();
                            if ($model_doc->save(false)) {
                                $successCount++;
                            }
                        }
                        $loop++;
                    }
                    if ($successCount > 0) {
                        Yii::$app->session->setFlash('success', 'อัพโหลดเอกสารแนบเรียบร้อยแล้ว (' . $successCount . ' ไฟล์)');
                    } else {
                        Yii::$app->session->setFlash('error', 'ไม่สามารถบันทึกเอกสารแนบได้');
                    }
                } else {
                    Yii::$app->session->setFlash('warning', 'กรุณาเลือกไฟล์ที่ต้องการอัพโหลด');
                }
            }
        }
        return $this->redirect(Yii::$app->request->referrer ?: ['update', 'id' => $id]);
    }

    public function actionGetVendor($id)
    {
        Yii::$app->response->format = \yii\web\Response::FORMAT_JSON;
        $vendor = \backend\models\Vendor::findOne($id);
        if ($vendor) {
            $formattedFull = \backend\helpers\AddressHelper::formatVendorAddress($vendor);

            // จัดรูปแบบ addr01/addr02/addr03 ด้วย pattern เดียวกัน (มีคำนำหน้าครบ: ซอย/ถนน, ตำบล/แขวง, อำเภอ/เขต, จังหวัด)
            $addr01 = \backend\helpers\AddressHelper::formatFullAddress([
                'home_number' => $vendor->home_number ?? '',
                'aisle' => $vendor->aisle ?? '',
                'street' => $vendor->street ?? '',
            ]);
            $addr02 = \backend\helpers\AddressHelper::formatFullAddress([
                'district_name' => $vendor->district_name ?? '',
                'city_name' => $vendor->city_name ?? '',
                'province_name' => '',
                'zipcode' => '',
            ]);
            $addr03 = \backend\helpers\AddressHelper::formatFullAddress([
                'province_name' => $vendor->province_name ?? '',
            ]);

            // ถ้าไม่มีการแยกฟิลด์ย่อย ให้ fallback ใช้ full_address
            if (empty($addr01) && empty($addr02) && empty($addr03)) {
                $addr01 = $formattedFull;
            }

            return [
                'name' => $vendor->name,
                'addr01' => $addr01,
                'addr02' => $addr02,
                'addr03' => $addr03,
                'zipcod' => $vendor->zipcode,
                'telnum' => $vendor->phone,
                'taxid' => $vendor->taxid,
                'orgnum' => $vendor->is_head ? '00000' : $vendor->branch_name,
                'account_name' => $vendor->account_name,
                'account_num' => $vendor->account_num,
                'bank_name' => $vendor->bank_name,
                'bank_branch' => $vendor->bank_branch,
                'full_address' => $formattedFull,
            ];
        }
        return null;
    }
    public function actionGetPaymentDays($id)
    {
        Yii::$app->response->format = \yii\web\Response::FORMAT_JSON;
        $model = \backend\models\Paymentterm::findOne($id);
        if ($model) {
            return $model->day_count;
        }
        return 0;
    }

    /**
     * Receive stock for None PR (PurchaseMaster)
     */
    public function actionReceive($id)
    {
        $purchModel = $this->findModel($id);

        if ($purchModel->status == PurchaseMaster::STATUS_CANCELLED) {
            Yii::$app->session->setFlash('error', 'ใบซื้อนี้ถูกยกเลิกแล้ว');
            return $this->redirect(['view', 'id' => $id]);
        }

        // Get details with remaining quantities
        $receivedMap = $purchModel->getReceivedQtyPerDetail();
        $detailsWithRemaining = [];
        foreach ($purchModel->purchaseDetails as $detail) {
            $productId = PurchaseMaster::findProductIdByStkcod($detail->stkcod);
            $ordered = (float)$detail->uqnty;
            $rec = $receivedMap[$detail->id] ?? ($productId ? ($receivedMap['prod_' . $productId] ?? 0) : 0);
            $remaining = max(0, $ordered - $rec);

            $detailsWithRemaining[] = [
                'detail' => $detail,
                'product_id' => $productId,
                'ordered_qty' => $ordered,
                'received_qty' => $rec,
                'remaining_qty' => $remaining,
            ];
        }

        if (Yii::$app->request->isPost) {
            $receiveData = Yii::$app->request->post('receive', []);
            $warehouseId = Yii::$app->request->post('line_warehouse_id');
            $remark = Yii::$app->request->post('remark', '');
            $uploaded = UploadedFile::getInstancesByName('file_doc');

            if (empty($warehouseId)) {
                Yii::$app->session->setFlash('error', 'กรุณาเลือกคลังสินค้า');
            } else {
                $result = $this->processNonePrReceive($purchModel, $receiveData, $warehouseId, $remark);

                if ($result['success']) {
                    if (!empty($uploaded)) {
                        $loop = 0;
                        foreach ($uploaded as $file) {
                            $upfiles = "purch_none_pr_receive_" . time() . "_" . $loop . "." . $file->getExtension();
                            if ($file->saveAs('uploads/purch_doc/' . $upfiles)) {
                                $model_doc = new \common\models\PurchNonePrDoc();
                                $model_doc->purchase_master_id = $id;
                                $model_doc->doc_type_id = 1;
                                $model_doc->doc_name = $upfiles;
                                $model_doc->created_by = Yii::$app->user->id;
                                $model_doc->created_at = time();
                                $model_doc->save(false);
                            }
                            $loop++;
                        }
                    }

                    Yii::$app->session->setFlash('success', $result['message']);
                    return $this->redirect(['view', 'id' => $purchModel->id]);
                } else {
                    Yii::$app->session->setFlash('error', $result['message']);
                }
            }
        }

        return $this->render('receive', [
            'purchModel' => $purchModel,
            'detailsWithRemaining' => $detailsWithRemaining,
            'warehouses' => \backend\models\Warehouse::getWarehouseList(),
        ]);
    }

    private function processNonePrReceive($purchModel, $receiveData, $warehouseId, $remark)
    {
        $transaction = Yii::$app->db->beginTransaction();
        try {
            $validItems = [];
            $totalQty = 0;

            foreach ($receiveData as $detailId => $qty) {
                $qty = floatval($qty);
                if ($qty > 0) {
                    $validItems[$detailId] = $qty;
                    $totalQty += $qty;
                }
            }

            if (empty($validItems)) {
                return ['success' => false, 'message' => 'กรุณาระบุจำนวนสินค้าที่ต้องการรับเข้า'];
            }

            // Create Journal Transaction
            $journalTrans = new \backend\models\JournalTrans();
            $journalTrans->trans_date = date('Y-m-d H:i:s');
            $journalTrans->trans_type_id = \backend\models\JournalTrans::TRANS_TYPE_NONE_PR_RECEIVE;
            $journalTrans->stock_type_id = \backend\models\JournalTrans::STOCK_TYPE_IN;
            $journalTrans->trans_ref_id = $purchModel->id;
            $journalTrans->warehouse_id = 0;
            $journalTrans->customer_name = $purchModel->supnam;
            $journalTrans->status = 0;
            $journalTrans->po_rec_status = 1;
            $journalTrans->qty = $totalQty;
            $journalTrans->remark = $remark;

            if (!$journalTrans->save()) {
                throw new \Exception('ไม่สามารถสร้าง Journal Transaction ได้: ' . implode(', ', $journalTrans->getFirstErrors()));
            }

            // Generate Lot No (Unique Lot per item line)
            $todayPrefix = date('ymd');
            $lastLotLine = \backend\models\JournalTransLine::find()
                ->where(['like', 'lot_no', $todayPrefix . '%', false])
                ->orderBy(['lot_no' => SORT_DESC])
                ->one();
                
            $nextSeq = 1;
            if ($lastLotLine && $lastLotLine->lot_no) {
                $lastSeq = substr($lastLotLine->lot_no, 6);
                if (is_numeric($lastSeq)) {
                    $nextSeq = intval($lastSeq) + 1;
                }
            }

            $loop_index = 0;
            $firstLotNo = '';
            foreach ($validItems as $detailId => $qty) {
                $line_warehouse_id = is_array($warehouseId) ? ($warehouseId[$loop_index] ?? $warehouseId[0]) : $warehouseId;
                $loop_index++;

                $detail = \backend\models\PurchaseDetail::findOne($detailId);
                if (!$detail || $detail->purchase_master_id != $purchModel->id) {
                    throw new \Exception("ไม่พบรายการสินค้า (Detail ID: $detailId)");
                }

                $productId = PurchaseMaster::findProductIdByStkcod($detail->stkcod);
                if (!$productId) {
                    throw new \Exception("ไม่พบรหัสสินค้า '{$detail->stkcod}' ในฐานข้อมูลสินค้า (Product Master) ไม่สามารถรับเข้าคลังได้");
                }

                $currentLotNo = $todayPrefix . sprintf('%04d', $nextSeq++);
                if (empty($firstLotNo)) {
                    $firstLotNo = $currentLotNo;
                }

                $journalTransLine = new \backend\models\JournalTransLine();
                $journalTransLine->journal_trans_id = $journalTrans->id;
                $journalTransLine->product_id = $productId;
                $journalTransLine->warehouse_id = $line_warehouse_id;
                $journalTransLine->qty = $qty;
                $journalTransLine->lot_no = $currentLotNo;
                $journalTransLine->remark = 'NPR Detail #' . $detail->id . ' | ' . $detail->stkdes . ' (' . $purchModel->docnum . ')';
                $pmRate = \backend\models\StockSum::getEffectiveExchangeRate(
                    $purchModel->currency_id,
                    $purchModel->exchange_rate
                );
                $unitPriceThb = round((float)$detail->unitpr * $pmRate, 4);
                $journalTransLine->sale_price = $unitPriceThb;
                $journalTransLine->line_price = round($unitPriceThb * $qty, 2);

                if (!$journalTransLine->save()) {
                    throw new \Exception('ไม่สามารถสร้าง Journal Transaction Line ได้: ' . implode(', ', $journalTransLine->getFirstErrors()));
                }
            }

            if (!$journalTrans->approve()) {
                throw new \Exception('ไม่สามารถอนุมัติรายการสต็อกได้');
            }

            $transaction->commit();
            $lastLotNo = $todayPrefix . sprintf('%04d', $nextSeq - 1);
            $lotDisplay = ($firstLotNo && $firstLotNo !== $lastLotNo) ? ($firstLotNo . ' - ' . $lastLotNo) : ($firstLotNo ?: $currentLotNo);
            return [
                'success' => true,
                'message' => 'บันทึกรับสินค้าเข้าคลังเรียบร้อยแล้ว (เลขที่เอกสารรับ: ' . $journalTrans->journal_no . ', Lot No: ' . $lotDisplay . ')'
            ];
        } catch (\Exception $e) {
            $transaction->rollBack();
            return ['success' => false, 'message' => 'เกิดข้อผิดพลาด: ' . $e->getMessage()];
        }
    }

    public function actionCancelReceive($id)
    {
        $journalTrans = \backend\models\JournalTrans::findOne($id);

        if (!$journalTrans) {
            Yii::$app->session->setFlash('error', 'ไม่พบรายการรับสินค้า');
            return $this->redirect(['index']);
        }

        if ($journalTrans->status == \backend\models\JournalTrans::STATUS_CANCELLED) {
            Yii::$app->session->setFlash('warning', 'รายการนี้ถูกยกเลิกแล้ว');
            return $this->redirect(['view', 'id' => $journalTrans->trans_ref_id]);
        }

        try {
            if ($journalTrans->cancel()) {
                Yii::$app->session->setFlash('success', 'ยกเลิกการรับสินค้าเรียบร้อยแล้ว เลขที่เอกสาร: ' . $journalTrans->journal_no);
            } else {
                Yii::$app->session->setFlash('error', 'ไม่สามารถยกเลิกรายการได้');
            }
        } catch (\Exception $e) {
            Yii::$app->session->setFlash('error', 'เกิดข้อผิดพลาด: ' . $e->getMessage());
        }

        return $this->redirect(['view', 'id' => $journalTrans->trans_ref_id]);
    }

    public function actionReceiveHistory($id)
    {
        $purchModel = $this->findModel($id);

        $receiveHistory = \backend\models\JournalTrans::find()
            ->where([
                'trans_ref_id' => $id,
                'trans_type_id' => \backend\models\JournalTrans::TRANS_TYPE_NONE_PR_RECEIVE
            ])
            ->with(['journalTransLines', 'journalTransLines.product', 'journalTransLines.warehouse'])
            ->orderBy(['created_at' => SORT_DESC])
            ->all();

        return $this->render('receive-history', [
            'purchModel' => $purchModel,
            'receiveHistory' => $receiveHistory,
        ]);
    }
}
