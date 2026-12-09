<?php
namespace backend\models;

use Yii;
use yii\db\ActiveRecord;
use yii\behaviors\TimestampBehavior;
use yii\db\Expression;

/**
 * ActionLog model
 *
 * @property integer $id
 * @property integer $user_id
 * @property string $username
 * @property string $action
 * @property string $controller
 * @property string $action_method
 * @property string $model_class
 * @property string $model_id
 * @property string $ip_address
 * @property string $user_agent
 * @property string $url
 * @property string $method
 * @property string $data
 * @property string $status
 * @property string $message
 * @property string $created_at
 * @property string $updated_at
 */
class ActionLogModel extends ActiveRecord
{
    const STATUS_SUCCESS = 'success';
    const STATUS_FAILED = 'failed';
    const STATUS_WARNING = 'warning';

    /**
     * {@inheritdoc}
     */
    public static function tableName()
    {
        return 'action_logs';
    }

    /**
     * {@inheritdoc}
     */
    public function behaviors()
    {
        return [
            [
                'class' => TimestampBehavior::className(),
                'createdAtAttribute' => 'created_at',
                'updatedAtAttribute' => 'updated_at',
                'value' => new Expression('NOW()'),
            ],
        ];
    }

    /**
     * {@inheritdoc}
     */
    public function rules()
    {
        return [
            [['action'], 'required'],
            [['user_id', 'model_id'], 'integer'],
            [['data', 'message', 'user_agent'], 'string'],
            [['created_at', 'updated_at'], 'safe'],
            [['username', 'model_class'], 'string', 'max' => 255],
            [['action'], 'string', 'max' => 255],
            [['controller', 'action_method'], 'string', 'max' => 100],
            [['ip_address'], 'string', 'max' => 45],
            [['url'], 'string', 'max' => 500],
            [['method'], 'string', 'max' => 10],
            [['status'], 'in', 'range' => [self::STATUS_SUCCESS, self::STATUS_FAILED, self::STATUS_WARNING]],
        ];
    }

    /**
     * {@inheritdoc}
     */
    public function attributeLabels()
    {
        return [
            'id' => 'ID',
            'user_id' => 'User ID',
            'username' => 'Username',
            'action' => 'Action',
            'controller' => 'Controller',
            'action_method' => 'Action Method',
            'model_class' => 'Model Class',
            'model_id' => 'Model ID',
            'ip_address' => 'IP Address',
            'user_agent' => 'User Agent',
            'url' => 'URL',
            'method' => 'HTTP Method',
            'data' => 'Data',
            'status' => 'Status',
            'message' => 'Message',
            'created_at' => 'Created At',
            'updated_at' => 'Updated At',
        ];
    }

    /**
     * Gets query for [[User]].
     *
     * @return \yii\db\ActiveQuery
     */
    public function getUser()
    {
        return $this->hasOne(\common\models\User::class, ['id' => 'user_id']);
    }

    /**
     * ดึงชื่อพนักงานจริงจาก employee table ผ่าน user_id
     */
    public function getEmployeeName()
    {
        if ($this->user_id) {
            $emp = (new \yii\db\Query())
                ->select(['e.fname', 'e.lname'])
                ->from(['u' => 'user'])
                ->innerJoin(['e' => 'employee'], 'e.id = u.emp_ref_id')
                ->where(['u.id' => $this->user_id])
                ->one();
            if ($emp) {
                $fullName = trim(($emp['fname'] ?? '') . ' ' . ($emp['lname'] ?? ''));
                if (!empty($fullName)) {
                    return $fullName;
                }
            }
        }
        return '';
    }

    /**
     * แสดงชื่อผู้ดำเนินการแบบสมบูรณ์ (ชื่อพนักงาน + Username)
     */
    public function getActorName()
    {
        $empName = $this->getEmployeeName();
        if (!empty($empName)) {
            $username = $this->username ?: ($this->user ? $this->user->username : '');
            return $empName . (!empty($username) ? ' (' . $username . ')' : '');
        }
        if (!empty($this->username) && $this->username !== 'Guest') {
            return $this->username;
        }
        if ($this->user_id) {
            return 'User #' . $this->user_id;
        }
        return 'ระบบ / Guest';
    }

    /**
     * บันทึก Action Log
     */
    public static function log($action, $data = [], $status = self::STATUS_SUCCESS, $message = null)
    {
        $request = Yii::$app->has('request') ? Yii::$app->request : null;
        $user = Yii::$app->has('user') ? Yii::$app->user : null;

        // ดึงข้อมูล controller และ action จาก route
        $route = (Yii::$app->controller) ? Yii::$app->controller->route : '';
        $routeParts = explode('/', $route);
        $controller = isset($routeParts[0]) ? $routeParts[0] : null;
        $actionMethod = isset($routeParts[1]) ? $routeParts[1] : null;

        // ดึง user_id และ username จาก session หรือจาก $data
        $userId = null;
        $username = null;

        if ($user && !$user->isGuest) {
            $userId = $user->id;
            $username = $user->identity ? $user->identity->username : null;
        }

        // Fallback จาก data ถ้าไม่พบใน session (เช่น background, console, webhook หรือส่งมาระบุตัวตนชัดเจน)
        if (!$userId && is_array($data)) {
            $userId = $data['user_id'] ?? $data['updated_by'] ?? $data['created_by'] ?? $data['rejected_by'] ?? $data['recall_by'] ?? $data['approved_by'] ?? null;
        }

        if (empty($username) && $userId) {
            $u = \common\models\User::findOne($userId);
            if ($u) {
                $username = $u->username;
            }
        }

        if (empty($username)) {
            $username = (!empty($data['username'])) ? $data['username'] : (($user && !$user->isGuest) ? 'Unknown' : 'Guest');
        }

        $log = new self([
            'user_id' => $userId,
            'username' => $username,
            'action' => $action,
            'controller' => $controller,
            'action_method' => $actionMethod,
            'ip_address' => $request ? $request->getUserIP() : null,
            'user_agent' => $request ? $request->getUserAgent() : null,
            'url' => $request ? $request->getUrl() : null,
            'method' => $request ? $request->getMethod() : 'CLI',
            'data' => !empty($data) ? json_encode($data, JSON_UNESCAPED_UNICODE) : null,
            'status' => $status,
            'message' => $message,
        ]);

        // ถ้ามี model_class และ model_id ใน data
        if (isset($data['model_class'])) {
            $log->model_class = $data['model_class'];
        }
        if (isset($data['model_id'])) {
            $log->model_id = $data['model_id'];
        }

        return $log->save();
    }

    /**
     * บันทึก Model Action (Create, Update, Delete, Approve, Reject, etc.)
     */
    public static function logModelAction($action, $model, $data = [], $status = self::STATUS_SUCCESS, $message = null)
    {
        $info = self::extractModelInfo($model);
        $pk = is_object($model) && method_exists($model, 'getPrimaryKey') ? $model->getPrimaryKey() : null;
        if (is_array($pk)) {
            $pk = json_encode($pk);
        }

        $modelData = array_merge($data, [
            'model_class' => is_object($model) ? get_class($model) : null,
            'model_id' => $pk,
        ]);

        if (!empty($info['code'])) {
            $modelData['model_code'] = $info['code'];
        }
        if (!empty($info['name'])) {
            $modelData['model_name'] = $info['name'];
        }
        if (!empty($info['label'])) {
            $modelData['model_label'] = $info['label'];
        }

        // รองรับกรณีผู้เรียกส่ง message มาใน $data['message']
        if ($message === null && !empty($data['message'])) {
            $message = $data['message'];
        }

        if (!empty($info['label'])) {
            if (empty($message)) {
                $prefix = !empty($info['module']) ? $info['module'] . ': ' : '';
                $message = $action . ' ' . $prefix . $info['label'];
            } else {
                $hasCode = !empty($info['code']) && mb_strpos($message, (string)$info['code']) !== false;
                $hasLabel = mb_strpos($message, (string)$info['label']) !== false;
                if (!$hasCode && !$hasLabel) {
                    $message .= ' [' . $info['label'] . ']';
                }
            }
        }

        return self::log($action, $modelData, $status, $message);
    }

    /**
     * แปลงชื่อ Model Class หรือ Controller ID เป็นชื่อโมดูลภาษาไทยที่อ่านง่าย
     */
    public static function getModuleLabel($classOrController)
    {
        if (empty($classOrController)) {
            return '';
        }

        $key = (string)$classOrController;
        if (strpos($key, '\\') !== false) {
            $parts = explode('\\', $key);
            $key = end($parts);
        }
        $keyLower = strtolower($key);

        $map = [
            'product' => 'สินค้า',
            'purch' => 'ใบสั่งซื้อ (PO)',
            'purchreq' => 'ใบขอซื้อ (PR)',
            'purch_req' => 'ใบขอซื้อ (PR)',
            'purchasemaster' => 'บันทึกซื้อ (None PR)',
            'purchase_master' => 'บันทึกซื้อ (None PR)',
            'job' => 'ใบงาน (Job)',
            'quotation' => 'ใบเสนอราคา (QT)',
            'invoice' => 'ใบแจ้งหนี้/ใบกำกับ/ใบเสร็จ',
            'vendor' => 'ผู้ขาย',
            'customer' => 'ลูกค้า',
            'paymentvoucher' => 'ใบสำคัญจ่าย (PV)',
            'payment-voucher' => 'ใบสำคัญจ่าย (PV)',
            'preadvance' => 'Pre-Advance',
            'pre-advance' => 'Pre-Advance',
            'pettycashvoucher' => 'ใบสำคัญจ่ายเงินสดย่อย (PCV)',
            'petty-cash-voucher' => 'ใบสำคัญจ่ายเงินสดย่อย (PCV)',
            'pettycashadvance' => 'ใบเบิกเงินทดแทน',
            'petty-cash-advance' => 'ใบเบิกเงินทดแทน',
            'journaltrans' => 'รายการสต๊อก',
            'journaltransaricat' => 'รายการสต๊อก (Aricat)',
            'vehicle' => 'รถยนต์',
            'vehicleusage' => 'บันทึกการใช้รถ',
            'vehicle-usage' => 'บันทึกการใช้รถ',
            'employee' => 'พนักงาน',
            'user' => 'ผู้ใช้งาน',
            'warehouse' => 'คลังสินค้า',
            'unit' => 'หน่วยนับ',
            'productgroup' => 'กลุ่มสินค้า',
            'product-group' => 'กลุ่มสินค้า',
            'customergroup' => 'กลุ่มลูกค้า',
            'customer-group' => 'กลุ่มลูกค้า',
        ];

        return isset($map[$keyLower]) ? $map[$keyLower] : $key;
    }

    /**
     * ดึงรหัส (code / เลขที่เอกสาร) และชื่อ (name) จาก Model หรือ array ของ attributes
     * @param \yii\db\ActiveRecord|array|null $model
     * @param string|null $classHint
     * @return array ['code' => string|null, 'name' => string|null, 'label' => string|null, 'module' => string]
     */
    public static function extractModelInfo($model, $classHint = null)
    {
        $attrs = [];
        $className = $classHint;

        if (is_object($model)) {
            $className = get_class($model);
            if (method_exists($model, 'getAttributes')) {
                $attrs = $model->getAttributes();
            }
            if (method_exists($model, 'getOldAttributes')) {
                $oldAttrs = $model->getOldAttributes();
                if (is_array($oldAttrs)) {
                    foreach ($oldAttrs as $k => $v) {
                        if (!isset($attrs[$k]) || $attrs[$k] === '' || $attrs[$k] === null) {
                            $attrs[$k] = $v;
                        }
                    }
                }
            }
        } elseif (is_array($model)) {
            $attrs = $model;
        }

        // ลำดับความสำคัญของฟิลด์รหัส / เลขที่เอกสาร
        $codeFields = [
            'purch_no',
            'purch_req_no',
            'docnum',
            'job_no',
            'quotation_no',
            'invoice_number',
            'voucher_no',
            'pcv_no',
            'advance_no',
            'pre_advance_no',
            'journal_no',
            'trans_no',
            'document_no',
            'order_no',
            'license_plate',
            'code',
            'supcod',
            'username',
        ];

        // ลำดับความสำคัญของฟิลด์ชื่อ / รายละเอียด
        $nameFields = [
            'name',
            'supnam',
            'customer_name',
            'vendor_name',
            'driver_name',
            'title',
            'subject',
            'job_description',
            'description',
        ];

        $code = null;
        foreach ($codeFields as $field) {
            if (isset($attrs[$field]) && trim((string)$attrs[$field]) !== '') {
                $code = trim((string)$attrs[$field]);
                break;
            }
        }

        $name = null;
        if (!empty($attrs['fname']) || !empty($attrs['lname'])) {
            $fullName = trim(((string)($attrs['fname'] ?? '')) . ' ' . ((string)($attrs['lname'] ?? '')));
            if ($fullName !== '') {
                $name = $fullName;
            }
        }
        if ($name === null) {
            foreach ($nameFields as $field) {
                if (isset($attrs[$field]) && trim((string)$attrs[$field]) !== '') {
                    $name = trim((string)$attrs[$field]);
                    break;
                }
            }
        }

        // ตัดความยาวชื่อถ้ายาวเกินไป
        if ($name !== null && mb_strlen($name) > 80) {
            $name = mb_substr($name, 0, 80) . '...';
        }

        $label = null;
        if ($code !== null && $name !== null && $code !== $name) {
            $label = $code . ' - ' . $name;
        } elseif ($code !== null) {
            $label = $code;
        } elseif ($name !== null) {
            $label = $name;
        }

        return [
            'code' => $code,
            'name' => $name,
            'label' => $label,
            'module' => self::getModuleLabel($className),
        ];
    }

    /**
     * ค้นหา Model จาก controller id และ record id (ใช้ก่อน action delete/update ทำงาน)
     */
    public static function resolveControllerModel($controllerId, $id)
    {
        if (empty($controllerId) || empty($id) || is_array($id)) {
            return null;
        }

        $key = strtolower((string)$controllerId);
        $controllerModelMap = [
            'product' => ['backend\models\Product', 'common\models\Product'],
            'purch' => ['backend\models\Purch', 'common\models\Purch'],
            'purchreq' => ['backend\models\PurchReq', 'common\models\PurchReq'],
            'purchasemaster' => ['backend\models\PurchaseMaster', 'common\models\PurchaseMaster'],
            'job' => ['backend\models\Job', 'common\models\Job'],
            'quotation' => ['backend\models\Quotation', 'common\models\Quotation'],
            'invoice' => ['backend\models\Invoice', 'common\models\Invoice'],
            'vendor' => ['backend\models\Vendor', 'common\models\Vendor'],
            'customer' => ['backend\models\Customer', 'common\models\Customer'],
            'paymentvoucher' => ['backend\models\PaymentVoucher', 'common\models\PaymentVoucher'],
            'payment-voucher' => ['backend\models\PaymentVoucher', 'common\models\PaymentVoucher'],
            'pre-advance' => ['backend\models\PreAdvance', 'common\models\PreAdvance'],
            'petty-cash-voucher' => ['backend\models\PettyCashVoucher', 'common\models\PettyCashVoucher'],
            'petty-cash-advance' => ['backend\models\PettyCashAdvance', 'common\models\PettyCashAdvance'],
            'journaltrans' => ['backend\models\JournalTrans', 'common\models\JournalTrans'],
            'journaltransaricat' => ['backend\models\JournalTrans', 'common\models\JournalTrans'],
            'vehicle' => ['backend\models\Vehicle', 'common\models\Vehicle'],
            'vehicle-usage' => ['backend\models\VehicleUsage', 'common\models\VehicleUsage'],
            'employee' => ['backend\models\Employee', 'common\models\Employee'],
            'user' => ['backend\models\User', 'common\models\User'],
            'warehouse' => ['backend\models\Warehouse', 'common\models\Warehouse'],
            'unit' => ['backend\models\Unit', 'common\models\Unit'],
            'productgroup' => ['backend\models\Productgroup', 'common\models\ProductGroup'],
            'customer-group' => ['backend\models\CustomerGroup', 'common\models\CustomerGroup'],
        ];

        $candidates = isset($controllerModelMap[$key]) ? $controllerModelMap[$key] : [];
        if (empty($candidates)) {
            $studly = str_replace(' ', '', ucwords(str_replace(['-', '_'], ' ', $key)));
            $candidates = [
                'backend\\models\\' . $studly,
                'common\\models\\' . $studly,
            ];
        }

        foreach ($candidates as $modelClass) {
            if (class_exists($modelClass) && is_subclass_of($modelClass, '\yii\db\ActiveRecord')) {
                try {
                    $record = $modelClass::findOne($id);
                    if ($record !== null) {
                        $info = self::extractModelInfo($record);
                        $info['model_class'] = $modelClass;
                        $info['model_id'] = $id;
                        return $info;
                    }
                } catch (\Throwable $e) {
                    // ข้ามหาก query ไม่สำเร็จ
                }
                break;
            }
        }

        return null;
    }

    /**
     * คืนค่าข้อความอ้างอิงของรายการที่ถูกดำเนินการ (เช่น "สินค้า: WORK00133 - อื่นๆ (#457)")
     * รองรับทั้ง log ใหม่ที่มี model_label และ log เก่าที่มีเฉพาะ attributes / model_id
     */
    public function getTargetDisplay()
    {
        $data = $this->getFormattedData();
        $dataArr = is_array($data) ? $data : [];

        $label = $dataArr['model_label'] ?? null;
        if (empty($label)) {
            $code = $dataArr['model_code'] ?? null;
            $name = $dataArr['model_name'] ?? null;
            if ($code && $name && $code !== $name) {
                $label = $code . ' - ' . $name;
            } elseif ($code) {
                $label = $code;
            } elseif ($name) {
                $label = $name;
            }
        }

        // fallback สำหรับ log เก่าที่มี attributes หรือ deleted_attributes อยู่ใน JSON
        if (empty($label) && !empty($dataArr['deleted_attributes']) && is_array($dataArr['deleted_attributes'])) {
            $info = self::extractModelInfo($dataArr['deleted_attributes'], $this->model_class);
            $label = $info['label'];
        }
        if (empty($label) && !empty($dataArr['attributes']) && is_array($dataArr['attributes'])) {
            $info = self::extractModelInfo($dataArr['attributes'], $this->model_class);
            $label = $info['label'];
        }

        // fallback สำหรับ log เก่าที่มี model_class + model_id และข้อมูลยังอยู่ใน DB
        if (empty($label) && !empty($this->model_class) && !empty($this->model_id)) {
            if (class_exists($this->model_class) && is_subclass_of($this->model_class, '\yii\db\ActiveRecord')) {
                try {
                    $cls = $this->model_class;
                    $record = $cls::findOne($this->model_id);
                    if ($record !== null) {
                        $info = self::extractModelInfo($record);
                        $label = $info['label'];
                    }
                } catch (\Throwable $e) {
                    // ignore
                }
            }
        }

        // fallback สำหรับ CONTROLLER_ACTION เก่าที่มี params.id
        if (empty($label) && !empty($this->controller) && !empty($dataArr['params']['id'])) {
            $resolved = self::resolveControllerModel($this->controller, $dataArr['params']['id']);
            if ($resolved && !empty($resolved['label'])) {
                $label = $resolved['label'];
            }
        }

        $module = self::getModuleLabel($this->model_class ?: $this->controller);
        $idPart = !empty($this->model_id)
            ? ' (#' . $this->model_id . ')'
            : (!empty($dataArr['params']['id']) && !is_array($dataArr['params']['id']) ? ' (#' . $dataArr['params']['id'] . ')' : '');

        if (!empty($label)) {
            return ($module ? $module . ': ' : '') . $label . $idPart;
        }

        if (!empty($this->model_id)) {
            return ($module ? $module . ' ' : '') . '#' . $this->model_id;
        }

        return '-';
    }

    /**
     * ลบ log เก่าที่เกินจำนวนวันที่กำหนด
     */
    public static function cleanOldLogs($days = 90)
    {
        $date = date('Y-m-d H:i:s', strtotime("-{$days} days"));
        return self::deleteAll(['<', 'created_at', $date]);
    }

    /**
     * Get status options
     */
    public static function getStatusOptions()
    {
        return [
            self::STATUS_SUCCESS => 'Success',
            self::STATUS_FAILED => 'Failed',
            self::STATUS_WARNING => 'Warning',
        ];
    }

    /**
     * Get status label with color
     */
    public function getStatusLabel()
    {
        $labels = [
            self::STATUS_SUCCESS => '<span class="label label-success">Success</span>',
            self::STATUS_FAILED => '<span class="label label-danger">Failed</span>',
            self::STATUS_WARNING => '<span class="label label-warning">Warning</span>',
        ];

        return isset($labels[$this->status]) ? $labels[$this->status] : $this->status;
    }

    /**
     * Get formatted data
     */
    public function getFormattedData()
    {
        if (empty($this->data)) {
            return null;
        }

        $data = json_decode($this->data, true);
        return $data ? $data : $this->data;
    }
}