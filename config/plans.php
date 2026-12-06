<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Business Plans and Limits
    |--------------------------------------------------------------------------
    |
    | Here you can configure the limits for each subscription plan.
    | A limit of -1 means "unlimited".
    |
    */

    'free' => [
        'max_projects' => 1,
        'max_bots' => 100, // Lógica de respuestas
        'max_leads' => 60, // Límite mensual de conversaciones únicas
        'max_qrs' => 5, // Máximo de códigos QR en plan gratuito
        'whatsapp_qr' => false, // Exclusivo de Premium: QR con acceso directo a WhatsApp del proyecto
        'proactive_messaging' => false, // No templates allowed
        'custom_phone' => false,
        'ai_bots' => false, // Exclusivo de Premium: bots con modelo de lenguaje (LLM)
        'ai_monthly_replies' => 0,
    ],
    
    'premium' => [
        'max_projects' => -1, // Ilimitado
        'max_bots' => -1,
        'max_leads' => -1,
        'max_qrs' => 30, // Límite controlado para monitorear comportamiento antes de abrir a ilimitado
        'whatsapp_qr' => true, // Habilitado: QR web + QR directo a WhatsApp del proyecto
        'proactive_messaging' => true,
        'custom_phone' => true,
        'ai_bots' => true, // Habilitado
        'ai_monthly_replies' => -1,
    ],
];
