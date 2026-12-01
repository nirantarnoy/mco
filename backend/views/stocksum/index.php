<?php

use backend\models\Stocksum;
use yii\helpers\Html;
use yii\helpers\Url;
use yii\grid\ActionColumn;
use kartik\grid\GridView;
use yii\widgets\Pjax;

/** @var yii\web\View $this */
/** @var backend\models\StocksumSearch $searchModel */
/** @var yii\data\ActiveDataProvider $dataProvider */

$this->title = 'สินค้าคงเหลือ';
$this->params['breadcrumbs'][] = $this->title;
?>
<div class="stocksum-index">

    <?php Pjax::begin(); ?>
    <?php echo $this->render('_search', ['model' => $searchModel]); ?>

    <?= GridView::widget([
        'dataProvider' => $dataProvider,
        // 'filterModel' => $searchModel,
        'columns' => [
            ['class' => 'yii\grid\SerialColumn'],

            // 'id',
            // 'company_id',
            [
                'attribute' => 'warehouse_id',
                'value' => function ($data) {
                    return \backend\models\Warehouse::findName($data->warehouse_id);
                }
            ],

            [
                'attribute' => 'product_id',
                'label' => 'ชื่อสินค้า / รายละเอียด',
                'format' => 'raw',
                'value' => function ($data) {
                    $html = '<a href="' . Url::to(['product/view', 'id' => $data->product_id]) . '"><strong>' . Html::encode(\backend\models\Product::findName($data->product_id)) . '</strong></a>';
                    $lotDesc = $data->getLotDescription('html');
                    if (!empty($lotDesc)) {
                        $html .= '<div class="mt-1" style="font-size: 0.9em; line-height: 1.4; color: #17a2b8;">' . $lotDesc . '</div>';
                    }
                    return $html;
                }
            ],
            [
                'attribute' => 'lot_no',
                'label' => 'Lot No.',
                'value' => function($data) {
                    return $data->lot_no ? $data->lot_no : '-';
                }
            ],
            'qty',
            [
                'label' => 'ราคาต่อหน่วย (THB)',
                'format' => 'raw',
                'contentOptions' => ['class' => 'text-right'],
                'headerOptions' => ['class' => 'text-right'],
                'value' => function ($data) {
                    $info = \backend\models\StockSum::getUnitPriceInfoFor($data->product_id, $data->lot_no, $data->product);
                    $html = number_format($info['unit_price'], 2);
                    if (!empty($info['is_converted'])) {
                        $html .= '<div class="text-muted" style="font-size: 0.78em;">(' . number_format($info['original_price'], 2) . ' ' . Html::encode($info['currency_code']) . ' &times; ' . number_format($info['exchange_rate'], 4) . ')</div>';
                    }
                    return $html;
                }
            ],
            [
                'label' => 'มูลค่าคงเหลือ (THB)',
                'format' => 'raw',
                'contentOptions' => ['class' => 'text-right'],
                'headerOptions' => ['class' => 'text-right'],
                'value' => function ($data) {
                    $info = \backend\models\StockSum::getUnitPriceInfoFor($data->product_id, $data->lot_no, $data->product);
                    return number_format((float)$data->qty * (float)$info['unit_price'], 2);
                }
            ],

        ],
    ]); ?>

    <?php Pjax::end(); ?>

</div>
