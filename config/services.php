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
        'key' => env('POSTMARK_API_KEY'),
    ],

    'resend' => [
        'key' => env('RESEND_API_KEY'),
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

    'beams' => [
        'instance_id' => env('BEAMS_INSTANCE_ID'),
        'secret_key' => env('BEAMS_SECRET_KEY'),
        'enabled' => filled(env('BEAMS_INSTANCE_ID')) && filled(env('BEAMS_SECRET_KEY')),
    ],

    'cpanel' => [
        'host' => env('CPANEL_HOST'),
        'port' => (int) env('CPANEL_PORT', 2083),
        'username' => env('CPANEL_USERNAME'),
        'api_token' => env('CPANEL_API_TOKEN'),
        'email_domain' => env('CPANEL_EMAIL_DOMAIN'),
        'email_quota' => (int) env('CPANEL_EMAIL_QUOTA', 0),
        'enabled' => filled(env('CPANEL_HOST'))
            && filled(env('CPANEL_USERNAME'))
            && filled(env('CPANEL_API_TOKEN'))
            && filled(env('CPANEL_EMAIL_DOMAIN')),
    ],

    'meta' => [
        'app_id' => env('META_APP_ID'),
        'app_secret' => env('META_APP_SECRET'),
        'domain_verification' => env('META_DOMAIN_VERIFICATION'),
        'access_token' => env('META_ACCESS_TOKEN'),
        'ad_account_id' => env('META_AD_ACCOUNT_ID'),
        'page_id' => env('META_PAGE_ID'),
        'page_access_token' => env('META_PAGE_ACCESS_TOKEN'),
        'instagram_user_id' => env('META_INSTAGRAM_USER_ID'),
        'instagram_access_token' => env('META_INSTAGRAM_ACCESS_TOKEN'),
        'public_media_base_url' => env('META_PUBLIC_MEDIA_BASE_URL'),
        'whatsapp_business_account_id' => env('META_WHATSAPP_BUSINESS_ACCOUNT_ID'),
        'whatsapp_phone_number_id' => env('META_WHATSAPP_PHONE_NUMBER_ID'),
        'webhook_verify_token' => env('META_WEBHOOK_VERIFY_TOKEN'),
        'graph_api_version' => env('META_GRAPH_API_VERSION', 'v25.0'),
    ],

    'tiktok' => [
        'client_key' => env('TIKTOK_CLIENT_KEY'),
        'client_secret' => env('TIKTOK_CLIENT_SECRET'),
        'redirect_uri' => env('TIKTOK_REDIRECT_URI'),
    ],

    'ffprobe' => [
        'binary' => env('FFPROBE_BINARY', 'ffprobe'),
    ],

    'parcel_tracking' => [
        'api_key' => env('TRACK17_API_KEY'),
        'api_url' => env('TRACK17_API_URL', 'https://api.17track.net'),
    ],

    'chip' => [
        'secret_key' => env('CHIP_SECRET_KEY'),
        'test_secret_key' => env('CHIP_SECRET_KEY_TEST'),
        'brand_id' => env('CHIP_BRAND_ID'),
        'test_brand_id' => env('CHIP_BRAND_ID_TEST'),
        'test_mode' => env('CHIP_TEST_MODE', true),
        'live_enabled' => env('CHIP_LIVE_ENABLED', false),
        'api_url' => env('CHIP_API_URL', 'https://gate.chip-in.asia/api/v1'),
        'currency' => env('CHIP_CURRENCY', 'MYR'),
        'enabled' => (filled(env('CHIP_SECRET_KEY')) || filled(env('CHIP_SECRET_KEY_TEST')))
            && (filled(env('CHIP_BRAND_ID')) || filled(env('CHIP_BRAND_ID_TEST'))),
    ],

    'shop' => [
        'maintenance' => env('SHOP_MAINTENANCE', false),
    ],

    'marketplaces' => [
        'shopee' => [
            'partner_id' => env('SHOPEE_PARTNER_ID'),
            'partner_key' => env('SHOPEE_PARTNER_KEY'),
            'redirect_url' => env('SHOPEE_REDIRECT_URL'),
        ],
        'lazada' => [
            'app_key' => env('LAZADA_APP_KEY'),
            'app_secret' => env('LAZADA_APP_SECRET'),
            'redirect_url' => env('LAZADA_REDIRECT_URL'),
            'api_url' => env('LAZADA_API_URL', 'https://api.lazada.com.my/rest'),
            'auth_url' => env('LAZADA_AUTH_URL', 'https://auth.lazada.com/rest'),
        ],
    ],

];
