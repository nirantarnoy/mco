<?php

namespace backend\models;

use Yii;
use yii\db\ActiveRecord;
use yii\behaviors\TimestampBehavior;
use yii\behaviors\BlameableBehavior;
use yii\db\Expression;

/**
 * This is the model class for table "invoices".
 *
 * @property int $id
 * @property string $invoice_type
 * @property string $invoice_number
 * @property string $invoice_date
 * @property string|null $customer_code
 * @property string $customer_name
 * @property string|null $customer_address
 * @property string|null $customer_tax_id
 * @property string|null $po_number
 * @property string|null $po_date
 * @property string|null $credit_terms
 * @property string|null $due_date
 * @property float $subtotal
 * @property float|null $discount_percent
 * @property float|null $discount_amount
 * @property float|null $vat_percent
 * @property float|null $vat_amount
 * @property float $total_amount
 * @property string|null $total_amount_text
 * @property string|null $payment_due_date
 * @property string|null $check_due_date
 * @property string|null $notes
 * @property int $status
 * @property int|null $created_by
 * @property int|null $updated_by
 * @property string $created_at
 * @property string $updated_at
 *
 * @property InvoiceItem[] $items
 * @property Customer $customer
 */
class Invoice extends ActiveRecord
{
//    const TYPE_QUOTATION = 1;
//    const TYPE_BILL_PLACEMENT = 2;
//    const TYPE_TAX_INVOICE = 3;
//    const TYPE_RECEIPT = 4;
    const TYPE_QUOTATION = 'quotation';
    const TYPE_BILL_PLACEMENT = 'bill_placement';
    const TYPE_TAX_INVOICE = 'tax_invoice';
    const TYPE_RECEIPT = 'receipt';

    const STATUS_ACTIVE = 1;
    const STATUS_CANCELLED = 0;

    /**
     * {@inheritdoc}
     */
    public static function tableName()
    {
        return 'invoices';
    }

    /**
     * {@inheritdoc}
     */
    public function behaviors()
    {
        return [
            [
                'class' => TimestampBehavior::class,
                'createdAtAttribute' => 'created_at',
                'updatedAtAttribute' => 'updated_at',
                'value' => date('Y-m-d H:i:s'),
            ],
            [
                'class' => BlameableBehavior::class,
                'createdByAttribute' => 'created_by',
                'updatedByAttribute' => 'updated_by',
            ],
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
            [['invoice_type', 'invoice_date', 'customer_name'], 'required'],
            [['status', 'job_id', 'payment_term_id','customer_id','quotation_id','pay_for_emp_id'], 'integer'],
            [['invoice_date', 'po_date', 'due_date', 'payment_due_date', 'check_due_date'], 'safe'],
            [['customer_address', 'notes'], 'string'],
            [['subtotal', 'discount_percent', 'discount_amount', 'vat_percent', 'vat_amount', 'total_amount'], 'number', 'min' => 0],
            [['discount_percent', 'vat_percent'], 'number', 'max' => 100],
            [['invoice_number', 'po_number'], 'string', 'max' => 50],
            [['customer_code', 'customer_tax_id'], 'string', 'max' => 20],
            [['customer_name'], 'string', 'max' => 255],
            [['credit_terms'], 'string', 'max' => 100],
            [['total_amount_text','special_note'], 'string', 'max' => 500],
            [['invoice_type'], 'in', 'range' => [self::TYPE_QUOTATION, self::TYPE_BILL_PLACEMENT, self::TYPE_TAX_INVOICE, self::TYPE_RECEIPT]],
            [['invoice_number'], 'unique', 'targetAttribute' => ['invoice_number', 'invoice_type'], 'filter' => ['status' => self::STATUS_ACTIVE]],
        ];
    }

    /**
     * {@inheritdoc}
     */
    public function attributeLabels()
    {
        return [
            'id' => 'ID',
            'invoice_type' => 'ประเภทเอกสาร',
            'invoice_number' => 'เลขที่เอกสาร',
            'invoice_date' => 'วันที่',
            'customer_code' => 'รหัสลูกค้า',
            'customer_name' => 'ชื่อลูกค้า',
            'customer_address' => 'ที่อยู่',
            'customer_tax_id' => 'เลขประจำตัวผู้เสียภาษี',
            'po_number' => 'เลขที่ใบสั่งซื้อ',
            'po_date' => 'วันที่ใบสั่งซื้อ',
            'credit_terms' => 'เงื่อนไขการชำระ',
            'due_date' => 'วันครบกำหนด',
            'subtotal' => 'รวมเงิน',
            'discount_percent' => 'ส่วนลด %',
            'discount_amount' => 'จำนวนส่วนลด',
            'vat_percent' => 'ภาษี %',
            'vat_amount' => 'จำนวนภาษี',
            'total_amount' => 'รวมทั้งสิ้น',
            'total_amount_text' => 'ตัวอักษร',
            'payment_due_date' => 'วันนัดชำระเงิน',
            'check_due_date' => 'วันนัดรับเช็ค',
            'notes' => 'หมายเหตุ',
            'status' => 'สถานะ',
            'created_by' => 'ผู้สร้าง',
            'updated_by' => 'ผู้แก้ไข',
            'created_at' => 'สร้างเมื่อ',
            'updated_at' => 'แก้ไขล่าสุด',
            'job_id' => 'เลขงาน',
            'payment_term_id' => 'เงื่อนไขการชำระ',
            'quotation_id' => 'ใบเสนอราคา',
            'pay_for_emp_id' => 'พนักงาน',
            'customer_id' => 'ลูกค้า',
            'special_note' => 'บันทึกอื่นๆ'
        ];
    }

    /**
     * Gets query for [[Items]].
     *
     * @return \yii\db\ActiveQuery
     */
    public function getItems()
    {
        return $this->hasMany(InvoiceItem::class, ['invoice_id' => 'id'])
            ->orderBy(['sort_order' => SORT_ASC, 'id' => SORT_ASC]);
    }

    /**
     * Gets query for [[Quotation]].
     *
     * @return \yii\db\ActiveQuery
     */
    public function getQuotation()
    {
        return $this->hasOne(Quotation::class, ['id' => 'quotation_id']);
    }

    public function getCustomer()
    {
        return $this->hasOne(Customer::class, ['customer_code' => 'customer_code']);
    }

    public function getJob()
    {
        return $this->hasOne(Job::class, ['id' => 'job_id']);
    }

    public function getPaymentTerm()
    {
        return $this->hasOne(Paymentterm::class, ['id' => 'payment_term_id']);
    }

    /**
     * Get invoice type options
     */
    public static function getTypeOptions()
    {
        return [
            self::TYPE_QUOTATION => 'ใบแจ้งหนี้',
            self::TYPE_BILL_PLACEMENT => 'ใบวางบิล',
            self::TYPE_TAX_INVOICE => 'ใบกำกับภาษี',
            self::TYPE_RECEIPT => 'ใบเสร็จรับเงิน',
        ];
    }

    /**
     * Get invoice type label
     */
    public function getTypeLabel()
    {
        $options = self::getTypeOptions();
        return isset($options[$this->invoice_type]) ? $options[$this->invoice_type] : $this->invoice_type;
    }

    /**
     * Get status options
     */
    public static function getStatusOptions()
    {
        return [
            self::STATUS_ACTIVE => 'ใช้งาน',
            self::STATUS_CANCELLED => 'ยกเลิก',
        ];
    }

    /**
     * Get status label
     */
    public function getStatusLabel()
    {
        $options = self::getStatusOptions();
        return isset($options[$this->status]) ? $options[$this->status] : $this->status;
    }

    /**
     * Get payment status label for GridView
     */
    public function getPaymentStatusLabel()
    {
        if ($this->status == self::STATUS_CANCELLED) {
            return '<span class="badge badge-danger">ยกเลิก</span>';
        }

        if ($this->invoice_type == self::TYPE_QUOTATION || $this->invoice_type == self::TYPE_BILL_PLACEMENT) {
            $has_tax_invoice = InvoiceRelation::find()
                ->alias('r')
                ->innerJoin('invoices c', 'r.child_invoice_id = c.id')
                ->where(['r.parent_invoice_id' => $this->id])
                ->andWhere(['c.status' => self::STATUS_ACTIVE])
                ->andWhere(['c.invoice_type' => self::TYPE_TAX_INVOICE])
                ->exists();

            if (!$has_tax_invoice) {
                $has_tax_invoice = InvoiceRelation::find()
                    ->alias('r1')
                    ->innerJoin('invoice_relations r2', 'r1.child_invoice_id = r2.parent_invoice_id')
                    ->innerJoin('invoices c', 'r2.child_invoice_id = c.id')
                    ->where(['r1.parent_invoice_id' => $this->id])
                    ->andWhere(['c.status' => self::STATUS_ACTIVE])
                    ->andWhere(['c.invoice_type' => self::TYPE_TAX_INVOICE])
                    ->exists();
            }

            // [REMOVED] Overly broad check: this causes partial invoices to show wrong status
            // if (!$has_tax_invoice && $this->quotation_id) {
            //     $has_tax_invoice = self::find()
            //         ->where(['quotation_id' => $this->quotation_id])
            //         ->andWhere(['invoice_type' => self::TYPE_TAX_INVOICE])
            //         ->andWhere(['status' => self::STATUS_ACTIVE])
            //         ->exists();
            // }

            if ($has_tax_invoice) {
                return '<span class="badge badge-success">ดึงไปทำใบกำกับแล้ว</span>';
            }
        }

        if ($this->invoice_type == self::TYPE_TAX_INVOICE) {
            // 1. Check receipt amount from payment history
            $receipt_amount = InvoicePaymentHistory::find()
                ->alias('h')
                ->innerJoin('invoices r', 'h.receipt_id = r.id')
                ->where(['h.invoice_id' => $this->id])
                ->andWhere(['r.status' => self::STATUS_ACTIVE])
                ->andWhere(['r.invoice_type' => self::TYPE_RECEIPT])
                ->sum('h.amount') ?: 0;
            
            // 2. Fallback for direct parent-child relation (Tax Invoice -> Receipt) or 2-hop (Tax Invoice -> Bill Placement -> Receipt)
            if ($receipt_amount == 0) {
                $receipt_ids = InvoiceRelation::find()
                    ->alias('rel')
                    ->innerJoin('invoices r', 'rel.child_invoice_id = r.id')
                    ->where(['rel.parent_invoice_id' => $this->id])
                    ->andWhere(['r.status' => self::STATUS_ACTIVE])
                    ->andWhere(['r.invoice_type' => self::TYPE_RECEIPT])
                    ->select('r.id')
                    ->column();

                if (empty($receipt_ids)) {
                    $receipt_ids = InvoiceRelation::find()
                        ->alias('r1')
                        ->innerJoin('invoice_relations r2', 'r1.child_invoice_id = r2.parent_invoice_id')
                        ->innerJoin('invoices r', 'r2.child_invoice_id = r.id')
                        ->where(['r1.parent_invoice_id' => $this->id])
                        ->andWhere(['r.status' => self::STATUS_ACTIVE])
                        ->andWhere(['r.invoice_type' => self::TYPE_RECEIPT])
                        ->select('r.id')
                        ->column();
                }
                
                if (!empty($receipt_ids)) {
                    $receipt_amount = self::find()->where(['id' => $receipt_ids])->sum('total_amount') ?: 0;
                }
            }

            // 3. Fallback for siblings (e.g. Quotation -> Tax Invoice AND Quotation -> Receipt)
            if ($receipt_amount == 0) {
                // Find all parent IDs of this Tax Invoice
                $parent_ids = InvoiceRelation::find()
                    ->where(['child_invoice_id' => $this->id])
                    ->select('parent_invoice_id')
                    ->column();
                
                if (!empty($parent_ids)) {
                    // Find all receipts that share the same parents and are NOT already linked to another tax invoice
                    $sibling_receipt_ids = InvoiceRelation::find()
                        ->alias('rel')
                        ->innerJoin('invoices r', 'rel.child_invoice_id = r.id')
                        ->where(['rel.parent_invoice_id' => $parent_ids])
                        ->andWhere(['r.status' => self::STATUS_ACTIVE])
                        ->andWhere(['r.invoice_type' => self::TYPE_RECEIPT])
                        ->select('r.id')
                        ->column();

                    if (!empty($sibling_receipt_ids)) {
                        $valid_sibling_ids = [];
                        foreach ($sibling_receipt_ids as $rid) {
                            $linkedOtherInv = InvoicePaymentHistory::find()
                                ->where(['receipt_id' => $rid])
                                ->andWhere(['!=', 'invoice_id', $this->id])
                                ->exists();
                            if (!$linkedOtherInv) {
                                $valid_sibling_ids[] = $rid;
                            }
                        }
                        if (!empty($valid_sibling_ids)) {
                            $receipt_amount = self::find()->where(['id' => $valid_sibling_ids])->sum('total_amount') ?: 0;
                        }
                    }
                }
            }

            // 4. Fallback for manual/unlinked receipts (ป้องกันไม่ให้ดึงใบเสร็จที่ผูกกับใบกำกับใบอื่นใน PO เดียวกันมาแสดงผิด)
            if ($receipt_amount == 0 && !empty($this->invoice_number)) {
                $receipt_amount = self::find()
                    ->where(['po_number' => $this->invoice_number])
                    ->andWhere(['customer_id' => $this->customer_id])
                    ->andWhere(['invoice_type' => self::TYPE_RECEIPT])
                    ->andWhere(['status' => self::STATUS_ACTIVE])
                    ->sum('total_amount') ?: 0;
            }

            if ($receipt_amount == 0 && !empty($this->po_number)) {
                $candidateReceipts = self::find()
                    ->alias('r')
                    ->leftJoin('invoice_relations rel', 'rel.child_invoice_id = r.id')
                    ->leftJoin('invoice_payment_history h', 'h.receipt_id = r.id')
                    ->where(['r.po_number' => $this->po_number])
                    ->andWhere(['r.customer_id' => $this->customer_id])
                    ->andWhere(['r.invoice_type' => self::TYPE_RECEIPT])
                    ->andWhere(['r.status' => self::STATUS_ACTIVE])
                    ->andWhere(['rel.id' => null])
                    ->andWhere(['h.id' => null])
                    ->all();

                foreach ($candidateReceipts as $cand) {
                    if (abs((float)$cand->total_amount - (float)$this->total_amount) < 0.1) {
                        $receipt_amount += (float)$cand->total_amount;
                    }
                }
            }

            if ($receipt_amount > 0) {
                if ($receipt_amount >= ($this->total_amount - 0.1) && $this->total_amount > 0) {
                    return '<span class="badge badge-success">ออกใบเสร็จแล้ว</span>';
                } else {
                    return '<span class="badge badge-warning" style="background-color: #ff9800;">ออกใบเสร็จแล้วบางส่วน</span>';
                }
            } else {
                return '<span class="badge badge-info">ใช้งาน</span>';
            }
        }

        if ($this->invoice_type == self::TYPE_RECEIPT) {
            // Check payments recorded specifically for this receipt
            $total_paid = InvoicePaymentReceipt::find()
                ->where(['invoice_id' => $this->id])
                ->sum('amount') ?: 0;

            // Include extras/adjustments
            $receipt_ids = InvoicePaymentReceipt::find()
                ->select('id')
                ->where(['invoice_id' => $this->id])
                ->column();

            if (!empty($receipt_ids)) {
                $total_extras = InvoicePaymentExtra::find()
                    ->where(['payment_receipt_id' => $receipt_ids])
                    ->sum('amount') ?: 0;
                $total_paid += $total_extras;
            }
            
            if ($total_paid >= ($this->total_amount - 0.1) && $this->total_amount > 0) {
                return '<span class="badge badge-success">ชำระครบ</span>';
            } else {
                return '<span class="badge badge-warning">ค้างชำระ</span>';
            }
        }

        return '<span class="badge badge-info">ใช้งาน</span>';
    }

    /**
     * Generate invoice number
     */
    public function generateInvoiceNumber()
    {
        $year = $this->invoice_date ? date('Y', strtotime($this->invoice_date)) : date('Y');
        $month = $this->invoice_date ? date('m', strtotime($this->invoice_date)) : date('m');
        $prefixes = [
            self::TYPE_QUOTATION => 'QT',
            self::TYPE_BILL_PLACEMENT => 'BP',
            self::TYPE_TAX_INVOICE => 'INV',
            self::TYPE_RECEIPT => 'RE',
        ];

        $prefix = $prefixes[$this->invoice_type] ?? 'DOC';

        $db = Yii::$app->db;
        $transaction = $db->beginTransaction();
        try {
            // Apply monthly sequence only for Quotation (ใบแจ้งหนี้)
            // For other types, keep using yearly sequence (month = 0)
            $isQuotation = ($this->invoice_type == self::TYPE_QUOTATION);
            $queryMonth = $isQuotation ? $month : 0;

            // Get current sequence with FOR UPDATE to prevent race conditions
            $sequence = $db->createCommand("
                SELECT last_number 
                FROM invoice_sequences 
                WHERE invoice_type = :type AND year = :year AND month = :month
                FOR UPDATE
            ")->bindValues([
                ':type' => $this->invoice_type,
                ':year' => $year,
                ':month' => $queryMonth,
            ])->queryOne();

            if (!$sequence) {
                $nextNumber = 1;
                $db->createCommand()->insert('invoice_sequences', [
                    'invoice_type' => $this->invoice_type,
                    'year' => $year,
                    'month' => $queryMonth,
                    'last_number' => $nextNumber,
                    'prefix' => $prefix
                ])->execute();
            } else {
                $nextNumber = $sequence['last_number'] + 1;
            }

            // --- SAFETY NET: Ensure the number doesn't already exist in the invoices table ---
            while (true) {
                $generatedNumber = '';
                if ($isQuotation) {
                    // NEW FORMAT for ใบแจ้งหนี้: Year(4) + Month(2) + Running(3)
                    $generatedNumber = $year . $month . str_pad($nextNumber, 3, '0', STR_PAD_LEFT);
                } else if ($this->invoice_type == self::TYPE_BILL_PLACEMENT) {
                    $generatedNumber = $prefix . '-' . $year . '-' . str_pad($nextNumber, 3, '0', STR_PAD_LEFT);
                } else if ($this->invoice_type == self::TYPE_TAX_INVOICE) {
                    $generatedNumber = $prefix . substr($year, -2) . str_pad($nextNumber, 5, '0', STR_PAD_LEFT);
                } else {
                    $generatedNumber = $prefix . substr($year, -2) . '-' . str_pad($nextNumber, 6, '0', STR_PAD_LEFT);
                }

                $exists = self::find()->where(['invoice_number' => $generatedNumber, 'invoice_type' => $this->invoice_type, 'status' => self::STATUS_ACTIVE])->exists();
                if (!$exists) {
                    break;
                }
                $nextNumber++;
            }

            // Update sequence with the final number used
            $db->createCommand()->update('invoice_sequences', 
                ['last_number' => $nextNumber], 
                ['invoice_type' => $this->invoice_type, 'year' => $year, 'month' => $queryMonth]
            )->execute();

            $transaction->commit();
            return $generatedNumber;
        } catch (\Exception $e) {
            $transaction->rollBack();
            throw $e;
        }
    }

    /**
     * Before save
     */
    public function beforeSave($insert)
    {
        if (parent::beforeSave($insert)) {
            if ($insert && empty($this->invoice_number)) {
                $this->invoice_number = $this->generateInvoiceNumber();
            }

            if ($this->quotation_id) {
                if (empty($this->job_id)) {
                    $job = Job::find()->where(['quotation_id' => $this->quotation_id])->one();
                    if ($job) {
                        $this->job_id = $job->id;
                    }
                }

                $quotation = Quotation::findOne($this->quotation_id);
                if ($quotation && !empty($quotation->customer_id)) {
                    $this->customer_id = $quotation->customer_id;
                }
            }

            // For receipts with parent invoice relation, inherit customer_id from parent invoice
            if ($this->invoice_type === self::TYPE_RECEIPT && !empty($this->id)) {
                $relation = InvoiceRelation::find()->where(['child_invoice_id' => $this->id])->one();
                if ($relation && $relation->parentInvoice && !empty($relation->parentInvoice->customer_id)) {
                    $this->customer_id = $relation->parentInvoice->customer_id;
                }
            }

            // Calculate amounts
            $this->calculateAmounts();
            $this->company_id = (\Yii::$app->session->get('company_id') == 100 ? null : \Yii::$app->session->get('company_id'));
            return true;
        }
        return false;
    }

    /**
     * Calculate amounts from items
     */
    public function calculateAmounts()
    {
        $subtotal = 0;
        $vatableSubtotal = 0;
        $model_line = \backend\models\InvoiceItem::find()->where(['invoice_id' => $this->id])->all();
        foreach ($model_line as $item) {
            $subtotal += (float)$item->amount;
            if ((int)$item->has_vat === 1) {
                $vatableSubtotal += (float)$item->amount;
            }
        }

        $this->subtotal = $subtotal;

        // Calculate discount
        if ($this->discount_percent > 0) {
            $this->discount_amount = $subtotal * ($this->discount_percent / 100);
        }

        $afterDiscount = $subtotal - (float)$this->discount_amount;
        if ($afterDiscount < 0) $afterDiscount = 0;

        // Calculate vatable portion after discount (if discount applied)
        $vatableAfterDiscount = $vatableSubtotal;
        if ($subtotal > 0 && (float)$this->discount_amount > 0) {
            $discountRatio = ($subtotal - (float)$this->discount_amount) / $subtotal;
            $vatableAfterDiscount = $vatableSubtotal * $discountRatio;
        }
        if ($vatableAfterDiscount < 0) $vatableAfterDiscount = 0;

        // Calculate VAT from vatable items only
        if ($this->vat_percent > 0) {
            $this->vat_amount = $vatableAfterDiscount * ($this->vat_percent / 100);
        } else {
            $this->vat_amount = 0;
        }

        $this->total_amount = $afterDiscount + (float)$this->vat_amount;

        // Generate amount text
        $this->total_amount_text = \backend\models\PurchReq::numtothai($this->total_amount); // $this->numberToThaiText($this->total_amount);
    }

    /**
     * Update amounts from items
     */
    public function updateAmountsFromItems()
    {
        $this->refresh();
        $this->calculateAmounts();
        return $this->save(false);
    }

    /**
     * Convert number to Thai text
     */
    private function numberToThaiText($number)
    {
        // Simplified Thai number to text conversion
        // You might want to use a more comprehensive library
        $amount = number_format($number, 2, '.', '');
        list($baht, $satang) = explode('.', $amount);

        // Basic conversion - you should implement full Thai number conversion
        if ($satang == '00') {
            return 'จำนวน ' . number_format($baht) . ' บาทถ้วน';
        } else {
            return 'จำนวน ' . number_format($baht) . ' บาท ' . $satang . ' สตางค์';
        }
    }

    /**
     * Copy invoice to create new type
     */
    public function copyToNewType($newType)
    {
        $newInvoice = new self();
        $newInvoice->attributes = $this->attributes;
        $newInvoice->id = null;
        $newInvoice->invoice_type = $newType;
        $newInvoice->invoice_number = null; // Will be generated
        $newInvoice->created_at = null;
        $newInvoice->updated_at = null;

        if ($newInvoice->save()) {
            // Copy items
            foreach ($this->items as $item) {
                $newItem = new InvoiceItem();
                $newItem->attributes = $item->attributes;
                $newItem->id = null;
                $newItem->invoice_id = $newInvoice->id;
                $newItem->save();
            }

            // Create relation
            $relation = new InvoiceRelation();
            $relation->parent_invoice_id = $this->id;
            $relation->child_invoice_id = $newInvoice->id;
            $relation->relation_type = $this->invoice_type . '_to_' . $newType;
            $relation->save();

            return $newInvoice;
        }

        return false;
    }

    public function getBillingInvoiceItems()
    {
        return $this->hasMany(BillingInvoiceItem::class, ['invoice_id' => 'id']);
    }

    // Get unbilled invoices for a customer
    public static function getUnbilledInvoices($customerId)
    {
        return self::find()
            ->where(['customer_id' => $customerId, 'is_billed' => 0,'status' => 1])
            ->orderBy('invoice_date DESC')
            ->all();
    }

    public static function getQuotationNo($inv_id){
        $no = '';
        $model = \backend\models\Invoice::find()->where(['id'=>$inv_id])->one();
        if($model){
            $model_q = \backend\models\Quotation::find()->where(['id'=>$model->quotation_id])->one();
            if($model_q){
                $no = $model_q->quotation_no;
            }
        }
        return $no;
    }

    /**
     * ดึงเลขที่เอกสารอ้างอิง (เช่น ใบแจ้งหนี้/ใบกำกับภาษี ที่ใบเสร็จหรือใบวางบิลนี้อ้างถึง)
     * @return string
     */
    public function getReferenceDocNo()
    {
        $refNos = [];

        // 1. จาก InvoiceRelation (child_invoice_id = this->id)
        $relations = InvoiceRelation::find()
            ->where(['child_invoice_id' => $this->id])
            ->all();

        foreach ($relations as $rel) {
            if ($rel->parentInvoice && !empty($rel->parentInvoice->invoice_number)) {
                $parent = $rel->parentInvoice;
                // ถ้า parent เป็นใบวางบิล ให้ลองสืบหาใบแจ้งหนี้/ใบกำกับภาษีต้นทาง
                if ($parent->invoice_type === self::TYPE_BILL_PLACEMENT) {
                    $grandRel = InvoiceRelation::find()->where(['child_invoice_id' => $parent->id])->one();
                    if ($grandRel && $grandRel->parentInvoice && !empty($grandRel->parentInvoice->invoice_number)) {
                        $refNos[] = $grandRel->parentInvoice->invoice_number;
                    } else {
                        $refNos[] = $parent->invoice_number;
                    }
                } else {
                    $refNos[] = $parent->invoice_number;
                }
            } elseif ($rel->relation_type === 'credit_note_to_receipt') {
                $cn = \backend\models\CreditNote::findOne($rel->parent_invoice_id);
                if ($cn && !empty($cn->document_no)) $refNos[] = $cn->document_no;
            } elseif ($rel->relation_type === 'debit_note_to_receipt') {
                $dn = \backend\models\DebitNote::findOne($rel->parent_invoice_id);
                if ($dn && !empty($dn->document_no)) $refNos[] = $dn->document_no;
            }
        }

        // 2. จาก InvoicePaymentHistory (กรณีใบเสร็จ)
        if (empty($refNos) && $this->invoice_type === self::TYPE_RECEIPT) {
            $histories = InvoicePaymentHistory::find()
                ->where(['receipt_id' => $this->id])
                ->all();
            foreach ($histories as $h) {
                if ($h->invoice && !empty($h->invoice->invoice_number)) {
                    $refNos[] = $h->invoice->invoice_number;
                }
            }
        }

        // 3. จาก quotation_id (ถ้ามี)
        if (empty($refNos) && !empty($this->quotation_id)) {
            $refInv = self::findOne($this->quotation_id);
            if ($refInv && !empty($refInv->invoice_number)) {
                $refNos[] = $refInv->invoice_number;
            } else {
                $refQt = \backend\models\Quotation::findOne($this->quotation_id);
                if ($refQt && !empty($refQt->quotation_no)) {
                    $refNos[] = $refQt->quotation_no;
                }
            }
        }

        // 4. จากรายการสินค้าที่มีระบุเลขที่เอกสาร
        if (empty($refNos)) {
            foreach ($this->items as $item) {
                if (!empty($item->item_description) && preg_match('/(INV\d+|QT\d+|RE\d+[\-\d]*|\b\d{9}\b)/i', $item->item_description, $matches)) {
                    $refNos[] = $matches[1];
                }
            }
        }

        // 5. จาก po_number
        if (empty($refNos) && !empty($this->po_number)) {
            $sibling = self::find()
                ->where(['po_number' => $this->po_number, 'status' => self::STATUS_ACTIVE])
                ->andWhere(['!=', 'id', $this->id])
                ->andFilterWhere(['!=', 'invoice_type', self::TYPE_RECEIPT])
                ->one();
            if ($sibling && !empty($sibling->invoice_number)) {
                $refNos[] = $sibling->invoice_number;
            }
        }

        $refNos = array_unique(array_filter($refNos));
        return !empty($refNos) ? implode(', ', $refNos) : '-';
    }
}