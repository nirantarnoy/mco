<?php

namespace backend\models;

use NumberFormatter;
use Yii;
use yii\db\ActiveRecord;
use yii\behaviors\TimestampBehavior;

/**
 * This is the model class for table "purch_req".
 *
 * @property int $id
 * @property string|null $purch_req_no
 * @property string|null $purch_req_date
 * @property int|null $vendor_id
 * @property string|null $vendor_name
 * @property int|null $status
 * @property string|null $note
 * @property int|null $approve_status
 * @property float|null $total_amount
 * @property float|null $discount_amount
 * @property float|null $vat_amount
 * @property float|null $net_amount
 * @property string|null $total_text
 * @property int|null $purch_id
 * @property int|null $created_at
 * @property int|null $created_by
 * @property int|null $updated_at
 * @property int|null $updated_by
 *
 * @property PurchReqLine[] $purchReqLines
 */
class PurchReq extends ActiveRecord
{
    const STATUS_DRAFT = 0;
    const STATUS_ACTIVE = 1;
    const STATUS_CANCELLED = 3;

    const APPROVE_STATUS_PENDING = 0;
    const APPROVE_STATUS_APPROVED = 1;
    const APPROVE_STATUS_REJECTED = 2;

    /**
     * @var PurchReqLine[] $purchReqLines for form handling
     */
    public $purchReqLines = [];

    /**
     * {@inheritdoc}
     */
    public static function tableName()
    {
        return 'purch_req';
    }

    /**
     * {@inheritdoc}
     */
    public function behaviors()
    {
        return [
            'timestampcdate' => [
                'class' => \yii\behaviors\AttributeBehavior::className(),
                'attributes' => [
                    ActiveRecord::EVENT_BEFORE_INSERT => 'created_at',
                ],
                'value' => time(),
            ],
            'timestampudate' => [
                'class' => \yii\behaviors\AttributeBehavior::className(),
                'attributes' => [
                    ActiveRecord::EVENT_BEFORE_INSERT => 'updated_at',
                ],
                'value' => time(),
            ],
            'timestampcby' => [
                'class' => \yii\behaviors\AttributeBehavior::className(),
                'attributes' => [
                    ActiveRecord::EVENT_BEFORE_INSERT => 'created_by',
                ],
                'value' => function ($event) {
                    if (Yii::$app instanceof \yii\console\Application) {
                        return 1; // Default to admin/system user ID for console
                    }
                    return Yii::$app->user->id;
                },
            ],
            'timestamuby' => [
                'class' => \yii\behaviors\AttributeBehavior::className(),
                'attributes' => [
                    ActiveRecord::EVENT_BEFORE_UPDATE => 'updated_by',
                ],
                'value' => function ($event) {
                    if (Yii::$app instanceof \yii\console\Application) {
                        return 1;
                    }
                    return Yii::$app->user->id;
                },
            ],

        ];
    }

    /**
     * {@inheritdoc}
     */
    public function rules()
    {
        return [
            [['vendor_id', 'job_id'], 'required'],
            [['purch_req_date'], 'safe'],
            [['vendor_id', 'status', 'approve_status', 'purch_id', 'created_at', 'created_by', 'updated_at', 'updated_by', 'job_id', 'discount_percent', 'vat_percent', 'approve_by', 'reason_title_id', 'req_for_dep_id', 'company_id', 'is_recall', 'recall_by'], 'integer'],
            [['total_amount', 'discount_amount', 'vat_amount', 'net_amount', 'vat_percent', 'discount_total_amount', 'discount_percent'], 'number'],
            [['purch_req_no', 'vendor_name', 'total_text'], 'string', 'max' => 255],
            [['note', 'reason', 'special_note', 'recall_reason'], 'string'],
            [['purch_req_no'], 'unique', 'filter' => ['status' => self::STATUS_ACTIVE]],
            [['required_date', 'approve_date', 'recall_at'], 'safe'],
            [['is_vat'], 'integer'],
        ];
    }

    /**
     * {@inheritdoc}
     */
    public function attributeLabels()
    {
        return [
            'id' => 'ID',
            'purch_req_no' => 'เลขที่ใบขอซื้อ',
            'purch_req_date' => 'วันที่',
            'vendor_id' => 'รหัสผู้ขาย',
            'vendor_name' => 'ชื่อผู้ขาย',
            'status' => 'สถานะ',
            'note' => 'หมายเหตุ',
            'job_id' => 'ใบงาน',
            'approve_status' => 'สถานะอนุมัติ',
            'is_recall' => 'สถานะขอ Recall',
            'recall_reason' => 'เหตุผลการขอ Recall',
            'recall_by' => 'ผู้ขอ Recall',
            'recall_at' => 'เวลาที่ขอ Recall',
            'total_amount' => 'ยอดรวม',
            'discount_amount' => 'ส่วนลด',
            'vat_amount' => 'VAT',
            'net_amount' => 'ยอดรวมสุทธิ',
            'approve_by' => 'ผู้อนุมัติ',
            'total_text' => 'ยอดรวม (ตัวอักษร)',
            'purch_id' => 'รหัสใบสั่งซื้อ',
            'created_at' => 'วันที่สร้าง',
            'created_by' => 'สร้างโดย',
            'updated_at' => 'วันที่แก้ไข',
            'updated_by' => 'แก้ไขโดย',
            'required_date' => 'วันที่ต้องการ',
            'reason' => 'ระบุเหตุผล',
            'reason_title_id' => 'เหตุผลขอซื้อ',
            'req_for_dep_id' => 'ค่าใช้จ่ายสําหรับแผนก',
            'approve_date' => 'วันที่อนุมัติใบขอซื้อ',
            'is_vat' => 'มี VAT',
            'vat_percent' => 'VAT %',
            'special_note' => 'บันทึกอื่นๆ',
            'discount_percent' => 'Discount Percent',
            'discount_total_amount' => 'Discount Total Amount',
        ];
    }

    /**
     * Gets query for [[PurchReqLines]].
     *
     * @return \yii\db\ActiveQuery
     */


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
            self::APPROVE_STATUS_APPROVED => 'อนุมัติ',
            self::APPROVE_STATUS_REJECTED => 'ไม่อนุมัติ',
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
            self::APPROVE_STATUS_APPROVED => '<span class="badge badge-success">อนุมัติ</span>',
            self::APPROVE_STATUS_REJECTED => '<span class="badge badge-danger">ไม่อนุมัติ</span>',
            self::STATUS_CANCELLED => '<span class="badge badge-danger">ยกเลิก</span>',
        ];
        return $badges[$this->approve_status] ?? '<span class="badge badge-secondary">ไม่ระบุ</span>';
    }

    /**
     * Calculate total amount from purch req lines
     */
    public function calculateTotalAmount()
    {
        $total = 0;
        foreach ($this->purchReqLines as $line) {
            $total += $line->line_total;
        }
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

            if ($insert && empty($this->purch_req_no)) {
                $this->purch_req_no = $this->generatePurchReqNo();
            }

            // Convert amount to Thai text
            if (!empty($this->net_amount)) {
                $this->total_text = $this->convertAmountToThaiText($this->net_amount);
            }
            return true;
        }

        return false;
    }

    public static function getNextPurchReqNo($job_id = null, $company_id = null)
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
                $lastSubPr = self::find()
                    ->where(['job_id' => $job_id])
                    ->orderBy(['id' => SORT_DESC])
                    ->one();

                if ($lastSubPr && $lastSubPr->purch_req_no) {
                    $subParts = explode('.', $lastSubPr->purch_req_no);
                    if (count($subParts) >= 2) {
                        $lastSubStr = $subParts[count($subParts) - 1];
                        if (is_numeric($lastSubStr)) {
                            $subNumber = intval($lastSubStr) + 1;
                        }
                    }
                }
            }

            return 'PR-' . sprintf('%05d', $mainNumber) . '-' . $new_job_no . '.' . sprintf('%02d', $subNumber);
        } catch (\Exception $e) {
            return "ERROR: " . $e->getMessage();
        } catch (\Throwable $e) {
            return "THROWABLE: " . $e->getMessage();
        }
    }


    private function generatePurchReqNo()
    {
        return self::getNextPurchReqNo($this->job_id, $this->company_id);
    }

    /**
     * Convert amount to Thai text (simplified version)
     */
    private function convertAmountToThaiText($amount)
    {
        return self::numtothai(number_format($amount, 2, '.', ''));
    }

    public function getPurchReqLines()
    {
        return $this->hasMany(PurchReqLine::class, ['purch_req_id' => 'id']);
    }

    public function getJob()
    {
        return $this->hasOne(Job::class, ['id' => 'job_id']);
    }

    public static function numtothai($num)
    {
        $return = "";
        $num = str_replace(",", "", $num);
        $number = explode(".", $num);

        if (count($number) > 2) {
            return 'รูปแบบข้อมูลไม่ถูกต้อง';
        }

        if (count($number) == 1) {
            $number[1] = "00";
        } else {
            $number[1] = str_pad(substr($number[1], 0, 2), 2, "0", STR_PAD_RIGHT);
        }

        $return .= self::numtothaistring($number[0]) . "บาท";

        $stang = intval($number[1]);

        if ($stang > 0) {
            $return .= self::numtothaistring($number[1]) . "สตางค์";
        } else {
            $return .= "ถ้วน";
        }

        return $return;
    }

    public static function numtothaistring($num)
    {
        $txtnum1 = array('ศูนย์', 'หนึ่ง', 'สอง', 'สาม', 'สี่', 'ห้า', 'หก', 'เจ็ด', 'แปด', 'เก้า');
        $txtnum2 = array('', 'สิบ', 'ร้อย', 'พัน', 'หมื่น', 'แสน', 'ล้าน');

        $num = str_replace(',', '', $num);
        $num = ltrim($num, '0');
        if ($num == '') return 'ศูนย์';

        $return_str = '';
        $len = strlen($num);

        for ($i = 0; $i < $len; $i++) {
            $digit = intval($num[$i]);
            $position = $len - $i - 1;
            $val = $position % 6;

            if ($digit == 0) {
                if ($position > 0 && $position % 6 == 0) {
                    $return_str .= 'ล้าน';
                }
                continue;
            }

            if ($digit == 1 && $val == 0) {
                if ($i == $len - 1 && $len > 1) {
                    $return_str .= 'เอ็ด';
                } elseif ($i != 0 && $position % 6 == 0) {
                    $return_str .= 'เอ็ด';
                } else {
                    $return_str .= 'หนึ่ง';
                }
            } elseif ($digit == 2 && $val == 1) {
                $return_str .= 'ยี่' . $txtnum2[$val];
            } elseif ($digit == 1 && $val == 1) {
                $return_str .= $txtnum2[$val];
            } else {
                $return_str .= $txtnum1[$digit] . $txtnum2[$val];
            }

            if ($position > 0 && $position % 6 == 0) {
                $return_str .= 'ล้าน';
            }
        }

        return $return_str;
    }

    public function getVendor()
    {
        return $this->hasOne(\backend\models\Vendor::className(), ['id' => 'vendor_id']);
    }

    public function getPurchReqDocs()
    {
        return $this->hasMany(\common\models\PurchReqDoc::class, ['purch_req_id' => 'id']);
    }

    public function getAttachedDocuments()
    {
        $docs = [
            'has_doc' => false,
        ];

        if (!empty($this->purchReqDocs)) {
            $docs['has_doc'] = true;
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
            ->where(['r.ref_type' => \backend\models\PaymentVoucherRef::REF_TYPE_PR, 'r.ref_id' => $this->id])
            ->andWhere(['!=', 'pv.status', \backend\models\PaymentVoucher::STATUS_CANCELLED])
            ->all();

        if (empty($refs)) {
            return '';
        }

        $has_draft = false;
        foreach ($refs as $ref) {
            if ($ref->paymentVoucher && $ref->paymentVoucher->status == \backend\models\PaymentVoucher::STATUS_DRAFT) {
                $has_draft = true;
                break;
            }
        }

        if ($has_draft) {
            return '<span class="badge bg-warning text-dark" title="สร้าง PV แล้วแต่ยังไม่ชำระเงิน">สร้าง PV แล้ว (ยังไม่จ่าย)</span>';
        }

        return '<span class="badge bg-success" title="สร้าง PV และชำระเงินแล้ว">สร้าง PV แล้ว (จ่ายแล้ว)</span>';
    }

    public function getRecallUser()
    {
        return $this->hasOne(\backend\models\User::class, ['id' => 'recall_by']);
    }

    public function afterFind()
    {
        parent::afterFind();
        // ป้องกัน VAT หาย: หาก PR มียอด vat_amount > 0 แต่ is_vat เป็น null หรือ 0 ให้ fallback เป็น 1 เสมอ
        if (($this->is_vat === null || $this->is_vat === '' || $this->is_vat == 0) && (float)$this->vat_amount > 0) {
            $this->is_vat = 1;
        }
    }

    public static function ensureRecallColumns()
    {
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
                $db->getSchema()->refreshTableSchema(self::tableName());
            }
        } catch (\Exception $e) {
            Yii::error('Failed to ensure recall columns for purch_req: ' . $e->getMessage());
        }
    }
}