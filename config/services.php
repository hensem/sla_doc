<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Third Party Services
    |--------------------------------------------------------------------------
    |
    | This file is for storing the credentials for third party services such
    | as Mailgun, Postmark, AWS and more. This file provides the de facto
    | location for this type of information, allowing packages to have
    | a conventional file to locate the various service credentials.
    |
    */

    'postmark' => [
        'token' => env('POSTMARK_TOKEN'),
    ],

    'resend' => [
        'key' => env('RESEND_KEY'),
    ],

    'ses' => [
        'key' => env('AWS_ACCESS_KEY_ID'),
        'secret' => env('AWS_SECRET_ACCESS_KEY'),
        'region' => env('AWS_DEFAULT_REGION', 'us-east-1'),
    ],

    'slack' => [
        'notifications' => [
            'bot_user_oauth_token' => env('SLACK_BOT_USER_OAUTH_TOKEN'),
            'channel' => env('SLACK_BOT_USER_DEFAULT_CHANNEL'),
        ],
    ],

    'aws' => [
        'key' => env('AWS_ACCESS_KEY_ID'),
        'secret' => env('AWS_SECRET_ACCESS_KEY'),
        'region' => env('AWS_DEFAULT_REGION', 'ap-southeast-1'),
        'cloudwatch' => [
            'key' => env('AWS_CLOUDWATCH_ACCESS_KEY_ID'),
            'secret' => env('AWS_CLOUDWATCH_SECRET_ACCESS_KEY'),
            'default_start_time' => env('CLOUDWATCH_QUERY_START_TIME', '-5 minutes'),
            'default_end_time' => env('CLOUDWATCH_QUERY_END_TIME', 'now'),
            'cloudwatch_query_enabled' => env('CLOUDWATCH_QUERY_PERMISSION', false),
        ],
    ],
    'host' => [
        'checkout_host' => env('CHECKOUT_HOST', 'https://checkout.merchant.razer.com'),
        'payment_host' => env('PAYMENT_HOST', 'https://www.onlinepayment.com.my'),
        'vt_api_host' => env('VT_API_HOST', ''),
        'portal_host' => env('PORTAL_FRONTEND_HOST', 'https://portal.fiuu.com'),
        'next_api_host' => env('NEXTAPI_HOST', 'https://onboarding.merchant.razer.com'),
        'einvoice_host' => env('EINVOICE_HOST', 'https://preprod.myinvois.hasil.gov.my'),
        'admin_host' => env('ADMIN_HOST', 'https://admin.fiuu.com'),
        'cloud_ecr_host' => env('CLOUD_ECR_HOST'),
    ],
    'cdb_master' => [
        'url' => env('COUCHDB_MASTER_URL'),
        'database_country' => 'country',
        'database_payment_settings' => 'payment_settings',
        'database_channel_settings' => 'channel_settings',
        'database_plugin_certs' => 'plugin_certs',
        'database_state' => 'states',
    ],
    'cdb_opa' => [
        'url' => env('COUCHDB_OPA_URL'),
        'database_molopa_profile' => 'molopa_profile',
        'database_channel_settings' => 'channel_settings',
        'database_qrcode_history' => 'qrcode_history',
        'database_transaction_processor' => 'transaction_processor',
    ],
    'gearman' => [
        'host' => env('GEARMAN_HOST', ''),
        'port' => env('GEARMAN_PORT', ''),
    ],
    'paymentWorker' => [
        'host' => env('PAYMENT_WC_HOST', ''),
        'port' => env('PAYMENT_WC_PORT', ''),
    ],
    'general' => [
        'domain' => env('DOMAIN_LIST', ''),
    ],
    'vt' => [
        'secret_key' => env('VT_SECRETKEY'),
        'refresh_activation_key_url' => env('VT_REFRESH_ACTIVATION_KEY_URL'),
    ],
    'encryptor' => [
        'secret_key' => env('SECRET_KEY', ''),
        'secret_iv' => env('SECRET_IV', ''),
    ],

    'telegram' => [
        'bot_key' => env('TELEGRAM_BOT_KEY'),
        'chat_id' => env('TELEGRAM_CHAT_ID'),
        'domain' => env('TELEGRAM_API_DOMAIN', 'api.telegram.org'),
    ],
    'keys' => [
        'checksum' => [
            'secret_key' => env('PORTAL_BACKEND_SPECIAL_KEY', ''),
        ],
        'internal' => [
            'secretKey' => env('INTERNAL_KEY', ''),
        ],

        'cloud_ecr_app_secret' => env('CLOUD_ECR_APP_SECRET', ''),
    ],

    'rabbitmq' => [
        'payment' => [
            'host' => env('RABBITMQ_PAYMENT_HOST', ''),
            'port' => env('RABBITMQ_PAYMENT_PORT', 5671),
            'user' => env('RABBITMQ_PAYMENT_USER', ''),
            'password' => env('RABBITMQ_PAYMENT_PASSWORD', ''),
            'vhost' => env('RABBITMQ_PAYMENT_VHOST', '/'),
        ],
        'service_worker' => [
            'host' => env('RABBITMQ_SERVICE_HOST', ''),
            'port' => env('RABBITMQ_SERVICE_PORT', 5671),
            'user' => env('RABBITMQ_SERVICE_USER', ''),
            'password' => env('RABBITMQ_SERVICE_PASSWORD', ''),
            'vhost' => env('RABBITMQ_SERVICE_VHOST', '/'),
        ],
    ],
];
