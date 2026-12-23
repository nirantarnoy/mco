<?php
return [
    'bsDependencyEnabled' => false,
    'bsVersion' => '4.x',
    'adminEmail' => 'admin@example.com',
    'icon-framework' => \kartik\icons\Icon::FAS,
    'ai_provider' => 'auto', // 'auto', 'gemini', หรือ 'openrouter'
    'gemini_api_key' => '', // ตั้งค่าใน backend/config/params-local.php หรือ ENV GEMINI_API_KEY
    'gemini_model' => 'gemini-3.5-flash-lite',
    'openrouter_api_key' => '', // ตั้งค่าใน backend/config/params-local.php หรือ ENV OPENROUTER_API_KEY
    'openrouter_model' => 'google/gemini-3.5-flash-lite',
    'line_oa_channel_access_token' => '', // LINE Messaging API Channel Access Token (ตั้งค่าใน params-local.php)
    'line_oa_target_id' => '', // LINE User ID / Group ID (คั่นด้วย , ได้หลายกลุ่ม หรือใส่ 'broadcast')
];
