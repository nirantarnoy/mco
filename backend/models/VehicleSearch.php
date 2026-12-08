<?php

namespace backend\models;

use yii\base\Model;
use yii\data\ActiveDataProvider;

class VehicleSearch extends Vehicle
{
    public $globalSearch;

    public function rules()
    {
        return [
            [['id', 'status', 'company_id'], 'integer'],
            [['license_plate', 'brand', 'model', 'note', 'globalSearch'], 'safe'],
            [['fuel_rate'], 'number'],
        ];
    }

    public function scenarios()
    {
        return Model::scenarios();
    }

    public function search($params)
    {
        $query = Vehicle::find();

        $dataProvider = new ActiveDataProvider([
            'query' => $query,
            'sort' => ['defaultOrder' => ['id' => SORT_DESC]],
            'pagination' => ['pageSize' => 20],
        ]);

        $this->load($params);

        if (!$this->validate()) {
            return $dataProvider;
        }

        $query->andFilterWhere([
            'id' => $this->id,
            'status' => $this->status,
            'fuel_rate' => $this->fuel_rate,
        ]);

        if (!empty($this->globalSearch)) {
            $kw = trim($this->globalSearch);
            $query->andFilterWhere([
                'or',
                ['like', 'license_plate', $kw],
                ['like', 'brand', $kw],
                ['like', 'model', $kw],
                ['like', 'note', $kw],
            ]);
        }

        $query->andFilterWhere(['like', 'license_plate', $this->license_plate])
            ->andFilterWhere(['like', 'brand', $this->brand])
            ->andFilterWhere(['like', 'model', $this->model]);

        return $dataProvider;
    }
}
