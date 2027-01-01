<?php

return [

    // Phase 6: same codebase, two deployments. 'cloud' (subscription) or
    // 'self_hosted' (customer server). In self-hosted mode public signup is
    // closed by default until the customer opens it explicitly.
    'signup_enabled' => filter_var(env('DANAGOO_SIGNUP_ENABLED', env('DANAGOO_DEPLOYMENT_MODE', 'cloud') !== 'self_hosted'), FILTER_VALIDATE_BOOLEAN),
    'backup_path' => env('DANAGOO_BACKUP_PATH', storage_path('app/backups')),
    'deployment_mode' => env('DANAGOO_DEPLOYMENT_MODE', 'cloud'),
    'version' => env('DANAGOO_VERSION', '1.0.0'),
    // Offline license verification secret (vendor-issued keys are HMAC
    // signed; verification needs no internet). Set only in server .env.
    'license_secret' => env('DANAGOO_LICENSE_SECRET'),
    // SLA structure: numbers are Mehdi's decision, null until contracted.
    'sla' => [
        'support_hours' => env('DANAGOO_SLA_SUPPORT_HOURS'),
        'response_time_hours' => env('DANAGOO_SLA_RESPONSE_HOURS'),
        'update_policy' => env('DANAGOO_SLA_UPDATE_POLICY'),
        'training_hours' => env('DANAGOO_SLA_TRAINING_HOURS'),
    ],
    // Self-hosted pricing structure: configurable, no invented numbers.
    'self_hosted_pricing' => [
        'install_fee' => env('DANAGOO_PRICE_INSTALL'),
        'annual_license' => env('DANAGOO_PRICE_ANNUAL_LICENSE'),
        'maintenance' => env('DANAGOO_PRICE_MAINTENANCE'),
        'currency' => env('DANAGOO_PRICE_CURRENCY', 'IRR'),
    ],
];
