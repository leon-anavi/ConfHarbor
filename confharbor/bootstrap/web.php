<?php

// AI-Generated: Uses OpenCode (Claude)
// Shared front controller for public_html/{cfp,api}/index.php.

use Illuminate\Http\Request;

define('LARAVEL_START', microtime(true));

// Present the parent of the module directory as the application root, so that
// routes keep their cfp/ and api/ prefixes (also in sub-directory installs).
$base = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'], 2)), '/');
$_SERVER['SCRIPT_NAME'] = $_SERVER['PHP_SELF'] = $base.'/index.php';

if (! is_file(__DIR__.'/../.env') && getenv('APP_KEY') === false) {
    require __DIR__.'/install.php';
    exit;
}

if (is_file($maintenance = __DIR__.'/../storage/framework/maintenance.php')) {
    require $maintenance;
}

require __DIR__.'/../vendor/autoload.php';

$app = require __DIR__.'/app.php';
$app->usePublicPath(PUBLIC_HTML);
$app->handleRequest(Request::capture());
