<?php
namespace app\behaviors;

use backend\models\ActionLogModel;
use Yii;
use yii\base\Behavior;
use yii\db\ActiveRecord;
use yii\web\Controller;
use backend\models\ActionLog;

/**
 * ActionLogBehavior automatically logs model operations
 *
 * Usage in Model:
 * public function behaviors()
 * {
 *     return [
 *         ActionLogBehavior::class,
 *     ];
 * }
 *
 * Usage in Controller:
 * public function behaviors()
 * {
 *     return [
 *         'actionLog' => [
 *             'class' => ActionLogBehavior::class,
 *             'actions' => ['create', 'update', 'delete'], // เฉพาะ actions ที่ต้องการ log
 *         ],
 *     ];
 * }
 */
class ActionLogBehavior extends Behavior
{
    /**
     * @var array Actions to log (for Controller behavior)
     */
    public $actions = [];

    /**
     * @var bool Whether to log model operations
     */
    public $logModelOperations = true;

    /**
     * @var bool Whether to log controller actions
     */
    public $logControllerActions = true;

    /**
     * @var array Additional data to include in logs
     */
    public $additionalData = [];

    /**
     * {@inheritdoc}
     */
    public function events()
    {
        $events = [];

        if ($this->owner instanceof ActiveRecord) {
            // Model events
            if ($this->logModelOperations) {
                $events[ActiveRecord::EVENT_AFTER_INSERT] = 'logModelInsert';
                $events[ActiveRecord::EVENT_AFTER_UPDATE] = 'logModelUpdate';
                $events[ActiveRecord::EVENT_AFTER_DELETE] = 'logModelDelete';
            }
        } elseif ($this->owner instanceof Controller) {
            // Controller events
            if ($this->logControllerActions) {
                $events[Controller::EVENT_BEFORE_ACTION] = 'logControllerAction';
            }
        }

        return $events;
    }

    /**
     * Log model insert operation
     */
    public function logModelInsert($event)
    {
        $model = $event->sender;
        $info = ActionLogModel::extractModelInfo($model);
        $data = array_merge([
            'model_class' => get_class($model),
            'model_id' => $this->getModelId($model),
            'model_code' => $info['code'],
            'model_name' => $info['name'],
            'model_label' => $info['label'],
            'attributes' => $model->getAttributes(),
        ], $this->additionalData);

        $module = $info['module'] ?: $this->getModelName($model);
        $message = !empty($info['label'])
            ? "สร้าง {$module}: {$info['label']}"
            : 'New ' . $this->getModelName($model) . ' created';

        ActionLogModel::log('MODEL_CREATE', $data, ActionLogModel::STATUS_SUCCESS, $message);
    }

    /**
     * Log model update operation
     */
    public function logModelUpdate($event)
    {
        $model = $event->sender;
        $info = ActionLogModel::extractModelInfo($model);
        $changedAttributes = [];

        // ดึงข้อมูลที่เปลี่ยนแปลงจาก event
        if (isset($event->changedAttributes)) {
            foreach ($event->changedAttributes as $attribute => $oldValue) {
                $newValue = $model->getAttribute($attribute);
                // ข้ามฟิลด์ updated_at หรืออะไรที่ไม่สำคัญ (ถ้าต้องการ)
                if ($oldValue !== $newValue) {
                    $changedAttributes[$attribute] = [
                        'old' => $oldValue,
                        'new' => $newValue,
                    ];
                }
            }
        }

        $data = array_merge([
            'model_class' => get_class($model),
            'model_id' => $this->getModelId($model),
            'model_code' => $info['code'],
            'model_name' => $info['name'],
            'model_label' => $info['label'],
            'changed_attributes' => $changedAttributes,
        ], $this->additionalData);

        $module = $info['module'] ?: $this->getModelName($model);
        $message = !empty($info['label'])
            ? "แก้ไข {$module}: {$info['label']}"
            : $this->getModelName($model) . ' updated';

        ActionLogModel::log('MODEL_UPDATE', $data, ActionLogModel::STATUS_SUCCESS, $message);
    }

    /**
     * Log model delete operation
     */
    public function logModelDelete($event)
    {
        $model = $event->sender;
        $info = ActionLogModel::extractModelInfo($model);
        $data = array_merge([
            'model_class' => get_class($model),
            'model_id' => $this->getModelId($model),
            'model_code' => $info['code'],
            'model_name' => $info['name'],
            'model_label' => $info['label'],
            'deleted_attributes' => $model->getOldAttributes(),
        ], $this->additionalData);

        $module = $info['module'] ?: $this->getModelName($model);
        $message = !empty($info['label'])
            ? "ลบ {$module}: {$info['label']}"
            : $this->getModelName($model) . ' deleted';

        ActionLogModel::log('MODEL_DELETE', $data, ActionLogModel::STATUS_SUCCESS, $message);
    }

    /**
     * Log controller action
     */
    public function logControllerAction($event)
    {
        $controller = $event->sender;
        $action = $event->action;

        // ตรวจสอบว่าต้องการ log action นี้หรือไม่
        if (!empty($this->actions) && !in_array($action->id, $this->actions)) {
            return;
        }

        $request = Yii::$app->request;
        $params = $request->isPost ? $request->post() : $request->get();
        $data = array_merge([
            'controller_class' => get_class($controller),
            'action_id' => $action->id,
            'route' => $controller->route,
            'params' => $params,
        ], $this->additionalData);

        // ลบข้อมูลสำคัญออก (เช่น password)
        if (isset($data['params']['password'])) {
            $data['params']['password'] = '[HIDDEN]';
        }
        if (isset($data['params']['password_repeat'])) {
            $data['params']['password_repeat'] = '[HIDDEN]';
        }

        // พยายามดึง code / name ของรายการที่กำลังทำ action (สำคัญมากสำหรับ update/delete เพราะรันก่อนลบ)
        $targetId = $request->get('id');
        if ($targetId === null || $targetId === '') {
            $targetId = $request->post('id');
        }

        $resolvedLabel = null;
        $resolvedModule = ActionLogModel::getModuleLabel($controller->id);

        if ($targetId !== null && $targetId !== '' && !is_array($targetId)) {
            $resolved = ActionLogModel::resolveControllerModel($controller->id, $targetId);
            if ($resolved) {
                $data['model_class'] = $resolved['model_class'];
                $data['model_id'] = $resolved['model_id'];
                if (!empty($resolved['code'])) {
                    $data['model_code'] = $resolved['code'];
                }
                if (!empty($resolved['name'])) {
                    $data['model_name'] = $resolved['name'];
                }
                if (!empty($resolved['label'])) {
                    $data['model_label'] = $resolved['label'];
                    $resolvedLabel = $resolved['label'];
                }
                if (!empty($resolved['module'])) {
                    $resolvedModule = $resolved['module'];
                }
            }
        } elseif ($request->isPost && is_array($params)) {
            // กรณี create / POST form ที่ยังไม่มี id ใน query string ลองดึง code/name จาก form payload
            foreach ($params as $val) {
                if (is_array($val)) {
                    $info = ActionLogModel::extractModelInfo($val, $controller->id);
                    if (!empty($info['label'])) {
                        $data['model_code'] = $info['code'];
                        $data['model_name'] = $info['name'];
                        $data['model_label'] = $info['label'];
                        $resolvedLabel = $info['label'];
                        break;
                    }
                }
            }
        }

        $message = "Executed {$controller->id}/{$action->id}";
        if (!empty($resolvedLabel)) {
            $message .= " [{$resolvedModule}: {$resolvedLabel}]";
        }

        ActionLogModel::log('CONTROLLER_ACTION', $data, ActionLogModel::STATUS_SUCCESS, $message);
    }

    /**
     * Get model ID (supports composite keys)
     */
    protected function getModelId($model)
    {
        $primaryKey = $model->getPrimaryKey();

        if (is_array($primaryKey)) {
            return json_encode($primaryKey);
        }

        return $primaryKey;
    }

    /**
     * Get friendly model name
     */
    protected function getModelName($model)
    {
        $className = get_class($model);
        $parts = explode('\\', $className);
        return end($parts);
    }

    /**
     * Static method to manually log actions
     */
    public static function logAction($action, $data = [], $status = ActionLogModel::STATUS_SUCCESS, $message = null)
    {
        return ActionLogModel::log($action, $data, $status, $message);
    }

    /**
     * Log user login
     */
    public static function logLogin($user, $remember = false)
    {
        return ActionLogModel::log('USER_LOGIN', [
            'user_id' => $user->getId(),
            'username' => $user->getUsername(),
            'remember_me' => $remember,
        ], ActionLogModel::STATUS_SUCCESS, 'User logged in successfully');
    }

    /**
     * Log user logout
     */
    public static function logLogout($user)
    {
        return ActionLogModel::log('USER_LOGOUT', [
            'user_id' => $user->getId(),
            'username' => $user->getUsername(),
        ], ActionLogModel::STATUS_SUCCESS, 'User logged out');
    }

    /**
     * Log failed login attempt
     */
    public static function logFailedLogin($username, $reason = null)
    {
        return ActionLogModel::log('USER_LOGIN_FAILED', [
            'attempted_username' => $username,
            'reason' => $reason,
        ], ActionLogModel::STATUS_FAILED, 'Failed login attempt');
    }

    /**
     * Log permission denied
     */
    public static function logPermissionDenied($action, $resource = null)
    {
        return ActionLogModel::log('PERMISSION_DENIED', [
            'denied_action' => $action,
            'resource' => $resource,
        ], ActionLogModel::STATUS_WARNING, 'Access denied');
    }

    /**
     * Log file upload
     */
    public static function logFileUpload($filename, $size, $type)
    {
        return ActionLogModel::log('FILE_UPLOAD', [
            'filename' => $filename,
            'size' => $size,
            'type' => $type,
        ], ActionLogModel::STATUS_SUCCESS, 'File uploaded: ' . $filename);
    }

    /**
     * Log file download
     */
    public static function logFileDownload($filename, $path = null)
    {
        return ActionLogModel::log('FILE_DOWNLOAD', [
            'filename' => $filename,
            'path' => $path,
        ], ActionLogModel::STATUS_SUCCESS, 'File downloaded: ' . $filename);
    }

    /**
     * Log security event
     */
    public static function logSecurityEvent($event, $details = [], $severity = ActionLogModel::STATUS_WARNING)
    {
        return ActionLogModel::log('SECURITY_EVENT', array_merge([
            'event_type' => $event,
        ], $details), $severity, 'Security event: ' . $event);
    }
}

if (!class_exists('backend\behaviors\ActionLogBehavior', false)) {
    class_alias('app\behaviors\ActionLogBehavior', 'backend\behaviors\ActionLogBehavior');
}