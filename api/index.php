<?php

declare(strict_types=1);

// Prevent Symfony/Laravel from treating /api as a subdirectory base URL on Vercel,
// which would otherwise strip the /api prefix from /api/* routes.
$_SERVER['SCRIPT_NAME'] = '/index.php';
$_SERVER['PHP_SELF'] = '/index.php';

// Ensure writable /tmp directories exist on Vercel serverless cold starts
$tmpViews = getenv('VIEW_COMPILED_PATH') ?: '/tmp/views';
if (! is_dir($tmpViews)) {
    @mkdir($tmpViews, 0775, true);
}

// Forward Vercel requests to Laravel's standard public entry point
require __DIR__.'/../public/index.php';
