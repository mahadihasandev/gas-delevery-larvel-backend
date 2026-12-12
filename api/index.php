<?php

declare(strict_types=1);

// Ensure writable /tmp directories exist on Vercel serverless cold starts
$tmpViews = getenv('VIEW_COMPILED_PATH') ?: '/tmp/views';
if (! is_dir($tmpViews)) {
    @mkdir($tmpViews, 0775, true);
}

// Forward Vercel requests to Laravel's standard public entry point
require __DIR__.'/../public/index.php';
