<?php

namespace backend\models;

use Yii;
use yii\db\ActiveRecord;

/**
 * This is the model class for table "stock_sum".
 *
 * @property int $id
 * @property int $product_id
 * @property int $warehouse_id
 * @property float $qty
 * @property string $updated_at
 * @property float $reserve_qty
 * @property string $created_at
 *
 * @property Product $product
 */
class StockSum extends ActiveRecord
{
    /**
     * {@inheritdoc}
     */
    public static function tableName()
    {
        return 'stock_sum';
    }

    /**
     * {@inheritdoc}
     */
    public function rules()
    {
        return [
            [['product_id', 'warehouse_id'], 'required'],
            [['product_id', 'warehouse_id'], 'integer'],
            [['qty', 'reserv_qty'], 'number'],
            [['updated_at', 'created_at'], 'safe'],
            [['lot_no'], 'string', 'max' => 50],
            [['product_id'], 'exist', 'skipOnError' => true, 'targetClass' => Product::class, 'targetAttribute' => ['product_id' => 'id']],
            [['product_id', 'warehouse_id', 'lot_no'], 'unique', 'targetAttribute' => ['product_id', 'warehouse_id', 'lot_no']],
        ];
    }

    /**
     * {@inheritdoc}
     */
    public function attributeLabels()
    {
        return [
            'id' => 'ID',
            'product_id' => 'Product ID',
            'warehouse_id' => 'Warehouse ID',
            'qty' => 'Qty',
            'updated_at' => 'Updated At',
            'reserv_qty' => 'Reserve Qty',
            'created_at' => 'Created At',
            'lot_no' => 'Lot No',
        ];
    }

    /**
     * @return \yii\db\ActiveQuery
     */
    public function getProduct()
    {
        return $this->hasOne(Product::class, ['id' => 'product_id']);
    }

    /**
     * Get available quantity (total qty - reserved qty)
     */
    public function getAvailableQty()
    {
        return $this->qty - $this->reserv_qty;
    }

    public static function updateStock($productId, $warehouseId, $qty, $direction, $lotNo = null)
    {
        $query = self::find()->where(['product_id' => $productId, 'warehouse_id' => $warehouseId]);
        if ($lotNo) {
            $query->andWhere(['lot_no' => $lotNo]);
        } else {
            $query->andWhere(['OR', ['lot_no' => null], ['lot_no' => '']]);
        }
        $stockSum = $query->one();

        if (!$stockSum) {
            $stockSum = new self();
            $stockSum->product_id = $productId;
            $stockSum->warehouse_id = $warehouseId;
            $stockSum->lot_no = $lotNo;
            $stockSum->qty = 0;
            $stockSum->reserv_qty = 0;
            $stockSum->created_at = date('Y-m-d H:i:s');
        }

        if ($direction > 0) {
            $stockSum->qty += $qty;
        } else {
            $stockSum->qty -= $qty;
        }

        $stockSum->updated_at = date('Y-m-d H:i:s');
        if ($stockSum->save(false)) {
            self::updateProductStock($productId);
        }
        return $stockSum;
    }

    /**
     * ตัดสต็อกตรงตาม Lot No. ที่ผู้ใช้ระบุ (Specific Lot Deduction)
     * หาก Lot ที่ระบุไม่พอและยังมีจำนวนเหลือจะตัดที่ Lot นั้นให้ติดลบหรือครบตามยอดเบิก
     * Returns array in same format as deductStockFIFO: [['lot_no' => 'xxx', 'qty' => 10]]
     */
    public static function deductStockByLot($productId, $warehouseId, $lotNo, $qtyToDeduct)
    {
        $lot = self::find()
            ->where([
                'product_id' => $productId,
                'warehouse_id' => $warehouseId,
                'lot_no' => $lotNo,
            ])
            ->one();

        if (!$lot) {
            $lot = new self();
            $lot->product_id = $productId;
            $lot->warehouse_id = $warehouseId;
            $lot->lot_no = $lotNo;
            $lot->qty = 0;
            $lot->reserv_qty = 0;
            $lot->created_at = date('Y-m-d H:i:s');
        }

        $lot->qty -= (float)$qtyToDeduct;
        $lot->updated_at = date('Y-m-d H:i:s');
        $lot->save(false);

        self::updateProductStock($productId);

        return [[
            'lot_no' => $lotNo,
            'qty' => (float)$qtyToDeduct,
        ]];
    }

    /**
     * Deduct stock using FIFO logic based on lot_no (oldest first).
     * Returns an array of deductions: [['lot_no' => 'xxx', 'qty' => 10], ...]
     */
    public static function deductStockFIFO($productId, $warehouseId, $qtyToDeduct)
    {
        $deductions = [];
        $remainingToDeduct = $qtyToDeduct;

        // Get all available lots, ordered by created_at ASC (oldest first)
        // Ensure true FIFO behavior based on the time the stock was received.
        $lots = self::find()
            ->where(['product_id' => $productId, 'warehouse_id' => $warehouseId])
            ->andWhere(['>', 'qty', 0])
            ->orderBy(['created_at' => SORT_ASC, 'id' => SORT_ASC])
            ->all();

        foreach ($lots as $lot) {
            if ($remainingToDeduct <= 0) {
                break;
            }

            $available = $lot->qty;
            if ($available >= $remainingToDeduct) {
                // This lot can fulfill the remaining deduction
                $deductedQty = $remainingToDeduct;
                $lot->qty -= $deductedQty;
                $remainingToDeduct = 0;
            } else {
                // This lot is partially fulfilling the deduction
                $deductedQty = $available;
                $lot->qty = 0;
                $remainingToDeduct -= $deductedQty;
            }

            $lot->updated_at = date('Y-m-d H:i:s');
            $lot->save(false);

            $deductions[] = [
                'lot_no' => $lot->lot_no,
                'qty' => $deductedQty
            ];
        }

        // If after looping we still have remaining qty, it means not enough stock in DB
        // But we must deduct it anyway (allow negative stock) or just put it on a blank lot.
        // Usually, the system should prevent issuing more than available, but if it allows:
        if ($remainingToDeduct > 0) {
            // Find or create a default/empty lot to put the negative balance
            $defaultLot = self::find()->where([
                'product_id' => $productId,
                'warehouse_id' => $warehouseId,
            ])->andWhere(['OR', ['lot_no' => null], ['lot_no' => '']])->one();

            if (!$defaultLot) {
                $defaultLot = new self();
                $defaultLot->product_id = $productId;
                $defaultLot->warehouse_id = $warehouseId;
                $defaultLot->lot_no = null;
                $defaultLot->qty = 0;
                $defaultLot->reserv_qty = 0;
                $defaultLot->created_at = date('Y-m-d H:i:s');
            }

            $defaultLot->qty -= $remainingToDeduct;
            $defaultLot->updated_at = date('Y-m-d H:i:s');
            $defaultLot->save(false);

            $deductions[] = [
                'lot_no' => null,
                'qty' => $remainingToDeduct
            ];
        }

        self::updateProductStock($productId);

        return $deductions;
    }

    public static function updateStockIn($productId, $warehouseId, $qty, $stockType = null)
    {
        return self::updateStock($productId, $warehouseId, $qty, 1);
    }

    public static function updateStockOut($productId, $warehouseId, $qty, $stockType = null)
    {
        return self::updateStock($productId, $warehouseId, $qty, -1);
    }

    protected static function updateProductStock($productId): bool
    {
        $totalStock = self::find()
            ->where(['product_id' => $productId])->sum('qty');
        $product = Product::findOne($productId);
        if ($product) {
            $product->stock_qty = $totalStock ?: 0;
            $product->updated_at = date('Y-m-d H:i:s');
            $product->save(false);
        }
        return true;
    }
    public function beforeSave($insert){
        if (!\Yii::$app->request->isConsoleRequest && \Yii::$app->has('session')) {
            $this->company_id = (\Yii::$app->session->get('company_id') == 100 ? null : \Yii::$app->session->get('company_id'));
        }
        return true;
    }

    private static $_currencyCache = [];
    private static $_purchCache = [];
    private static $_pmCache = [];
    private static $_unitPriceCache = [];

    /**
     * คืนค่ารหัสสกุลเงินจาก currency_id
     */
    public static function getCurrencyCode($currencyId)
    {
        if (empty($currencyId)) {
            return 'THB';
        }
        $key = (string)$currencyId;
        if (!array_key_exists($key, self::$_currencyCache)) {
            if (is_numeric($currencyId)) {
                $curr = Currency::findOne((int)$currencyId);
                self::$_currencyCache[$key] = ($curr && !empty($curr->code)) ? strtoupper(trim($curr->code)) : 'THB';
            } else {
                self::$_currencyCache[$key] = strtoupper(trim((string)$currencyId));
            }
        }
        return self::$_currencyCache[$key];
    }

    /**
     * คืนค่าอัตราแลกเปลี่ยนเพื่อแปลงเป็นเงินบาท (THB)
     * - หากเป็นสกุลเงิน THB หรือไม่ระบุ -> คืน 1.0
     * - หากไม่ใช่ THB และมีการระบุอัตราแลกเปลี่ยน (> 0) -> คืนอัตราแลกเปลี่ยนนั้น
     * - หากไม่ได้ระบุอัตราแลกเปลี่ยน -> คืน 1.0
     */
    public static function getEffectiveExchangeRate($currencyId, $exchangeRate = null, $currencyRate = null)
    {
        $code = self::getCurrencyCode($currencyId);
        if ($code === 'THB' || empty($code)) {
            return 1.0;
        }

        $rate = floatval($exchangeRate);
        if ($rate <= 0) {
            $rate = floatval($currencyRate);
        }

        return ($rate > 0) ? $rate : 1.0;
    }

    /**
     * คำนวณราคาต่อหน่วยเป็นเงินบาท (THB) จากรายการ JournalTransLine ที่รับสินค้าเข้าคลัง
     * รองรับทั้ง PO Receive และ None PR Receive โดยป้องกันการคูณอัตราแลกเปลี่ยนซ้ำ
     *
     * @param JournalTransLine $receiveLine
     * @return array ['unit_price' => float, 'original_price' => float, 'currency_code' => string, 'exchange_rate' => float, 'is_converted' => bool]
     */
    public static function resolveReceiveLineUnitPriceInfo($receiveLine)
    {
        $result = [
            'unit_price' => 0.0,
            'original_price' => 0.0,
            'currency_code' => 'THB',
            'exchange_rate' => 1.0,
            'is_converted' => false,
        ];

        if (!$receiveLine) {
            return $result;
        }

        $jt = $receiveLine->journalTrans;
        $rawSalePrice = (float)($receiveLine->sale_price ?? 0);

        if ($jt && !empty($jt->trans_ref_id)) {
            // 1. รับเข้าจากใบสั่งซื้อ (PO Receive)
            if ((int)$jt->trans_type_id === JournalTrans::TRANS_TYPE_PO_RECEIVE) {
                $poId = (int)$jt->trans_ref_id;
                if (!array_key_exists($poId, self::$_purchCache)) {
                    self::$_purchCache[$poId] = Purch::findOne($poId);
                }
                $po = self::$_purchCache[$poId];
                if ($po) {
                    $currencyCode = self::getCurrencyCode($po->currency_id);
                    $rate = self::getEffectiveExchangeRate($po->currency_id, $po->exchange_rate, $po->currency_rate);
                    $result['currency_code'] = $currencyCode;
                    $result['exchange_rate'] = $rate;

                    // ค้นหา PO Line ที่ตรงกับรายการรับเข้านี้
                    $poLines = PurchLine::find()
                        ->where(['purch_id' => $po->id, 'product_id' => $receiveLine->product_id])
                        ->all();
                    $matchedLine = null;
                    if (count($poLines) === 1) {
                        $matchedLine = $poLines[0];
                    } elseif (count($poLines) > 1) {
                        $lineRemark = trim((string)($receiveLine->remark ?? ''));
                        foreach ($poLines as $pl) {
                            $plPrice = (float)$pl->line_price;
                            if ($rawSalePrice > 0 && (abs($rawSalePrice - $plPrice) < 0.01 || ($rate > 0 && abs($rawSalePrice - ($plPrice * $rate)) < 0.05))) {
                                $matchedLine = $pl;
                                break;
                            }
                            if (!empty($lineRemark) && !empty($pl->product_description) && mb_strpos($lineRemark, trim($pl->product_description)) !== false) {
                                $matchedLine = $pl;
                                break;
                            }
                        }
                        if (!$matchedLine) {
                            $matchedLine = $poLines[0];
                        }
                    }

                    if ($currencyCode !== 'THB' && $rate > 0 && $rate != 1.0) {
                        if ($matchedLine && (float)$matchedLine->line_price > 0) {
                            $origPrice = (float)$matchedLine->line_price;
                            $result['original_price'] = $origPrice;
                            $result['unit_price'] = round($origPrice * $rate, 4);
                            $result['is_converted'] = true;
                            return $result;
                        }
                        if ($rawSalePrice > 0) {
                            $result['original_price'] = $rawSalePrice;
                            $result['unit_price'] = round($rawSalePrice * $rate, 4);
                            $result['is_converted'] = true;
                            return $result;
                        }
                    } else {
                        $price = $rawSalePrice > 0 ? $rawSalePrice : ($matchedLine ? (float)$matchedLine->line_price : 0.0);
                        $result['original_price'] = $price;
                        $result['unit_price'] = $price;
                        return $result;
                    }
                }
            }

            // 2. รับเข้าจากใบซื้อ None PR (None PR Receive)
            if ((int)$jt->trans_type_id === JournalTrans::TRANS_TYPE_NONE_PR_RECEIVE) {
                $pmId = (int)$jt->trans_ref_id;
                if (!array_key_exists($pmId, self::$_pmCache)) {
                    self::$_pmCache[$pmId] = PurchaseMaster::findOne($pmId);
                }
                $pm = self::$_pmCache[$pmId];
                if ($pm) {
                    $currencyCode = self::getCurrencyCode($pm->currency_id);
                    $rate = self::getEffectiveExchangeRate($pm->currency_id, $pm->exchange_rate);
                    $result['currency_code'] = $currencyCode;
                    $result['exchange_rate'] = $rate;

                    // ค้นหา PurchaseDetail ที่ตรงกับรายการรับเข้านี้
                    $matchedDetail = null;
                    if (!empty($receiveLine->remark) && preg_match('/NPR Detail #(\d+)/', $receiveLine->remark, $m)) {
                        $matchedDetail = PurchaseDetail::findOne((int)$m[1]);
                    }
                    if (!$matchedDetail) {
                        $details = PurchaseDetail::find()->where(['purchase_master_id' => $pm->id])->all();
                        foreach ($details as $d) {
                            if (PurchaseMaster::findProductIdByStkcod($d->stkcod) == $receiveLine->product_id) {
                                $matchedDetail = $d;
                                break;
                            }
                        }
                    }

                    if ($currencyCode !== 'THB' && $rate > 0 && $rate != 1.0) {
                        if ($matchedDetail && (float)$matchedDetail->unitpr > 0) {
                            $origPrice = (float)$matchedDetail->unitpr;
                            $result['original_price'] = $origPrice;
                            $result['unit_price'] = round($origPrice * $rate, 4);
                            $result['is_converted'] = true;
                            return $result;
                        }
                        if ($rawSalePrice > 0) {
                            $result['original_price'] = $rawSalePrice;
                            $result['unit_price'] = round($rawSalePrice * $rate, 4);
                            $result['is_converted'] = true;
                            return $result;
                        }
                    } else {
                        $price = $rawSalePrice > 0 ? $rawSalePrice : ($matchedDetail ? (float)$matchedDetail->unitpr : 0.0);
                        $result['original_price'] = $price;
                        $result['unit_price'] = $price;
                        return $result;
                    }
                }
            }
        }

        $result['original_price'] = $rawSalePrice;
        $result['unit_price'] = $rawSalePrice;
        return $result;
    }

    /**
     * คืนข้อมูลราคาต่อหน่วยเป็นเงินบาท (THB) ของสินค้า/Lot ใน StockSum หรือ StockMonthlySnapshot
     *
     * @param int $productId
     * @param string|null $lotNo
     * @param Product|null $product
     * @return array
     */
    public static function getUnitPriceInfoFor($productId, $lotNo = null, $product = null)
    {
        $cacheKey = (int)$productId . '_' . trim((string)$lotNo);
        if (isset(self::$_unitPriceCache[$cacheKey])) {
            return self::$_unitPriceCache[$cacheKey];
        }

        if (!$product && $productId) {
            $product = Product::findOne($productId);
        }

        // 1. ค้นหารายการรับเข้าของ Lot นี้จาก PO หรือ None PR
        $receiveQuery = JournalTransLine::find()
            ->joinWith('journalTrans')
            ->where(['journal_trans_line.product_id' => $productId])
            ->andWhere(['journal_trans.trans_type_id' => [
                JournalTrans::TRANS_TYPE_PO_RECEIVE,
                JournalTrans::TRANS_TYPE_NONE_PR_RECEIVE
            ]])
            ->andWhere(['!=', 'journal_trans.status', JournalTrans::STATUS_CANCELLED]);

        if ($lotNo !== null && $lotNo !== '') {
            $receiveQuery->andWhere(['journal_trans_line.lot_no' => $lotNo]);
        } else {
            $receiveQuery->andWhere(['or', ['journal_trans_line.lot_no' => null], ['journal_trans_line.lot_no' => '']]);
        }

        $receiveLine = $receiveQuery->orderBy(['journal_trans.id' => SORT_DESC])->one();
        if ($receiveLine) {
            $info = self::resolveReceiveLineUnitPriceInfo($receiveLine);
            if ($info['unit_price'] > 0) {
                return self::$_unitPriceCache[$cacheKey] = $info;
            }
        }

        // 2. Fallback: ใช้ cost_price หรือ sale_price ของสินค้า
        if ($product) {
            $fallbackPrice = $product->cost_price > 0 ? (float)$product->cost_price : ($product->sale_price > 0 ? (float)$product->sale_price : 0.0);
            if ($fallbackPrice > 0) {
                return self::$_unitPriceCache[$cacheKey] = [
                    'unit_price' => $fallbackPrice,
                    'original_price' => $fallbackPrice,
                    'currency_code' => 'THB',
                    'exchange_rate' => 1.0,
                    'is_converted' => false,
                ];
            }
        }

        // 3. Fallback สุดท้าย: ค้นหารายการรับเข้าล่าสุดของสินค้านี้ (แปลงสกุลเงินให้ด้วยหากไม่ใช่ THB)
        $latestReceive = JournalTransLine::find()
            ->joinWith('journalTrans')
            ->where(['journal_trans_line.product_id' => $productId])
            ->andWhere(['journal_trans.trans_type_id' => [
                JournalTrans::TRANS_TYPE_PO_RECEIVE,
                JournalTrans::TRANS_TYPE_NONE_PR_RECEIVE
            ]])
            ->andWhere(['!=', 'journal_trans.status', JournalTrans::STATUS_CANCELLED])
            ->orderBy(['journal_trans.id' => SORT_DESC])
            ->one();

        if ($latestReceive) {
            $info = self::resolveReceiveLineUnitPriceInfo($latestReceive);
            if ($info['unit_price'] > 0) {
                return self::$_unitPriceCache[$cacheKey] = $info;
            }
        }

        return self::$_unitPriceCache[$cacheKey] = [
            'unit_price' => 0.0,
            'original_price' => 0.0,
            'currency_code' => 'THB',
            'exchange_rate' => 1.0,
            'is_converted' => false,
        ];
    }

    /**
     * ซิงค์ราคาเงินบาท (THB) ลงใน journal_trans_line และ stock_trans ของรายการรับเข้าที่อ้างอิง PO หรือ None PR
     * ใช้เมื่อมีการแก้ไขสกุลเงิน / อัตราแลกเปลี่ยน / ราคาในเอกสารต้นทางหลังรับสินค้าเข้าคลังไปแล้ว
     */
    public static function syncReceivePricesForDocument($transTypeId, $docId)
    {
        if (empty($docId)) {
            return 0;
        }
        // เคลียร์ cache เพื่อให้โหลดข้อมูลล่าสุดจาก DB
        unset(self::$_purchCache[(int)$docId], self::$_pmCache[(int)$docId]);
        self::$_unitPriceCache = [];

        $jts = JournalTrans::find()
            ->where(['trans_type_id' => $transTypeId, 'trans_ref_id' => $docId])
            ->andWhere(['!=', 'status', JournalTrans::STATUS_CANCELLED])
            ->all();

        $updated = 0;
        foreach ($jts as $jt) {
            foreach ($jt->journalTransLines as $jtl) {
                $info = self::resolveReceiveLineUnitPriceInfo($jtl);
                if ($info['unit_price'] > 0) {
                    $newUnitPrice = round((float)$info['unit_price'], 4);
                    $newLinePrice = round($newUnitPrice * (float)$jtl->qty, 2);
                    $jtl->sale_price = $newUnitPrice;
                    $jtl->line_price = $newLinePrice;
                    if ($jtl->save(false)) {
                        $updated++;
                    }

                    // อัปเดต StockTrans ที่ตรงกันด้วย
                    $stQuery = StockTrans::find()
                        ->where([
                            'journal_trans_id' => $jt->id,
                            'product_id' => $jtl->product_id,
                            'trans_type_id' => $transTypeId,
                        ]);
                    if ($jtl->lot_no !== null && $jtl->lot_no !== '') {
                        $stQuery->andWhere(['lot_no' => $jtl->lot_no]);
                    }
                    $stockTransList = $stQuery->all();
                    foreach ($stockTransList as $st) {
                        $st->line_price = round($newUnitPrice * (float)$st->qty, 2);
                        $st->save(false);
                    }
                }
            }
        }
        return $updated;
    }

    /**
     * คืนข้อมูลราคาต่อหน่วยเป็นเงินบาท (THB) ของ StockSum เรคคอร์ดปัจจุบัน
     */
    public function getUnitPriceInfo()
    {
        return self::getUnitPriceInfoFor($this->product_id, $this->lot_no, $this->product);
    }

    /**
     * ดึงรายละเอียดสินค้าจาก JournalTransLine หรือ StockTrans ตาม lot_no
     * @param string $format 'html' หรือ 'text'
     * @return string
     */
    public function getLotDescription($format = 'html')
    {
        return self::getLotDescriptionFor($this->product_id, $this->lot_no, $format);
    }

    public static function getLotDescriptionFor($productId, $lotNo, $format = 'html')
    {
        if (empty($lotNo)) {
            return '';
        }

        $lines = JournalTransLine::find()
            ->where(['product_id' => $productId, 'lot_no' => $lotNo])
            ->all();

        $descriptions = [];
        if (!empty($lines)) {
            $isMulti = count($lines) > 1;
            foreach ($lines as $line) {
                $remark = trim($line->remark ?? '');
                if ($remark) {
                    $clean = preg_replace('/^NPR Detail #\d+\s*\|\s*/i', '', $remark);
                    $descItem = $clean;
                    if ($isMulti && $line->qty > 0) {
                        $descItem .= ' (' . number_format($line->qty, 0) . ')';
                    }
                    if (!in_array($descItem, $descriptions)) {
                        $descriptions[] = $descItem;
                    }
                }
            }
        }

        if (empty($descriptions)) {
            $trans = StockTrans::find()
                ->where(['product_id' => $productId, 'lot_no' => $lotNo])
                ->andWhere(['!=', 'remark', ''])
                ->andWhere(['not', ['remark' => null]])
                ->all();
            foreach ($trans as $t) {
                $remark = trim($t->remark ?? '');
                if ($remark) {
                    $clean = preg_replace('/^NPR Detail #\d+\s*\|\s*/i', '', $remark);
                    if (!in_array($clean, $descriptions)) {
                        $descriptions[] = $clean;
                    }
                }
            }
        }

        if (empty($descriptions)) {
            return '';
        }

        if ($format === 'text') {
            return implode(' | ', $descriptions);
        }

        if (count($descriptions) > 1) {
            return implode('<br>', array_map(function($d) {
                return '<span class="text-secondary">• ' . \yii\helpers\Html::encode($d) . '</span>';
            }, $descriptions));
        }

        return \yii\helpers\Html::encode($descriptions[0]);
    }
}