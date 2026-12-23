<?php

namespace backend\controllers;

use Yii;
use yii\web\Controller;
use yii\web\ForbiddenHttpException;

class BaseController extends Controller
{
    public function init()
    {
        parent::init();

        // บันทึก Action Log อัตโนมัติสำหรับทุก Controller ที่สืบทอดจาก BaseController
        $this->on(self::EVENT_BEFORE_ACTION, function ($event) {
            $this->autoLogControllerAction($event->action);
        });
    }

    /**
     * บันทึก Action Log อัตโนมัติสำหรับการสร้าง แก้ไข ลบ อนุมัติ หรือคำสั่งที่เปลี่ยนแปลงข้อมูล
     */
    protected function autoLogControllerAction($action)
    {
        try {
            // ข้าม ActionLogController เองเพื่อไม่ให้ log วนซ้ำ
            if ($this->id === 'action-log') {
                return;
            }

            // ข้ามหาก Controller นี้ติด ActionLogBehavior ไว้แล้ว (ป้องกันบันทึกซ้ำ)
            foreach ($this->getBehaviors() as $behavior) {
                if ($behavior instanceof \app\behaviors\ActionLogBehavior || $behavior instanceof \backend\behaviors\ActionLogBehavior) {
                    return;
                }
            }

            $actionId = strtolower($action->id);
            $request = Yii::$app->request;

            // ข้าม action ที่เป็นการอ่านข้อมูล / AJAX lookup / แสดงผลทั่วไป
            $skipActions = ['index', 'view', 'error', 'captcha', 'search', 'list', 'autocomplete'];
            if (!$request->isPost && in_array($actionId, $skipActions, true)) {
                return;
            }
            if (preg_match('/^(get|show|lookup|find|load|check|fetch|preview|print|export|download|report)/i', $actionId)) {
                return;
            }

            // สำหรับ create / update ให้บันทึกเฉพาะตอนกดส่งข้อมูล (POST) เพื่อไม่ให้ log บวมตอนแค่เปิดหน้าฟอร์ม
            if (in_array($actionId, ['create', 'update'], true) && !$request->isPost) {
                return;
            }

            // บันทึกเมื่อเป็น POST หรือเป็น action ที่เปลี่ยนแปลงข้อมูล (delete, approve, reject, cancel, return, recall, ฯลฯ)
            $isMutatingAction = $request->isPost || (bool)preg_match(
                '/(delete|remove|approve|unapprove|reject|return|cancel|recall|close|open|confirm|submit|reset|change|bulk|merge|save|upload|import|restore|backup)/i',
                $actionId
            );

            if (!$isMutatingAction) {
                return;
            }

            $params = $request->isPost ? $request->post() : $request->get();
            if (is_array($params)) {
                unset($params['_csrf-backend'], $params['_csrf']);
                if (isset($params['password'])) {
                    $params['password'] = '[HIDDEN]';
                }
                if (isset($params['password_repeat'])) {
                    $params['password_repeat'] = '[HIDDEN]';
                }
            }

            $data = [
                'controller_class' => get_class($this),
                'action_id' => $action->id,
                'route' => $this->route,
                'params' => $params,
            ];

            $targetId = $request->get('id');
            if ($targetId === null || $targetId === '') {
                $targetId = $request->post('id');
            }

            $resolvedLabel = null;
            $resolvedModule = \backend\models\ActionLogModel::getModuleLabel($this->id);

            if ($targetId !== null && $targetId !== '' && !is_array($targetId)) {
                $resolved = \backend\models\ActionLogModel::resolveControllerModel($this->id, $targetId);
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
                foreach ($params as $val) {
                    if (is_array($val)) {
                        $info = \backend\models\ActionLogModel::extractModelInfo($val, $this->id);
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

            $message = "Executed {$this->id}/{$action->id}";
            if (!empty($resolvedLabel)) {
                $message .= " [{$resolvedModule}: {$resolvedLabel}]";
            }

            \backend\models\ActionLogModel::log('CONTROLLER_ACTION', $data, \backend\models\ActionLogModel::STATUS_SUCCESS, $message);
        } catch (\Throwable $e) {
            Yii::error('Auto ActionLog error: ' . $e->getMessage(), __METHOD__);
        }
    }

    public function beforeAction($action)
    {
        if ($this->id === 'site' && in_array($action->id, ['login', 'error', 'logout', 'logindriver', 'logoutdriver', 'change-company', 'changecompany'])) {
            return parent::beforeAction($action);
        }

        // พนักงานแผนก Service ห้ามเข้าเมนูหลังบ้านทั่วไป ให้เด้งไปหน้าบันทึกการใช้รถทันที
        if (!Yii::$app->user->isGuest && \backend\models\User::isServiceDepartmentUser(Yii::$app->user->id)) {
            Yii::$app->response->redirect(['/vehicle-usage/portal'])->send();
            exit;
        }

        if (in_array($this->id, ['ocr', 'temp-invoice'])) {
             return parent::beforeAction($action);
        }

        // อนุญาตให้ admin หรือ controller userpermission เข้าได้
        if ($this->id === 'userpermission' && (\backend\models\User::isUserAdmin(\Yii::$app->user->id) || \backend\models\User::findName(\Yii::$app->user->id) == 'mcoadmin' || \backend\models\User::findName(\Yii::$app->user->id) == 'sorakrit')) {
            return parent::beforeAction($action);
        }

        // อนุโลม action ช่วยดึงข้อมูลที่อยู่ / รหัสไปรษณีย์ และแนบ/ลบไฟล์เอกสาร รวมถึงรายงานสถานะลูกหนี้ และ API ดึงเอกสารที่เกี่ยวข้อง
        if (in_array($action->id, ['lookup-zipcode', 'lookupzipcode', 'showcity', 'showdistrict', 'showzipcode', 'showaddress', 'add-doc-file', 'adddocfile', 'add-doc-file-bill', 'adddocfilebill', 'add-doc-file-new', 'adddocfilenew', 'delete-doc-file', 'deletedocfile', 'export-debtor', 'exportdebtor', 'debtor-report', 'debtorreport', 'get-related-docs', 'getrelateddocs', 'get-product-lots', 'getproductlots', 'get-product-info', 'getproductinfo', 'get-product-stock', 'getproductstock'])) {
            return parent::beforeAction($action);
        }

        // อนุโลม action ของ dbbackup/dbrestore หากมีสิทธิ์หน้า backuplist หรือเป็นแอดมิน (หรือเป็น API sync endpoint ที่ใช้ Token)
        if (in_array($this->id, ['dbbackup', 'dbrestore'])) {
            if (in_array($action->id, ['api-backup-db', 'api-get-files-list', 'api-download-file', 'apibackupdb', 'apigetfileslist', 'apidownloadfile'])) {
                return parent::beforeAction($action);
            }
            if (\backend\models\User::isUserAdmin(\Yii::$app->user->id) || \Yii::$app->user->can('dbbackup/backuplist') || \Yii::$app->user->can('dbrestore/restorepage')) {
                return parent::beforeAction($action);
            }
        }

        // อนุโลม action สำหรับผู้ดูแลระบบ (Admin)
        $routeCheck = $this->id . '/' . strtolower(str_replace('-', '', $action->id));
        if (in_array($routeCheck, ['user/resetpassword', 'user/resetpasswordall', 'quotation/changecompany'])) {
            if (\backend\models\User::isUserAdmin(\Yii::$app->user->id)) {
                return parent::beforeAction($action);
            }
        }

        // 2. ตรวจสอบ Session และการล็อกอินพื้นฐาน
        if (!$this->isSessionValid()) {
            Yii::$app->user->logout(true);
            Yii::$app->response->redirect(['site/login'])->send();
            exit;
        }

        // 3. ตรวจสอบสิทธิ์การใช้งาน (RBAC Check)
        // สร้างชื่อ permission ตามรูปแบบเดียวกับ PermissionScanner: [controller]/[action] (ตัวเล็กทั้งหมด)
        $className = (new \ReflectionClass($this))->getShortName();
        $controllerName = strtolower(str_replace('Controller', '', $className));
        $actionName = strtolower(str_replace('-', '', $action->id));
        $permissionName = $controllerName . '/' . $actionName;

        if (!Yii::$app->user->can($permissionName)) {
            // อนุโลมสิทธิ์ Export Excel และพิมพ์ใบสำคัญรับ (Receipt Voucher) หากมีสิทธิ์ invoice/index
            if ($controllerName == 'invoice' && in_array($actionName, ['exportexcel', 'receiptvoucher'], true)) {
                if (Yii::$app->user->can('invoice/index') || Yii::$app->user->can('invoice/payment') || \backend\models\User::isUserAdmin()) {
                    return parent::beforeAction($action);
                }
            }

            // อนุโลมสิทธิ์พิมพ์ชุด 50 ทวิ (wht/print-batch) และยกเลิก (wht/cancel) หากมีสิทธิ์ใช้งาน WHT อยู่แล้ว
            if ($controllerName == 'wht' && in_array($actionName, ['printbatch', 'cancel'], true)) {
                if (Yii::$app->user->can('wht/report') || Yii::$app->user->can('wht/print') || Yii::$app->user->can('wht/update') || Yii::$app->user->can('wht/index') || \backend\models\User::isUserAdmin()) {
                    return parent::beforeAction($action);
                }
            }

            // อนุโลมสิทธิ์เข้า Executive Dashboard สำหรับ 4 ผู้ใช้หลัก หรือผู้ที่ได้รับสิทธิ์ใน Matrix Permission
            if ($controllerName == 'executivedashboard' && \backend\models\User::canAccessExecutiveDashboard(Yii::$app->user->id)) {
                return parent::beforeAction($action);
            }

            // อนุโลมให้เข้าหน้ารายงานค่าแรงคนขับรถได้หากเข้าสู่ระบบแล้ว
            if ($controllerName == 'driverwagereport') {
                return parent::beforeAction($action);
            }

            // อนุโลมสิทธิ์ Reject / Return / Approve / Unapprove สำหรับผู้มีสิทธิ์อนุมัติของโมดูลนั้นๆ
            if ($controllerName == 'preadvance' && in_array($actionName, ['approve', 'unapprove', 'reject', 'return', 'approverecall', 'rejectrecall'])) {
                if (\backend\controllers\PreAdvanceController::canApprovePreAdvance(Yii::$app->user->id)) {
                    return parent::beforeAction($action);
                }
            }
            if ($controllerName == 'purch' && in_array($actionName, ['return', 'reject'])) {
                if (Yii::$app->user->can('purch/approve') || Yii::$app->user->can('purch/reject') || \backend\models\User::isUserAdmin()) {
                    return parent::beforeAction($action);
                }
            }
            if ($controllerName == 'purchasemaster' && in_array($actionName, ['return', 'reject'])) {
                if (Yii::$app->user->can('purchasemaster/approve') || Yii::$app->user->can('purchasemaster/reject') || \backend\models\User::isUserAdmin()) {
                    return parent::beforeAction($action);
                }
            }
            
            throw new ForbiddenHttpException('คุณไม่ได้รับอนุญาตให้ใช้ส่วนนี้ (' . $permissionName . ')');
        }

        return parent::beforeAction($action);
    }

    /**
     * Checks if the current session is valid.
     *
     * @return bool
     */
    protected function isSessionValid(): bool
    {
        $session = Yii::$app->session;
        return !empty($session->get('company_id')) && !empty(Yii::$app->user->id);
    }
}
