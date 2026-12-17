<?php

declare(strict_types=1);

return [

    /*
    |--------------------------------------------------------------------------
    | Third Party Services
    |--------------------------------------------------------------------------
    |
    | This file is for storing the credentials for third party services such
    | as Resend, Postmark, AWS, and more. This file provides the de facto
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

    // Reading a typed list into products to confirm (.context/docs/adr/0010-reading-a-typed-list-with-a-model-on-bedrock.md).
    // `none` turns the feature off: no text box, and its routes answer 404. `fake` splits the text
    // on lines and commas, for local development and tests. `bedrock` asks Amazon Nova on Bedrock,
    // with the credentials of the AWS SDK's default chain (environment, profile or role).
    'list_parser' => [
        'driver' => env('LIST_PARSER', 'none'),
        'max_length' => 1000,
        'per_minute' => 5,
        'per_day' => 50,
        'bedrock' => [
            'model' => env('LIST_PARSER_MODEL', 'amazon.nova-micro-v1:0'),
            'region' => env('LIST_PARSER_REGION', 'us-east-1'),
            // Seconds. The SDK's default retries apply on top of these.
            'timeout' => 5,
            'connect_timeout' => 2,
            'max_tokens' => 1024,
        ],
    ],

    'slack' => [
        'notifications' => [
            'bot_user_oauth_token' => env('SLACK_BOT_USER_OAUTH_TOKEN'),
            'channel' => env('SLACK_BOT_USER_DEFAULT_CHANNEL'),
        ],
    ],

];
