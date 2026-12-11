<?php

return [
    'site_name' => env('BLOG_SITE_NAME', env('APP_NAME', 'Northwind Blog')),
    'timezone' => env('BLOG_TIMEZONE', 'Asia/Shanghai'),
    'posts_per_page' => 10,

    // Lifetime of a signed preview link, in days. Revoking is immediate and
    // independent of this value.
    'preview_days' => (int) env('BLOG_PREVIEW_DAYS', 7),
];
