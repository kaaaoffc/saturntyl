<?php
return [
    // Panel URL without trailing slash.
    'panel_url' => 'https://YOUR-PANEL-DOMAIN',
    // Create an Application API key in the Panel admin area. Keep this file private.
    'application_api_key' => 'ptla_REPLACE_ME',
    'expiry_days' => 30,
    'timezone' => 'UTC',
    'database' => __DIR__ . '/../storage/expiry.sqlite',
    'api_page_size' => 100,
];
