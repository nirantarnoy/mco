<?php

namespace backend\controllers;

use Yii;
use yii\web\Controller;
use yii\web\Response;
use yii\filters\AccessControl;
use yii\filters\VerbFilter;
use backend\services\OpenRouterAiService;

/**
 * AiAssistantController
 * หน้าแชทถาม AI (OpenRouter + Tool Calling) สำหรับตรวจสอบ Job, อะไหล่, สต๊อก, PR/PO และต้นทุนการใช้รถ
 */
class AiAssistantController extends Controller
{
    public $layout = 'tailwind_mobile';

    public function behaviors()
    {
        return [
            'access' => [
                'class' => AccessControl::class,
                'rules' => [
                    [
                        'allow' => true,
                        'roles' => ['@'],
                    ],
                ],
            ],
            'verbs' => [
                'class' => VerbFilter::class,
                'actions' => [
                    'chat' => ['POST'],
                ],
            ],
        ];
    }

    /**
     * หน้าหลัก AI Assistant
     */
    public function actionIndex($job_no = null)
    {
        $service = new OpenRouterAiService();
        $hasApiKey = $service->hasAnyApiKey();
        $provider = $service->getProvider();
        $modelName = $service->getModel();

        // ดึงรายการ Job ล่าสุดไว้ให้เลือกง่ายๆ
        $companyId = (Yii::$app->session->get('company_id') == 100) ? null : Yii::$app->session->get('company_id');
        $jobQuery = (new \yii\db\Query())
            ->select(['j.job_no', 'q.customer_name'])
            ->from(['j' => 'job'])
            ->leftJoin(['q' => 'quotation'], 'q.id = j.quotation_id')
            ->where(['is not', 'j.job_no', null])
            ->andWhere(['!=', 'j.job_no', ''])
            ->orderBy(['j.id' => SORT_DESC])
            ->limit(150);

        if ($companyId) {
            $jobQuery->andWhere(['j.company_id' => $companyId]);
        }

        $jobs = $jobQuery->all();

        return $this->render('index', [
            'initialJobNo' => $job_no,
            'hasApiKey' => $hasApiKey,
            'provider' => $provider,
            'modelName' => $modelName,
            'jobs' => $jobs,
        ]);
    }

    /**
     * API Endpoint รับข้อความจากหน้าแชทและส่งให้ OpenRouterAiService
     */
    public function actionChat()
    {
        Yii::$app->response->format = Response::FORMAT_JSON;

        $body = json_decode(Yii::$app->request->getRawBody(), true);
        if (!is_array($body)) {
            $body = Yii::$app->request->post();
        }

        $message = trim((string)($body['message'] ?? ''));
        $history = is_array($body['history'] ?? null) ? $body['history'] : [];
        $jobNo = trim((string)($body['job_no'] ?? ''));

        if ($message === '') {
            return ['success' => false, 'error' => 'กรุณาพิมพ์คำถาม'];
        }

        $service = new OpenRouterAiService();
        $result = $service->chat($message, $history, [
            'job_no' => $jobNo,
        ]);

        return $result;
    }
}
