<?php

$_ENV['VERCEL'] = $_SERVER['VERCEL'] = '1';
putenv('VERCEL=1');

// Ensure writable storage directories exist on Vercel's serverless filesystem (/tmp)
foreach ([
    '/tmp/storage/app/private',
    '/tmp/storage/app/public',
    '/tmp/storage/framework/cache/data',
    '/tmp/storage/framework/sessions',
    '/tmp/storage/framework/views',
    '/tmp/storage/logs',
] as $dir) {
    if (! is_dir($dir)) {
        mkdir($dir, 0777, true);
    }
}

require __DIR__ . '/../public/index.php';
