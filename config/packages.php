<?php

/*
|--------------------------------------------------------------------------
| بازار پکیج‌ها (Packages marketplace) — v0.34.0
|--------------------------------------------------------------------------
|
| Ported capability from the shop-pro-livewire project: browse, purchase,
| install, update and uninstall code packages (Laravel-modules-style ZIPs)
| from the central marketplace server (update.weblak.ir).
|
| Credentials come from .env — each project gets its own token/project key
| on the marketplace server; with them missing the market page shows the
| «سرور پکیج‌ها تنظیم نشده» notice instead of ever crashing a request.
|
*/

return [

    'api' => [
        'base_url' => env('PACKAGES_API_URL', 'https://update.weblak.ir'),
        // v0.34.2 — optional canonical domain sent as X-Project-Url; set it
        // when a CDN/proxy makes request()->root() differ from the domain
        // registered on the marketplace server (empty = request()->root()).
        'project_url' => env('PACKAGES_PROJECT_URL'),
        'token' => env('PACKAGES_API_TOKEN'),
        'project_key' => env('PACKAGES_API_PROJECT_KEY'),
        // budget for in-page calls (list/detail) — never block a page load
        'timeout' => (int) env('PACKAGES_API_TIMEOUT', 15),
        'connect_timeout' => (int) env('PACKAGES_API_CONNECT_TIMEOUT', 5),
        'cache_ttl' => (int) env('PACKAGES_CACHE_TTL', 300),
        // list page size requested from the API
        'per_page' => 12,
    ],

    'modules' => [
        // packages install here: Modules/<Name>/ (module.json + providers)
        'path' => base_path('Modules'),
        'namespace' => 'Modules\\',
    ],

    'download' => [
        'disk' => 'local',
        'temp_path' => 'packages-downloads',
        'timeout' => (int) env('PACKAGES_DOWNLOAD_TIMEOUT', 300),
        'connect_timeout' => (int) env('PACKAGES_DOWNLOAD_CONNECT_TIMEOUT', 30),
    ],

    'security' => [
        // compare the SHA-256 the API returns against the downloaded ZIP
        'verify_signature' => (bool) env('PACKAGES_VERIFY_SIGNATURE', true),
    ],

    'queue' => [
        // install/update run through the database queue (php artisan queue:work)
        'connection' => env('PACKAGES_QUEUE_CONNECTION', env('QUEUE_CONNECTION', 'database')),
        'queue' => env('PACKAGES_QUEUE', 'default'),
    ],

    'payment' => [
        // marketplace payment return route (purchase callback)
        'callback_route' => 'admin.packages.payment.callback',
    ],
];
