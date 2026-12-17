<?php

namespace backend\models;

use Yii;
use yii\behaviors\TimestampBehavior;
use yii\behaviors\BlameableBehavior;

/**
 * This is the model class for table "purchase_master".
 *
 * @property int $id
 * @property string $docnum
 * @property string $docdat
 * @property string|null $supcod
 * @property string|null $supnam
 * @property string|null $job_no
 * @property string|null $paytrm
 * @property string|null $duedat
 * @property string|null $taxid
 * @property string|null $discod
 * @property string|null $addr01
 * @property string|null $addr02
 * @property string|null $addr03
 * @property string|null $zipcod
 * @property string|null $telnum
 * @property string|null $orgnum
 * @property string|null $refnum
 * @property string|null $vatdat
 * @property float|null $vatpr0
 * @property float|null $amount
 * @property float|null $unitpr
 * @property string|null $disc
 * @property float|null $vat_percent
 * @property float|null $vat_amount
 * @property float|null $tax_percent
 * @property float|null $tax_amount
 * @property float|null $total_amount
 * @property string|null $remark
 * @property int|null $status
 * @property int $created_at
 * @property int $updated_at
 * @property int|null $created_by
 * @property int|null $updated_by
 * @property int|null $department_id
 * @property string|null $invoice_no
 * @property string|null $vat_period
 * @property string|null $additional_note
 *
 * @property PurchaseDetail[] $purchaseDetails
 */
class PurchaseMaster extends \yii\db\ActiveRecord
{
    const STATUS_DRAFT = 0;
    const STATUS_ACTIVE = 1;
    const STATUS_CANCELLED = 3;

    const APPROVE_STATUS_PENDING = 0;
    const APPROVE_STATUS_APPROVED = 1;
    const APPROVE_STATUS_REJECTED = 2;
    const APPROVE_STATUS_RETURNED = 3;
    /**
     * {@inheritdoc}
     */
    public static function tableName()
    {
        return 'purchase_master';
    }

    /**
     * {@inheritdoc}
     */
    public function behaviors()
    {
        return [
            TimestampBehavior::class,
            BlameableBehavior::class,
            'actionLog' => [
                'class' => \app\behaviors\ActionLogBehavior::class,
            ],
        ];
    }

    /**
     * {@inheritdoc}
     */
    public function rules()
    {
        return [
            [['docnum', 'docdat'], 'required'],
            [['docdat', 'duedat', 'vatdat', 'created_at', 'updated_at', 'vat_period', 'recall_at', 'payment_due_date', 'approve_date', 'rejected_at'], 'safe'],
            [['status', 'approve_status', 'approve_by', 'created_by', 'updated_by', 'department_id', 'company_id', 'currency_id', 'is_deposit', 'is_recall', 'recall_by', 'is_advance', 'rejected_by'], 'integer'],
            [['vatpr0', 'amount', 'unitpr', 'vat_percent', 'vat_amount', 'tax_percent', 'tax_amount', 'total_amount', 'exchange_rate'], 'number', 'min' => 0],
            [['tax_amount', 'total_amount'], 'default', 'value' => 0],
            [['remark', 'recall_reason', 'reject_reason'], 'string'],
            [['docnum', 'job_no', 'discod', 'orgnum', 'disc'], 'string', 'max' => 50],
            [['supcod', 'taxid'], 'string', 'max' => 20],
            [['supnam', 'addr01', 'addr02', 'addr03', 'invoice_no', 'vat_period', 'additional_note', 'refnum'], 'string', 'max' => 255],
            [['paytrm'], 'string', 'max' => 100],
            [['zipcod'], 'string', 'max' => 10],
            [['telnum'], 'string', 'max' => 50],
            [['docnum'], 'unique'],
            [['vat_percent'], 'default', 'value' => 7],
            [['status'], 'default', 'value' => 1],
            ['supcod', function ($attribute, $params) {
                if (!empty($this->supcod) && !empty($this->company_id)) {
                    $vendor = is_numeric($this->supcod) ? \backend\models\Vendor::findOne($this->supcod) : \backend\models\Vendor::findOne(['code' => $this->supcod]);
                    // อนุญาตผู้ขายเดิมของเอกสารกรณีแก้ไขเอกสารเก่าที่บันทึกไว้ก่อนตั้งค่าจำกัดบริษัท
                    if (!$this->isNewRecord) {
                        if (!$this->isAttributeChanged('supcod')) {
                            return;
                        }
                        $oldSupcod = $this->getOldAttribute('supcod');
                        if (empty($oldSupcod) && $vendor) {
                            $sameName = !empty($this->supnam) && trim($vendor->name) === trim($this->supnam);
                            $sameTax = !empty($this->taxid) && !empty($vendor->taxid) && preg_replace('/[^0-9]/', '', $vendor->taxid) === preg_replace('/[^0-9]/', '', $this->taxid);
                            if ($sameName || $sameTax) {
                                return;
                            }
                        }
                    }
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
            'docnum' => 'เลขที่เอกสาร',
            'docdat' => 'วันที่เอกสาร',
            'supcod' => 'รหัสผู้จำหน่าย',
            'supnam' => 'ชื่อผู้จำหน่าย',
            'job_no' => 'JOB No.',
            'paytrm' => 'เครดิต',
            'duedat' => 'วันครบกำหนด',
            'taxid' => 'เลขประจำตัวผู้เสียภาษี',
            'discod' => 'ส่วนลด',
            'addr01' => 'ที่อยู่ 1',
            'addr02' => 'ที่อยู่ 2',
            'addr03' => 'ที่อยู่ 3',
            'zipcod' => 'รหัสไปรษณีย์',
            'telnum' => 'เบอร์โทร',
            'orgnum' => 'สาขาเรา',
            'refnum' => 'เลขที่บิล',
            'vatdat' => 'วันที่ภาษี',
            'vatpr0' => 'มูลค่าก่อนภาษี',
            'amount' => 'จำนวนเงิน',
            'unitpr' => 'ราคาต่อหน่วย',
            'disc' => 'ส่วนลด',
            'vat_percent' => 'VAT %',
            'vat_amount' => 'จำนวน VAT',
            'tax_percent' => 'TAX %',
            'tax_amount' => 'จำนวน TAX',
            'total_amount' => 'รวมสุทธิ',
            'remark' => 'หมายเหตุ',
            'status' => 'สถานะ',
            'is_advance' => 'จ่ายเงินล่วงหน้า/มัดจำ (Advance)',
            'payment_due_date' => 'วันที่นัดจ่ายเงิน/โอนมัดจำ',
            'approve_status' => 'สถานะอนุมัติ',
            'is_recall' => 'สถานะขอ Recall',
            'recall_reason' => 'เหตุผลการขอ Recall',
            'recall_by' => 'ผู้ขอ Recall',
            'recall_at' => 'เวลาที่ขอ Recall',
            'reject_reason' => 'เหตุผล/รายละเอียดการไม่อนุมัติ',
            'rejected_by' => 'ผู้ไม่อนุมัติ',
            'rejected_at' => 'เวลาที่ไม่อนุมัติ',
            'created_at' => 'สร้างเมื่อ',
            'updated_at' => 'แก้ไขเมื่อ',
            'created_by' => 'สร้างโดย',
            'updated_by' => 'แก้ไขโดย',
            'department_id' => 'แผนก',
            'invoice_no' => 'เลขที่ใบกำกับ',
            'vat_period' => 'ยื่นภาษีรวมในงวด',
            'additional_note' => 'อื่นเพิ่มเติม',
            'company_id' => 'เว็บไซต์/บริษัท',
            'currency_id' => 'สกุลเงิน',
            'exchange_rate' => 'อัตราแลกเปลี่ยน',
        ];
    }

    /**
     * Get status label
     */
    public function getStatusLabel()
    {
        $statuses = [
            self::STATUS_DRAFT => 'ร่าง',
            self::STATUS_ACTIVE => 'ใช้งาน',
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
            self::APPROVE_STATUS_APPROVED => 'อนุมัติแล้ว',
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
        $badges = [
            self::APPROVE_STATUS_PENDING => '<span class="badge badge-warning">รอพิจารณา</span>',
            self::APPROVE_STATUS_APPROVED => '<span class="badge badge-success">อนุมัติแล้ว</span>',
            self::APPROVE_STATUS_REJECTED => '<span class="badge badge-danger">ไม่อนุมัติ</span>',
            self::APPROVE_STATUS_RETURNED => '<span class="badge badge-warning bg-warning text-dark"><i class="fas fa-undo-alt"></i> ส่งกลับแก้ไข</span>',
            self::STATUS_CANCELLED => '<span class="badge badge-danger">ยกเลิก</span>',
        ];
        return $badges[$this->approve_status] ?? '<span class="badge badge-secondary">ไม่ระบุ</span>';
    }

    /**
     * Gets query for [[Job]].
     *
     * @return \yii\db\ActiveQuery
     */
    public function getJob()
    {
        return $this->hasOne(\backend\models\Job::className(), ['job_no' => 'job_no']);
    }

    /**
     * Gets query for [[PurchaseDetails]].
     *
     * @return \yii\db\ActiveQuery
     */
    public function getPurchaseDetails()
    {
        return $this->hasMany(PurchaseDetail::class, ['purchase_master_id' => 'id'])->orderBy(['line_no' => SORT_ASC]);
    }

    /**
     * คำนวณยอดรวม
     */
    public function calculateTotals()
    {
        $sum_amount = 0;
        $vatable_amount = 0;
        $total_item_tax = 0;
        $has_line_tax = false;

        foreach ($this->purchaseDetails as $detail) {
            $rowAmount = (float)$detail->amount;
            $sum_amount += $rowAmount;
            if ((int)$detail->has_vat === 1) {
                $vatable_amount += $rowAmount;
            }
            $lineTaxPer = (float)($detail->tax_percent ?? 0);
            if ($lineTaxPer > 0) {
                $has_line_tax = true;
                $total_item_tax += ($rowAmount * $lineTaxPer) / 100;
            }
        }

        $calc_vatpr0 = $sum_amount - (float)$this->disc;
        if($calc_vatpr0 < 0) $calc_vatpr0 = 0;
        
        $this->vatpr0 = $calc_vatpr0;

        // คำนวณสัดส่วนมูลค่าสินค้าที่มี VAT หลังจากหักส่วนลด (ถ้ามี)
        $vatableAfterDiscount = $vatable_amount;
        $discountRatio = 1;
        if ($sum_amount > 0 && (float)$this->disc > 0) {
            $discountRatio = ($sum_amount - (float)$this->disc) / $sum_amount;
            $vatableAfterDiscount = $vatable_amount * $discountRatio;
        }
        if ($vatableAfterDiscount < 0) {
            $vatableAfterDiscount = 0;
        }

        // Recalculate VAT if not explicitly provided
        if ($this->vat_amount === null || $this->vat_amount === '') {
            if (isset($this->vat_percent)) {
                $this->vat_amount = ($vatableAfterDiscount * $this->vat_percent) / 100;
            }
        }
        if ($this->vat_amount < 0) {
            $this->vat_amount = 0;
        }

        // Keep custom tax_amount if explicitly provided, otherwise calculate from percent or line taxes
        if ($this->tax_amount === null || $this->tax_amount === '') {
            if ($has_line_tax) {
                $this->tax_amount = $total_item_tax * $discountRatio;
            } elseif (isset($this->tax_percent)) {
                $this->tax_amount = ($this->vatpr0 * $this->tax_percent) / 100;
            }
        }
        if ($this->tax_amount < 0) {
            $this->tax_amount = 0;
        }

        // คำนวณรวมสุทธิ (ห้ามติดลบ)
        $this->total_amount = max(0, (float)$this->vatpr0 + (float)$this->vat_amount - (float)$this->tax_amount);
    }

    /**
     * Before save
     */
    public function beforeSave($insert)
    {
        if (parent::beforeSave($insert)) {
            $this->calculateTotals();
            if (!\Yii::$app->request->isConsoleRequest) {
                $session_company_id = \Yii::$app->session->get('company_id');
                if ($this->company_id == null || $this->company_id == '') {
                    if ($session_company_id != 100) {
                        $this->company_id = $session_company_id ?: 1;
                    } else {
                         // If all companies selected, we might want to default to 1 or leave null
                         // Standard practice is to default to 1 if no specific company chosen
                        $this->company_id = 1;
                    }
                }
            } else {
                if ($this->company_id == null) {
                    $this->company_id = 1;
                }
            }
            return true;
        }
        return false;
    }

    /**
     * สร้างเลขที่เอกสารอัตโนมัติ
     */
    public static function generateDocnum($company_id = null)
    {
        if ($company_id === null) {
            if (!\Yii::$app->request->isConsoleRequest) {
                $company_id = \Yii::$app->user->isGuest ? 1 : (\Yii::$app->session->get('company_id') == 100 ? null : \Yii::$app->session->get('company_id'));
            }
        }
        if ($company_id === null) $company_id = 1;

        $prefix = 'NPR';
        $date = date('Ymd');

        $query = self::find()
            ->where(['like', 'docnum', $prefix . $date . '%', false]);
        
        $lastDoc = $query->orderBy(['docnum' => SORT_DESC])->one();

        if ($lastDoc) {
            $lastNumber = (int)substr($lastDoc->docnum, -4);
            $newNumber = $lastNumber + 1;
        } else {
            $newNumber = 1;
        }

        return $prefix . $date . str_pad($newNumber, 4, '0', STR_PAD_LEFT);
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
            ->where(['r.ref_type' => \backend\models\PaymentVoucherRef::REF_TYPE_NONE_PR, 'r.ref_id' => $this->id])
            ->andWhere(['or', ['pv.status' => null], ['!=', 'pv.status', \backend\models\PaymentVoucher::STATUS_CANCELLED]])
            ->all();

        $badges = [];
        $pvIds = [];
        $seenPv = [];
        $pvModels = [];
        foreach ($refs as $ref) {
            if ($ref->paymentVoucher && !isset($seenPv[$ref->paymentVoucher->id])) {
                $seenPv[$ref->paymentVoucher->id] = true;
                $pvModels[] = $ref->paymentVoucher;
            }
        }

        // fallback: กรณี PV ผูกตรงผ่าน payment_voucher.ref_id / ref_type (ไม่ได้ลงตาราง payment_voucher_ref)
        $pvSchema = \Yii::$app->db->getTableSchema('payment_voucher', true);
        if ($pvSchema && isset($pvSchema->columns['ref_type']) && isset($pvSchema->columns['ref_id'])) {
            $directPvs = \backend\models\PaymentVoucher::find()
                ->where(['ref_type' => \backend\models\PaymentVoucherRef::REF_TYPE_NONE_PR, 'ref_id' => $this->id])
                ->andWhere(['or', ['status' => null], ['!=', 'status', \backend\models\PaymentVoucher::STATUS_CANCELLED]])
                ->all();
            foreach ($directPvs as $dpv) {
                if (!isset($seenPv[$dpv->id])) {
                    $seenPv[$dpv->id] = true;
                    $pvModels[] = $dpv;
                }
            }
        }

        foreach ($pvModels as $pv) {
            $pvIds[] = $pv->id;

            $isDraft = ($pv->status !== null && (int)$pv->status === \backend\models\PaymentVoucher::STATUS_DRAFT);
            $label = $isDraft ? 'สร้าง PV แล้ว (ยังไม่จ่าย)' : 'สร้าง PV แล้ว (จ่ายแล้ว)';
            $cls = $isDraft ? 'badge badge-warning text-dark' : 'badge badge-success text-white';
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

        // ค้นหา WHT ที่เกี่ยวข้อง (รองรับทั้งผูกกับ PV, ผูกตรงกับ NONE_PR, หรือระบุเลขที่เอกสารในรายละเอียด กรณีออก WHT ก่อนทำ PV)
        $whtOr = ['or', ['and', ['ref_type' => ['NONE_PR', 'NOR', 'PURCHASE_MASTER']], ['ref_id' => $this->id]]];
        if (!empty($pvIds)) {
            $whtOr[] = ['and', ['ref_type' => 'PV'], ['ref_id' => $pvIds]];
        }
        if (!empty($this->docnum)) {
            $whtOr[] = ['like', 'wht_desc', $this->docnum];
            $whtOr[] = ['like', 'other_desc', $this->docnum];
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
                    'class' => 'badge badge-info text-white mb-1',
                    'style' => 'text-decoration: none; display: inline-block;',
                    'target' => '_blank',
                    'data-pjax' => '0',
                    'title' => 'คลิกเพื่อเปิดดูเอกสารหัก ณ ที่จ่าย (WHT)',
                ]
            );
        }

        return implode('<br/>', $badges);
    }

    const RECEIVE_STATUS_NONE = 0;
    const RECEIVE_STATUS_PARTIAL = 1;
    const RECEIVE_STATUS_COMPLETED = 2;

    public static function findProductIdByStkcod($stkcod)
    {
        if (empty($stkcod)) return null;
        if (is_numeric($stkcod)) {
            $product = Product::findOne((int)$stkcod);
            if ($product) return $product->id;
        }
        $product = Product::findOne(['code' => $stkcod]);
        if ($product) return $product->id;

        $product = Product::find()
            ->where(['like', 'code', $stkcod])
            ->orWhere(['like', 'name', $stkcod])
            ->one();
        return $product ? $product->id : null;
    }

    public function getReceivedQtyPerDetail()
    {
        $journalTransList = JournalTrans::find()
            ->where([
                'trans_ref_id' => $this->id,
                'trans_type_id' => JournalTrans::TRANS_TYPE_NONE_PR_RECEIVE,
                'status' => JournalTrans::STATUS_APPROVED
            ])
            ->all();

        $received = [];
        foreach ($journalTransList as $jt) {
            foreach ($jt->journalTransLines as $jtl) {
                if ($jtl->status == JournalTransLine::STATUS_CANCELLED) continue;
                if (preg_match('/NPR Detail #(\d+)/', $jtl->remark, $matches)) {
                    $detailId = (int)$matches[1];
                    $received[$detailId] = ($received[$detailId] ?? 0) + (float)$jtl->qty;
                } else {
                    $received['prod_' . $jtl->product_id] = ($received['prod_' . $jtl->product_id] ?? 0) + (float)$jtl->qty;
                }
            }
        }
        return $received;
    }

    public function getReceiveStatus()
    {
        $details = $this->purchaseDetails;
        if (empty($details)) {
            return self::RECEIVE_STATUS_NONE;
        }

        $receivedMap = $this->getReceivedQtyPerDetail();
        $totalOrdered = 0;
        $totalReceived = 0;

        foreach ($details as $detail) {
            $ordered = (float)$detail->uqnty;
            $totalOrdered += $ordered;
            $rec = $receivedMap[$detail->id] ?? ($receivedMap['prod_' . static::findProductIdByStkcod($detail->stkcod)] ?? 0);
            $totalReceived += min($ordered, $rec);
        }

        if ($totalReceived <= 0) {
            return self::RECEIVE_STATUS_NONE;
        } elseif ($totalReceived >= $totalOrdered) {
            return self::RECEIVE_STATUS_COMPLETED;
        } else {
            return self::RECEIVE_STATUS_PARTIAL;
        }
    }

    public function getReceiveStatusBadge()
    {
        $status = $this->getReceiveStatus();
        switch ($status) {
            case self::RECEIVE_STATUS_COMPLETED:
                return '<span class="badge badge-success"><i class="fas fa-check-circle mr-1"></i>รับสินค้าครบแล้ว</span>';
            case self::RECEIVE_STATUS_PARTIAL:
                return '<span class="badge badge-warning text-dark"><i class="fas fa-clock mr-1"></i>รับบางส่วน</span>';
            case self::RECEIVE_STATUS_NONE:
            default:
                return '<span class="badge badge-secondary"><i class="fas fa-box mr-1"></i>ยังไม่ได้รับ</span>';
        }
    }

    /**
     * Get document sequence data for timeline
     */
    public function getDocumentSequenceData()
    {
        $steps = [];
        // 1. สร้าง
        $steps[] = ['name' => 'สร้างบันทึกซื้อ', 'status' => 1, 'date' => $this->created_at ? date('d/m/Y H:i', $this->created_at) : ''];
        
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
        $recvStatus = $this->getReceiveStatus();
        if ($recvStatus == self::RECEIVE_STATUS_COMPLETED) {
            $steps[] = ['name' => 'รับสินค้าครบแล้ว', 'status' => 1, 'date' => ''];
        } else if ($recvStatus == self::RECEIVE_STATUS_PARTIAL) {
            $steps[] = ['name' => 'รับสินค้าบางส่วน', 'status' => 1, 'date' => ''];
        } else {
            $steps[] = ['name' => 'รับสินค้า', 'status' => 0, 'date' => ''];
        }

        // 4. PV / จ่ายเงิน
        $refs = \backend\models\PaymentVoucherRef::find()
            ->alias('r')
            ->innerJoin('payment_voucher pv', 'r.payment_voucher_id = pv.id')
            ->where(['r.ref_type' => \backend\models\PaymentVoucherRef::REF_TYPE_NONE_PR, 'r.ref_id' => $this->id])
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

    public function getVendor()
    {
        // 1. ค้นหาจาก supcod ถ้าเป็นตัวเลข ID ตรงๆ
        if (!empty($this->supcod) && is_numeric($this->supcod)) {
            $v = \backend\models\Vendor::findOne($this->supcod);
            if ($v) {
                return $v;
            }
        }

        // 2. ค้นหาจาก supcod ถ้าตรงกับ code (เช่น VA760)
        if (!empty($this->supcod)) {
            $v = \backend\models\Vendor::findOne(['code' => trim($this->supcod)]);
            if ($v) {
                return $v;
            }
        }

        // 3. ค้นหาจาก taxid โดยเลือก Vendor ที่มีข้อมูลธนาคารหรือ id ล่าสุด
        if (!empty($this->taxid)) {
            $cleanTax = preg_replace('/[^0-9]/', '', $this->taxid);
            // หา vendor ที่มี bank_name หรือ account_num ก่อน
            $v = \backend\models\Vendor::find()
                ->where(['taxid' => $cleanTax])
                ->andWhere(['or', ['!=', 'bank_name', ''], ['!=', 'account_num', '']])
                ->orderBy(['id' => SORT_DESC])
                ->one();
            if ($v) {
                return $v;
            }
            $v = \backend\models\Vendor::find()
                ->where(['taxid' => $cleanTax])
                ->orderBy(['id' => SORT_DESC])
                ->one();
            if ($v) {
                return $v;
            }
        }

        // 4. ค้นหาจาก supnam (ชื่อผู้ขาย)
        if (!empty($this->supnam)) {
            $cleanName = trim($this->supnam);
            $v = \backend\models\Vendor::find()
                ->where(['name' => $cleanName])
                ->andWhere(['or', ['!=', 'bank_name', ''], ['!=', 'account_num', '']])
                ->orderBy(['id' => SORT_DESC])
                ->one();
            if ($v) {
                return $v;
            }
            $v = \backend\models\Vendor::find()
                ->where(['like', 'name', $cleanName])
                ->orderBy(['id' => SORT_DESC])
                ->one();
            if ($v) {
                return $v;
            }
        }

        // 5. fallback ค้นหาจาก supcod กับ name
        if (!empty($this->supcod)) {
            $v = \backend\models\Vendor::find()
                ->where(['like', 'name', trim($this->supcod)])
                ->orderBy(['id' => SORT_DESC])
                ->one();
            if ($v) {
                return $v;
            }
        }

        return null;
    }

    public function getVendorFullAddress()
    {
        $vendor = $this->getVendor();
        if ($vendor) {
            // ดึงจากฟิลด์ที่อยู่ของ Vendor
            $vFull = trim($vendor->full_address ?? '');
            $vParts = array_filter([
                trim($vendor->home_number ?? ''),
                trim($vendor->street ?? ''),
                trim($vendor->aisle ?? ''),
                trim($vendor->district_name ?? ''),
                trim($vendor->city_name ?? ''),
                trim($vendor->province_name ?? ''),
                trim($vendor->zipcode ?? '')
            ]);
            $vConstructed = implode(' ', $vParts);

            // หาก vendor มีการกรอกที่อยู่แยกฟิลด์ไว้ (เช่น รูปที่ส่งมา 78/23 หมู่ที่ 5...) ให้ใช้อันนี้ก่อน
            if (!empty($vConstructed) && strlen($vConstructed) > 10) {
                return $vConstructed;
            }
            if (!empty($vFull)) {
                return $vFull;
            }
        }

        // หากไม่มีใน Vendor ให้ใช้จากเอกสาร PurchaseMaster
        $addrParts = array_filter([
            trim($this->addr01 ?? ''),
            trim($this->addr02 ?? ''),
            trim($this->addr03 ?? ''),
            trim($this->zipcod ?? '')
        ]);
        return implode(' ', $addrParts);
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
            Yii::error('Failed to ensure reject columns for purchase_master: ' . $e->getMessage());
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
                    $db->createCommand("ALTER TABLE " . self::tableName() . " MODIFY `recall_reason` TEXT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL")->execute();
                }
                if (!isset($table->columns['recall_by'])) {
                    $db->createCommand()->addColumn(self::tableName(), 'recall_by', 'INT(11) NULL')->execute();
                }
                if (!isset($table->columns['recall_at'])) {
                    $db->createCommand()->addColumn(self::tableName(), 'recall_at', 'DATETIME NULL')->execute();
                }
                if (!isset($table->columns['approve_by'])) {
                    $db->createCommand()->addColumn(self::tableName(), 'approve_by', 'INT(11) NULL AFTER approve_status')->execute();
                }
                if (!isset($table->columns['approve_date'])) {
                    $db->createCommand()->addColumn(self::tableName(), 'approve_date', 'DATETIME NULL AFTER approve_by')->execute();
                }
                $detailTable = $db->getTableSchema(\backend\models\PurchaseDetail::tableName());
                if ($detailTable && !isset($detailTable->columns['tax_percent'])) {
                    $db->createCommand()->addColumn(\backend\models\PurchaseDetail::tableName(), 'tax_percent', 'DECIMAL(5,2) DEFAULT 0')->execute();
                    $db->getSchema()->refreshTableSchema(\backend\models\PurchaseDetail::tableName());
                }
                $db->getSchema()->refreshTableSchema(self::tableName());
            }
        } catch (\Exception $e) {
            Yii::error('Failed to ensure recall columns for purchase_master: ' . $e->getMessage());
        }
    }
}