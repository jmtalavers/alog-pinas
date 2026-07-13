<?php

// Vercel Functions are read-only except for /tmp.
$temporaryPaths = [
    'APP_CONFIG_CACHE' => '/tmp/alog-pinas-config.php',
    'APP_EVENTS_CACHE' => '/tmp/alog-pinas-events.php',
    'APP_PACKAGES_CACHE' => '/tmp/alog-pinas-packages.php',
    'APP_ROUTES_CACHE' => '/tmp/alog-pinas-routes.php',
    'APP_SERVICES_CACHE' => '/tmp/alog-pinas-services.php',
    'VIEW_COMPILED_PATH' => '/tmp/alog-pinas-views',
];

foreach ($temporaryPaths as $key => $value) {
    if (getenv($key) === false) {
        putenv("{$key}={$value}");
        $_ENV[$key] = $value;
        $_SERVER[$key] = $value;
    }
}

if (! is_dir('/tmp/alog-pinas-views')) {
    mkdir('/tmp/alog-pinas-views', 0755, true);
}

require __DIR__.'/../public/index.php';
