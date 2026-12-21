<?php

namespace backend\models;

use app\behaviors\ActionLogBehavior;
use common\models\LoginLog;
use Yii;
use yii\db\ActiveRecord;
use yii\helpers\ArrayHelper;

date_default_timezone_set('Asia/Bangkok');

class User extends \common\models\User
{
    public function behaviors()
    {
        return [
            // Log การเปลี่ยนแปลงข้อมูล User อัตโนมัติ
            ActionLogBehavior::class,
        ];
    }
    public function rules()
    {
        return
            [
                [['username', 'user_group_id'], 'required'],
                [['username', 'pwd'], 'string'],
                [['user_group_id', 'emp_ref_id', 'status'], 'integer'],
                [['roles'], 'safe'],
            ];
    }

    public function attributeLabels()
    {
        return [
            'roles' => 'Role',
            'username' => 'Username',
            'password' => 'Password',

        ];
    }
    //    public function behaviors()
    //    {
    //        return [
    //            'timestampcdate'=>[
    //                'class'=> \yii\behaviors\AttributeBehavior::className(),
    //                'attributes'=>[
    //                    ActiveRecord::EVENT_BEFORE_INSERT=>'created_at',
    //                ],
    //                'value'=> time(),
    //            ],
    //            'timestampudate'=>[
    //                'class'=> \yii\behaviors\AttributeBehavior::className(),
    //                'attributes'=>[
    //                    ActiveRecord::EVENT_BEFORE_INSERT=>'updated_at',
    //                ],
    //                'value'=> time(),
    //            ],
    ////            'timestampcby'=>[
    ////                'class'=> \yii\behaviors\AttributeBehavior::className(),
    ////                'attributes'=>[
    ////                    ActiveRecord::EVENT_BEFORE_INSERT=>'created_by',
    ////                ],
    ////                'value'=> Yii::$app->user->identity->id,
    ////            ],
    ////            'timestamuby'=>[
    ////                'class'=> \yii\behaviors\AttributeBehavior::className(),
    ////                'attributes'=>[
    ////                    ActiveRecord::EVENT_BEFORE_UPDATE=>'updated_by',
    ////                ],
    ////                'value'=> Yii::$app->user->identity->id,
    ////            ],
    //            'timestampupdate'=>[
    //                'class'=> \yii\behaviors\AttributeBehavior::className(),
    //                'attributes'=>[
    //                    ActiveRecord::EVENT_BEFORE_UPDATE=>'updated_at',
    //                ],
    //                'value'=> time(),
    //            ],
    //        ];
    //    }

    public static function findName($id)
    {
        $model = User::find()->where(['id' => $id])->one();
        return $model != null ? $model->username : '';
    }

    public static function findEmpId($id)
    {
        $model = User::find()->where(['id' => $id])->one();
        return $model != null ? $model->employee_ref_id : 0;
    }
    public static function findUserIdEmpId($id)
    {
        $model = User::find()->where(['employee_ref_id' => $id])->one();
        return $model != null ? $model->id : 0;
    }
    public static function findCustomerId($id)
    {
        $model = User::find()->where(['id' => $id])->one();
        return $model != null ? $model->customer_ref_id : 0;
    }

    public static function findGroup($id)
    {
        $model = User::find()->where(['id' => $id])->one();
        return $model != null ? $model->group_id : 0;
    }

    public static function getIdFromUsername($username)
    {
        $model = User::find()->where(['username' => $username])->one();
        return $model != null ? $model->employee_ref_id : 0;
    }


    public static function findLogintime($id)
    {
        $model = LoginLog::find()->select('MAX(login_date) as login_date')->where(['user_id' => $id])->one();
        return $model != null ? date('H:i', strtotime($model->login_date)) : '';
    }

    public static function findLogindatetime($id)
    {
        $c_date = date('Y-m-d');
        $model = LoginLog::find()->where(['user_id' => $id, 'status' => 1])->one();
        return $model != null ? date('Y-m-d H:i:s', strtotime($model->login_date)) : '';
    }

    public static function findUserType($id)
    {
        $model = \backend\models\Suplier::find()->where(['user_id' => $id])->all();
        return count($model) > 0 ? "suplier" : "user";
    }

    public static function getAllRoles()
    {
        $auth = \Yii::$app->authManager;
        return ArrayHelper::map($auth->getRoles(), 'name', 'name');
    }

    public static function getUserinfo($id)
    {
        $model = User::find()->where(['id' => $id])->one();
        return count($model) > 0 ? $model : null;
    }

    public function getRoleByUser()
    {
        $auth = \Yii::$app->authManager;
        $rolesUser = $auth->getRolesByUser($this->id);
        $roleItems = $this->getAllRoles();
        $roleSelect = [];

        foreach ($roleItems as $key => $roleName) {
            foreach ($rolesUser as $role) {
                if ($key == $role->name) {
                    $roleSelect[$key] = $roleName;
                }
            }
        }
        $this->roles = $roleSelect;
    }

    public function assignment()
    {
        $auth = \Yii::$app->authManager;
        $roleUser = $auth->getRolesByUser($this->id);
        $auth->revokeAll($this->id);
        if ($this->roles != null) {
            foreach ($this->roles as $key => $roleName) {
                $auth->assign($auth->getRole($roleName), $this->id);
            }
        }
    }

    //// Add


    public function findRoleByUser($id)
    {
        $auth = \Yii::$app->authManager;
        $roleUser = $auth->getRolesByUser($id);
        $roleSelect = [];

        foreach ($roleUser as $roleName) {
            array_push($roleSelect, $roleName->name);
        }
        return $roleSelect;
    }

    public static function checkhasrole($user_id, $role_name)
    {
        $res = 0;
        $user_roles = \Yii::$app->authManager->getRolesByUser($user_id);
        if ($user_roles != null) {
            foreach ($user_roles as $value) {
                if ($value->name == $role_name) {
                    $res = 1;
                }
            }
        }
        return $res;
    }

    public static function isUserAdmin($userId = null)
    {
        if ($userId === null) {
            if (!\Yii::$app->has('user') || \Yii::$app->user->isGuest) {
                return false;
            }
            $userId = \Yii::$app->user->id;
            $identity = \Yii::$app->user->identity;
        } else {
            $identity = static::findOne($userId);
        }

        if (!$userId || !$identity) {
            return false;
        }

        if ($userId == 1) {
            return true;
        }

        $username = strtolower($identity->username ?? '');
        if ($username === 'admin' || $username === 'mcoadmin') {
            return true;
        }

        if (isset($identity->user_group_id) && $identity->user_group_id == 1) {
            return true;
        }

        if (self::checkhasrole($userId, 'System Administrator') || 
            self::checkhasrole($userId, 'Administrator') || 
            self::checkhasrole($userId, 'Admin') ||
            self::checkhasrole($userId, 'admin') ||
            self::checkhasrole($userId, 'mcoadmin')) {
            return true;
        }

        if (\Yii::$app->has('user') && \Yii::$app->user->id == $userId) {
            if (\Yii::$app->user->can('System Administrator') || 
                \Yii::$app->user->can('Administrator') || 
                \Yii::$app->user->can('admin') ||
                \Yii::$app->user->can('executive-dashboard/index')) {
                return true;
            }
        }

        return false;
    }

    /**
     * ตรวจสอบสิทธิ์การเข้าถึง Executive Dashboard
     * อนุญาตสำหรับ 4 ผู้ใช้หลัก (Sorakrit, Isareeya, Nattachai, Napaphat) หรือผู้ที่ได้รับสิทธิ์จาก Matrix Permission
     * @param int|null $userId
     * @return bool
     */
    public static function canAccessExecutiveDashboard($userId = null)
    {
        if ($userId === null && \Yii::$app->has('user') && !\Yii::$app->user->isGuest) {
            $userId = \Yii::$app->user->id;
        }
        if (empty($userId)) {
            return false;
        }

        $allowedUsers = ['sorakrit', 'isareeya', 'nattachai', 'napaphat'];
        $user = self::findOne($userId);
        if ($user) {
            $uname = strtolower(trim((string)$user->username));
            if (in_array($uname, $allowedUsers, true)) {
                return true;
            }
        }

        // ตรวจสอบสิทธิ์ที่กำหนดจาก Matrix Permission (RBAC)
        if (\Yii::$app->has('authManager') && \Yii::$app->authManager) {
            if (\Yii::$app->authManager->checkAccess($userId, 'executivedashboard/index') ||
                \Yii::$app->authManager->checkAccess($userId, 'executive-dashboard/index')) {
                return true;
            }
        }

        return false;
    }

    /**
     * ตรวจสอบว่าผู้ใช้งานอยู่ในแผนก Service หรือไม่ (ยกเว้น Admin)
     * หากใช่ ระบบจะพาเข้าหน้าบันทึกการใช้รถโดยตรงและไม่ให้กลับเข้าเมนูหลังบ้านทั่วไป
     * @param int|null $userId
     * @return bool
     */
    public static function isServiceDepartmentUser($userId = null): bool
    {
        if ($userId === null && \Yii::$app->has('user') && !\Yii::$app->user->isGuest) {
            $userId = \Yii::$app->user->id;
        }
        if (empty($userId) || self::isUserAdmin($userId)) {
            return false;
        }
        $userRec = self::findOne($userId);
        if ($userRec && (int)$userRec->user_group_id === 1) {
            return false;
        }

        try {
            $deptName = (new \yii\db\Query())
                ->select('d.name')
                ->from(['u' => 'user'])
                ->innerJoin(['e' => 'employee'], 'e.id = u.emp_ref_id')
                ->innerJoin(['d' => 'department'], 'd.id = e.department_id')
                ->where(['u.id' => (int)$userId])
                ->scalar();

            if ($deptName !== false && $deptName !== null) {
                $nameLower = mb_strtolower(trim((string)$deptName));
                if (mb_strpos($nameLower, 'service') !== false || mb_strpos($nameLower, 'บริการ') !== false) {
                    return true;
                }
            }
        } catch (\Throwable $e) {
            \Yii::error('isServiceDepartmentUser error: ' . $e->getMessage(), __METHOD__);
        }

        return false;
    }

    /**
     * ตรวจสอบว่าผู้ใช้งานนี้เป็น Admin หรือไม่ (เพื่อป้องกันไม่ให้ถูกรีเซ็ตรหัสผ่าน)
     * @param int|null $userId
     * @return bool
     */
    public static function isProtectedAdmin($userId)
    {
        if (empty($userId)) {
            return false;
        }
        if ($userId == 1) {
            return true;
        }
        $user = static::findOne($userId);
        if (!$user) {
            return false;
        }
        $username = strtolower($user->username ?? '');
        if ($username === 'admin' || $username === 'mcoadmin') {
            return true;
        }
        if (isset($user->user_group_id) && $user->user_group_id == 1) {
            return true;
        }
        return false;
    }

    public static function findEmployeeNameByUserId($id)
    {
        $emp_name = '';
        $model = User::find()->where(['id' => $id])->one();
        if ($model) {
            $emp_id = $model->emp_ref_id;
            $emp = Employee::find()->where(['id' => $emp_id])->one();
            if ($emp) {
                $emp_name = $emp->fname . ' ' . $emp->lname;
            }
        }
        return $emp_name;
    }
    public static function findEmployeeSignature($id)
    {
        $emp_name = '';
        // First try as User ID
        $model = User::find()->where(['id' => $id])->one();
        if ($model && $model->emp_ref_id) {
            $emp = Employee::find()->where(['id' => $model->emp_ref_id])->one();
            if ($emp) {
                $emp_name = $emp->signature;
            }
        }

        // If not found, try as Employee ID directly
        // if (empty($emp_name)) {
        //     $emp = Employee::find()->where(['id' => $id])->one();
        //     if ($emp) {
        //         $emp_name = $emp->signature;
        //     }
        // }

        return $emp_name;
    }
}
