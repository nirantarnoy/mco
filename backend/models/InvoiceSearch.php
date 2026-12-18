<?php

namespace backend\models;

use yii\base\Model;
use yii\data\ActiveDataProvider;
use backend\models\Invoice;

/**
 * InvoiceSearch represents the model behind the search form of `backend\models\Invoice`.
 */
class InvoiceSearch extends Invoice
{
    public $globalSearch;
    public $date_from;
    public $date_to;
    public $ref_search;
    public $payment_status;

    /**
     * {@inheritdoc}
     */
    public function rules()
    {
        return [
            [['id', 'status', 'created_by', 'updated_by', 'job_id', 'payment_term_id', 'quotation_id', 'pay_for_emp_id', 'customer_id'], 'integer'],
            [['invoice_type', 'invoice_number', 'invoice_date', 'customer_code', 'customer_name', 'customer_address', 'customer_tax_id', 'po_number', 'po_date', 'credit_terms', 'due_date', 'total_amount_text', 'payment_due_date', 'check_due_date', 'notes', 'created_at', 'updated_at', 'special_note', 'globalSearch', 'date_from', 'date_to', 'ref_search', 'payment_status'], 'safe'],
            [['subtotal', 'discount_percent', 'discount_amount', 'vat_percent', 'vat_amount', 'total_amount'], 'number'],
        ];
    }

    /**
     * {@inheritdoc}
     */
    public function scenarios()
    {
        // bypass scenarios() implementation in the parent class
        return Model::scenarios();
    }

    /**
     * Creates data provider instance with search query applied
     *
     * @param array $params
     *
     * @return ActiveDataProvider
     */
    public function search($params)
    {
        $query = Invoice::find();

        // กรองตามบริษัทที่เลือกใน session (ยกเว้น 100 = ทุกบริษัท)
        $companyId = \Yii::$app->session->get('company_id');
        if (!empty($companyId) && (int)$companyId !== 100) {
            $query->andWhere(['company_id' => (int)$companyId]);
        }

        // add conditions that should always apply here

        $dataProvider = new ActiveDataProvider([
            'query' => $query,
            'sort' => [
                'defaultOrder' => [
                    'invoice_date' => SORT_DESC,
                    'id' => SORT_DESC,
                ]
            ],
            'pagination' => [
                'pageSize' => 20,
            ],
        ]);

        $this->load($params);

        if (!$this->validate()) {
            // uncomment the following line if you do not want to return any records when validation fails
            // $query->where('0=1');
            return $dataProvider;
        }

        // grid filtering conditions
        $query->andFilterWhere([
            'id' => $this->id,
            'status' => $this->status,
            'subtotal' => $this->subtotal,
            'discount_percent' => $this->discount_percent,
            'discount_amount' => $this->discount_amount,
            'vat_percent' => $this->vat_percent,
            'vat_amount' => $this->vat_amount,
            'total_amount' => $this->total_amount,
            'created_by' => $this->created_by,
            'updated_by' => $this->updated_by,
            'job_id' => $this->job_id,
            'payment_term_id' => $this->payment_term_id,
            'quotation_id' => $this->quotation_id,
            'pay_for_emp_id' => $this->pay_for_emp_id,
            'customer_id' => $this->customer_id,
        ]);



        $query->andFilterWhere(['like', 'invoice_type', $this->invoice_type])
            ->andFilterWhere(['like', 'invoice_number', $this->invoice_number])
            ->andFilterWhere(['like', 'customer_code', $this->customer_code])
            ->andFilterWhere(['like', 'customer_name', $this->customer_name])
            ->andFilterWhere(['like', 'customer_address', $this->customer_address])
            ->andFilterWhere(['like', 'customer_tax_id', $this->customer_tax_id])
            ->andFilterWhere(['like', 'po_number', $this->po_number])
            ->andFilterWhere(['like', 'credit_terms', $this->credit_terms])
            ->andFilterWhere(['like', 'total_amount_text', $this->total_amount_text])
            ->andFilterWhere(['like', 'notes', $this->notes])
            ->andFilterWhere(['like', 'special_note', $this->special_note]);

        if ($this->invoice_date) {
            $query->andFilterWhere(['invoice_date' => $this->invoice_date]);
        }

        // กรองช่วงวันที่ (วันที่ - ถึงวันที่)
        if (!empty($this->date_from)) {
            $query->andWhere(['>=', 'invoice_date', $this->date_from]);
        }
        if (!empty($this->date_to)) {
            $query->andWhere(['<=', 'invoice_date', $this->date_to]);
        }

        // กรองเอกสารอ้างอิง (อ้างอิงใบแจ้งหนี้, PO, RY-QT, Job No.)
        if (!empty($this->ref_search)) {
            $refTerm = trim((string)$this->ref_search);
            $refRelChildIds = InvoiceRelation::find()
                ->alias('ir')
                ->innerJoin('invoices p', 'ir.parent_invoice_id = p.id')
                ->where(['or',
                    ['like', 'p.invoice_number', $refTerm],
                    ['like', 'p.po_number', $refTerm],
                ])
                ->select('ir.child_invoice_id')
                ->column();
            $refQtIds = (new \yii\db\Query())->select('id')->from('quotation')->where(['like', 'quotation_no', $refTerm])->column();
            $refJobIds = (new \yii\db\Query())->select('id')->from('job')->where(['like', 'job_no', $refTerm])->column();

            $refCond = [
                'or',
                ['like', 'po_number', $refTerm],
            ];
            if (!empty($refRelChildIds)) {
                $refCond[] = ['in', 'id', $refRelChildIds];
            }
            if (!empty($refQtIds)) {
                $refCond[] = ['in', 'quotation_id', $refQtIds];
            }
            if (!empty($refJobIds)) {
                $refCond[] = ['in', 'job_id', $refJobIds];
            }
            $query->andWhere($refCond);
        }

        // กรองสถานะการรับเงิน (สำหรับเช็คประวัติการรับเงิน: ชำระครบ / ค้างชำระ / ยกเลิก)
        if (!empty($this->payment_status)) {
            if ($this->payment_status === 'cancelled') {
                $query->andWhere(['status' => 0]);
            } elseif ($this->payment_status === 'paid' || $this->payment_status === 'unpaid') {
                $query->andWhere(['!=', 'status', 0]);
                // คำนวณยอดรับเงินรวม (amount + extras) ต่อ invoice_id
                $paidSub = "COALESCE((SELECT SUM(pr.amount) FROM invoice_payment_receipt pr WHERE pr.invoice_id = invoices.id), 0) + COALESCE((SELECT SUM(pe.amount) FROM invoice_payment_extra pe INNER JOIN invoice_payment_receipt pr2 ON pr2.id = pe.payment_receipt_id WHERE pr2.invoice_id = invoices.id), 0)";
                if ($this->payment_status === 'paid') {
                    $query->andWhere(new \yii\db\Expression("({$paidSub}) >= (invoices.total_amount - 0.01) AND invoices.total_amount > 0"));
                } else {
                    $query->andWhere(new \yii\db\Expression("({$paidSub}) < (invoices.total_amount - 0.01)"));
                }
            }
        }

        if ($this->globalSearch) {
            $term = trim((string)$this->globalSearch);

            $relChildIds = InvoiceRelation::find()
                ->alias('ir')
                ->innerJoin('invoices p', 'ir.parent_invoice_id = p.id')
                ->where(['or',
                    ['like', 'p.invoice_number', $term],
                    ['like', 'p.po_number', $term],
                ])
                ->select('ir.child_invoice_id')
                ->column();

            // ค้นหาจากเลขที่ใบเสนอราคา (เช่น RY-QT..., ARC-QT...)
            $matchedQuotationIds = (new \yii\db\Query())
                ->select('id')
                ->from('quotation')
                ->where(['like', 'quotation_no', $term])
                ->column();

            // ค้นหาจากเลขที่ใบงาน (Job No.)
            $matchedJobIds = (new \yii\db\Query())
                ->select('id')
                ->from('job')
                ->where(['like', 'job_no', $term])
                ->column();

            $searchConditions = [
                'or',
                ['like', 'invoice_number', $term],
                ['like', 'customer_name', $term],
                ['like', 'customer_code', $term],
                ['like', 'po_number', $term],
            ];
            if (!empty($relChildIds)) {
                $searchConditions[] = ['in', 'id', $relChildIds];
            }
            if (!empty($matchedQuotationIds)) {
                $searchConditions[] = ['in', 'quotation_id', $matchedQuotationIds];
            }
            if (!empty($matchedJobIds)) {
                $searchConditions[] = ['in', 'job_id', $matchedJobIds];
            }

            $query->andWhere($searchConditions);
        }

        return $dataProvider;
    }
}
