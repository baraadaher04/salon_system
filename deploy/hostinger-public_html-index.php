<?php

/**
 * Hostinger: if you CANNOT change Document Root to /public,
 * 1) Upload the FULL Laravel project ONE LEVEL ABOVE public_html
 * 2) Copy this file to public_html/index.php (replace Hostinger default index.html)
 * 3) Copy public/.htaccess to public_html/.htaccess
 *
 * Expected structure:
 *   /domains/your-subdomain.com/
 *     app/, bootstrap/, config/, vendor/, ...
 *     public_html/   <-- this file + .htaccess here
 */

use Illuminate\Foundation\Application;
use Illuminate\Http\Request;

define('LARAVEL_START', microtime(true));

if (file_exists($maintenance = __DIR__.'/../storage/framework/maintenance.php')) {
    require $maintenance;
}

require __DIR__.'/../vendor/autoload.php';

/** @var Application $app */
$app = require_once __DIR__.'/../bootstrap/app.php';

$app->handleRequest(Request::capture());
