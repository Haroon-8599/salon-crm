<?php
declare(strict_types=1);

return [
    'env'      => env('APP_ENV', 'production'),
    'debug'    => filter_var(env('APP_DEBUG', false), FILTER_VALIDATE_BOOLEAN),
    'name'     => env('APP_NAME', 'Salon CRM'),
    'url'      => rtrim((string) env('APP_URL', ''), '/'),
    'timezone' => env('APP_TIMEZONE', 'Asia/Kolkata'),
    'key'      => env('APP_KEY', ''),

    'session' => [
        'name'             => 'SALONCRMSESSID',
        'lifetime_minutes' => (int) env('SESSION_LIFETIME_MINUTES', 120),
        'secure'           => filter_var(env('SESSION_SECURE_COOKIE', false), FILTER_VALIDATE_BOOLEAN),
        'httponly'         => true,
        'samesite'         => 'Lax',
    ],

    'security' => [
        'force_https'          => filter_var(env('FORCE_HTTPS', false), FILTER_VALIDATE_BOOLEAN),
        'login_max_attempts'   => 5,
        'login_lockout_minutes'=> 15,
        'csrf_token_ttl'       => 7200,
    ],

    'uploads' => [
        'max_size_bytes' => 5 * 1024 * 1024, // 5 MB
        'allowed_mimes'  => [
            'image/jpeg' => 'jpg',
            'image/png'  => 'png',
            'image/webp' => 'webp',
            'image/x-icon' => 'ico',
            'image/vnd.microsoft.icon' => 'ico',
        ],
    ],

    'default_salon_slug' => env('DEFAULT_SALON_SLUG', 'the-style-studio'),
    'cron_secret'        => env('CRON_SECRET', ''),

    'messaging' => [
        'whatsapp_provider'        => env('WHATSAPP_PROVIDER', 'simulation'),
        'whatsapp_api_url'         => env('WHATSAPP_API_URL', ''),
        'whatsapp_phone_number_id' => env('WHATSAPP_PHONE_NUMBER_ID', ''),
        'whatsapp_access_token'    => env('WHATSAPP_ACCESS_TOKEN', ''),
        'sms_provider'             => env('SMS_PROVIDER', 'simulation'),
        'sms_api_url'              => env('SMS_API_URL', ''),
        'sms_api_key'              => env('SMS_API_KEY', ''),
        'sms_sender_id'            => env('SMS_SENDER_ID', ''),
    ],
];
