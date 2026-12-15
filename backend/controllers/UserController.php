<?php

namespace backend\controllers;

use backend\models\UsergroupSearch;
use Yii;
use backend\models\User;
use backend\models\UserSearch;
use yii\filters\AccessControl;
use yii\web\Controller;
use yii\web\ForbiddenHttpException;
use yii\web\NotFoundHttpException;
use yii\filters\VerbFilter;
use yii\web\Session;

/**
 * UserController implements the CRUD actions for User model.
 */
class UserController extends BaseController
{
    public $enableCsrfValidation = false;
    public function behaviors()
    {
        return [
            'verbs' => [
                'class' => VerbFilter::className(),
                'actions' => [
                    'delete' => ['POST','GET'],
                    'resetpassword' => ['POST','GET'],
                    'resetpasswordall' => ['POST','GET'],
                ],
            ],
//            'access'=>[
//                'class'=>AccessControl::className(),
//                'denyCallback' => function ($rule, $action) {
//                    throw new ForbiddenHttpException('คุณไม่ได้รับอนุญาติให้เข้าใช้งาน!');
//                },
//                'rules'=>[
//                    [
//                        'allow'=>true,
//                        'roles'=>['@'],
//                        'matchCallback'=>function($rule,$action){
//                            $currentRoute = \Yii::$app->controller->getRoute();
//                            if(\Yii::$app->user->can($currentRoute)){
//                                return true;
//                            }
//                        }
//                    ]
//                ]
//            ],
        ];
    }

    /**
     * Lists all User models.
     * @return mixed
     */
    public function actionIndex()
    {
        $viewstatus = 0; // แสดงทุกสถานะเป็นค่าเริ่มต้น (รวม status = 0)

        if(\Yii::$app->request->get('viewstatus')!=null){
            $viewstatus = \Yii::$app->request->get('viewstatus');
        }

        $pageSize = \Yii::$app->request->post("perpage");
        $searchModel = new UserSearch();
        $dataProvider = $searchModel->search(Yii::$app->request->queryParams);
        if($viewstatus ==1){
            $dataProvider->query->andFilterWhere(['status'=>$viewstatus]);
        }
        if($viewstatus == 2){
            $dataProvider->query->andFilterWhere(['status'=>0]);
        }

        $dataProvider->setSort(['defaultOrder' => ['id' => SORT_DESC]]);
        $dataProvider->pagination->pageSize = $pageSize;

        return $this->render('index', [
            'searchModel' => $searchModel,
            'dataProvider' => $dataProvider,
            'perpage' => $pageSize,
            'viewstatus'=>$viewstatus,
        ]);
    }

    /**
     * Displays a single User model.
     * @param integer $id
     * @return mixed
     * @throws NotFoundHttpException if the model cannot be found
     */
    public function actionView($id)
    {
        return $this->render('view', [
            'model' => $this->findModel($id),
        ]);
    }
    public function actionUpdatecustomer($id)
    {
        $customer_id = 0;
        $model = $this->findModel($id);
        if($model){
            $customer_id = $model->customer_ref_id;
        }
       return $this->redirect(['customer/update', 'id' => $customer_id]);
    }

    /**
     * Creates a new User model.
     * If creation is successful, the browser will be redirected to the 'view' page.
     * @return mixed
     */
    public function actionCreate()
    {
        $model = new User();

        if ($model->load(Yii::$app->request->post())) {
            $model->username = trim((string)$model->username);

            // ตรวจสอบชื่อผู้ใช้งานซ้ำก่อนบันทึก เพื่อแสดงแจ้งเตือนที่อ่านง่ายแทนหน้า Error SQL
            if ($model->username !== '' && User::find()->where(['username' => $model->username])->exists()) {
                $msg = "ชื่อผู้ใช้งาน (Username) \"{$model->username}\" มีอยู่ในระบบแล้ว กรุณาใช้ชื่ออื่น";
                $model->addError('username', $msg);
                Yii::$app->session->setFlash('error', $msg);
                return $this->render('create', ['model' => $model]);
            }

            $model->setPassword($model->pwd);
            $model->generateAuthKey();
            $model->email = $model->username . '@vorapat.com';
            //$model->status = $model->status == 1?10:9;
            $model->created_at = date('Y-m-d H:i:s');
            $model->updated_at = date('Y-m-d H:i:s');
            try {
                if ($model->save()) {
                    //$model->assignment();
                    $session = Yii::$app->session;
                    $session->setFlash('msg', 'บันทึกรายการเรียบร้อย');
                    return $this->redirect(['index']);
                }
            } catch (\yii\db\IntegrityException $e) {
                $msg = "ไม่สามารถบันทึกได้: ชื่อผู้ใช้งาน \"{$model->username}\" หรืออีเมลซ้ำกับที่มีอยู่ในระบบแล้ว";
                $model->addError('username', $msg);
                Yii::$app->session->setFlash('error', $msg);
            }
        }

        return $this->render('create', [
            'model' => $model,
        ]);
    }

    public function actionUpdate($id)
    {
        $model = $this->findModel($id);
        $model->getRoleByUser();

        if ($model->load(Yii::$app->request->post())) {
            $model->username = trim((string)$model->username);

            // ตรวจสอบชื่อผู้ใช้งานซ้ำกับ user อื่น
            if ($model->username !== '' && User::find()->where(['username' => $model->username])->andWhere(['!=', 'id', $model->id])->exists()) {
                $msg = "ชื่อผู้ใช้งาน (Username) \"{$model->username}\" มีอยู่ในระบบแล้ว กรุณาใช้ชื่ออื่น";
                $model->addError('username', $msg);
                Yii::$app->session->setFlash('error', $msg);
                return $this->render('update', ['model' => $model]);
            }

            if (!empty($model->pwd)) {
                $model->setPassword($model->pwd);
                $model->generateAuthKey();
            }
            try {
                if ($model->save()) {
                    $model->assignment();
                    $session = \Yii::$app->session;
                    $session->setFlash('msg', 'บันทึกรายการเรียบร้อย');
                    return $this->redirect(['index']);
                }
            } catch (\yii\db\IntegrityException $e) {
                $msg = "ไม่สามารถบันทึกได้: ชื่อผู้ใช้งาน \"{$model->username}\" หรือการกำหนดสิทธิ์ (Role) ซ้ำกับข้อมูลที่มีอยู่แล้ว";
                $model->addError('username', $msg);
                Yii::$app->session->setFlash('error', $msg);
            }
        }

        return $this->render('update', [
            'model' => $model,
        ]);
    }

    /**
     * Deletes an existing User model.
     * If deletion is successful, the browser will be redirected to the 'index' page.
     * @param integer $id
     * @return mixed
     * @throws NotFoundHttpException if the model cannot be found
     */
    public function actionDelete($id)
    {
        $this->findModel($id)->delete();

        return $this->redirect(['index']);
    }

    /**
     * Finds the User model based on its primary key value.
     * If the model is not found, a 404 HTTP exception will be thrown.
     * @param integer $id
     * @return User the loaded model
     * @throws NotFoundHttpException if the model cannot be found
     */
    protected function findModel($id)
    {
        if (($model = User::findOne($id)) !== null) {
            return $model;
        }

        throw new NotFoundHttpException('The requested page does not exist.');
    }
    public function actionPrintlogindaily(){
        $id = \Yii::$app->request->post('find_customer_id');
        $from_date = \Yii::$app->request->post('from_date');
        $to_date = \Yii::$app->request->post('to_date');
        return $this->render('_logindaily',[
            'find_from_date' => $from_date,
            'find_to_date'=> $to_date,
            'find_customer_id'=>$id,
        ]);
    }

    /**
     * รีเซ็ตรหัสผ่านของผู้ใช้งานเป็น Na12345678 (เฉพาะ Admin เท่านั้น และไม่สามารถรีเซ็ต Admin ได้)
     * @param int $id
     * @return mixed
     * @throws ForbiddenHttpException
     */
    public function actionResetpassword($id)
    {
        if (!User::isUserAdmin()) {
            throw new ForbiddenHttpException('เฉพาะผู้ดูแลระบบ (Admin) เท่านั้นที่สามารถรีเซ็ตรหัสผ่านได้');
        }

        $user = $this->findModel($id);
        if (User::isProtectedAdmin($user->id)) {
            Yii::$app->session->setFlash('msg_err', 'ไม่สามารถรีเซ็ตรหัสผ่านของผู้ดูแลระบบ (Admin) ได้');
            return $this->redirect(['index']);
        }

        $user->setPassword('Na12345678');
        $user->generateAuthKey();
        if ($user->save(false)) {
            Yii::$app->session->setFlash('msg_success', "รีเซ็ตรหัสผ่านของ '{$user->username}' เป็น Na12345678 เรียบร้อยแล้ว");
        } else {
            Yii::$app->session->setFlash('msg_err', "เกิดข้อผิดพลาด ไม่สามารถรีเซ็ตรหัสผ่านของ '{$user->username}' ได้");
        }

        return $this->redirect(['index']);
    }

    /**
     * รีเซ็ตรหัสผ่านของผู้ใช้งานทั้งหมด ยกเว้น Admin เป็น Na12345678 (เฉพาะ Admin เท่านั้น)
     * @return mixed
     * @throws ForbiddenHttpException
     */
    public function actionResetpasswordall()
    {
        if (!User::isUserAdmin()) {
            throw new ForbiddenHttpException('เฉพาะผู้ดูแลระบบ (Admin) เท่านั้นที่สามารถรีเซ็ตรหัสผ่านได้');
        }

        $users = User::find()->all();
        $count = 0;
        foreach ($users as $user) {
            if (User::isProtectedAdmin($user->id)) {
                continue;
            }
            $user->setPassword('Na12345678');
            $user->generateAuthKey();
            if ($user->save(false)) {
                $count++;
            }
        }

        Yii::$app->session->setFlash('msg_success', "รีเซ็ตรหัสผ่านผู้ใช้งานทั้งหมด (ยกเว้น Admin) จำนวน {$count} คน เป็น Na12345678 เรียบร้อยแล้ว");

        return $this->redirect(['index']);
    }
}
