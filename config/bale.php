<?php

return [
    'bot_token' => env('BALE_BOT_TOKEN'),
    'webhook_url' => env('BALE_WEBHOOK_URL'),
    'bot_id' => env('BALE_BOT_ID'),
    'api_url' => 'https://tapi.bale.ai/bot',
    
    'event' => [
        'title' => env('EVENT_TITLE', 'همایش تخصصی'),
        'location' => env('EVENT_LOCATION', 'تهران، سالن همایش‌ها'),
        'date' => env('EVENT_DATE', '2025-01-15'),
        'time' => env('EVENT_TIME', '18:00'),
        'description' => env('EVENT_DESCRIPTION', 'همایش تخصصی در زمینه فناوری'),
    ],
    
    'group' => [
        'invite_link' => env('GROUP_INVITE_LINK'),
    ],
];
