<?php

namespace backend\controllers;

use app\behaviors\ActionLogBehavior;
use backend\models\JournalTrans;
use backend\models\PurchReq;
use Mpdf\Mpdf;
use Yii;
use backend\models\Purch;
use backend\models\PurchSearch;
use backend\models\PurchLine;
use yii\web\Controller;
use yii\web\NotFoundHttpException;
use yii\web\ForbiddenHttpException;
use yii\filters\VerbFilter;
use yii\web\Response;
use yii\db\Transaction;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use yii\web\UploadedFile;

/**
 * PurchController implements the CRUD actions for Purch model.
 */
class PurchController extends BaseController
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
                    'delete' => ['POST'],
                    'reject' => ['POST'],
                    'return' => ['POST'],
                ],
            ],
            'actionLog' => [
                'class' => ActionLogBehavior::class,
                'actions' => ['create', 'update', 'delete', 'approve', 'reject', 'return', 'receive', 'cancel-receive', 'view', 'print', 'request-recall', 'approve-recall', 'reject-recall'], // Log ทุก actions ละเอียดเพื่อตรวจสอบย้อนหลัง
            ],
        ];
    }

    public function beforeAction($action)
    {
        if ($action->id == 'showdoc') {
            $this->enableCsrfValidation = false;
        }
        if ($action->id == 'export-express') {
            $auth = Yii::$app->authManager;
            $permissionName = 'purch/exportexpress';
            if (!$auth->getPermission($permissionName)) {
                try {
                    $permission = $auth->createPermission($permissionName);
                    $permission->description = 'ใบสั่งซื้อ - ส่งออก Excel (Express)';
                    $auth->add($permission);
                    
                    // Auto-assign to any role that has purch/index or purch/view
                    $roles = $auth->getRoles();
                    foreach ($roles as $role) {
                        $rolePermissions = $auth->getPermissionsByRole($role->name);
                        $hasPurchAccess = false;
                        foreach ($rolePermissions as $rp) {
                            if ($rp->name == 'purch/index' || $rp->name == 'purch/view') {
                                $hasPurchAccess = true;
                                break;
                            }
                        }
                        if ($hasPurchAccess && !$auth->hasChild($role, $permission)) {
                            $auth->addChild($role, $permission);
                        }
                    }
                } catch (\Exception $e) {
                    Yii::error("Error auto-adding permission: " . $e->getMessage());
                }
            }
        }

        Purch::ensureRecallColumns();

        return parent::beforeAction($action);
    }

    /**
     * Lists all Purch models.
     * @return mixed
     */
    public function actionIndex()
    {
        $searchModel = new PurchSearch();
        $dataProvider = $searchModel->search(Yii::$app->request->queryParams);

        return $this->render('index', [
            'searchModel' => $searchModel,
            'dataProvider' => $dataProvider,
        ]);
    }

    /**
     * Displays a single Purch model.
     * @param int $id ID
     * @return mixed
     * @throws NotFoundHttpException if the model cannot be found
     */
    public function actionView($id)
    {
        $payment_date = '';
        $paymentLines = null;
        $model = $this->findModel($id);
        $correct_text = \backend\models\PurchReq::numtothai(number_format($model->net_amount, 2, '.', ''));
        if ($model->total_text !== $correct_text) {
            $model->total_text = $correct_text;
            // ไม่เรียก save() ใน actionView เพื่อไม่ให้เกิดประวัติแก้ไขและไม่เปลี่ยน updated_by
        }
        
        $model_pay = \backend\models\PurchPayment::find()->where(['purch_id' => $id])->one();
        if ($model_pay) {
            $payment_date = $model_pay->trans_date;
            $paymentLines = \backend\models\PurchPaymentLine::find()
                ->where(['purch_payment_id' => $model_pay->id])
                ->orderBy(['id' => SORT_ASC])
                ->all();
        }
        return $this->render('view', [
            'model' => $model,
            'paymentLines' => $paymentLines,
            'payment_date' => $payment_date,
        ]);
    }

    public function actionViewSlip($id)
    {
        $payment_date = '';
        $model_pay = \backend\models\PurchPayment::find()->where(['purch_id' => $id])->one();
        if ($model_pay) {
            $payment_date = $model_pay->trans_date;
        }
        $paymentLine = \backend\models\PurchPaymentLine::findOne($id);

        if ($paymentLine === null) {
            throw new \yii\web\NotFoundHttpException('ไม่พบข้อมูลการโอนเงิน');
        }

        return $this->renderAjax('_view_slip', [
            'model' => $paymentLine,
            'payment_date' => $payment_date,
        ]);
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
     * Creates a new Purch model.
     * If creation is successful, the browser will be redirected to the 'view' page.
     * @return mixed
     */
    public function actionCreate($ocr_id = null)
    {
        $model = new Purch();
        $model->status = Purch::STATUS_DRAFT;
        $model->approve_status = Purch::APPROVE_STATUS_PENDING;
        $model->purch_date = date('Y-m-d');

        // Initialize with one empty purch line
        $model->purchLines = [new PurchLine()];
        
        // If created from OCR
        if ($ocr_id) {
            $tempInvoice = \backend\models\TempInvoice::findOne($ocr_id);
            if ($tempInvoice) {
                $model->ref_no = $tempInvoice->invoice_number;
                if ($tempInvoice->invoice_date) {
                    $model->purch_date = date('Y-m-d', strtotime($tempInvoice->invoice_date));
                }
                $model->note = "สร้างจากระบบ OCR (ผู้ขาย: {$tempInvoice->vendor_name})";
                
                // Try to map vendor by Tax ID
                if ($tempInvoice->customer_tax_id) {
                    $vendor = \backend\models\Vendor::find()->where(['taxid' => $tempInvoice->customer_tax_id])->one();
                    if ($vendor) {
                        $model->vendor_id = $vendor->id;
                    }
                }
                
                $model->is_vat = $tempInvoice->vat_amount > 0 ? 1 : 2;
                $model->vat_amount = $tempInvoice->vat_amount;
                
                if (!empty($tempInvoice->tempInvoiceLines)) {
                    $purchLines = [];
                    foreach ($tempInvoice->tempInvoiceLines as $tempLine) {
                        $line = new PurchLine();
                        $line->product_description = $tempLine->description;
                        $line->qty = $tempLine->quantity > 0 ? $tempLine->quantity : 1;
                        $line->line_price = $tempLine->unit_price;
                        $line->line_total = $tempLine->amount;
                        $purchLines[] = $line;
                    }
                    if (!empty($purchLines)) {
                        $model->purchLines = $purchLines;
                    }
                }
            }
        }

        if ($model->load(Yii::$app->request->post())) {
            $purchLines = [];
            $valid = $model->validate();

            $deposit_date = \Yii::$app->request->post('deposit_data');
            $deposit_amount = \Yii::$app->request->post('deposit_amount');
            $deposit_doc = UploadedFile::getInstanceByName('deposit_doc');
            $custom_vat_amount = \Yii::$app->request->post('purch_vat_amount');
            $customer_tax_amount = \Yii::$app->request->post('purch_tax_amount');


            if (isset($_POST['PurchLine'])) {
                foreach ($_POST['PurchLine'] as $index => $purchLineData) {
                    $purchLine = new PurchLine();
                    $purchLine->load($purchLineData, '');
                    $purchLine->status = 1;
                    $purchLines[] = $purchLine;
                    $valid = $purchLine->validate() && $valid;
                }
            }

            if ($valid) {
                $transaction = Yii::$app->db->beginTransaction();
                try {
                    if ($model->save()) {
                        $totalAmount = 0;
                        $discountAmount = 0;
                        $vatAmount = 0;
                        $netAmount = 0;
                        $tax_amount = 0;

                        // Save purch lines
                        $rate = \backend\models\StockSum::getEffectiveExchangeRate($model->currency_id, $model->exchange_rate, $model->currency_rate);
                        foreach ($purchLines as $purchLine) {
                            $purchLine->purch_id = $model->id;
                            $purchLine->value_amount = ($purchLine->qty * $purchLine->line_price) * $rate;
                            if (!$purchLine->save()) {
                                throw new \Exception('Failed to save purch line');
                            }
                            // คำนวณยอดรวมจากแต่ละรายการ
                            $lineTotal = $purchLine->qty * $purchLine->line_price;
                            $totalAmount += $lineTotal;
                        }

                        // คำนวณส่วนลด
                        if (isset($model->discount_per) && $model->discount_per > 0) {
                            $discountAmount = ($totalAmount * $model->discount_per) / 100;
                        }
                        if (isset($model->discount_amount) && $model->discount_amount > 0.00) {
                            $discountAmount += $model->discount_amount;
                        }

                        // คำนวณยอดหลังหักส่วนลด
                        $afterDiscountAmount = $totalAmount - $discountAmount;

                        // คำนวณ VAT
                        $vatPercent = (isset($model->vat_percent) && $model->vat_percent > 0) ? $model->vat_percent : 7;
                        if ((int)$model->is_vat === 1) {
                            $model->vat_percent = $vatPercent;
                            if ($custom_vat_amount !== null && $custom_vat_amount !== '' && (float)$custom_vat_amount > 0) {
                                $vatAmount = (float)$custom_vat_amount;
                            } else {
                                $vatAmount = ($afterDiscountAmount * $vatPercent) / 100;
                            }
                        } else {
                            $model->vat_percent = 0;
                            $vatAmount = 0;
                        }

                        // คำนวน WHT
                        $tax_amount = 0;
                        if ((float)$model->whd_tax_per > 0) {
                            if ($customer_tax_amount !== null && $customer_tax_amount !== '' && (float)$customer_tax_amount > 0) {
                                $tax_amount = (float)$customer_tax_amount;
                            } else {
                                $tax_amount = ($afterDiscountAmount * (float)$model->whd_tax_per) / 100;
                            }
                        } else {
                            if ($customer_tax_amount !== null && $customer_tax_amount !== '' && (float)$customer_tax_amount > 0) {
                                $tax_amount = (float)$customer_tax_amount;
                            }
                        }

                        // คำนวณยอดสุทธิ
                        $netAmount = $afterDiscountAmount + $vatAmount - $tax_amount;

                        $model->total_amount = $totalAmount;
                        $model->discount_total_amount = $discountAmount;
                        $model->vat_amount = $vatAmount;
                        $model->whd_tax_amount = $tax_amount;
                        $model->net_amount = $netAmount;
                        $rate = \backend\models\StockSum::getEffectiveExchangeRate($model->currency_id, $model->exchange_rate, $model->currency_rate);
                        $model->currency_rate = $rate;
                        $model->value_amount = round($netAmount * $rate, 2);
                        $model->total_text = PurchReq::numtothai($netAmount);
                        if (!$model->save()) {
                            throw new \Exception('Failed to update total amount');
                        }

                        // upload

                        $uploaded = UploadedFile::getInstancesByName('file_acknowledge_doc');
                        $uploaded1 = UploadedFile::getInstancesByName('file_invoice_doc');
                        $uploaded2 = UploadedFile::getInstancesByName('file_slip_doc');
                        
                        $uploadPathPurch = 'uploads/purch_doc/';
                        if (!file_exists($uploadPathPurch)) {
                            \yii\helpers\FileHelper::createDirectory($uploadPathPurch, 0777, true);
                        }

                        if (!empty($uploaded)) {
                            $loop = 0;
                            foreach ($uploaded as $file) {
                                $upfiles = "purch_" . time() . "_" . $loop . "." . $file->getExtension();
                                if ($file->saveAs('uploads/purch_doc/' . $upfiles)) {
                                    $model_doc = new \common\models\PurchDoc();
                                    $model_doc->purch_id = $model->id;
                                    $model_doc->doc_name = $upfiles;
                                    $model_doc->doc_type_id = 1;
                                    $model_doc->created_by = \Yii::$app->user->id;
                                    $model_doc->created_at = time();
                                    $model_doc->save(false);
                                } else {
                                    Yii::$app->session->addFlash('error', 'ไม่สามารถบันทึกไฟล์ ' . $file->name . ' ได้');
                                }
                                $loop++;
                            }
                        }
                        if (!empty($uploaded1)) {
                            $loop = 0;
                            foreach ($uploaded1 as $file) {
                                $upfiles = "purch_" . time() . "_" . $loop . "." . $file->getExtension();
                                if ($file->saveAs('uploads/purch_doc/' . $upfiles)) {
                                    $model_doc = new \common\models\PurchDoc();
                                    $model_doc->purch_id = $model->id;
                                    $model_doc->doc_name = $upfiles;
                                    $model_doc->doc_type_id = 2;
                                    $model_doc->created_by = \Yii::$app->user->id;
                                    $model_doc->created_at = time();
                                    $model_doc->save(false);
                                } else {
                                    Yii::$app->session->addFlash('error', 'ไม่สามารถบันทึกไฟล์ ' . $file->name . ' ได้');
                                }
                                $loop++;
                            }
                        }
                        if (!empty($uploaded2)) {
                            $loop = 0;
                            foreach ($uploaded2 as $file) {
                                $upfiles = "purch_" . time() . "_" . $loop . "." . $file->getExtension();
                                if ($file->saveAs('uploads/purch_doc/' . $upfiles)) {
                                    $model_doc = new \common\models\PurchDoc();
                                    $model_doc->purch_id = $model->id;
                                    $model_doc->doc_name = $upfiles;
                                    $model_doc->doc_type_id = 3;
                                    $model_doc->created_by = \Yii::$app->user->id;
                                    $model_doc->created_at = time();
                                    $model_doc->save(false);
                                } else {
                                    Yii::$app->session->addFlash('error', 'ไม่สามารถบันทึกไฟล์ ' . $file->name . ' ได้');
                                }
                                $loop++;
                            }
                        }

                        $uploaded_gen = UploadedFile::getInstancesByName('file_doc');
                        if (!empty($uploaded_gen)) {
                            $loop = 0;
                            foreach ($uploaded_gen as $file) {
                                $upfiles = "purch_" . time() . "_" . $loop . "." . $file->getExtension();
                                if ($file->saveAs('uploads/purch_doc/' . $upfiles)) {
                                    $model_doc = new \common\models\PurchDoc();
                                    $model_doc->purch_id = $model->id;
                                    $model_doc->doc_name = $upfiles;
                                    $model_doc->doc_type_id = 1;
                                    $model_doc->created_by = \Yii::$app->user->id;
                                    $model_doc->created_at = time();
                                    $model_doc->save(false);
                                }
                                $loop++;
                            }
                        }

                        if ($model->is_deposit == 1) {
                            if ($deposit_amount > 0) {
                                $model_purch_deposit = new \backend\models\PurchDeposit();
                                $model_purch_deposit->purch_id = $model->id;
                                $model_purch_deposit->status = 0;
                                $model_purch_deposit->created_by = \Yii::$app->user->id;
                                $model_purch_deposit->created_at = time();
                                if ($model_purch_deposit->save(false)) {
                                    if (!empty($deposit_doc)) {
                                        $file = 'purch_deposit_' . time() . '_' . ($deposit_doc->getExtension());
                                        if ($deposit_doc->saveAs('uploads/purch_doc/' . $file)) {
                                            $model_purch_deposit_line = new \backend\models\PurchDepositLine();
                                            $model_purch_deposit_line->purch_deposit_id = $model_purch_deposit->id;
                                            $model_purch_deposit_line->deposit_date = date('Y-m-d H:i:s', strtotime($deposit_date));
                                            $model_purch_deposit_line->deposit_amount = (double)$deposit_amount;
                                            $model_purch_deposit_line->deposit_doc = $file;
                                            $model_purch_deposit_line->save(false);
                                        } else {
                                            Yii::$app->session->addFlash('error', 'ไม่สามารถบันทึกไฟล์ ' . $deposit_doc->name . ' ได้');
                                        }
                                    }

                                }
                            }
                        }

                        $transaction->commit();
                        Yii::$app->session->setFlash('success', 'สร้างใบสั่งซื้อเรียบร้อยแล้ว');
                        return $this->redirect(['view', 'id' => $model->id]);
                    }
                } catch (\Exception $e) {
                    $transaction->rollBack();
                    Yii::$app->session->setFlash('error', 'เกิดข้อผิดพลาด: ' . $e->getMessage());
                }
            }
        }

        return $this->render('create', [
            'model' => $model,
        ]);
    }

    /**
     * Updates an existing Purch model.
     * If update is successful, the browser will be redirected to the 'view' page.
     * @param int $id ID
     * @return mixed
     * @throws NotFoundHttpException if the model cannot be found
     */
    public function actionUpdate($id)
    {
        $model = $this->findModel($id);
        
        if ($model->approve_status == \backend\models\Purch::APPROVE_STATUS_REJECTED && !\backend\models\User::isUserAdmin()) {
            Yii::$app->session->setFlash('error', 'ไม่อนุญาตให้แก้ไขใบสั่งซื้อที่ถูกไม่อนุมัติแล้ว');
            return $this->redirect(['view', 'id' => $model->id]);
        }

        // Load existing purch lines
        $model->purchLines = $model->getPurchLines()->all();
        if (empty($model->purchLines)) {
            $model->purchLines = [new PurchLine()];
        }

        $model_deposit_all = \backend\models\PurchDeposit::find()->where(['purch_id' => $id])->one();
        $model_deposit_line_all = null;
        if ($model_deposit_all) {
            $model_deposit_line_all = \backend\models\PurchDepositLine::find()->where(['purch_deposit_id' => $model_deposit_all->id])->one();
        }

        $model_purch_vendor_bill = \common\models\PurchVendorBill::find()->where(['purch_id' => $id])->one();

        // ดึงข้อมูล Payment Lines ที่เกี่ยวข้องกับ Purch นี้
        $paymentLines = null;
//        $model_pay = \backend\models\PurchPayment::find()->where(['purch_id' => $id])->one();
//        if($model_pay){
//            $paymentLines = \backend\models\PurchPaymentLine::find()
//                ->where(['purch_payment_id' => $model_pay->id])
//                ->orderBy(['created_at' => SORT_DESC])
//                ->all();
//        }


        if ($model->load(Yii::$app->request->post())) {
            $currentUser = !Yii::$app->user->isGuest ? Yii::$app->user->identity->username : '';
            $isApprovedPO = ($model->approve_status == Purch::APPROVE_STATUS_APPROVED && $currentUser !== 'mcoadmin');

            $custom_vat_amount = \Yii::$app->request->post('purch_vat_amount');
            $customer_tax_amount = \Yii::$app->request->post('purch_tax_amount');
            $deposit_date = \Yii::$app->request->post('deposit_date');
            $receive_date = \Yii::$app->request->post('deposit_receive_date');
            $deposit_amount = \Yii::$app->request->post('deposit_amount');
            $deposit_doc = UploadedFile::getInstanceByName('deposit_doc');

            $purch_vendor_bill_date = \Yii::$app->request->post('purch_vendor_bill_date');
            $purch_bill_date = \Yii::$app->request->post('purch_bill_date');
            $purch_vendor_bill_doc = UploadedFile::getInstanceByName('purch_vendor_bill_doc');

            // กรณี PO ได้รับการอนุมัติแล้ว: อนุญาตให้อัปเดตเฉพาะส่วนวางบิล Vendor และรับมัดจำคืนได้ โดยไม่แก้ไขรายการสินค้าและยอดเงิน
            if ($isApprovedPO) {
                $transaction = Yii::$app->db->beginTransaction();
                try {
                    // 1. จัดการรับมัดจำคืน (Deposit receive return)
                    if ($model->is_deposit == 1) {
                        $model_purch_deposit = \backend\models\PurchDeposit::find()->where(['purch_id' => $model->id])->one();
                        if ($model_purch_deposit) {
                            $model_purch_deposit_line = \backend\models\PurchDepositLine::find()->where(['purch_deposit_id' => $model_purch_deposit->id])->one();
                            if ($model_purch_deposit_line) {
                                if ($receive_date) {
                                    $model_purch_deposit_line->receive_date = date('Y-m-d H:i:s', strtotime($receive_date));
                                }
                                $deposit_receive_doc = UploadedFile::getInstanceByName('deposit_receive_doc');
                                if (!empty($deposit_receive_doc)) {
                                    $uploadPathPurch = 'uploads/purch_doc/';
                                    if (!file_exists($uploadPathPurch)) {
                                        \yii\helpers\FileHelper::createDirectory($uploadPathPurch, 0777, true);
                                    }
                                    $file_receive = 'purch_deposit_return_' . time() . '_' . ($deposit_receive_doc->getExtension());
                                    if ($deposit_receive_doc->saveAs($uploadPathPurch . $file_receive)) {
                                        $model_purch_deposit_line->receive_doc = $file_receive;
                                    }
                                }
                                $model_purch_deposit_line->save(false);
                            }
                        }
                    }

                    // 2. จัดการข้อมูลวางบิล Vendor (Vendor bill date, appointment date, and attachment)
                    if ($purch_bill_date != null || $purch_vendor_bill_date != null || !empty($purch_vendor_bill_doc)) {
                        $uploadPathPurch = 'uploads/purch_doc/';
                        if (!file_exists($uploadPathPurch)) {
                            \yii\helpers\FileHelper::createDirectory($uploadPathPurch, 0777, true);
                        }

                        $model_vendor_bill = \common\models\PurchVendorBill::find()->where(['purch_id' => $id])->one();
                        if (!$model_vendor_bill) {
                            $model_vendor_bill = new \common\models\PurchVendorBill();
                            $model_vendor_bill->purch_id = $id;
                        }

                        if ($purch_bill_date != null) {
                            $model_vendor_bill->bill_date = date('Y-m-d', strtotime($purch_bill_date));
                        }
                        if ($purch_vendor_bill_date != null) {
                            $model_vendor_bill->appoinment_date = date('Y-m-d', strtotime($purch_vendor_bill_date));
                        }

                        if (!empty($purch_vendor_bill_doc)) {
                            $file = 'purch_vendor_bill_' . time() . '_' . ($purch_vendor_bill_doc->getExtension());
                            if ($purch_vendor_bill_doc->saveAs($uploadPathPurch . $file)) {
                                if (!empty($model_vendor_bill->bill_doc) && file_exists($uploadPathPurch . $model_vendor_bill->bill_doc)) {
                                    unlink($uploadPathPurch . $model_vendor_bill->bill_doc);
                                }
                                $model_vendor_bill->bill_doc = $file;
                            }
                        }
                        $model_vendor_bill->save(false);
                    }

                    $transaction->commit();
                    Yii::$app->session->setFlash('success', 'บันทึกข้อมูลวางบิลและเอกสารเรียบร้อยแล้ว');
                    return $this->redirect(['view', 'id' => $model->id]);
                } catch (\Exception $e) {
                    $transaction->rollBack();
                    Yii::$app->session->setFlash('error', 'เกิดข้อผิดพลาดในการบันทึก: ' . $e->getMessage());
                    return $this->redirect(['update', 'id' => $model->id]);
                }
            }

            $purchLines = [];
            $valid = $model->validate();

            if (isset($_POST['PurchLine'])) {
                foreach ($_POST['PurchLine'] as $index => $purchLineData) {
                    if (isset($purchLineData['id']) && !empty($purchLineData['id'])) {
                        // Update existing line
                        $purchLine = PurchLine::findOne($purchLineData['id']);
                        if (!$purchLine) {
                            $purchLine = new PurchLine();
                        }
                    } else {
                        // Create new line
                        $purchLine = new PurchLine();
                    }
                    $purchLine->load($purchLineData, '');
                    $purchLine->status = 1;
                    $purchLines[] = $purchLine;
                    $valid = $purchLine->validate() && $valid;
                }
            }

            if ($valid) {
                $transaction = Yii::$app->db->beginTransaction();
                try {
                    $is_revise = \Yii::$app->request->post('save_revise') == '1';
                    if ($is_revise) {
                        // Create snapshot of OLD data before saving new data
                        $oldModel = $this->findModel($id);
                        \backend\models\DocumentRevision::createPurchRevision($oldModel);
                        $model->rev = (int)$model->rev + 1;
                    }

                    if ($model->approve_status == Purch::APPROVE_STATUS_RETURNED) {
                        $model->approve_status = Purch::APPROVE_STATUS_PENDING;
                    }

                    if ($model->save()) {
                        $totalAmount = 0;
                        $discountAmount = 0;
                        $vatAmount = 0;
                        $netAmount = 0;
                        $tax_amount = 0;
                        // Delete existing lines that are not in the new list
                        $existingLineIds = [];
                        foreach ($purchLines as $purchLine) {
                            if (!$purchLine->isNewRecord) {
                                $existingLineIds[] = $purchLine->id;
                            }
                        }

                        PurchLine::deleteAll([
                            'and',
                            ['purch_id' => $model->id],
                            ['not in', 'id', $existingLineIds]
                        ]);

                        // Save purch lines
                        $rate = \backend\models\StockSum::getEffectiveExchangeRate($model->currency_id, $model->exchange_rate, $model->currency_rate);
                        foreach ($purchLines as $purchLine) {
                            $purchLine->purch_id = $model->id;
                            $purchLine->value_amount = ($purchLine->qty * $purchLine->line_price) * $rate;
                            if (!$purchLine->save()) {
                                throw new \Exception('Failed to save purch line');
                            }
                            // คำนวณยอดรวมจากแต่ละรายการ
                            $lineTotal = $purchLine->qty * $purchLine->line_price;
                            $totalAmount += $lineTotal;
                        }

                        // คำนวณส่วนลด (สมมติว่ามีฟิลด์ discount_percent ใน model)
                        if (isset($model->discount_per) && $model->discount_per > 0) {
                            $discountAmount = ($totalAmount * $model->discount_per) / 100;
                        }
                        if (isset($model->discount_amount) && $model->discount_amount > 0.00) {
                            $discountAmount += $model->discount_amount;
                        }

                        // คำนวณยอดหลังหักส่วนลด
                        $afterDiscountAmount = $totalAmount - $discountAmount;

                        // คำนวณ VAT (สมมติว่ามีฟิลด์ vat_percent ใน model หรือใช้ VAT 7%)
                        $vatPercent = (isset($model->vat_percent) && $model->vat_percent > 0) ? $model->vat_percent : 7;
                        if ((int)$model->is_vat === 1) {
                            $model->vat_percent = $vatPercent;
                            if ($custom_vat_amount !== null && $custom_vat_amount !== '' && (float)$custom_vat_amount > 0) {
                                $vatAmount = (float)$custom_vat_amount;
                            } else {
                                $vatAmount = ($afterDiscountAmount * $vatPercent) / 100;
                            }
                        } else {
                            $model->vat_percent = 0;
                            $vatAmount = 0;
                        }

                        // คำนวน WHT
                        $tax_amount = 0;
                        if ((float)$model->whd_tax_per > 0) {
                            if ($customer_tax_amount !== null && $customer_tax_amount !== '' && (float)$customer_tax_amount > 0) {
                                $tax_amount = (float)$customer_tax_amount;
                            } else {
                                $tax_amount = ($afterDiscountAmount * (float)$model->whd_tax_per) / 100;
                            }
                        } else {
                            if ($customer_tax_amount !== null && $customer_tax_amount !== '' && (float)$customer_tax_amount > 0) {
                                $tax_amount = (float)$customer_tax_amount;
                            }
                        }

                        // คำนวณยอดสุทธิ
                        $netAmount = $afterDiscountAmount + $vatAmount - $tax_amount;


                        $model->total_amount = $totalAmount; // sub total
                        $model->discount_total_amount = $discountAmount;
                        $model->vat_amount = $vatAmount;
                        $model->whd_tax_amount = $tax_amount;
                        $model->net_amount = $netAmount;
                        $rate = \backend\models\StockSum::getEffectiveExchangeRate($model->currency_id, $model->exchange_rate, $model->currency_rate);
                        $model->currency_rate = $rate;
                        $model->value_amount = round($netAmount * $rate, 2);
                        $model->total_text = PurchReq::numtothai($netAmount);
                        if (!$model->save()) {
                            throw new \Exception('Failed to update total amount');
                        }

                        $uploadPathPurch = 'uploads/purch_doc/';
                        if (!file_exists($uploadPathPurch)) {
                            \yii\helpers\FileHelper::createDirectory($uploadPathPurch, 0777, true);
                        }

                        // บันทึกไฟล์เอกสารแนบตอนอัปเดต (หากมีแนบมาพร้อมฟอร์ม)
                        $uploaded_ack = UploadedFile::getInstancesByName('file_acknowledge_doc');
                        $uploaded_inv = UploadedFile::getInstancesByName('file_invoice_doc');
                        $uploaded_slp = UploadedFile::getInstancesByName('file_slip_doc');
                        $uploaded_gen = UploadedFile::getInstancesByName('file_doc');

                        if (!empty($uploaded_ack)) {
                            $loop = 0;
                            foreach ($uploaded_ack as $file) {
                                $upfiles = "purch_" . time() . "_" . $loop . "." . $file->getExtension();
                                if ($file->saveAs($uploadPathPurch . $upfiles)) {
                                    $model_doc = new \common\models\PurchDoc();
                                    $model_doc->purch_id = $model->id;
                                    $model_doc->doc_name = $upfiles;
                                    $model_doc->doc_type_id = 1;
                                    $model_doc->created_by = \Yii::$app->user->id;
                                    $model_doc->created_at = time();
                                    $model_doc->save(false);
                                }
                                $loop++;
                            }
                        }
                        if (!empty($uploaded_inv)) {
                            $loop = 0;
                            foreach ($uploaded_inv as $file) {
                                $upfiles = "purch_" . time() . "_" . $loop . "." . $file->getExtension();
                                if ($file->saveAs($uploadPathPurch . $upfiles)) {
                                    $model_doc = new \common\models\PurchDoc();
                                    $model_doc->purch_id = $model->id;
                                    $model_doc->doc_name = $upfiles;
                                    $model_doc->doc_type_id = 2;
                                    $model_doc->created_by = \Yii::$app->user->id;
                                    $model_doc->created_at = time();
                                    $model_doc->save(false);
                                }
                                $loop++;
                            }
                        }
                        if (!empty($uploaded_slp)) {
                            $loop = 0;
                            foreach ($uploaded_slp as $file) {
                                $upfiles = "purch_" . time() . "_" . $loop . "." . $file->getExtension();
                                if ($file->saveAs($uploadPathPurch . $upfiles)) {
                                    $model_doc = new \common\models\PurchDoc();
                                    $model_doc->purch_id = $model->id;
                                    $model_doc->doc_name = $upfiles;
                                    $model_doc->doc_type_id = 3;
                                    $model_doc->created_by = \Yii::$app->user->id;
                                    $model_doc->created_at = time();
                                    $model_doc->save(false);
                                }
                                $loop++;
                            }
                        }
                        if (!empty($uploaded_gen)) {
                            $loop = 0;
                            foreach ($uploaded_gen as $file) {
                                $upfiles = "purch_" . time() . "_" . $loop . "." . $file->getExtension();
                                if ($file->saveAs($uploadPathPurch . $upfiles)) {
                                    $model_doc = new \common\models\PurchDoc();
                                    $model_doc->purch_id = $model->id;
                                    $model_doc->doc_name = $upfiles;
                                    $model_doc->doc_type_id = 1;
                                    $model_doc->created_by = \Yii::$app->user->id;
                                    $model_doc->created_at = time();
                                    $model_doc->save(false);
                                }
                                $loop++;
                            }
                        }

                        if ($model->is_deposit == 1) { // มีมัดจำ
                            if ($deposit_amount > 0) {
                                $model_purch_deposit = \backend\models\PurchDeposit::find()->where(['purch_id' => $model->id])->one();
                                if (!$model_purch_deposit) {
                                    $model_purch_deposit = new \backend\models\PurchDeposit();
                                    $model_purch_deposit->purch_id = $model->id;
                                    $model_purch_deposit->created_by = \Yii::$app->user->id;
                                    $model_purch_deposit->created_at = time();
                                }
                                $model_purch_deposit->trans_date = date('Y-m-d H:i:s', strtotime($deposit_date));
                                $model_purch_deposit->status = 0;

                                if ($model_purch_deposit->save(false)) {
                                    $model_purch_deposit_line = \backend\models\PurchDepositLine::find()->where(['purch_deposit_id' => $model_purch_deposit->id])->one();
                                    if (!$model_purch_deposit_line) {
                                        $model_purch_deposit_line = new \backend\models\PurchDepositLine();
                                        $model_purch_deposit_line->purch_deposit_id = $model_purch_deposit->id;
                                    }
                                    
                                    $model_purch_deposit_line->deposit_date = date('Y-m-d H:i:s', strtotime($deposit_date));
                                    $model_purch_deposit_line->deposit_amount = (double)$deposit_amount;

                                    if (!empty($deposit_doc)) {
                                        $file = 'purch_deposit_' . time() . '_' . ($deposit_doc->getExtension());
                                        if ($deposit_doc->saveAs('uploads/purch_doc/' . $file)) {
                                            $model_purch_deposit_line->deposit_doc = $file;
                                        } else {
                                            Yii::$app->session->addFlash('error', 'ไม่สามารถบันทึกไฟล์ ' . $deposit_doc->name . ' ได้');
                                        }
                                    }

                                    if ($receive_date) {
                                        $model_purch_deposit_line->receive_date = date('Y-m-d H:i:s', strtotime($receive_date));
                                    }

                                    $deposit_receive_doc = UploadedFile::getInstanceByName('deposit_receive_doc');
                                    if (!empty($deposit_receive_doc)) {
                                        $file_receive = 'purch_deposit_return_' . time() . '_' . ($deposit_receive_doc->getExtension());
                                        if ($deposit_receive_doc->saveAs('uploads/purch_doc/' . $file_receive)) {
                                            $model_purch_deposit_line->receive_doc = $file_receive;
                                        } else {
                                            Yii::$app->session->addFlash('error', 'ไม่สามารถบันทึกไฟล์ ' . $deposit_receive_doc->name . ' ได้');
                                        }
                                    }

                                    $model_purch_deposit_line->save(false);
                                }
                            }
                        } else { // ไม่มีมัดจำให้เคลียร์
                            $model_deposit = \backend\models\PurchDeposit::find()->where(['purch_id' => $id])->one();
                            if ($model_deposit) {
                                $model_deposit_line = \backend\models\PurchDepositLine::find()->where(['purch_deposit_id' => $model_deposit->id])->all();
                                if (!empty($model_deposit_line)) {
                                    foreach ($model_deposit_line as $model_deposit_line) {
                                        if (file_exists('uploads/purch_doc/' . $model_deposit_line->deposit_doc)) {
                                            unlink('uploads/purch_doc/' . $model_deposit_line->deposit_doc);
                                        }
                                        $model_deposit_line->delete();
                                    }
                                }
                                $model_deposit->delete();
                            }
                        }

                        if ($purch_bill_date != null && $purch_vendor_bill_date != null) {
                            if (!empty($purch_vendor_bill_doc)) {
                                if (!empty($purch_vendor_bill_doc)) {
                                    $file = 'purch_vendor_bill_' . time() . '_' . ($purch_vendor_bill_doc->getExtension());
                                    if ($purch_vendor_bill_doc->saveAs('uploads/purch_doc/' . $file)) {
                                        $model_vendor_bill = \common\models\PurchVendorBill::find()->where(['purch_id' => $id])->one();
                                        if ($model_vendor_bill) {
                                            if (!empty($model_vendor_bill->bill_doc) && file_exists('uploads/purch_doc/' . $model_vendor_bill->bill_doc)) {
                                                unlink('uploads/purch_doc/' . $model_vendor_bill->bill_doc);
                                            }
                                            $model_vendor_bill->bill_date = date('Y-m-d', strtotime($purch_bill_date));
                                            $model_vendor_bill->appoinment_date = date('Y-m-d', strtotime($purch_vendor_bill_date));
                                            $model_vendor_bill->bill_doc = $file;
                                            $model_vendor_bill->save(false);
                                        } else {
                                            $model_vendor_bill = new \common\models\PurchVendorBill();
                                            $model_vendor_bill->purch_id = $id;
                                            $model_vendor_bill->bill_date = date('Y-m-d', strtotime($purch_bill_date));
                                            $model_vendor_bill->appoinment_date = date('Y-m-d', strtotime($purch_vendor_bill_date));
                                            $model_vendor_bill->bill_doc = $file;
                                            $model_vendor_bill->save(false);
                                        }
                                    } else {
                                        Yii::$app->session->addFlash('error', 'ไม่สามารถบันทึกไฟล์ ' . $purch_vendor_bill_doc->name . ' ได้');
                                    }
                                }
                            }
                        }

                        // ซิงค์ราคาเงินบาท (THB) ไปยังรายการรับเข้าสต็อกที่อ้างอิง PO นี้ (ถ้ามี)
                        \backend\models\StockSum::syncReceivePricesForDocument(\backend\models\JournalTrans::TRANS_TYPE_PO_RECEIVE, $model->id);

                        $transaction->commit();
                        Yii::$app->session->setFlash('success', 'แก้ไขข้อมูลเรียบร้อยแล้ว');
                        return $this->redirect(['view', 'id' => $model->id]);
                    }
                } catch (\Exception $e) {
                    $transaction->rollBack();
                    Yii::$app->session->setFlash('error', 'เกิดข้อผิดพลาด: ' . $e->getMessage());
                }
            } else {
                Yii::$app->session->setFlash('error', 'เกิดข้อผิดพลาด');
            }
        }

        return $this->render('update', [
            'model' => $model,
            'paymentLines' => $paymentLines,
            'model_deposit_all' => $model_deposit_all,
            'model_deposit_line_all' => $model_deposit_line_all,
            'model_purch_vendor_bill' => $model_purch_vendor_bill
        ]);
    }

    public function calculateTotalAmount($id, $lines)
    {
        $total = 0;
        $discount = 0;
        $vat_amount = 0;

        $model = $this->findModel($id);

        foreach ($lines as $line) {
            $total += $line->line_total;
        }

        if ($model->discount_per > 0) {
            $discount = $total * ($model->discount_per / 100);
        }
        if ($model->discount_amount > 0) {
            $discount += $model->discount_amount;
        }
        if ($model->is_vat == 1) {
            $vat_amount = $total * 0.07;
        }

        $total -= $discount;
        $total += $vat_amount;

        return $total;
    }

    public function calculateTotalAmount2($lines)
    {
        $total = 0;
        foreach ($lines as $line) {
            $total += $line->line_total;
        }
        return $total;
    }

    public function actionExportExpress()
    {
        $searchModel = new PurchSearch();
        $queryParams = Yii::$app->request->queryParams;
        $postParams = Yii::$app->request->post();

        // Ensure date_from and date_to from POST are also captured
        if (!isset($queryParams['date_from']) && Yii::$app->request->post('date_from')) {
            $queryParams['date_from'] = Yii::$app->request->post('date_from');
        }
        if (!isset($queryParams['date_to']) && Yii::$app->request->post('date_to')) {
            $queryParams['date_to'] = Yii::$app->request->post('date_to');
        }

        $dataProvider = $searchModel->search($queryParams);
        $query = $dataProvider->query;

        // Capture vendor_id from GET or POST (direct or nested inside PurchSearch)
        $vendor_id = Yii::$app->request->get('vendor_id') ?: Yii::$app->request->post('vendor_id');
        if (!$vendor_id && isset($queryParams['PurchSearch']['vendor_id'])) {
            $vendor_id = $queryParams['PurchSearch']['vendor_id'];
        }
        if (!$vendor_id && isset($postParams['PurchSearch']['vendor_id'])) {
            $vendor_id = $postParams['PurchSearch']['vendor_id'];
        }
        
        if ($vendor_id) {
            $query->andFilterWhere(['p.vendor_id' => $vendor_id]);
        }

        // Apply company isolation filter if not already covered
        $company_id = Yii::$app->session->get('company_id');
        if ($company_id && $company_id != 100) {
            $query->andFilterWhere(['p.company_id' => $company_id]);
        }

        // Force order and load relations
        $query->with(['vendor', 'purchLines'])
            ->orderBy(['p.purch_date' => SORT_ASC, 'p.purch_no' => SORT_ASC]);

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

        // Set Thai Labels (Row 2)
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

        // Set Comments/Constraints (Row 3)
        $constraints = [
            'ห้ามเกิน 4 ตัว', 'ห้ามเกิน 30 ตัว', 'DD/MM/YYYY', 'ห้ามเกิน 10 ตัว ห้ามเว้นวรรค,ห้ามใช้เครื่องหมาย /,",\' **กรณีรหัสเป็นภาษาอังกฤษ จะต้องใช้อักษรตัวใหญ่', 'ห้ามเกิน 60 ตัว **ห้ามใส่เครื่องหมาย " ', 'ห้ามเกิน 20 ตัว ห้ามเว้นวรรค,ห้ามใช้เครื่องหมาย /,",\'', 'ห้ามเกิน 50 ตัว **ห้ามใส่เครื่องหมาย "',
            'ตัวเลข', 'ตัวเลข', 'ห้ามเกิน 10 ตัว', 'ตัวเลข', 'ห้ามเกิน 3 ตัว', 'DD/MM/YYYY', 'ห้ามเกิน 15 ตัว',
            'ห้ามเกิน 10 ตัว', 'ห้ามเกิน 50 ตัว', 'ห้ามเกิน 50 ตัว', 'ห้ามเกิน 30 ตัว', 'ห้ามเกิน 5 ตัว', 'ห้ามเกิน 50 ตัว', 'สำนักงานใหญ่ กรอก 0 สาขา เช่น สาขาที่ 00011 ให้กรอก 11 เท่านั้น',
            'ห้ามเกิน 15 ตัว', 'DD/MM/YYYY', 'MM/YYYY', 'ถ้ายื่นเพิ่มเติม กรอก Y , ถ้าไม่ยื่นเพิ่มเติม ปล่อยว่าง'
        ];
        $colIndex = 1;
        foreach ($constraints as $constraint) {
            $sheet->setCellValueByColumnAndRow($colIndex, 3, $constraint);
            $sheet->getStyleByColumnAndRow($colIndex, 3)->getFont()->getColor()->setARGB('FFFF0000');
            $colIndex++;
        }

        // Row 6 Message
        $sheet->mergeCells('A6:Y6');
        $sheet->setCellValue('A6', 'ถ้าใส่ข้อมูลครบแล้วให้ลบบรรทัดที่ 2 ถึง บรรทัดที่ 6 ออก แล้วนำไฟล์นี้ไปใช้ใน EXPRESS PLATFORM');
        $sheet->getStyle('A6')->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setARGB('FFFFFF00');
        $sheet->getStyle('A6')->getFont()->setBold(true);

        $row = 7;
        foreach ($models as $model) {
            // Find department from related PR if possible
            $depcod = '';
            $purchReq = $model->getPurchReqs()->one();
            if ($purchReq && $purchReq->req_for_dep_id) {
                $dep = \backend\models\Department::findOne($purchReq->req_for_dep_id);
                $depcod = $dep ? mb_substr($dep->name, 0, 4) : '';
            }

            $details = $model->getPurchLines()->all();
            if ($details) {
                foreach ($details as $detail) {
                    $colIndex = 1;

                    // DEPCOD
                    $sheet->setCellValueByColumnAndRow($colIndex++, $row, $depcod);

                    // DOCNUM
                    $sheet->setCellValueByColumnAndRow($colIndex++, $row, mb_substr($model->purch_no ?? '', 0, 30));

                    // DOCDAT
                    if ($model->purch_date) {
                        try {
                            $excelDate = \PhpOffice\PhpSpreadsheet\Shared\Date::PHPToExcel(new \DateTime($model->purch_date));
                            $sheet->setCellValueByColumnAndRow($colIndex, $row, $excelDate);
                            $sheet->getStyleByColumnAndRow($colIndex, $row)->getNumberFormat()->setFormatCode('dd/mm/yyyy');
                        } catch (\Exception $e) {
                            $sheet->setCellValueByColumnAndRow($colIndex, $row, '');
                        }
                    } else {
                        $sheet->setCellValueByColumnAndRow($colIndex, $row, '');
                    }
                    $colIndex++;

                    // SUPCOD
                    $supcod = strtoupper(preg_replace('/[\s\/\x22\x27]/', '', $model->vendor ? $model->vendor->code : ''));
                    $sheet->setCellValueByColumnAndRow($colIndex++, $row, mb_substr($supcod, 0, 10));

                    // SUPNAM
                    $vendorName = $model->vendor_name;
                    if (empty($vendorName) && $model->vendor) {
                        $vendorName = $model->vendor->name;
                    }
                    $supnam = $vendorName ? str_replace('"', '', $vendorName) : '';
                    $sheet->setCellValueByColumnAndRow($colIndex++, $row, mb_substr($supnam, 0, 60));

                    // STKCOD
                    $productCode = $detail->getProductCode();
                    $stkcod = $productCode ? strtoupper(preg_replace('/[\s\/\x22\x27]/', '', $productCode)) : '';
                    $sheet->setCellValueByColumnAndRow($colIndex++, $row, mb_substr($stkcod, 0, 20));

                    // STKDES
                    $stkdes = $detail->product_name ? str_replace('"', '', $detail->product_name) : '';
                    $sheet->setCellValueByColumnAndRow($colIndex++, $row, mb_substr($stkdes, 0, 50));

                    // TRNQTY
                    $sheet->setCellValueByColumnAndRow($colIndex, $row, (float)($detail->qty ?? 0));
                    $sheet->getStyleByColumnAndRow($colIndex, $row)->getNumberFormat()->setFormatCode('#,##0.00');
                    $colIndex++;

                    // UNITPR
                    $sheet->setCellValueByColumnAndRow($colIndex, $row, (float)($detail->line_price ?? 0));
                    $sheet->getStyleByColumnAndRow($colIndex, $row)->getNumberFormat()->setFormatCode('#,##0.00');
                    $colIndex++;

                    // DISC (Line item discount - assume 0 if not present)
                    $sheet->setCellValueByColumnAndRow($colIndex++, $row, '');

                    // AMOUNT
                    $sheet->setCellValueByColumnAndRow($colIndex, $row, (float)($detail->line_total ?? 0));
                    $sheet->getStyleByColumnAndRow($colIndex, $row)->getNumberFormat()->setFormatCode('#,##0.00');
                    $colIndex++;

                    // PAYTRM
                    $sheet->setCellValueByColumnAndRow($colIndex++, $row, ''); // Purch model doesn't have paytrm

                    // DUEDAT
                    $sheet->setCellValueByColumnAndRow($colIndex++, $row, ''); // Purch model doesn't have duedat

                    // TAXID
                    $taxid = '';
                    if ($model->vendor && !empty($model->vendor->taxid)) {
                        $taxid = trim(preg_replace('/[^0-9]/', '', $model->vendor->taxid));
                        if ($taxid === '0000000000000' || $taxid === '0') {
                            $taxid = '';
                        }
                    }
                    $sheet->setCellValueExplicitByColumnAndRow(
                        $colIndex,
                        $row,
                        $taxid !== '' ? mb_substr($taxid, 0, 15) : '',
                        \PhpOffice\PhpSpreadsheet\Cell\DataType::TYPE_STRING
                    );
                    $colIndex++;

                    // DISCOUNT (Header discount)
                    $sheet->setCellValueByColumnAndRow($colIndex, $row, (float)($model->discount_total_amount ?? 0));
                    $sheet->getStyleByColumnAndRow($colIndex, $row)->getNumberFormat()->setFormatCode('#,##0.00');
                    $colIndex++;

                    // ADDR01-03
                    $addr1 = ''; $addr2 = ''; $addr3 = '';
                    if ($model->vendor) {
                        $addr1 = ($model->vendor->home_number ?? '') . ' ' . ($model->vendor->street ?? '');
                        $addr2 = ($model->vendor->district_name ?? '') . ' ' . ($model->vendor->city_name ?? '');
                        $addr3 = $model->vendor->province_name ?? '';
                    }
                    $sheet->setCellValueByColumnAndRow($colIndex++, $row, mb_substr($addr1, 0, 50));
                    $sheet->setCellValueByColumnAndRow($colIndex++, $row, mb_substr($addr2, 0, 50));
                    $sheet->setCellValueByColumnAndRow($colIndex++, $row, mb_substr($addr3, 0, 30));

                    // ZIPCOD
                    $zipcod = $model->vendor ? $model->vendor->zipcode : '';
                    $sheet->setCellValueByColumnAndRow($colIndex++, $row, mb_substr($zipcod ?? '', 0, 5));

                    // TELNUM
                    $telnum = $model->vendor ? $model->vendor->phone : '';
                    $sheet->setCellValueByColumnAndRow($colIndex++, $row, mb_substr($telnum ?? '', 0, 50));

                    // ORGNUM
                    $orgnum = '0';
                    if ($model->vendor && $model->vendor->branch_name) {
                        $orgnum = preg_replace('/[^0-9]/', '', $model->vendor->branch_name);
                        $orgnum = ltrim($orgnum, '0');
                        if ($orgnum == '') $orgnum = '0';
                    }
                    $sheet->setCellValueByColumnAndRow($colIndex++, $row, $orgnum);

                    // REFNUM (REF NO)
                    $sheet->setCellValueByColumnAndRow($colIndex++, $row, mb_substr($model->ref_no ?? '', 0, 15));

                    // VATDAT
                    if ($model->purch_date) {
                        try {
                            $excelDate = \PhpOffice\PhpSpreadsheet\Shared\Date::PHPToExcel(new \DateTime($model->purch_date));
                            $sheet->setCellValueByColumnAndRow($colIndex, $row, $excelDate);
                            $sheet->getStyleByColumnAndRow($colIndex, $row)->getNumberFormat()->setFormatCode('dd/mm/yyyy');
                        } catch (\Exception $e) {
                            $sheet->setCellValueByColumnAndRow($colIndex, $row, '');
                        }
                    } else {
                        $sheet->setCellValueByColumnAndRow($colIndex, $row, '');
                    }
                    $colIndex++;

                    // VATPRD
                    if ($model->purch_date) {
                        try {
                            $excelDate = \PhpOffice\PhpSpreadsheet\Shared\Date::PHPToExcel(new \DateTime($model->purch_date));
                            $sheet->setCellValueByColumnAndRow($colIndex, $row, $excelDate);
                            $sheet->getStyleByColumnAndRow($colIndex, $row)->getNumberFormat()->setFormatCode('mm/yyyy');
                        } catch (\Exception $e) {
                            $sheet->setCellValueByColumnAndRow($colIndex, $row, '');
                        }
                    } else {
                        $sheet->setCellValueByColumnAndRow($colIndex, $row, '');
                    }
                    $colIndex++;

                    // LATE
                    $sheet->setCellValueByColumnAndRow($colIndex++, $row, '');

                    $row++;
                }
            }
        }

        foreach (range(1, count($columns)) as $col) {
            $colLetter = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($col);
            $sheet->getColumnDimension($colLetter)->setAutoSize(true);
        }

        $filename = 'PURCH_EXPRESS_' . date('Ymd_His') . '.xlsx';

        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment;filename="' . $filename . '"');
        header('Cache-Control: max-age=0');

        $writer = new Xlsx($spreadsheet);
        $writer->save('php://output');
        exit;
    }


    /**
     * Deletes an existing Purch model.
     * If deletion is successful, the browser will be redirected to the 'index' page.
     * @param int $id ID
     * @return mixed
     * @throws NotFoundHttpException if the model cannot be found
     */
    public function actionDelete($id)
    {
        throw new ForbiddenHttpException('คุณไม่ได้รับอนุญาตให้ใช้ส่วนนี้ (purch/delete)');
    }

    /**
     * Get product info for AJAX
     */
//    public function actionGetProductInfo($id)
//    {
//        Yii::$app->response->format = Response::FORMAT_JSON;
//        return Product::getProductInfo($id);
//    }

    /**
     * Approve purchase order
     * @param int $id
     * @return Response
     * @throws NotFoundHttpException
     */
    public function actionApprove($id)
    {
        if (!\Yii::$app->user->can('purch/approve')) {
            throw new ForbiddenHttpException('คุณไม่ได้รับอนุญาตให้ใช้ส่วนนี้ (purch/approve)');
        }
        $model = $this->findModel($id);
        $model->approve_status = Purch::APPROVE_STATUS_APPROVED;
        $model->status = Purch::STATUS_ACTIVE;
        $model->approve_by = Yii::$app->user->id;
        $model->approve_date = date('Y-m-d H:i:s');

        if ($model->save(false)) {
            Yii::$app->session->setFlash('success', 'อนุมัติใบสั่งซื้อเรียบร้อยแล้ว');
        } else {
            Yii::$app->session->setFlash('error', 'ไม่สามารถอนุมัติใบสั่งซื้อได้');
        }

        return $this->redirect(['view', 'id' => $model->id]);
    }

    /**
     * Reject purchase order (ไม่อนุมัติเลย)
     * @param int $id
     * @return Response
     * @throws NotFoundHttpException
     */
    public function actionReject($id)
    {
        if (!\Yii::$app->user->can('purch/reject') && !\backend\models\User::isUserAdmin()) {
            throw new ForbiddenHttpException('คุณไม่ได้รับอนุญาตให้ใช้ส่วนนี้ (purch/reject)');
        }
        Purch::ensureRejectColumns();
        $model = $this->findModel($id);

        $rejectReason = trim(Yii::$app->request->post('reject_reason', ''));
        if (empty($rejectReason)) {
            Yii::$app->session->setFlash('error', 'กรุณาระบุเหตุผลที่ไม่อนุมัติ');
            return $this->redirect(['view', 'id' => $model->id]);
        }

        $model->approve_status = Purch::APPROVE_STATUS_REJECTED;
        $model->status = Purch::STATUS_CANCELLED;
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
                'ไม่อนุมัติใบสั่งซื้อ: ' . $rejectReason
            );
            Yii::$app->session->setFlash('success', 'ไม่อนุมัติใบสั่งซื้อเรียบร้อยแล้ว');
        } else {
            Yii::$app->session->setFlash('error', 'ไม่สามารถบันทึกการไม่อนุมัติใบสั่งซื้อได้');
        }

        return $this->redirect(['view', 'id' => $model->id]);
    }

    /**
     * Return purchase order for revision (ส่งกลับแก้ไข)
     * @param int $id
     * @return Response
     * @throws NotFoundHttpException
     */
    public function actionReturn($id)
    {
        if (!\Yii::$app->user->can('purch/reject') && !\backend\models\User::isUserAdmin()) {
            throw new ForbiddenHttpException('คุณไม่ได้รับอนุญาตให้ใช้ส่วนนี้ (purch/return)');
        }
        Purch::ensureRejectColumns();
        $model = $this->findModel($id);

        $rejectReason = trim(Yii::$app->request->post('reject_reason', ''));
        if (empty($rejectReason)) {
            Yii::$app->session->setFlash('error', 'กรุณาระบุรายละเอียดที่ต้องการให้ปรับหรือแก้ไข');
            return $this->redirect(['view', 'id' => $model->id]);
        }

        $model->approve_status = Purch::APPROVE_STATUS_RETURNED;
        $model->status = Purch::STATUS_ACTIVE;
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
                'ส่งกลับแก้ไขใบสั่งซื้อ: ' . $rejectReason
            );
            Yii::$app->session->setFlash('success', 'ส่งกลับเพื่อแก้ไขใบสั่งซื้อเรียบร้อยแล้ว');
        } else {
            Yii::$app->session->setFlash('error', 'ไม่สามารถส่งกลับเพื่อแก้ไขใบสั่งซื้อได้');
        }

        return $this->redirect(['view', 'id' => $model->id]);
    }

    public function actionCancel($id)
    {
        if (!Yii::$app->user->can('purch/cancel')) {
            throw new ForbiddenHttpException('คุณไม่ได้รับอนุญาตให้ใช้ส่วนนี้ (purch/cancel)');
        }
        $model = $this->findModel($id);
        $model->approve_status = Purch::STATUS_CANCELLED;
        $model->status = Purch::STATUS_CANCELLED;

        if ($model->save()) {
            Yii::$app->session->setFlash('success', 'ยกเลิกใบสั่งซื้อเรียบร้อยแล้ว');
        } else {
            Yii::$app->session->setFlash('error', 'ไม่สามารถยกเลิกใบสั่งซื้อซื้อได้');
        }

        return $this->redirect(['view', 'id' => $model->id]);
    }

    /**
     * Request recall for purchase order
     * @param int $id
     * @return Response
     */
    public function actionRequestRecall($id)
    {
        $model = $this->findModel($id);

        if ($model->approve_status != Purch::APPROVE_STATUS_APPROVED) {
            Yii::$app->session->setFlash('error', 'สามารถขอ Recall ได้เฉพาะใบสั่งซื้อที่ได้รับการอนุมัติแล้วเท่านั้น');
            return $this->redirect(['view', 'id' => $model->id]);
        }

        $reason = Yii::$app->request->post('recall_reason', '');
        if (empty(trim($reason))) {
            Yii::$app->session->setFlash('error', 'กรุณาระบุเหตุผลในการร้องขอ Recall เอกสาร');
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
                'ส่งคำร้องขอ Recall เอกสารใบสั่งซื้อ: ' . $model->recall_reason
            );
            Yii::$app->session->setFlash('success', 'ส่งคำร้องขอ Recall เอกสารเรียบร้อยแล้ว รอผู้อนุมัติตรวจสอบ');
        } else {
            Yii::$app->session->setFlash('error', 'ไม่สามารถส่งคำร้องขอ Recall ได้');
        }

        return $this->redirect(['view', 'id' => $model->id]);
    }

    /**
     * Approve recall for purchase order
     * @param int $id
     * @return Response
     */
    public function actionApproveRecall($id)
    {
        if (!Yii::$app->user->can('purch/approve') && !\backend\models\User::isUserAdmin()) {
            throw new ForbiddenHttpException('คุณไม่มีสิทธิ์ในการอนุมัติ Recall เอกสารใบสั่งซื้อ');
        }

        $model = $this->findModel($id);

        if ($model->is_recall != 1) {
            Yii::$app->session->setFlash('warning', 'รายการนี้ไม่ได้อยู่ในสถานะรออนุมัติ Recall');
            return $this->redirect(['view', 'id' => $model->id]);
        }

        $oldApproveBy = $model->approve_by;
        $oldApproveDate = $model->approve_date;
        $recallReason = $model->recall_reason;

        $model->approve_status = Purch::APPROVE_STATUS_PENDING;
        $model->approve_by = null;
        $model->approve_date = null;
        $model->is_recall = 0; // ปลดล็อค recall กลับสู่สถานะรออนุมัติและแก้ไขได้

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
                'อนุมัติการ Recall เอกสาร ดึงใบสั่งซื้อกลับมาสถานะรออนุมัติเพื่อให้อัปเดตได้'
            );
            Yii::$app->session->setFlash('success', 'อนุมัติการ Recall เอกสารเรียบร้อยแล้ว เอกสารถูกดึงกลับมาให้แก้ไขได้');
        } else {
            Yii::$app->session->setFlash('error', 'ไม่สามารถอนุมัติการ Recall ได้');
        }

        return $this->redirect(['view', 'id' => $model->id]);
    }

    /**
     * Reject recall for purchase order
     * @param int $id
     * @return Response
     */
    public function actionRejectRecall($id)
    {
        if (!Yii::$app->user->can('purch/approve') && !\backend\models\User::isUserAdmin()) {
            throw new ForbiddenHttpException('คุณไม่มีสิทธิ์ในการปฏิเสธ Recall เอกสารใบสั่งซื้อ');
        }

        $model = $this->findModel($id);

        if ($model->is_recall != 1) {
            Yii::$app->session->setFlash('warning', 'รายการนี้ไม่ได้อยู่ในสถานะรออนุมัติ Recall');
            return $this->redirect(['view', 'id' => $model->id]);
        }

        $rejectReason = Yii::$app->request->post('reject_reason', 'ไม่อนุมัติคำร้องขอ Recall');
        $model->is_recall = 0; // ยกเลิกคำขอ recall

        if ($model->save(false)) {
            \backend\models\ActionLogModel::logModelAction(
                'REJECT_RECALL',
                $model,
                [
                    'reject_reason' => $rejectReason,
                    'rejected_recall_by' => Yii::$app->user->id,
                ],
                \backend\models\ActionLogModel::STATUS_SUCCESS,
                'ปฏิเสธคำร้องขอ Recall เอกสาร: ' . $rejectReason
            );
            Yii::$app->session->setFlash('info', 'ปฏิเสธคำร้องขอ Recall เอกสารเรียบร้อยแล้ว');
        } else {
            Yii::$app->session->setFlash('error', 'เกิดข้อผิดพลาดในการปฏิเสธ Recall');
        }

        return $this->redirect(['view', 'id' => $model->id]);
    }

    /**
     * Finds the Purch model based on its primary key value.
     * If the model is not found, a 404 HTTP exception will be thrown.
     * @param int $id ID
     * @return Purch the loaded model
     * @throws NotFoundHttpException if the model cannot be found
     */
    protected function findModel($id)
    {
        if (($model = Purch::findOne($id)) !== null) {
            return $model;
        }

        throw new NotFoundHttpException('The requested page does not exist.');
    }

    public function actionReceive($id)
    {
        $purchModel = $this->findModel($id);

        // Check if PO is approved
        if ($purchModel->approve_status != Purch::APPROVE_STATUS_APPROVED) {
            \Yii::$app->session->setFlash('error', 'ไม่สามารถรับสินค้าได้ กรุณาอนุมัติใบสั่งซื้อก่อน');
            return $this->redirect(['view', 'id' => $purchModel->id]);
        }

        // Get PO lines with remaining quantities
        $poLines = $this->getPOLinesWithRemaining($purchModel->id);

        if (empty($poLines)) {
            \Yii::$app->session->setFlash('warning', 'สินค้าทั้งหมดได้รับเข้าครบแล้ว');
            return $this->redirect(['view', 'id' => $purchModel->id]);
        }

        if (\Yii::$app->request->isPost) {
            $receiveData = \Yii::$app->request->post('receive', []);
            $warehouseId = \Yii::$app->request->post('line_warehouse_id');
            $remark = \Yii::$app->request->post('remark', '');
            $checklistData = \Yii::$app->request->post('checklist', []);
            $uploaded = UploadedFile::getInstancesByName('file_doc');

            if (empty($warehouseId)) {
                \Yii::$app->session->setFlash('error', 'กรุณาเลือกคลังสินค้า');
            } else {
                // Process receive with checklist
                $result = $this->processReceiveWithChecklist($purchModel, $receiveData, $warehouseId, $remark, $checklistData);

                if ($result['success']) {
                    // Upload documents if any
                    if (!empty($uploaded)) {
                        $loop = 0;
                        foreach ($uploaded as $file) {
                            $upfiles = "purch_receive_" . time() . "_" . $loop . "." . $file->getExtension();
                            if ($file->saveAs('uploads/purch_receive_doc/' . $upfiles)) {
                                $model_doc = new \backend\models\PurchReceiveDoc();
                                $model_doc->purch_id = $id;
                                $model_doc->doc_name = $upfiles;
                                $model_doc->created_by = \Yii::$app->user->id;
                                $model_doc->created_at = time();
                                $model_doc->save(false);
                            }
                            $loop++;
                        }
                    }

                    \Yii::$app->session->setFlash('success', $result['message']);
                    return $this->redirect(['view', 'id' => $purchModel->id]);
                } else {
                    \Yii::$app->session->setFlash('error', $result['message']);
                }
            }
        }

        return $this->render('receive', [
            'purchModel' => $purchModel,
            'poLines' => $poLines,
            'warehouses' => \backend\models\Warehouse::getWarehouseList(),
        ]);
    }

    /**
     * Confirm Service Receipt (No Inventory Transaction)
     */
    public function actionConfirmServiceReceive($id)
    {
        $model = $this->findModel($id);

        if ($model->approve_status != Purch::APPROVE_STATUS_APPROVED) {
            \Yii::$app->session->setFlash('error', 'ใบสั่งซื้อยังไม่อนุมัติ');
            return $this->redirect(['view', 'id' => $id]);
        }

        if ($model->status == Purch::STATUS_COMPLETED) {
            \Yii::$app->session->setFlash('warning', 'ใบสั่งซื้อนี้เสร็จสมบูรณ์แล้ว');
            return $this->redirect(['view', 'id' => $id]);
        }

        // Update status to COMPLETED
        $model->status = Purch::STATUS_COMPLETED;
        if ($model->save()) {
            \Yii::$app->session->setFlash('success', 'ยืนยันการรับบริการเรียบร้อยแล้ว');
        } else {
            \Yii::$app->session->setFlash('error', 'ไม่สามารถบันทึกข้อมูลได้: ' . implode(', ', $model->getFirstErrors()));
        }

        return $this->redirect(['view', 'id' => $id]);
    }

    /**
     * Cancel PO receive
     * @param int $id Journal Trans ID
     * @return Response
     */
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

        $result = $this->processCancelReceive($journalTrans);

        if ($result['success']) {
            Yii::$app->session->setFlash('success', $result['message']);
        } else {
            Yii::$app->session->setFlash('error', $result['message']);
        }

        return $this->redirect(['view', 'id' => $journalTrans->trans_ref_id]);
    }

    /**
     * Get PO lines with remaining quantities
     */
    private function getPOLinesWithRemaining($purchId)
    {
        $sql = "
            SELECT 
                pl.*,
                p.product_type_id,
                p.name as master_name,
                p.description as master_description,
                COALESCE(received.total_received, 0) as total_received,
                (pl.qty - COALESCE(received.total_received, 0)) as remaining_qty
            FROM purch_line pl
            LEFT JOIN product p ON pl.product_id = p.id
            LEFT JOIN (
                SELECT 
                    product_id,
                    SUM(jtl.qty) as total_received
                FROM journal_trans_line jtl
                INNER JOIN journal_trans jt ON jtl.journal_trans_id = jt.id
                WHERE jt.trans_ref_id = :purchId 
                AND jt.trans_type_id = :transType 
                AND jt.po_rec_status = :status
                AND jt.company_id = :companyId
                GROUP BY product_id
            ) received ON pl.product_id = received.product_id
            WHERE pl.purch_id = :purchId 
            AND (pl.status = :lineStatus OR pl.status IS NULL)
            AND (pl.qty - COALESCE(received.total_received, 0)) > 0
        ";

        // Use session company_id or default to 1
        $companyId = \Yii::$app->session->get('company_id') ?: 1;

        return \Yii::$app->db->createCommand($sql, [
            ':purchId' => $purchId,
            ':transType' => \backend\models\JournalTrans::TRANS_TYPE_PO_RECEIVE,
            ':status' => 1,
            ':companyId' => $companyId,
            ':lineStatus' => \backend\models\PurchLine::STATUS_ACTIVE,
        ])->queryAll();
    }

    /**
     * Process receive with dynamic checklist
     */
    private function processReceiveWithChecklist($purchModel, $receiveData, $warehouseId, $remark, $checklistData)
    {
        \backend\models\JournalTransLine::ensureRemarkColumn();
        $transaction = \Yii::$app->db->beginTransaction();
        try {
            // Validate receive data
            $validItems = [];
            $totalQty = 0;

            foreach ($receiveData as $productId => $qty) {
                $qty = floatval($qty);
                if ($qty > 0) {
                    $validItems[$productId] = $qty;
                    $totalQty += $qty;
                }
            }

            if (empty($validItems)) {
                return ['success' => false, 'message' => 'กรุณาระบุจำนวนสินค้าที่ต้องการรับเข้า'];
            }

            // Create Journal Transaction
            $journalTrans = new \backend\models\JournalTrans();
            $journalTrans->trans_date = date('Y-m-d H:i:s');
            $journalTrans->trans_type_id = \backend\models\JournalTrans::TRANS_TYPE_PO_RECEIVE;
            $journalTrans->stock_type_id = \backend\models\JournalTrans::STOCK_TYPE_IN;
            $journalTrans->trans_ref_id = $purchModel->id;
            $journalTrans->warehouse_id = 0;
            $journalTrans->customer_name = $purchModel->vendor_name;
            $journalTrans->status = 0;
            $journalTrans->po_rec_status = 1;
            $journalTrans->qty = $totalQty;
            $journalTrans->remark = $remark;

            if (!$journalTrans->save()) {
                throw new \Exception('ไม่สามารถสร้าง Journal Transaction ได้: ' . implode(', ', $journalTrans->getFirstErrors()));
            }

            // Generate Lot No (Unique Lot per item line)
            $todayPrefix = date('ymd'); // YYMMDD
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
            // Process each item
            foreach ($validItems as $lineId => $qty) {
                $line_warehouse_id = $warehouseId[$loop_index];
                $loop_index++;

                // Get PO line info by ID
                $poLine = \backend\models\PurchLine::findOne($lineId);

                if (!$poLine || $poLine->purch_id != $purchModel->id) {
                    throw new \Exception("ไม่พบรายการสินค้าในใบสั่งซื้อ (Line ID: $lineId)");
                }

                $productId = $poLine->product_id;
                $productCode = '';
                if($productId){
                    $product = \backend\models\Product::findOne($productId);
                    if($product){
                        $productCode = $product->code;
                    }
                }

                $currentLotNo = $todayPrefix . sprintf('%04d', $nextSeq++);

                // Create Journal Transaction Line
                $journalTransLine = new \backend\models\JournalTransLine();
                $journalTransLine->journal_trans_id = $journalTrans->id;
                $journalTransLine->product_id = $productId;
                $journalTransLine->warehouse_id = $line_warehouse_id;
                $journalTransLine->qty = $qty;
                $journalTransLine->lot_no = $currentLotNo;
                $descSuffix = !empty($poLine->product_description) ? ' - ' . $poLine->product_description : '';
                $journalTransLine->remark = $poLine->product_name . $descSuffix . ' (' . $purchModel->purch_no . ')';
                // Set the purchase price from the PO line (converted to THB if non-THB with exchange rate)
                $poRate = \backend\models\StockSum::getEffectiveExchangeRate(
                    $purchModel->currency_id,
                    $purchModel->exchange_rate,
                    $purchModel->currency_rate
                );
                $unitPriceThb = round((float)$poLine->line_price * $poRate, 4);
                $journalTransLine->sale_price = $unitPriceThb;
                $journalTransLine->line_price = round($unitPriceThb * $qty, 2);
                // Save unit_id if available in PO line
                if(isset($poLine->unit_id)){
                     $journalTransLine->unit_id = $poLine->unit_id;
                }

                if (!$journalTransLine->save()) {
                    throw new \Exception('ไม่สามารถสร้าง Journal Transaction Line ได้: ' . implode(', ', $journalTransLine->getFirstErrors()));
                }
            }

            // Approve the transaction to update stock and create stock history records
            // This ensures logic is centralized and prevents double counting
            if (!$journalTrans->approve()) {
                 throw new \Exception('ไม่สามารถอนุมัติรายการสต็อกได้');
            }

            // Save Dynamic Checklist if data provided
            if (!empty($checklistData['checker_name']) || !empty($checklistData['check_date'])) {
                $checklist = new \backend\models\ReceivingChecklist();
                $checklist->purch_id = $purchModel->id;
                $checklist->journal_trans_id = $journalTrans->id;
                $checklist->check_date = $checklistData['check_date'] ?? date('Y-m-d');
                $checklist->checker_name = $checklistData['checker_name'] ?? '';

                // Save all checklist arrays
                $checklist->setGeneralConditionArray($checklistData['general_condition'] ?? []);
                $checklist->setCorrectItemsArray($checklistData['correct_items'] ?? []);
                $checklist->setCorrectQuantityArray($checklistData['correct_quantity'] ?? []);
                $checklist->setCorrectSpecArray($checklistData['correct_spec'] ?? []);
                $checklist->setHasCertificateArray($checklistData['has_certificate'] ?? []);
                $checklist->setHasManualArray($checklistData['has_manual'] ?? []);

                // Notes
                $checklist->notes = $checklistData['notes'] ?? '';

                if (!$checklist->save()) {
                    // Log error but don't fail the transaction
                    \Yii::error('ไม่สามารถบันทึก Checklist: ' . implode(', ', $checklist->getFirstErrors()));
                }
            }

            $transaction->commit();
            return [
                'success' => true,
                'message' => 'รับสินค้าเข้าคลังเรียบร้อยแล้ว เลขที่เอกสาร: ' . $journalTrans->journal_no
            ];

        } catch (\Exception $e) {
            $transaction->rollBack();
            return ['success' => false, 'message' => 'เกิดข้อผิดพลาด: ' . $e->getMessage()];
        }
    }

    /**
     * Process cancel receive
     */
    private function processCancelReceive($journalTrans)
    {
        try {
            if ($journalTrans->cancel()) {
                return [
                    'success' => true,
                    'message' => 'ยกเลิกการรับสินค้าเรียบร้อยแล้ว เลขที่เอกสาร: ' . $journalTrans->journal_no
                ];
            } else {
                return ['success' => false, 'message' => 'ไม่สามารถยกเลิกรายการได้'];
            }
        } catch (\Exception $e) {
            return ['success' => false, 'message' => 'เกิดข้อผิดพลาด: ' . $e->getMessage()];
        }
    }

    /**
     * Get receive history for PO
     * @param int $id
     * @return Response
     */
    public function actionReceiveHistory($id)
    {
        $purchModel = $this->findModel($id);

        $receiveHistory = \backend\models\JournalTrans::find()
            ->where([
                'trans_ref_id' => $id,
                'trans_type_id' => \backend\models\JournalTrans::TRANS_TYPE_PO_RECEIVE
            ])
            ->with(['journalTransLines', 'journalTransLines.product', 'journalTransLines.warehouse'])
            ->orderBy(['created_at' => SORT_DESC])
            ->all();

        return $this->render('receive-history', [
            'purchModel' => $purchModel,
            'receiveHistory' => $receiveHistory,
        ]);
    }

    public function actionGetProductInfo()
    {
        \Yii::$app->response->format = \yii\web\Response::FORMAT_JSON;

        $request = \Yii::$app->request;

        // ถ้าขอข้อมูลสินค้าทั้งหมดสำหรับ autocomplete
        if ($request->get('action') === 'get-all-products') {
            $companyId = \Yii::$app->session->get('company_id');
            $products = \backend\models\Product::getAllowedProducts($companyId)
                ->andWhere(['status' => 1])
                ->all();

            $result = [];
            foreach ($products as $product) {
                $result[] = [
                    'id' => $product->id,
                    'name' => $product->name,
                    'code' => $product->code ?? '',
                    'price' => $product->sale_price ?? 0,
                    'display' => $product->name,// $product->code . ($product->name ? ' (' . $product->name . ')' : '')
                ];
            }

            return $result;
        }

        // ถ้าขอข้อมูลสินค้าเฉพาะ ID (สำหรับการเลือกสินค้า)
        $id = $request->get('id');
        if ($id) {
            $product = \backend\models\Product::findOne($id);
            if ($product) {
                return [
                    'id' => $product->id,
                    'product_name' => $product->name,
                    'name' => $product->name,
                    'code' => $product->code ?? '',
                    'price' => $product->sale_price ?? 0,
                    'display' => $product->code . ($product->name ? ' (' . $product->name . ')' : '')
                ];
            }
        }

        return ['error' => 'Product not found'];
    }

    public function actionPrint($id, $format = 'html')
    {
        $purchase = Purch::findOne($id);

        if (!$purchase) {
            throw new \yii\web\NotFoundHttpException('The requested page does not exist.');
        }

        // ดึงข้อมูล purchase lines พร้อม product
        $purchaseLines = PurchLine::find()
            ->where(['purch_id' => $id])
            ->with('product')
            ->all();

        if ($format == 'pdf') {
            return $this->generatePdf($purchase, $purchaseLines);
        }

        // แสดงแบบ HTML
        $this->layout = '@backend/views/layouts/main_print';

        return $this->render('print', [
            'purchase' => $purchase,
            'purchaseLines' => $purchaseLines,
            'showButtons' => true,
        ]);
    }

    public function actionPrintForExport($id, $format = 'html')
    {
        $purchase = Purch::findOne($id);

        if (!$purchase) {
            throw new \yii\web\NotFoundHttpException('The requested page does not exist.');
        }

        // ดึงข้อมูล purchase lines พร้อม product
        $purchaseLines = PurchLine::find()
            ->where(['purch_id' => $id])
            ->with('product')
            ->all();

        if ($format == 'pdf') {
            return $this->generatePdf($purchase, $purchaseLines);
        }

        // แสดงแบบ HTML
        $this->layout = '@backend/views/layouts/main_print';

        return $this->render('print-for-export', [
            'purchase' => $purchase,
            'purchaseLines' => $purchaseLines,
            'showButtons' => true,
        ]);
    }


    public function actionPrintReceiveBill($id)
    {
        $model = \backend\models\JournalTrans::findOne($id);
        if (!$model) {
            throw new \yii\web\NotFoundHttpException('The requested page does not exist.');

        }
    }

    /**
     * Generate PDF
     */
    protected function generatePdf($purchase, $purchaseLines)
    {
        // Render HTML content
        $content = $this->renderPartial('print-pdf', [
            'purchase' => $purchase,
            'purchaseLines' => $purchaseLines,
            'showButtons' => false,
        ]);

        // Setup mPDF
        $mpdf = new Mpdf([
            'mode' => 'utf-8',
            'format' => 'A4',
            'margin_left' => 10,
            'margin_right' => 10,
            'margin_top' => 10,
            'margin_bottom' => 10,
            'margin_header' => 5,
            'margin_footer' => 5,
            'fontDir' => [Yii::getAlias('@backend') . '/web/fonts/'],
            'fontdata' => [
                'thsarabun' => [
                    'R' => 'THSarabunNew.ttf',
                    'B' => 'THSarabunNewBold.ttf',
                ],
            ],
            'default_font' => 'thsarabun',
            'default_font_size' => 14,
        ]);

        // Write HTML to PDF
        if ($purchase->status == Purch::STATUS_CANCELLED || $purchase->approve_status == Purch::STATUS_CANCELLED) {
            $mpdf->SetWatermarkText('CANCELLED');
            $mpdf->showWatermarkText = true;
            $mpdf->watermarkTextAlpha = 0.25;
        }
        $mpdf->WriteHTML($content);

        // Output PDF
        $filename = 'PO_' . $purchase->purch_no . '.pdf';
        $mpdf->Output($filename, 'I'); // I = inline, D = download

        exit;
    }

    public function actionPrintreceipt($id = null)
    {
        //$this->layout = 'print'; // Use a minimal print layout
        $model = \backend\models\Purch::findOne($id);
        $model_line = \backend\models\PurchLine::find()->where(['purch_id' => $model->id])->all();
//        $checklist = \backend\models\ReceivingChecklist::find()
//            ->where(['purch_id' => $id])
//            ->orderBy(['id' => SORT_DESC])
//            ->one();
        $this->layout = 'main_print';
        return $this->render('_printreceipt', [
            'model' => $model,
            'model_line' => $model_line,
          //  'checklist' => $checklist,
        ]);
    }

    // In your controller
    public function actionPrintTags()
    {
        $id = \Yii::$app->request->post('purch_id');
        if ($id) {
            $model = \backend\models\PurchLine::find()->where(['purch_id' => $id])->all();
            $selectedProducts = [];

            foreach ($model as $product) {
                // if (in_array($product['id'], $selectedIds)) {
                $selectedProducts[] = $product;
                // }
            }

            return $this->render('_print-tag', [
                'selectedProducts' => $selectedProducts,
            ]);
        }
    }

    public function actionGenerateTags()
    {
//        $productData = Yii::$app->request->post('products');
//        $printData = [];
//
//        if ($productData) {
//            foreach ($productData as $data) {
//                $product = json_decode($data['product'], true);
//                $copies = (int)$data['copies'];
//
//                for ($i = 0; $i < $copies; $i++) {
//                    $printData[] = $product;
//                }
//            }
//        }

        $printData = [];

        $id = \Yii::$app->request->post('purch_id');
        // $purch_no = \backend\models\Purch::findNo($id);
        $line_ref_po = \Yii::$app->request->post('line_ref_po');
        $line_description = \Yii::$app->request->post('line_description');
        $line_model = \Yii::$app->request->post('line_model');
        $line_brand = \Yii::$app->request->post('line_brand');
        $line_quantity = \Yii::$app->request->post('line_quantity');
        $line_copies = \Yii::$app->request->post('line_copies');
        $productData = [];
        for ($i = 0; $i < count($line_ref_po); $i++) {
            for ($j = 0; $j < $line_copies[$i]; $j++) {
                $productData[] = [
                    'ref_po' => $line_ref_po[$i],
                    'description' => $line_description[$i],
                    'model' => $line_model[$i],
                    'brand' => $line_brand[$i],
                    'quantity' => $line_quantity[$i],
                    'copies' => $line_copies[$i],
                ];

                $printData = $productData;
            }
//            $productData[] = [
//                'ref_po' => $line_ref_po[$i],
//                'description' => $line_description[$i],
//                'model' => $line_model[$i],
//                'brand' => $line_brand[$i],
//                'quantity' => $line_quantity[$i],
//                'copies' => $line_copies[$i],
//            ];
//            $printData = $productData;
        }

        // print_r($printData);return;

        $format = Yii::$app->request->get('format', 'html');

        if ($format === 'pdf') {
            $content = $this->renderPartial('_print-preview', ['printData' => $printData]);

            $pdf = new \kartik\mpdf\Pdf([
                'mode' => \kartik\mpdf\Pdf::MODE_UTF8,
                'format' => \kartik\mpdf\Pdf::FORMAT_A4,
                'orientation' => \kartik\mpdf\Pdf::ORIENT_PORTRAIT,
                'destination' => \kartik\mpdf\Pdf::DEST_BROWSER,
                'content' => $content,
                'cssFile' => '@frontend/web/css/print-tag.css',
                'options' => ['title' => 'Product Tags'],
                'methods' => [
                    'SetHeader' => ['Product Tags'],
                    'SetFooter' => ['{PAGENO}'],
                ]
            ]);

            return $pdf->render();
        } elseif ($format === 'excel') {
            return $this->exportExcel($printData);
        } else {
            return $this->renderPartial('_print-preview', ['printData' => $printData]);
        }
    }

    public function actionPrintDeliveryNote($id = null)
    {
        $this->layout = 'main_print'; // Use minimal print layout
        return $this->render('_printdeliverynote');
    }


    private function exportExcel($printData)
    {
        $objPHPExcel = new \PHPExcel();
        $sheet = $objPHPExcel->getActiveSheet();

        $row = 1;
        $col = 0;

        foreach ($printData as $index => $product) {
            if ($col >= 3) {
                $col = 0;
                $row += 5;
            }

            $startCol = $col * 3;

            $sheet->setCellValueByColumnAndRow($startCol, $row, 'Ref.Po: ' . $product['ref_po']);
            $sheet->setCellValueByColumnAndRow($startCol, $row + 1, 'Descrip: ' . $product['description']);
            $sheet->setCellValueByColumnAndRow($startCol, $row + 2, 'Model: ' . $product['model']);
            $sheet->setCellValueByColumnAndRow($startCol, $row + 3, 'Brand: ' . $product['brand']);
            $sheet->setCellValueByColumnAndRow($startCol, $row + 4, 'Q\'ty: ' . $product['quantity']);

            $col++;
        }

        header('Content-Type: application/vnd.ms-excel');
        header('Content-Disposition: attachment;filename="product_tags.xls"');
        header('Cache-Control: max-age=0');

        $objWriter = \PHPExcel_IOFactory::createWriter($objPHPExcel, 'Excel5');
        $objWriter->save('php://output');

        Yii::$app->end();
    }

    public function actionAddDocFile()
    {
        $id = \Yii::$app->request->post('id');
        $redirect_to = \Yii::$app->request->post('redirect_to', 'update');
        if ($id) {
            $uploaded = UploadedFile::getInstancesByName('file_doc');
            
            $uploadPathPurch = 'uploads/purch_doc/';
            if (!file_exists($uploadPathPurch)) {
                \yii\helpers\FileHelper::createDirectory($uploadPathPurch, 0777, true);
            }

            if (!empty($uploaded)) {
                $loop = 0;
                foreach ($uploaded as $file) {
                    $upfiles = "purch_" . time() . "_" . $loop . "." . $file->getExtension();
                    if ($file->saveAs('uploads/purch_doc/' . $upfiles)) {
                        $model_doc = new \common\models\PurchDoc();
                        $model_doc->purch_id = $id;
                        $model_doc->doc_name = $upfiles;
                        $model_doc->created_by = \Yii::$app->user->id;
                        $model_doc->created_at = time();
                        $model_doc->save(false);
                    } else {
                        Yii::$app->session->addFlash('error', 'ไม่สามารถบันทึกไฟล์ ' . $file->name . ' ได้');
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

    public function actionDeleteDocFile()
    {
        $id = \Yii::$app->request->post('id');
        $doc_delete_list = trim(\Yii::$app->request->post('doc_delete_list'));
        $redirect_to = \Yii::$app->request->post('redirect_to', 'update');
        if ($id) {
            $model_doc = \common\models\PurchDoc::find()->where(['purch_id' => $id, 'doc_name' => trim($doc_delete_list)])->one();
            if ($model_doc) {
                if ($model_doc->delete()) {
                    if (file_exists('uploads/purch_doc/' . $model_doc->doc_name)) {
                        unlink('uploads/purch_doc/' . $model_doc->doc_name);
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

    public function actionAddDocFileNew()
    {
        // upload
        $id = \Yii::$app->request->post('id');
        $doc_type_id = \Yii::$app->request->post('doc_type_id', 3);
        $other_doc_name = trim((string)\Yii::$app->request->post('other_doc_name', ''));
        $redirect_to = \Yii::$app->request->post('redirect_to', 'update');
        $uploaded = UploadedFile::getInstancesByName('file_doc');
        $uploaded1 = [];
        $uploaded2 = [];
        if($id){
            // ตรวจสอบให้มีคอลัมน์ description ใน purch_doc สำหรับเก็บชื่อเอกสาร "อื่นๆ"
            try {
                $schema = \Yii::$app->db->getTableSchema('purch_doc', true);
                if ($schema && !isset($schema->columns['description'])) {
                    \Yii::$app->db->createCommand("ALTER TABLE `purch_doc` ADD COLUMN `description` VARCHAR(255) NULL AFTER `doc_type_id`")->execute();
                    \Yii::$app->db->schema->refreshTableSchema('purch_doc');
                }
            } catch (\Throwable $e) {
                \Yii::error('Ensure purch_doc.description error: ' . $e->getMessage(), __METHOD__);
            }

            $uploadPathPurch = 'uploads/purch_doc/';
            if (!file_exists($uploadPathPurch)) {
                \yii\helpers\FileHelper::createDirectory($uploadPathPurch, 0777, true);
            }
            if (!empty($uploaded)) {
                $loop = 0;
                foreach ($uploaded as $file) {
                    $upfiles = "purch_" . time() . "_" . $loop . "." . $file->getExtension();
                    if ($file->saveAs('uploads/purch_doc/' . $upfiles)) {
                        $model_doc = new \common\models\PurchDoc();
                        $model_doc->purch_id = $id;
                        $model_doc->doc_name = $upfiles;
                        $model_doc->doc_type_id = $doc_type_id;
                        if ($model_doc->hasAttribute('description') && $other_doc_name !== '') {
                            $model_doc->description = $other_doc_name;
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
            if (!empty($uploaded1)) {
                $loop = 0;
                foreach ($uploaded1 as $file) {
                    $upfiles = "purch_" . time() . "_" . $loop . "." . $file->getExtension();
                    if ($file->saveAs('uploads/purch_doc/' . $upfiles)) {
                        $model_doc = new \common\models\PurchDoc();
                        $model_doc->purch_id = $id;
                        $model_doc->doc_name = $upfiles;
                        $model_doc->doc_type_id = 2;
                        $model_doc->created_by = \Yii::$app->user->id;
                        $model_doc->created_at = time();
                        $model_doc->save(false);
                    } else {
                        Yii::$app->session->addFlash('error', 'ไม่สามารถบันทึกไฟล์ ' . $file->name . ' ได้');
                    }
                    $loop++;
                }
            }
            if (!empty($uploaded2)) {
                $loop = 0;
                foreach ($uploaded2 as $file) {
                    $upfiles = "purch_" . time() . "_" . $loop . "." . $file->getExtension();
                    if ($file->saveAs('uploads/purch_doc/' . $upfiles)) {
                        $model_doc = new \common\models\PurchDoc();
                        $model_doc->purch_id = $id;
                        $model_doc->doc_name = $upfiles;
                        $model_doc->doc_type_id = 3;
                        $model_doc->created_by = \Yii::$app->user->id;
                        $model_doc->created_at = time();
                        $model_doc->save(false);
                    } else {
                        Yii::$app->session->addFlash('error', 'ไม่สามารถบันทึกไฟล์ ' . $file->name . ' ได้');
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
    public function actionShowdoc($filename, $group = 1){
        $path = '@backend/web/uploads/purch_doc/';
        if($group == 2){
            $path = '@backend/web/uploads/purch_receive_doc/';
        }
        $filePath = Yii::getAlias($path) . $filename;

        if (file_exists($filePath)) {
            $extension = pathinfo($filePath, PATHINFO_EXTENSION);

            // กำหนด MIME type
            $mimeTypes = [
                'pdf' => 'application/pdf',
                'png' => 'image/png',
                'jpg' => 'image/jpeg',
                'jpeg' => 'image/jpeg',
                'gif' => 'image/gif',
            ];

            $mimeType = isset($mimeTypes[$extension]) ? $mimeTypes[$extension] : mime_content_type($filePath);

            return Yii::$app->response->sendFile($filePath, $filename, [
                'inline' => true,
                'mimeType' => $mimeType
            ]);
        } else {
            throw new \yii\web\NotFoundHttpException('ไม่พบไฟล์: ' . $filename);
        }
    }

    public function actionReportVendorSummary()
    {
        $searchModel = new \backend\models\PurchSearch();
        $dataProvider = null;
        
        $from_date = \Yii::$app->request->get('from_date');
        $to_date = \Yii::$app->request->get('to_date');
        $vendor_id = \Yii::$app->request->get('vendor_id');

        $query = \backend\models\Purch::find()->asArray();
        $query->select([
            'vendor_id',
            'COUNT(id) as po_count',
            'SUM(net_amount) as total_amount'
        ]);
        
        if ($from_date && $to_date) {
            $query->andFilterWhere(['between', 'purch_date', $from_date, $to_date]);
        }

        if ($vendor_id) {
            $query->andFilterWhere(['vendor_id' => $vendor_id]);
        }
        
        $query->groupBy(['vendor_id']);
        $query->orderBy(['total_amount' => SORT_DESC]);

        $dataProvider = new \yii\data\ActiveDataProvider([
            'query' => $query,
            'pagination' => false,
            'key' => 'vendor_id',
        ]);

        return $this->render('report_vendor_summary', [
            'searchModel' => $searchModel,
            'dataProvider' => $dataProvider,
            'from_date' => $from_date,
            'to_date' => $to_date,
            'vendor_id' => $vendor_id,
        ]);
    }

    public function actionReportVendorPoList($vendor_id, $from_date = null, $to_date = null)
    {
        $query = \backend\models\Purch::find()->where(['vendor_id' => $vendor_id]);

        if ($from_date && $to_date) {
            $query->andFilterWhere(['between', 'purch_date', $from_date, $to_date]);
        }

        $dataProvider = new \yii\data\ActiveDataProvider([
            'query' => $query,
            'pagination' => [
                'pageSize' => 50,
            ],
            'sort' => [
                'defaultOrder' => ['purch_date' => SORT_DESC],
            ],
        ]);

        return $this->render('report_vendor_po_list', [
            'dataProvider' => $dataProvider,
            'vendor_id' => $vendor_id,
            'from_date' => $from_date,
            'to_date' => $to_date,
        ]);
    }
    public function actionFixOldPrices()
    {
        $transactions = \backend\models\JournalTrans::find()
            ->where(['trans_type_id' => \backend\models\JournalTrans::TRANS_TYPE_PO_RECEIVE])
            ->all();

        $updatedLines = 0;
        $updatedStockTrans = 0;

        foreach ($transactions as $jt) {
            $purchId = $jt->trans_ref_id;
            if (!$purchId) continue;

            $purch = \backend\models\Purch::findOne($purchId);
            if (!$purch) continue;

            $jtLines = \backend\models\JournalTransLine::find()->where(['journal_trans_id' => $jt->id])->all();
            foreach ($jtLines as $jtLine) {
                // Find matching PurchLine
                $poLine = \backend\models\PurchLine::find()
                    ->where(['purch_id' => $purchId, 'product_id' => $jtLine->product_id])
                    ->one();

                if ($poLine) {
                    $unitPrice = $poLine->line_price;
                    $totalPrice = $unitPrice * $jtLine->qty;

                    // Update JournalTransLine
                    $jtLine->sale_price = $unitPrice;
                    $jtLine->line_price = $totalPrice;
                    if ($jtLine->save(false)) { // Save without validation to bypass beforeSave overwrite
                        $updatedLines++;
                    }

                    // Update corresponding StockTrans
                    $stockTransList = \backend\models\StockTrans::find()
                        ->where([
                            'journal_trans_id' => $jt->id,
                            'product_id' => $jtLine->product_id,
                            'warehouse_id' => $jtLine->warehouse_id
                        ])->all();

                    foreach ($stockTransList as $stockTrans) {
                        $stockTrans->line_price = $totalPrice;
                        if ($stockTrans->save(false)) {
                            $updatedStockTrans++;
                        }
                    }
                }
            }
        }

        return "Updated JournalTransLines: " . $updatedLines . "<br>Updated StockTrans: " . $updatedStockTrans . "<br>Done.";
    }
}
