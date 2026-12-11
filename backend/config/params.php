<?php
return [
    'bsDependencyEnabled' => false,
    'bsVersion' => '4.x',
    'adminEmail' => 'admin@example.com',
    'icon-framework' => \kartik\icons\Icon::FAS,
    'ai_provider' => 'auto', // 'auto', 'gemini', หรือ 'openrouter'
    'gemini_api_key' => '', // ตั้งค่าใน backend/config/params-local.php หรือ ENV GEMINI_API_KEY
    'gemini_model' => 'gemini-2.5-flash',
    'openrouter_api_key' => '', // ตั้งค่าใน backend/config/params-local.php หรือ ENV OPENROUTER_API_KEY
    'openrouter_model' => 'google/gemini-2.5-flash',
];
