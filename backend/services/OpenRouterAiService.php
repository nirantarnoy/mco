<?php

namespace backend\services;

use Yii;
use yii\db\Query;

/**
 * OpenRouterAiService
 * เชื่อมต่อ OpenRouter API พร้อมระบบ Tool Calling (Read-only)
 * สำหรับสอบถามข้อมูล Job, อะไหล่/สินค้า, สต๊อก, PR/PO/None-PR และต้นทุนการใช้รถ
 */
class OpenRouterAiService
{
    const API_URL = 'https://openrouter.ai/api/v1/chat/completions';
    const GEMINI_API_BASE = 'https://generativelanguage.googleapis.com/v1beta/models/';
    const MAX_TOOL_ROUNDS = 5;

    /**
     * ส่งข้อความคุยกับ AI พร้อมประวัติการสนทนาและ context (เช่น job_no ที่เปิดอยู่)
     * รองรับทั้ง Google Gemini API โดยตรง และ OpenRouter API
     *
     * @param string $userMessage
     * @param array $history [['role' => 'user'|'assistant', 'content' => '...'], ...]
     * @param array $context ['job_no' => '...']
     * @return array ['success' => bool, 'reply' => string, 'tools_used' => array, 'model' => string, 'provider' => string, 'error' => string|null]
     */
    public function chat(string $userMessage, array $history = [], array $context = []): array
    {
        $provider = $this->getProvider();
        if ($provider === 'gemini') {
            return $this->chatViaGemini($userMessage, $history, $context);
        }

        return $this->chatViaOpenRouter($userMessage, $history, $context);
    }

    /**
     * ส่งข้อความผ่าน Google Gemini API โดยตรง (รองรับ Function Calling)
     */
    protected function chatViaGemini(string $userMessage, array $history, array $context): array
    {
        $apiKey = $this->getGeminiApiKey();
        $model = $this->getGeminiModel();
        if (empty($apiKey)) {
            return [
                'success' => false,
                'reply' => '',
                'tools_used' => [],
                'model' => $model,
                'provider' => 'gemini',
                'error' => 'ยังไม่ได้ตั้งค่า Google Gemini API Key กรุณาเพิ่มค่า gemini_api_key ใน backend/config/params-local.php',
            ];
        }

        $systemPrompt = $this->buildSystemPrompt($context);
        $contents = [];

        $recentHistory = array_slice($history, -10);
        foreach ($recentHistory as $msg) {
            if (!empty($msg['role']) && isset($msg['content']) && in_array($msg['role'], ['user', 'assistant'], true)) {
                $contents[] = [
                    'role' => $msg['role'] === 'assistant' ? 'model' : 'user',
                    'parts' => [['text' => (string)$msg['content']]],
                ];
            }
        }
        $contents[] = [
            'role' => 'user',
            'parts' => [['text' => $userMessage]],
        ];

        $functionDeclarations = [];
        foreach ($this->getToolDefinitions() as $toolDef) {
            if (!empty($toolDef['function'])) {
                $functionDeclarations[] = $toolDef['function'];
            }
        }

        $toolsUsed = [];

        for ($round = 0; $round < self::MAX_TOOL_ROUNDS; $round++) {
            $response = $this->callGeminiApi($apiKey, $model, $systemPrompt, $contents, $functionDeclarations);
            if (!$response['success']) {
                return [
                    'success' => false,
                    'reply' => '',
                    'tools_used' => $toolsUsed,
                    'model' => $model,
                    'provider' => 'gemini',
                    'error' => $response['error'],
                ];
            }

            $candidate = $response['data']['candidates'][0] ?? null;
            $modelContent = $candidate['content'] ?? null;
            $parts = $modelContent['parts'] ?? [];
            if (empty($parts)) {
                return [
                    'success' => false,
                    'reply' => '',
                    'tools_used' => $toolsUsed,
                    'model' => $model,
                    'provider' => 'gemini',
                    'error' => 'ไม่ได้รับคำตอบจาก Google Gemini API',
                ];
            }

            $functionCalls = [];
            $textReply = '';
            foreach ($parts as $part) {
                if (isset($part['functionCall'])) {
                    $functionCalls[] = $part['functionCall'];
                }
                if (isset($part['text'])) {
                    $textReply .= $part['text'];
                }
            }

            if (empty($functionCalls)) {
                return [
                    'success' => true,
                    'reply' => trim($textReply),
                    'tools_used' => $toolsUsed,
                    'model' => $model,
                    'provider' => 'gemini',
                    'error' => null,
                ];
            }

            // เพิ่ม model turn ที่มี functionCall
            $contents[] = $modelContent;

            // รันทุก tool แล้วส่งกลับเป็น functionResponse
            $responseParts = [];
            foreach ($functionCalls as $fc) {
                $fnName = (string)($fc['name'] ?? '');
                $fnArgs = is_array($fc['args'] ?? null) ? $fc['args'] : [];

                $toolsUsed[] = [
                    'name' => $fnName,
                    'args' => $fnArgs,
                ];

                $toolResult = $this->executeTool($fnName, $fnArgs);
                $responseParts[] = [
                    'functionResponse' => [
                        'name' => $fnName,
                        'response' => ['result' => $toolResult],
                    ],
                ];
            }

            $contents[] = [
                'role' => 'user',
                'parts' => $responseParts,
            ];
        }

        return [
            'success' => true,
            'reply' => 'ค้นหาข้อมูลหลายรอบเกินกำหนด กรุณาระบุเลขที่ Job หรือรหัสสินค้าให้ชัดเจนขึ้นครับ',
            'tools_used' => $toolsUsed,
            'model' => $model,
            'provider' => 'gemini',
            'error' => null,
        ];
    }

    /**
     * ส่งข้อความผ่าน OpenRouter API
     */
    protected function chatViaOpenRouter(string $userMessage, array $history, array $context): array
    {
        $apiKey = $this->getApiKey();
        if (empty($apiKey)) {
            return [
                'success' => false,
                'reply' => '',
                'tools_used' => [],
                'model' => $this->getModel(),
                'provider' => 'openrouter',
                'error' => 'ยังไม่ได้ตั้งค่า API Key กรุณาเพิ่ม gemini_api_key หรือ openrouter_api_key ใน backend/config/params-local.php',
            ];
        }

        $model = $this->getModel();
        $systemPrompt = $this->buildSystemPrompt($context);

        $messages = [
            ['role' => 'system', 'content' => $systemPrompt],
        ];

        // เก็บประวัติล่าสุดไม่เกิน 10 ข้อความเพื่อประหยัด token
        $recentHistory = array_slice($history, -10);
        foreach ($recentHistory as $msg) {
            if (!empty($msg['role']) && isset($msg['content']) && in_array($msg['role'], ['user', 'assistant'], true)) {
                $messages[] = [
                    'role' => $msg['role'],
                    'content' => (string)$msg['content'],
                ];
            }
        }

        $messages[] = ['role' => 'user', 'content' => $userMessage];

        $tools = $this->getToolDefinitions();
        $toolsUsed = [];

        for ($round = 0; $round < self::MAX_TOOL_ROUNDS; $round++) {
            $response = $this->callOpenRouter($apiKey, $model, $messages, $tools);
            if (!$response['success']) {
                return [
                    'success' => false,
                    'reply' => '',
                    'tools_used' => $toolsUsed,
                    'model' => $model,
                    'error' => $response['error'],
                ];
            }

            $choice = $response['data']['choices'][0] ?? null;
            $assistantMsg = $choice['message'] ?? null;
            if (!$assistantMsg) {
                return [
                    'success' => false,
                    'reply' => '',
                    'tools_used' => $toolsUsed,
                    'model' => $model,
                    'error' => 'ไม่ได้รับคำตอบจาก OpenRouter API',
                ];
            }

            $toolCalls = $assistantMsg['tool_calls'] ?? [];
            if (empty($toolCalls)) {
                return [
                    'success' => true,
                    'reply' => trim((string)($assistantMsg['content'] ?? '')),
                    'tools_used' => $toolsUsed,
                    'model' => $model,
                    'error' => null,
                ];
            }

            // เพิ่มข้อความ assistant ที่มี tool_calls
            $messages[] = $assistantMsg;

            // รันทุก tool ที่ AI ขอเรียก
            foreach ($toolCalls as $tc) {
                $tcId = $tc['id'] ?? ('call_' . uniqid());
                $fnName = $tc['function']['name'] ?? '';
                $fnArgsRaw = $tc['function']['arguments'] ?? '{}';
                $fnArgs = json_decode($fnArgsRaw, true);
                if (!is_array($fnArgs)) {
                    $fnArgs = [];
                }

                $toolsUsed[] = [
                    'name' => $fnName,
                    'args' => $fnArgs,
                ];

                $toolResult = $this->executeTool($fnName, $fnArgs);
                $messages[] = [
                    'role' => 'tool',
                    'tool_call_id' => $tcId,
                    'name' => $fnName,
                    'content' => json_encode($toolResult, JSON_UNESCAPED_UNICODE),
                ];
            }
        }

        return [
            'success' => true,
            'reply' => 'ค้นหาข้อมูลหลายรอบเกินกำหนด กรุณาระบุเลขที่ Job หรือรหัสสินค้าให้ชัดเจนขึ้นครับ',
            'tools_used' => $toolsUsed,
            'model' => $model,
            'error' => null,
        ];
    }

    public function getProvider(): string
    {
        $configured = strtolower(trim((string)(Yii::$app->params['ai_provider'] ?? 'auto')));
        if ($configured === 'gemini' || $configured === 'openrouter') {
            return $configured;
        }
        // auto: ให้ความสำคัญกับ OpenRouter ก่อน (ไม่ติด geo-block) และยังคงรองรับ Google Gemini เป็น fallback
        if ($this->getApiKey() !== '') {
            return 'openrouter';
        }
        if ($this->getGeminiApiKey() !== '') {
            return 'gemini';
        }
        return 'openrouter';
    }

    public function hasAnyApiKey(): bool
    {
        return $this->getGeminiApiKey() !== '' || $this->getApiKey() !== '';
    }

    public function getGeminiApiKey(): string
    {
        if (!empty(Yii::$app->params['gemini_api_key'])) {
            return trim((string)Yii::$app->params['gemini_api_key']);
        }
        // ใช้ API Key เดียวกันกับ component geminiAi (เฉพาะกรณีไม่ใช่ OpenRouter key sk-or-)
        if (Yii::$app->has('geminiAi') && !empty(Yii::$app->geminiAi->apiKey)) {
            $k = trim((string)Yii::$app->geminiAi->apiKey);
            if (strpos($k, 'sk-or-') !== 0) {
                return $k;
            }
        }
        $envKey = getenv('GEMINI_API_KEY');
        if (!empty($envKey)) {
            return trim((string)$envKey);
        }
        return '';
    }

    public function getGeminiModel(): string
    {
        return !empty(Yii::$app->params['gemini_model'])
            ? (string)Yii::$app->params['gemini_model']
            : 'gemini-3.5-flash-lite';
    }

    public function getApiKey(): string
    {
        if (!empty(Yii::$app->params['openrouter_api_key'])) {
            return trim((string)Yii::$app->params['openrouter_api_key']);
        }
        // หาก component geminiAi ใส่คีย์ OpenRouter (sk-or-...) ไว้ ให้ดึงมาใช้กับ OpenRouter อัตโนมัติ
        if (Yii::$app->has('geminiAi') && !empty(Yii::$app->geminiAi->apiKey)) {
            $k = trim((string)Yii::$app->geminiAi->apiKey);
            if (strpos($k, 'sk-or-') === 0) {
                return $k;
            }
        }
        $envKey = getenv('OPENROUTER_API_KEY');
        if (!empty($envKey)) {
            return trim((string)$envKey);
        }
        return '';
    }

    public function getModel(): string
    {
        if ($this->getProvider() === 'gemini') {
            return $this->getGeminiModel();
        }
        return !empty(Yii::$app->params['openrouter_model'])
            ? (string)Yii::$app->params['openrouter_model']
            : 'google/gemini-3.5-flash-lite';
    }

    protected function callGeminiApi(string $apiKey, string $model, string $systemPrompt, array $contents, array $functionDeclarations): array
    {
        $url = self::GEMINI_API_BASE . rawurlencode($model) . ':generateContent?key=' . rawurlencode($apiKey);
        $payload = [
            'system_instruction' => [
                'parts' => [['text' => $systemPrompt]],
            ],
            'contents' => $contents,
            'generationConfig' => [
                'temperature' => 0.2,
            ],
        ];
        if (!empty($functionDeclarations)) {
            $payload['tools'] = [
                ['function_declarations' => $functionDeclarations],
            ];
        }

        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_POST => true,
            CURLOPT_HTTPHEADER => [
                'Content-Type: application/json',
            ],
            CURLOPT_POSTFIELDS => json_encode($payload, JSON_UNESCAPED_UNICODE),
            CURLOPT_TIMEOUT => 60,
            CURLOPT_SSL_VERIFYPEER => false,
        ]);

        $raw = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $curlErr = curl_error($ch);
        curl_close($ch);

        if ($curlErr) {
            return ['success' => false, 'error' => 'เชื่อมต่อ Google Gemini API ไม่สำเร็จ: ' . $curlErr];
        }

        $decoded = json_decode((string)$raw, true);
        if ($httpCode < 200 || $httpCode >= 300) {
            $errMsg = $decoded['error']['message'] ?? ('HTTP ' . $httpCode . ': ' . mb_substr((string)$raw, 0, 200));
            return ['success' => false, 'error' => 'Google Gemini API Error: ' . $errMsg];
        }

        return ['success' => true, 'data' => $decoded];
    }

    protected function getCompanyId(): ?int
    {
        if (Yii::$app->has('session') && Yii::$app->session) {
            $cid = Yii::$app->session->get('company_id');
            if (!empty($cid) && (int)$cid !== 100) {
                return (int)$cid;
            }
        }
        return null;
    }

    protected function buildSystemPrompt(array $context): string
    {
        $today = date('Y-m-d');
        $ctxText = '';
        if (!empty($context['job_no'])) {
            $ctxText = "\nบริบทปัจจุบัน: ผู้ใช้กำลังดูหรือเลือกใบงาน (Job No.) = {$context['job_no']}";
        }

        return "คุณคือผู้ช่วย AI ประจำระบบ MCO ERP (M.C.O. Company Limited) ช่วยตอบคำถามเกี่ยวกับใบงาน (Job), รายการอะไหล่/สินค้า, ยอดสต๊อกคงเหลือ, สถานะการสั่งซื้อ (PR / PO / None PR), ราคา, ต้นทุน และค่าใช้จ่ายการใช้รถ
วันที่ปัจจุบัน: {$today}{$ctxText}

หลักการตอบคำถาม:
1. ใช้ข้อมูลจริงจาก Tools เสมอ ห้ามเดาตัวเลข ราคา จำนวนสต๊อก หรือเลขที่เอกสารเอง
2. หากผู้ใช้ถามถึง Job ให้เรียก get_job_detail และ/หรือ check_job_purchases_and_cost เพื่อตรวจสอบข้อมูลจริง
3. หากต้องการเช็คว่าอะไหล่ของ Job มีสต๊อกพอไหม ให้เอาชื่อหรือรหัสสินค้าจาก get_job_detail ไปเรียก check_product_stock เปรียบเทียบจำนวนที่ต้องใช้กับยอดคงเหลือจริงในคลัง
4. ตอบเป็นภาษาไทยที่กระชับ อ่านง่าย ใช้หัวข้อ/รายการ หรือตาราง Markdown ให้ชัดเจน ระบุหน่วยและตัวเลขเงินแบบมีคอมม่า (เช่น 1,250.00 บาท)
5. หากผู้ใช้สั่งให้ส่งสรุปการใช้รถ/คน/ค่าแรงเข้า LINE OA ให้เรียก send_vehicle_summary_to_line และหากสั่งให้ส่งสรุปข้อมูลอื่น (เช่น อะไหล่/สต๊อก/ต้นทุน Job) เข้า LINE OA ให้เรียก send_custom_message_to_line
6. หากไม่พบข้อมูลในระบบ ให้แจ้งตามตรงอย่างสุภาพ";
    }

    protected function getToolDefinitions(): array
    {
        return [
            [
                'type' => 'function',
                'function' => [
                    'name' => 'search_jobs',
                    'description' => 'ค้นหารายการใบงาน (Job) จากเลขที่ Job หรือคำค้นหา เพื่อหาเลขที่ Job ที่ถูกต้อง',
                    'parameters' => [
                        'type' => 'object',
                        'properties' => [
                            'keyword' => [
                                'type' => 'string',
                                'description' => 'คำค้นหา เช่น เลขที่ Job บางส่วน (เช่น QT26-000103) หรือชื่อลูกค้า',
                            ],
                            'limit' => [
                                'type' => 'integer',
                                'description' => 'จำนวนรายการสูงสุด (ค่าเริ่มต้น 10)',
                            ],
                        ],
                        'required' => ['keyword'],
                    ],
                ],
            ],
            [
                'type' => 'function',
                'function' => [
                    'name' => 'get_job_detail',
                    'description' => 'ดึงรายละเอียดใบงาน (Job), ข้อมูลลูกค้า, มูลค่าใบงาน และรายการสินค้า/อะไหล่ที่ต้องใช้ในใบงาน (Job Lines)',
                    'parameters' => [
                        'type' => 'object',
                        'properties' => [
                            'job_no' => [
                                'type' => 'string',
                                'description' => 'เลขที่ใบงาน เช่น RY-QT26-000103',
                            ],
                        ],
                        'required' => ['job_no'],
                    ],
                ],
            ],
            [
                'type' => 'function',
                'function' => [
                    'name' => 'check_product_stock',
                    'description' => 'ค้นหาสินค้า/อะไหล่ และตรวจสอบยอดสต๊อกคงเหลือจริงในคลัง (stock_sum) พร้อมราคาทุนและราคาขาย',
                    'parameters' => [
                        'type' => 'object',
                        'properties' => [
                            'keyword' => [
                                'type' => 'string',
                                'description' => 'รหัสสินค้า หรือชื่อสินค้า/อะไหล่ที่ต้องการเช็คสต๊อก',
                            ],
                            'product_ids' => [
                                'type' => 'array',
                                'items' => ['type' => 'integer'],
                                'description' => 'รายการ product_id ที่ต้องการเช็คสต๊อกโดยตรง (ถ้าทราบจาก get_job_detail)',
                            ],
                        ],
                    ],
                ],
            ],
            [
                'type' => 'function',
                'function' => [
                    'name' => 'check_job_purchases_and_cost',
                    'description' => 'ตรวจสอบสถานะการสั่งซื้อของ Job (ใบขอซื้อ PR, ใบสั่งซื้อ PO, บันทึกซื้อ None PR), การเบิกสต๊อก และสรุปต้นทุนรวมรวมถึงค่าใช้จ่ายการใช้รถ (vehicle_usage)',
                    'parameters' => [
                        'type' => 'object',
                        'properties' => [
                            'job_no' => [
                                'type' => 'string',
                                'description' => 'เลขที่ใบงาน เช่น RY-QT26-000103',
                            ],
                        ],
                        'required' => ['job_no'],
                    ],
                ],
            ],
            [
                'type' => 'function',
                'function' => [
                    'name' => 'send_vehicle_summary_to_line',
                    'description' => 'สรุปยอดการใช้งานรถ คนขับ/ผู้ติดตาม ค่าแรง และค่าใช้จ่ายตามช่วงวันที่ แล้วส่งไปยัง LINE OA ทันที',
                    'parameters' => [
                        'type' => 'object',
                        'properties' => [
                            'date_from' => [
                                'type' => 'string',
                                'description' => 'วันที่เริ่มต้น รูปแบบ YYYY-MM-DD (ถ้าไม่ระบุจะใช้วันนี้)',
                            ],
                            'date_to' => [
                                'type' => 'string',
                                'description' => 'วันที่สิ้นสุด รูปแบบ YYYY-MM-DD (ถ้าไม่ระบุจะใช้วันเดียวกับ date_from)',
                            ],
                            'job_no' => [
                                'type' => 'string',
                                'description' => 'กรองเฉพาะเลขที่ Job (ไม่บังคับ)',
                            ],
                        ],
                    ],
                ],
            ],
            [
                'type' => 'function',
                'function' => [
                    'name' => 'send_custom_message_to_line',
                    'description' => 'ส่งข้อความสรุปใดๆ (เช่น สรุปอะไหล่/สต๊อก/สถานะ PO/ต้นทุนของ Job) ไปยัง LINE OA ทันทีเมื่อผู้ใช้สั่งให้ส่งเข้า LINE',
                    'parameters' => [
                        'type' => 'object',
                        'properties' => [
                            'message' => [
                                'type' => 'string',
                                'description' => 'ข้อความสรุปที่ต้องการส่งเข้า LINE OA (ภาษาไทย กระชับ อ่านง่าย)',
                            ],
                        ],
                        'required' => ['message'],
                    ],
                ],
            ],
        ];
    }

    protected function executeTool(string $name, array $args): array
    {
        try {
            switch ($name) {
                case 'search_jobs':
                    return $this->toolSearchJobs((string)($args['keyword'] ?? ''), (int)($args['limit'] ?? 10));
                case 'get_job_detail':
                    return $this->toolGetJobDetail((string)($args['job_no'] ?? ''));
                case 'check_product_stock':
                    return $this->toolCheckProductStock(
                        isset($args['keyword']) ? (string)$args['keyword'] : null,
                        isset($args['product_ids']) && is_array($args['product_ids']) ? $args['product_ids'] : []
                    );
                case 'check_job_purchases_and_cost':
                    return $this->toolCheckJobPurchasesAndCost((string)($args['job_no'] ?? ''));
                case 'send_vehicle_summary_to_line':
                    $lineService = new LineOaSummaryService();
                    return $lineService->sendVehicleSummary(
                        !empty($args['date_from']) ? (string)$args['date_from'] : date('Y-m-d'),
                        !empty($args['date_to']) ? (string)$args['date_to'] : (!empty($args['date_from']) ? (string)$args['date_from'] : date('Y-m-d')),
                        null,
                        !empty($args['job_no']) ? (string)$args['job_no'] : null
                    );
                case 'send_custom_message_to_line':
                    $msg = trim((string)($args['message'] ?? ''));
                    if ($msg === '') {
                        return ['success' => false, 'message' => 'ข้อความว่างเปล่า'];
                    }
                    $lineService = new LineOaSummaryService();
                    return $lineService->pushMessage($msg);
                default:
                    return ['error' => 'Unknown tool: ' . $name];
            }
        } catch (\Throwable $e) {
            Yii::error('OpenRouter tool error (' . $name . '): ' . $e->getMessage(), __METHOD__);
            return ['error' => 'เกิดข้อผิดพลาดในการดึงข้อมูล: ' . $e->getMessage()];
        }
    }

    protected function toolSearchJobs(string $keyword, int $limit = 10): array
    {
        $limit = max(1, min(20, $limit));
        $companyId = $this->getCompanyId();

        $query = (new Query())
            ->select(['j.id', 'j.job_no', 'j.job_date', 'j.job_amount', 'j.status', 'q.quotation_no', 'q.customer_name'])
            ->from(['j' => 'job'])
            ->leftJoin(['q' => 'quotation'], 'q.id = j.quotation_id')
            ->orderBy(['j.id' => SORT_DESC])
            ->limit($limit);

        if ($companyId !== null) {
            $query->andWhere(['j.company_id' => $companyId]);
        }
        if ($keyword !== '') {
            $query->andWhere([
                'or',
                ['like', 'j.job_no', $keyword],
                ['like', 'q.quotation_no', $keyword],
                ['like', 'q.customer_name', $keyword],
            ]);
        }

        $rows = $query->all();
        return [
            'count' => count($rows),
            'jobs' => $rows,
        ];
    }

    protected function toolGetJobDetail(string $jobNo): array
    {
        $jobNo = trim($jobNo);
        if ($jobNo === '') {
            return ['error' => 'กรุณาระบุเลขที่ Job'];
        }

        $companyId = $this->getCompanyId();
        $query = (new Query())
            ->select(['j.*', 'q.quotation_no', 'q.customer_name', 'q.total_amount as quotation_total'])
            ->from(['j' => 'job'])
            ->leftJoin(['q' => 'quotation'], 'q.id = j.quotation_id')
            ->where(['or', ['j.job_no' => $jobNo], ['like', 'j.job_no', $jobNo]])
            ->orderBy(['j.id' => SORT_DESC]);

        if ($companyId !== null) {
            $query->andWhere(['j.company_id' => $companyId]);
        }

        $job = $query->one();
        if (!$job) {
            return ['found' => false, 'message' => "ไม่พบใบงานเลขที่ {$jobNo}"];
        }

        // รายการใน job_line
        $lines = (new Query())
            ->select([
                'jl.id',
                'jl.product_id',
                'p.code as product_code',
                'jl.product_name',
                'jl.qty',
                'jl.line_price',
                'jl.line_total',
                'jl.note',
                'p.cost_price',
                'p.stock_qty as product_stock_qty',
            ])
            ->from(['jl' => 'job_line'])
            ->leftJoin(['p' => 'product'], 'p.id = jl.product_id')
            ->where(['jl.job_id' => $job['id']])
            ->all();

        $statusMap = [1 => 'เปิดงาน (Open)', 2 => 'ปิดงาน (Closed)', 3 => 'ยกเลิก (Cancelled)'];

        return [
            'found' => true,
            'job' => [
                'id' => (int)$job['id'],
                'job_no' => $job['job_no'],
                'job_date' => $job['job_date'],
                'status' => $statusMap[(int)($job['status'] ?? 1)] ?? (string)$job['status'],
                'customer_name' => $job['customer_name'] ?? '-',
                'quotation_no' => $job['quotation_no'] ?? '-',
                'job_amount' => (float)($job['job_amount'] ?? 0),
                'summary_note' => $job['summary_note'] ?? '',
            ],
            'items_count' => count($lines),
            'items' => $lines,
        ];
    }

    protected function toolCheckProductStock(?string $keyword, array $productIds = []): array
    {
        $companyId = $this->getCompanyId();
        $cleanIds = array_values(array_filter(array_map('intval', $productIds)));

        $pQuery = (new Query())
            ->select(['p.id', 'p.code', 'p.name', 'p.cost_price', 'p.sale_price', 'p.stock_qty', 'u.name as unit_name'])
            ->from(['p' => 'product'])
            ->leftJoin(['u' => 'unit'], 'u.id = p.unit_id')
            ->limit(25);

        if ($companyId !== null) {
            $subQuery = (new Query())->select('product_id')->from('product_company')->where(['company_id' => $companyId]);
            $pQuery->andWhere([
                'or',
                ['p.is_common' => 1],
                ['p.company_id' => $companyId],
                ['p.id' => $subQuery],
            ]);
        }

        if (!empty($cleanIds)) {
            $pQuery->andWhere(['p.id' => $cleanIds]);
        } elseif (!empty($keyword)) {
            $pQuery->andWhere([
                'or',
                ['like', 'p.code', $keyword],
                ['like', 'p.name', $keyword],
                ['like', 'p.description', $keyword],
            ]);
        } else {
            return ['error' => 'กรุณาระบุ keyword หรือ product_ids'];
        }

        $products = $pQuery->all();
        if (empty($products)) {
            return ['found' => false, 'products' => []];
        }

        $ids = array_column($products, 'id');
        $stockRows = (new Query())
            ->select(['ss.product_id', 'w.name as warehouse_name', 'SUM(ss.qty) as qty'])
            ->from(['ss' => 'stock_sum'])
            ->leftJoin(['w' => 'warehouse'], 'w.id = ss.warehouse_id')
            ->where(['ss.product_id' => $ids])
            ->groupBy(['ss.product_id', 'ss.warehouse_id'])
            ->all();

        $stockByProduct = [];
        foreach ($stockRows as $sr) {
            $pid = (int)$sr['product_id'];
            $qty = (float)$sr['qty'];
            if ($qty != 0) {
                $stockByProduct[$pid][] = [
                    'warehouse' => $sr['warehouse_name'] ?: 'ไม่ระบุคลัง',
                    'qty' => $qty,
                ];
            }
        }

        $result = [];
        foreach ($products as $p) {
            $pid = (int)$p['id'];
            $whList = $stockByProduct[$pid] ?? [];
            $totalStock = 0;
            foreach ($whList as $w) {
                $totalStock += $w['qty'];
            }
            $result[] = [
                'product_id' => $pid,
                'code' => $p['code'],
                'name' => $p['name'],
                'unit' => $p['unit_name'] ?: '',
                'cost_price' => (float)($p['cost_price'] ?? 0),
                'sale_price' => (float)($p['sale_price'] ?? 0),
                'total_stock_sum' => $totalStock,
                'warehouses' => $whList,
            ];
        }

        return [
            'found' => true,
            'count' => count($result),
            'products' => $result,
        ];
    }

    protected function toolCheckJobPurchasesAndCost(string $jobNo): array
    {
        $jobNo = trim($jobNo);
        if ($jobNo === '') {
            return ['error' => 'กรุณาระบุเลขที่ Job'];
        }

        $companyId = $this->getCompanyId();
        $job = (new Query())
            ->select(['id', 'job_no', 'job_amount', 'company_id'])
            ->from('job')
            ->where(['or', ['job_no' => $jobNo], ['like', 'job_no', $jobNo]])
            ->andFilterWhere(['company_id' => $companyId])
            ->orderBy(['id' => SORT_DESC])
            ->one();

        $jobId = $job ? (int)$job['id'] : null;
        $exactJobNo = $job ? $job['job_no'] : $jobNo;

        // 1. ใบขอซื้อ (PR)
        $prs = [];
        if ($jobId) {
            $prs = (new Query())
                ->select(['id', 'purch_req_no', 'purch_req_date', 'vendor_name', 'total_amount', 'approve_status', 'status'])
                ->from('purch_req')
                ->where(['job_id' => $jobId])
                ->orderBy(['id' => SORT_DESC])
                ->limit(20)
                ->all();
        }

        // 2. ใบสั่งซื้อ (PO)
        $pos = [];
        $poTotal = 0;
        if ($jobId) {
            $pos = (new Query())
                ->select(['id', 'purch_no', 'purch_date', 'vendor_name', 'net_amount', 'total_amount', 'approve_status', 'status'])
                ->from('purch')
                ->where(['job_id' => $jobId])
                ->orderBy(['id' => SORT_DESC])
                ->limit(20)
                ->all();
            foreach ($pos as $po) {
                $poTotal += (float)($po['net_amount'] ?: $po['total_amount'] ?: 0);
            }
        }

        // 3. บันทึกซื้อ None PR (purchase_master)
        $nonePrs = (new Query())
            ->select(['id', 'docnum', 'docdat', 'supnam', 'totamt', 'approve_status'])
            ->from('purchase_master')
            ->where(['like', 'job_no', $exactJobNo])
            ->orderBy(['id' => SORT_DESC])
            ->limit(20)
            ->all();
        $nonePrTotal = 0;
        foreach ($nonePrs as $npr) {
            $nonePrTotal += (float)($npr['totamt'] ?? 0);
        }

        // 4. การใช้รถและต้นทุนรถ (vehicle_usage)
        $vehicleTrips = [];
        $vehicleTotalCost = 0;
        $vehicleTotalKm = 0;
        if (Yii::$app->db->getTableSchema('vehicle_usage', true) !== null) {
            $vehicleTrips = (new Query())
                ->select(['vu.usage_date', 'v.license_plate', 'vu.driver_name', 'vu.distance_km', 'vu.fuel_cost', 'vu.actual_fuel_cost', 'vu.daily_rate', 'vu.total_cost', 'vu.destination'])
                ->from(['vu' => 'vehicle_usage'])
                ->leftJoin(['v' => 'vehicle'], 'v.id = vu.vehicle_id')
                ->where(['like', 'vu.job_no', $exactJobNo])
                ->orderBy(['vu.usage_date' => SORT_DESC])
                ->limit(30)
                ->all();
            foreach ($vehicleTrips as $vt) {
                $vehicleTotalCost += (float)($vt['total_cost'] ?? 0);
                $vehicleTotalKm += (float)($vt['distance_km'] ?? 0);
            }
        }

        return [
            'job_no' => $exactJobNo,
            'job_amount' => $job ? (float)($job['job_amount'] ?? 0) : 0,
            'purchase_requests' => [
                'count' => count($prs),
                'items' => $prs,
            ],
            'purchase_orders' => [
                'count' => count($pos),
                'total_amount' => round($poTotal, 2),
                'items' => $pos,
            ],
            'none_pr_purchases' => [
                'count' => count($nonePrs),
                'total_amount' => round($nonePrTotal, 2),
                'items' => $nonePrs,
            ],
            'vehicle_usage' => [
                'trip_count' => count($vehicleTrips),
                'total_distance_km' => round($vehicleTotalKm, 1),
                'total_cost' => round($vehicleTotalCost, 2),
                'trips' => $vehicleTrips,
            ],
            'estimated_total_cost' => round($poTotal + $nonePrTotal + $vehicleTotalCost, 2),
        ];
    }

    protected function callOpenRouter(string $apiKey, string $model, array $messages, array $tools): array
    {
        $payload = [
            'model' => $model,
            'messages' => $messages,
            'tools' => $tools,
            'tool_choice' => 'auto',
            'temperature' => 0.2,
        ];

        $ch = curl_init(self::API_URL);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_POST => true,
            CURLOPT_HTTPHEADER => [
                'Authorization: Bearer ' . $apiKey,
                'Content-Type: application/json',
                'HTTP-Referer: https://mco-erp.local',
                'X-Title: MCO ERP AI Assistant',
            ],
            CURLOPT_POSTFIELDS => json_encode($payload, JSON_UNESCAPED_UNICODE),
            CURLOPT_TIMEOUT => 60,
            CURLOPT_SSL_VERIFYPEER => false,
        ]);

        $raw = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $curlErr = curl_error($ch);
        curl_close($ch);

        if ($curlErr) {
            return ['success' => false, 'error' => 'เชื่อมต่อ OpenRouter ไม่สำเร็จ: ' . $curlErr];
        }

        $decoded = json_decode((string)$raw, true);
        if ($httpCode < 200 || $httpCode >= 300) {
            $errMsg = $decoded['error']['message'] ?? ('HTTP ' . $httpCode . ': ' . mb_substr((string)$raw, 0, 200));
            return ['success' => false, 'error' => 'OpenRouter API Error: ' . $errMsg];
        }

        return ['success' => true, 'data' => $decoded];
    }
}
