<?php

return [
    'name'             => env('APP_NAME', 'SmartMailer'),
    'tracking_domain'  => env('TRACKING_DOMAIN', env('APP_URL')),
    'n8n_webhook_base' => env('N8N_WEBHOOK_BASE_URL'),
    'n8n_api_key'      => env('N8N_API_KEY'),
    'anthropic_key'    => env('ANTHROPIC_API_KEY'),
    'unlayer_project'  => env('UNLAYER_PROJECT_ID'),
    'smtp_encryption_key' => env('SMTP_ENCRYPTION_KEY', env('APP_KEY')),
    'unsplash_key'     => env('UNSPLASH_ACCESS_KEY'),

    'plans' => [
        'free_trial_days' => 14,
    ],

    'sending' => [
        'default_batch_size'    => 50,
        'batch_delay_seconds'   => 30,
        'min_delay_between'     => 2,
        'max_delay_between'     => 8,
        'max_retry_attempts'    => 3,
        'bounce_pause_threshold'    => 0.03,  // 3%
        'complaint_suspend_threshold' => 0.001, // 0.1%
    ],

    'ai' => [
        'model'      => 'claude-sonnet-4-6',
        'max_tokens' => 4096,
    ],

    'security' => [
        'login_max_attempts'    => 5,
        'login_lockout_minutes' => 15,
        'session_timeout'       => 30,
    ],
];
