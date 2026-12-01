<?php

namespace backend\controllers;

use Yii;
use yii\web\Controller;
use yii\web\ForbiddenHttpException;

class BaseController extends Controller
{
    public function beforeAction($action)
    {
        if ($this->id === 'site' && in_array($action->id, ['login', 'error', 'logout', 'logindriver', 'logoutdriver', 'change-company', 'changecompany'])) {
            return parent::beforeAction($action);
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
