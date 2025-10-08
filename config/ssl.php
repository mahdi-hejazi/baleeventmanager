<?php

return [
    /*
    |--------------------------------------------------------------------------
    | SSL Configuration
    |--------------------------------------------------------------------------
    |
    | This configuration handles SSL settings for different environments.
    | In local development, SSL verification is disabled to avoid certificate issues.
    |
    */

    'verify_peer' => env('APP_ENV') !== 'local',
    'verify_host' => env('APP_ENV') !== 'local',
    'allow_self_signed' => env('APP_ENV') === 'local',
    
    'curl_options' => [
        CURLOPT_SSL_VERIFYPEER => env('APP_ENV') !== 'local',
        CURLOPT_SSL_VERIFYHOST => env('APP_ENV') !== 'local' ? 2 : 0,
        CURLOPT_SSLVERSION => CURL_SSLVERSION_TLSv1_2,
        CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_2_0,
        CURLOPT_TIMEOUT => 30,
        CURLOPT_FOLLOWLOCATION => true,
        CURLOPT_USERAGENT => 'Laravel Bot',
    ],
];
