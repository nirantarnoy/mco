<?php
namespace backend\models;

use Yii;
use yii\db\ActiveRecord;
use yii\behaviors\TimestampBehavior;

/**
 * This is the model class for table "purch".
 *
 * @property int $id
 * @property string|null $purch_no
 * @property string|null $purch_date
 * @property int|null $vendor_id
 * @property string|null $vendor_name
 * @property int|null $status
 * @property string|null $note
 * @property int|null $approve_status
 * @property float|null $total_amount
 * @property float|null $discount_amount
 * @property float|null $vat_amount
 * @property float|null $net_amount
 * @property float|null $value_amount
 * @property string|null $ref_text
 * @property int|null $created_at
 * @property int|null $created_by
 * @property int|null $updated_at
 * @property int|null $updated_by
 *
 * @property int|null $is_recall
 * @property string|null $recall_reason
 * @property int|null $recall_by
 * @property string|null $recall_at
 *
 * @property PurchLine[] $purchLines
 * @property PurchReq[] $purchReqs
 */
class Purch extends ActiveRecord
{
    /**
     * {@inheritdoc}
     */
    public static function tableName()
    {
        return 'purch';
    }

    public $purchLines;
    
    const STATUS_DRAFT = 0;
    const STATUS_ACTIVE = 1;
    const STATUS_CANCELLED = 100;
    const STATUS_COMPLETED = 3;

    const APPROVE_STATUS_PENDING = 0;
    const APPROVE_STATUS_APPROVED = 1;
    const APPROVE_STATUS_REJECTED = 2;
    const APPROVE_STATUS_RETURNED = 3;

    public function behaviors()
    {
        return [
            'timestampcdate'=>[
                'class'=> \yii\behaviors\AttributeBehavior::className(),
                'attributes'=>[
                    ActiveRecord::EVENT_BEFORE_INSERT=>'created_at',
                ],
                'value'=> time(),
            ],
            'timestampudate'=>[
                'class'=> \yii\behaviors\AttributeBehavior::className(),
                'attributes'=>[
                    ActiveRecord::EVENT_BEFORE_INSERT=>'updated_at',
                ],
                'value'=> time(),
            ],
            'timestampcby'=>[
                'class'=> \yii\behaviors\AttributeBehavior::className(),
                'attributes'=>[
                    ActiveRecord::EVENT_BEFORE_INSERT=>'created_by',
                ],
                'value'=> function ($event) {
                    if (Yii::$app instanceof \yii\console\Application) {
                        return 1;
                    }
                    return Yii::$app->user->id;
                },
            ],
            'timestamuby'=>[
                'class'=> \yii\behaviors\AttributeBehavior::className(),
                'attributes'=>[
                    ActiveRecord::EVENT_BEFORE_UPDATE=>'updated_by',
                ],
                'value'=> function ($event) {
                    if (Yii::$app instanceof \yii\console\Application) {
                        return 1;
                    }
                    return Yii::$app->user->id;
                },
            ],
            'actionLog' => [
                'class' => \app\behaviors\ActionLogBehavior::class,
                // logModelOperations is true by default
            ],
        ];
    }

    /**
     * {@inheritdoc}
     */
    public function rules()
    {
        return [
            [['vendor_id'], 'required'],
            [['purch_date'], 'safe'],
            [['vendor_id', 'status', 'approve_status', 'created_at', 'created_by', 'updated_at', 'updated_by','discount_percent','vat_percent','approve_by','currency_id', 'company_id', 'job_id', 'is_recall', 'recall_by', 'is_advance', 'rejected_by'], 'integer'],
            [['total_amount', 'vat_amount', 'net_amount','vat_percent','discount_per','whd_tax_per','whd_tax_amount','discount_total_amount','currency_rate', 'value_amount'], 'number'],
            [['purch_no', 'vendor_name', 'footer_delivery','footer_payment','ref_no', 'invoice_no'], 'string', 'max' => 255],
            [['note','delivery_note','payment_note', 'special_note', 'recall_reason', 'reject_reason'], 'string'],
            [['purch_no'], 'unique', 'filter' => ['status' => self::STATUS_ACTIVE]],
            [['approve_date','discount_amount','fee_amount','exchange_rate', 'target_shipment_date', 'recall_at', 'payment_due_date', 'rejected_at'], 'safe'],
            [['is_vat','is_deposit','rev'],'integer'],
            ['vendor_id', function ($attribute, $params) {
                if (!empty($this->vendor_id) && !empty($this->company_id)) {
                    // อนุญาตผู้ขายเดิมของเอกสารกรณีแก้ไขเอกสารเก่าที่บันทึกไว้ก่อนตั้งค่าจำกัดบริษัท
                    if (!$this->isNewRecord && !$this->isAttributeChanged('vendor_id')) {
                        return;
                    }
                    $vendor = \backend\models\Vendor::findOne($this->vendor_id);
                    if ($vendor && !$vendor->isAllowedForCompany($this->company_id)) {
                        $this->addError($attribute, 'ผู้ขายที่เลือกไม่มีสิทธิ์ใช้งานในบริษัทนี้');
                    }
                }
            }],
        ];
    }

    /**
     * {@inheritdoc}
     */
    public function attributeLabels()
    {
        return [
            'id' => 'ID',
            'purch_no' => 'เลขที่ใบสั่งซื้อ',
            'purch_date' => 'วันที่',
            'vendor_id' => 'รหัสผู้ขาย',
            'vendor_name' => 'ชื่อผู้ขาย',
            'status' => 'สถานะ',
            'is_advance' => 'จ่ายเงินล่วงหน้า/มัดจำ (Advance)',
            'payment_due_date' => 'วันที่นัดจ่ายเงิน/โอนมัดจำ',
            'invoice_no' => 'เลขที่ใบแจ้งหนี้/ใบวางบิล',
            'note' => 'หมายเหตุ',
            'approve_status' => 'สถานะอนุมัติ',
            'is_recall' => 'สถานะร้องขอ Recall',
            'recall_reason' => 'เหตุผลการขอ Recall',
            'recall_by' => 'ผู้ขอ Recall',
            'recall_at' => 'เวลาที่ขอ Recall',
            'reject_reason' => 'เหตุผล/รายละเอียดการไม่อนุมัติ',
            'rejected_by' => 'ผู้ไม่อนุมัติ',
            'rejected_at' => 'เวลาที่ไม่อนุมัติ',
            'total_amount' => 'ยอดรวม',
            'discount_amount' => 'ส่วนลด',
            'vat_amount' => 'VAT',
            'net_amount' => 'ยอดรวมสุทธิ',
           // 'ref_text' => 'อ้างอิง',
            'created_at' => 'วันที่สร้าง',
            'created_by' => 'สร้างโดย',
            'updated_at' => 'วันที่แก้ไข',
            'updated_by' => 'แก้ไขโดย',
            'delivery_note' => 'หมายเหตุการจัดส่ง',
            'payment_note' => 'หมายเหตุการชําระเงิน',
            'ref_no' => 'REF NO',
            'approve_date' => 'วันที่อนุมัติ',
            'approve_by' => 'ผู้อนุมัติ',
            'is_vat' => 'มี VAT',
            'vat_percent' => 'VAT %',
            'discount_per' => 'ส่วนลด %',
            'whd_tax_per' => 'หัก ณ ที่จ่าย %',
            'whd_tax_amount' => 'หัก ณ ที่จ่าย (บาท)',
            'discount_total_amount' => 'ยอดส่วนลดรวม',
            'currency_id' => 'สกุลเงิน',
            'currency_rate' => 'อัตราแลกเปลี่ยน',
            'special_note' => 'บันทึกอื่นๆ',
            'is_deposit' => 'มีค่ามัดจำ',
            'value_amount' => 'มูลค่าแปลงตามเรท',
            'target_shipment_date' => 'วันที่คาดว่าจะได้รับสินค้า',
            'rev' => 'ครั้งที่แก้ไข',

        ];
    }

    /**
     * Gets query for [[PurchLines]].
     *
     * @return \yii\db\ActiveQuery
     */
    public function getPurchLines()
    {
        return $this->hasMany(PurchLine::class, ['purch_id' => 'id']);
    }

    /**
     * Gets query for [[PurchReqs]] - Purchase requests that reference this PO
     *
     * @return \yii\db\ActiveQuery
     */
    public function getPurchReqs()
    {
        return $this->hasMany(PurchReq::class, ['purch_id' => 'id']);
    }

    /**
     * Get status label
     */
    public function getStatusLabel()
    {
        $statuses = [
            self::STATUS_DRAFT => 'ร่าง',
            self::STATUS_ACTIVE => 'ใช้งาน',
            self::STATUS_COMPLETED => 'รับสินค้าแล้ว',
            self::STATUS_CANCELLED => 'ยกเลิก',
        ];
        return $statuses[$this->status] ?? 'ไม่ระบุ';
    }

    /**
     * Get approve status label
     */
    public function getApproveStatusLabel()
    {
        $statuses = [
            self::APPROVE_STATUS_PENDING => 'รอพิจารณา',
            self::APPROVE_STATUS_APPROVED => 'อนุมัติ',
            self::APPROVE_STATUS_REJECTED => 'ไม่อนุมัติ',
            self::APPROVE_STATUS_RETURNED => 'ส่งกลับแก้ไข',
            self::STATUS_CANCELLED => 'ยกเลิก',
        ];
        return $statuses[$this->approve_status] ?? 'ไม่ระบุ';
    }

    /**
     * Get approve status badge
     */
    public function getApproveStatusBadge()
    {
        if ($this->is_recall == 1) {
            return '<span class="badge badge-warning bg-warning text-dark"><i class="fas fa-undo-alt"></i> รออนุมัติ Recall (ขอแก้ไข)</span>';
        }
        $badges = [
            self::APPROVE_STATUS_PENDING => '<span class="badge badge-warning bg-warning text-dark">รอพิจารณา</span>',
            self::APPROVE_STATUS_APPROVED => '<span class="badge badge-success bg-success">อนุมัติ</span>',
            self::APPROVE_STATUS_REJECTED => '<span class="badge badge-danger bg-danger">ไม่อนุมัติ</span>',
            self::APPROVE_STATUS_RETURNED => '<span class="badge badge-warning bg-warning text-dark"><i class="fas fa-undo-alt"></i> ส่งกลับแก้ไข</span>',
            self::STATUS_CANCELLED => '<span class="badge badge-danger bg-danger">ยกเลิก</span>',
        ];
        return $badges[$this->approve_status] ?? '<span class="badge badge-secondary bg-secondary">ไม่ระบุ</span>';
    }

    /**
     * Calculate total amount from purch lines
     */
    public function calculateTotalAmount()
    {
        $total = 0;
        $discount = 0;
        $vat_amount = 0;

        foreach ($this->purchLines as $line) {
            $total += $line->line_total;
        }
        
        if($this->discount_per >0){
            $discount = $total * ($this->discount_per / 100);
        }
        if($this->discount_amount > 0.00){
            $discount += $this->discount_amount;
        }
        
        $after_discount = $total - $discount;
        
        if($this->is_vat == 1){
            $vat_amount = $after_discount * 0.07;
        }

        $total = $after_discount + $vat_amount;

        return $total;
    }

    /**
     * Before save
     */
    public function beforeSave($insert)
    {
        if (parent::beforeSave($insert)) {
            if (!\Yii::$app->request->isConsoleRequest) {
                $session_company_id = \Yii::$app->session->get('company_id');
                if ($this->company_id == null || $this->company_id == '') {
                    if ($session_company_id != 100) {
                        $this->company_id = $session_company_id ?: 1;
                    } else {
                        $this->company_id = 1;
                    }
                }
            } else {
                if ($this->company_id == null) {
                    $this->company_id = 1;
                }
            }

            if ($insert && empty($this->purch_no)) {
                $this->purch_no = self::getNextPurchNo($this->job_id, $this->company_id);
            }

            return true;
        }

        return false;
    }

    /**
     * Generate purchase number
     */
    public static function getNextPurchNo($job_id = null, $company_id = null)
    {
        try {
            if ($company_id === null || $company_id == 100) {
                if (isset(Yii::$app->session) && Yii::$app->session->get('company_id')) {
                    $company_id = Yii::$app->session->get('company_id');
                } else {
                    $company_id = 1;
                }
            }
            if ($company_id == 100) $company_id = 1;

            $new_job_no = '';
            $year_part = '';
            if ($job_id) {
                $job = \backend\models\Job::findOne($job_id);
                if ($job && $job->job_no) {
                    $xp = explode('-', $job->job_no);
                    if (count($xp) > 1) {
                        $new_job_no = implode('-', array_slice($xp, 1));
                        foreach ($xp as $p) {
                            if (strpos($p, 'QT') !== false || strpos($p, 'ข๐ธ') !== false) {
                                $year_part = $p;
                                break;
                            }
                        }
                    } else {
                        $new_job_no = $job->job_no;
                    }
                }
            }

            if (empty($new_job_no)) {
                $new_job_no = date('Ym');
            }

            $current_year = date('Y');
            $maxPr = Yii::$app->db->createCommand("
                SELECT MAX(CAST(SUBSTRING_INDEX(SUBSTRING_INDEX(purch_req_no, '-', 2), '-', -1) AS UNSIGNED)) 
                FROM purch_req 
                WHERE (company_id = " . (int)$company_id . " OR company_id IS NULL OR company_id = 0)
                AND purch_req_no LIKE 'PR-%'
                AND YEAR(purch_req_date) = " . (int)$current_year . "
                AND CAST(SUBSTRING_INDEX(SUBSTRING_INDEX(purch_req_no, '-', 2), '-', -1) AS UNSIGNED) < 100000
            ")->queryScalar();

            $maxPo = Yii::$app->db->createCommand("
                SELECT MAX(CAST(SUBSTRING_INDEX(SUBSTRING_INDEX(purch_no, '-', 2), '-', -1) AS UNSIGNED)) 
                FROM purch 
                WHERE (company_id = " . (int)$company_id . " OR company_id IS NULL OR company_id = 0)
                AND purch_no LIKE 'PO-%'
                AND YEAR(purch_date) = " . (int)$current_year . "
                AND CAST(SUBSTRING_INDEX(SUBSTRING_INDEX(purch_no, '-', 2), '-', -1) AS UNSIGNED) < 100000
            ")->queryScalar();

            $maxNum = max((int)$maxPr, (int)$maxPo);
            
            $mainNumber = ($maxNum > 0) ? $maxNum + 1 : 183;
            if ($mainNumber < 183) $mainNumber = 183;

            $subNumber = 1;
            if ($job_id) {
                $lastSubPo = self::find()
                    ->where(['job_id' => $job_id])
                    ->orderBy(['id' => SORT_DESC])
                    ->one();

                if ($lastSubPo && $lastSubPo->purch_no) {
                    $subParts = explode('.', $lastSubPo->purch_no);
                    if (count($subParts) >= 2) {
                        $lastSubStr = $subParts[count($subParts) - 1];
                        if (is_numeric($lastSubStr)) {
                            $subNumber = intval($lastSubStr) + 1;
                        }
                    }
                }
            }

            return 'PO-' . sprintf('%05d', $mainNumber) . '-' . $new_job_no . '.' . sprintf('%02d', $subNumber);
        } catch (\Exception $e) {
            return "ERROR: " . $e->getMessage();
        } catch (\Throwable $e) {
            return "THROWABLE: " . $e->getMessage();
        }
    }


    /**
     * Get related purchase requests
     */
    public function getRelatedPurchReqs()
    {
        return $this->getPurchReqs()->all();
    }

    public static function checkPoremain($purchId)
    {
        $sql = "
            SELECT 
                pl.*,
                COALESCE(received.total_received, 0) as total_received,
                (pl.qty - COALESCE(received.total_received, 0)) as remaining_qty
            FROM purch_line pl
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
        $companyId = (\Yii::$app->session->get('company_id') == 100 ? null : \Yii::$app->session->get('company_id')) ?: 1;

        return \Yii::$app->db->createCommand($sql, [
            ':purchId' => $purchId,
            ':transType' => \backend\models\JournalTrans::TRANS_TYPE_PO_RECEIVE,
            ':status' => 1,
            ':companyId' => $companyId,
            ':lineStatus' => \backend\models\PurchLine::STATUS_ACTIVE,
        ])->queryAll();
    }

    public static function findVendorName($vendor_id){
        $name = '';
        $model = \backend\models\Vendor::findOne($vendor_id);
        if($model){
            $name = $model->name;
        }
        return $name;
    }
    public static function findVendorNameFromPurchId($purch_id){
        $name = '';
        $modelx=\backend\models\Purch::find()->where(["id"=>$purch_id])->one();
        if($modelx){
            $model = \backend\models\Vendor::findOne($modelx->vendor_id);
            if($model){
                $name = $model->name;
            }
        }

        return $name;
    }
    public static function findVendorTaxID($vendor_id){
        $name = '';
        $model = \backend\models\Vendor::findOne($vendor_id);
        if($model){
            $name = $model->taxid;
        }
        return $name;
    }
    public static function findVendorAddress($vendor_id){
        $address = '';
        $model = \backend\models\Vendor::findOne($vendor_id);
        if($model){
            $address = $model->home_number.' '.$model->street.' '.$model->district_name.' '.$model->city_name.' '.$model->province_name.' '.$model->zipcode;
        }
        return $address;
    }

    public static function findNo($id){
        $no = '';
        $model = \backend\models\Purch::findOne($id);
        if($model){
            $no = $model->purch_no;
        }
        return $no;
    }

    public function getVendor(){
        return $this->hasOne(\backend\models\Vendor::className(), ['id' => 'vendor_id']);
    }

    public function getJob(){
        return $this->hasOne(\backend\models\Job::className(), ['id' => 'job_id']);
    }

    public static function findPrNo($id){
        $no = '';
        $model = \backend\models\PurchReq::find()->where(['purch_id'=>$id])->one();
        if($model){
          $no = $model->purch_req_no;
        }
        return $no;
    }

    public static function findPrcreatedBy($purch_id){
        $emp_id = 0;
        $model = \backend\models\PurchReq::find()->where(['purch_id'=>$purch_id])->one();
        return $model !=null?$model->created_by:0;
    }

    public function getPurchPayments()
    {
        return $this->hasMany(PurchPayment::class, ['purch_id' => 'id']);
    }

    /**
     * Get Purch display text
     *
     * @return string
     */
    public function getPurchDisplay()
    {
        return $this->purch_no . ' - ' . $this->vendor_name . ' (' . Yii::$app->formatter->asDecimal($this->net_amount, 2) . ' บาท)';
    }

    public function getPurchDocs()
    {
        return $this->hasMany(\common\models\PurchDoc::class, ['purch_id' => 'id']);
    }

    public function getPurchDeposits()
    {
        return $this->hasMany(\backend\models\PurchDeposit::class, ['purch_id' => 'id']);
    }

    public function getPurchVendorBill()
    {
        return $this->hasOne(\common\models\PurchVendorBill::class, ['purch_id' => 'id']);
    }

    public function getAttachedDocuments()
    {
        $docs = [
            'acknowledge' => false,
            'invoice' => false,
            'tax_invoice' => false,
            'slip' => false,
            'billing' => false,
            'receipt' => false,
            'deposit' => false,
            'deposit_return' => false,
            'vendor_bill' => false,
            'doc_types' => [],
        ];

        // Check PurchDoc (ตาม PurchDocType: 1=Po Acknowledge, 2=ใบกำกับภาษี, 3=เอกสารจ่ายเงิน, 4=ใบแจ้งหนี้/ใบวางบิล, 5=ใบเสร็จรับเงิน)
        $purchDocs = $this->purchDocs;
        foreach ($purchDocs as $doc) {
            $typeId = (int)$doc->doc_type_id;
            if ($typeId > 0 && !in_array($typeId, $docs['doc_types'], true)) {
                $docs['doc_types'][] = $typeId;
            }
            if ($typeId === 1) $docs['acknowledge'] = true;
            if ($typeId === 2) {
                $docs['invoice'] = true;
                $docs['tax_invoice'] = true;
            }
            if ($typeId === 3) $docs['slip'] = true;
            if ($typeId === 4) {
                $docs['billing'] = true;
                $docs['invoice'] = true;
            }
            if ($typeId === 5) $docs['receipt'] = true;
        }
        sort($docs['doc_types']);

        // Check Deposit
        foreach ($this->purchDeposits as $deposit) {
            $lines = \backend\models\PurchDepositLine::find()->where(['purch_deposit_id' => $deposit->id])->all();
            foreach ($lines as $line) {
                if (!empty($line->deposit_doc)) $docs['deposit'] = true;
                if (!empty($line->receive_doc)) $docs['deposit_return'] = true;
            }
        }

        // Check Vendor Bill
        if ($this->purchVendorBill && !empty($this->purchVendorBill->bill_doc)) {
            $docs['vendor_bill'] = true;
        }

        return $docs;
    }

    /**
     * Get Payment Voucher payment status badge
     */
    public function getPvStatusText()
    {
        $refs = \backend\models\PaymentVoucherRef::find()
            ->alias('r')
            ->innerJoin('payment_voucher pv', 'r.payment_voucher_id = pv.id')
            ->with('paymentVoucher')
            ->where(['r.ref_type' => \backend\models\PaymentVoucherRef::REF_TYPE_PO, 'r.ref_id' => $this->id])
            ->andWhere(['or', ['pv.status' => null], ['!=', 'pv.status', \backend\models\PaymentVoucher::STATUS_CANCELLED]])
            ->all();

        $badges = [];
        $pvIds = [];
        $seenPv = [];
        foreach ($refs as $ref) {
            $pv = $ref->paymentVoucher;
            if (!$pv || isset($seenPv[$pv->id])) {
                continue;
            }
            $seenPv[$pv->id] = true;
            $pvIds[] = $pv->id;

            $isDraft = ($pv->status == \backend\models\PaymentVoucher::STATUS_DRAFT);
            $label = $isDraft ? 'สร้าง PV แล้ว (ยังไม่จ่าย)' : 'สร้าง PV แล้ว (จ่ายแล้ว)';
            $cls = $isDraft ? 'badge bg-warning text-dark' : 'badge bg-success text-white';
            $title = ($pv->voucher_no ? $pv->voucher_no . ' - ' : '') . 'คลิกเพื่อเปิดดู PV และไฟล์แนบ';

            $badges[] = \yii\helpers\Html::a(
                '<i class="fas fa-external-link-alt mr-1"></i>' . $label,
                ['/paymentvoucher/view', 'id' => $pv->id],
                [
                    'class' => $cls . ' mb-1',
                    'style' => 'text-decoration: none; display: inline-block;',
                    'target' => '_blank',
                    'data-pjax' => '0',
                    'title' => $title,
                ]
            );
        }

        // ค้นหา WHT ที่เกี่ยวข้อง (รองรับทั้งผูกกับ PV, ผูกตรงกับ PO, หรือระบุเลขที่ PO ในรายละเอียด กรณีออก WHT ก่อนทำ PV)
        $whtOr = ['or', ['and', ['ref_type' => 'PO'], ['ref_id' => $this->id]]];
        if (!empty($pvIds)) {
            $whtOr[] = ['and', ['ref_type' => 'PV'], ['ref_id' => $pvIds]];
        }
        if (!empty($this->purch_no)) {
            $whtOr[] = ['like', 'wht_desc', $this->purch_no];
            $whtOr[] = ['like', 'other_desc', $this->purch_no];
        }

        $whts = \backend\models\Wht::find()
            ->where($whtOr)
            ->andWhere(['!=', 'status', \backend\models\Wht::STATUS_CANCELLED])
            ->all();

        foreach ($whts as $wht) {
            $whtLabel = 'WHT' . (!empty($wht->wht_no) ? ': ' . $wht->wht_no : '');
            $badges[] = \yii\helpers\Html::a(
                '<i class="fas fa-file-invoice mr-1"></i>' . \yii\helpers\Html::encode($whtLabel),
                ['/wht/view', 'id' => $wht->id],
                [
                    'class' => 'badge bg-info text-white mb-1',
                    'style' => 'text-decoration: none; display: inline-block;',
                    'target' => '_blank',
                    'data-pjax' => '0',
                    'title' => 'คลิกเพื่อเปิดดูเอกสารหัก ณ ที่จ่าย (WHT)',
                ]
            );
        }

        return implode('<br/>', $badges);
    }

    /**
     * Get document sequence data for timeline
     */
    public function getDocumentSequenceData()
    {
        $steps = [];
        // 1. สร้าง PO
        $steps[] = ['name' => 'สร้าง PO', 'status' => 1, 'date' => $this->created_at ? date('d/m/Y H:i', $this->created_at) : ''];
        
        // 2. อนุมัติ
        if ($this->approve_status == self::APPROVE_STATUS_APPROVED) {
            $steps[] = ['name' => 'อนุมัติแล้ว', 'status' => 1, 'date' => $this->approve_date ? date('d/m/Y H:i', strtotime($this->approve_date)) : ''];
        } else if ($this->approve_status == self::APPROVE_STATUS_REJECTED) {
            $steps[] = ['name' => 'ไม่อนุมัติ', 'status' => 2, 'date' => $this->rejected_at ? date('d/m/Y H:i', strtotime($this->rejected_at)) : ''];
        } else if ($this->approve_status == self::APPROVE_STATUS_RETURNED) {
            $steps[] = ['name' => 'ส่งกลับแก้ไข', 'status' => 2, 'date' => $this->rejected_at ? date('d/m/Y H:i', strtotime($this->rejected_at)) : ''];
        } else {
            $steps[] = ['name' => 'รออนุมัติ', 'status' => 0, 'date' => ''];
        }

        // 3. รับสินค้า
        $po_remain = self::checkPoremain($this->id);
        if ($this->status == self::STATUS_COMPLETED || empty($po_remain)) {
            $steps[] = ['name' => 'รับสินค้าครบ', 'status' => 1, 'date' => ''];
        } else {
            $steps[] = ['name' => 'รับสินค้า', 'status' => 0, 'date' => ''];
        }

        // 4. เอกสารแนบ
        $docs = $this->getAttachedDocuments();
        $attached = [];
        if ($docs['acknowledge']) $attached[] = 'PO Acknowledge';
        if (!empty($docs['billing'])) $attached[] = 'ใบแจ้งหนี้/วางบิล';
        if (!empty($docs['tax_invoice'])) $attached[] = 'ใบกำกับภาษี';
        if (!empty($docs['receipt'])) $attached[] = 'ใบเสร็จรับเงิน';
        if ($docs['vendor_bill']) $attached[] = 'วางบิล';
        if ($docs['deposit']) $attached[] = 'มัดจำ';
        if (!empty($attached)) {
            $steps[] = ['name' => 'รับเอกสาร (' . implode(',', $attached) . ')', 'status' => 1, 'date' => ''];
        } else {
            $steps[] = ['name' => 'รับเอกสาร (Invoice/วางบิล)', 'status' => 0, 'date' => ''];
        }

        // 5. PV / จ่ายเงิน
        $refs = \backend\models\PaymentVoucherRef::find()
            ->alias('r')
            ->innerJoin('payment_voucher pv', 'r.payment_voucher_id = pv.id')
            ->where(['r.ref_type' => \backend\models\PaymentVoucherRef::REF_TYPE_PO, 'r.ref_id' => $this->id])
            ->andWhere(['!=', 'pv.status', \backend\models\PaymentVoucher::STATUS_CANCELLED])
            ->all();

        $has_pv = false;
        $has_paid = false;
        foreach ($refs as $ref) {
            $has_pv = true;
            if ($ref->paymentVoucher->status == \backend\models\PaymentVoucher::STATUS_COMPLETED || $ref->paymentVoucher->status == \backend\models\PaymentVoucher::STATUS_ACTIVE) { 
                $has_paid = true;
            }
        }
        if ($docs['slip']) {
            $has_paid = true;
        }

        if ($has_paid) {
            $steps[] = ['name' => 'ชำระเงินแล้ว', 'status' => 1, 'date' => ''];
        } else if ($has_pv) {
            $steps[] = ['name' => 'สร้าง PV (รอชำระ)', 'status' => 1, 'date' => ''];
        } else {
            $steps[] = ['name' => 'สร้าง PV / ชำระเงิน', 'status' => 0, 'date' => ''];
        }

        $html = '<ul class="list-unstyled mb-0 text-start px-2 py-1">';
        $latest = 'สร้างเอกสาร';
        $latestStatus = 1;
        foreach ($steps as $s) {
            $icon = $s['status'] == 1 ? '<i class="fas fa-check-circle text-success me-2"></i>' : ($s['status'] == 2 ? '<i class="fas fa-times-circle text-danger me-2"></i>' : '<i class="far fa-circle text-muted me-2"></i>');
            $textClass = $s['status'] == 1 ? 'text-success fw-bold' : ($s['status'] == 2 ? 'text-danger fw-bold' : 'text-muted');
            $html .= '<li class="mb-2 ' . $textClass . '">' . $icon . $s['name'] . ($s['date'] ? ' <small class="text-secondary ms-1">('.$s['date'].')</small>' : '') . '</li>';
            if ($s['status'] == 1 || $s['status'] == 2) {
                $latest = $s['name'];
                $latestStatus = $s['status'];
            }
        }
        $html .= '</ul>';

        return [
            'latest' => $latest,
            'latest_status' => $latestStatus,
            'html' => $html
        ];
    }

    public function getRecallUser()
    {
        return $this->hasOne(\backend\models\User::class, ['id' => 'recall_by']);
    }

    public function getRejectedUser()
    {
        return $this->hasOne(\backend\models\User::class, ['id' => 'rejected_by']);
    }

    public function afterFind()
    {
        parent::afterFind();
        // ป้องกัน VAT หาย: หาก PO มียอด vat_amount > 0 แต่ is_vat เป็น null หรือ 0 ให้ fallback เป็น 1 เสมอ
        if (($this->is_vat === null || $this->is_vat === '' || $this->is_vat == 0) && (float)$this->vat_amount > 0) {
            $this->is_vat = 1;
        }
    }

    public static function ensureRejectColumns()
    {
        try {
            $db = Yii::$app->db;
            $table = $db->getTableSchema(self::tableName(), true);
            if ($table) {
                if (!isset($table->columns['reject_reason'])) {
                    $db->createCommand()->addColumn(self::tableName(), 'reject_reason', 'TEXT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL')->execute();
                } else {
                    $db->createCommand("ALTER TABLE " . self::tableName() . " MODIFY `reject_reason` TEXT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL")->execute();
                }
                if (!isset($table->columns['rejected_by'])) {
                    $db->createCommand()->addColumn(self::tableName(), 'rejected_by', 'INT(11) NULL')->execute();
                }
                if (!isset($table->columns['rejected_at'])) {
                    $db->createCommand()->addColumn(self::tableName(), 'rejected_at', 'DATETIME NULL')->execute();
                }
                $db->getSchema()->refreshTableSchema(self::tableName());
            }
        } catch (\Exception $e) {
            Yii::error('Failed to ensure reject columns for purch: ' . $e->getMessage());
        }
    }

    public static function ensureRecallColumns()
    {
        self::ensureRejectColumns();
        try {
            $db = Yii::$app->db;
            $table = $db->getTableSchema(self::tableName(), true);
            if ($table) {
                if (!isset($table->columns['is_recall'])) {
                    $db->createCommand()->addColumn(self::tableName(), 'is_recall', 'INT(11) DEFAULT 0')->execute();
                }
                if (!isset($table->columns['recall_reason'])) {
                    $db->createCommand()->addColumn(self::tableName(), 'recall_reason', 'TEXT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL')->execute();
                } else {
                    // Make sure column supports utf8mb4 Thai text
                    $db->createCommand("ALTER TABLE " . self::tableName() . " MODIFY `recall_reason` TEXT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL")->execute();
                }
                if (!isset($table->columns['recall_by'])) {
                    $db->createCommand()->addColumn(self::tableName(), 'recall_by', 'INT(11) NULL')->execute();
                }
                if (!isset($table->columns['recall_at'])) {
                    $db->createCommand()->addColumn(self::tableName(), 'recall_at', 'DATETIME NULL')->execute();
                }
                $db->getSchema()->refreshTableSchema(self::tableName());
            }
        } catch (\Exception $e) {
            Yii::error('Failed to ensure recall columns for purch: ' . $e->getMessage());
        }
    }
}