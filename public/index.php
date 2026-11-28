<?php

use Illuminate\Foundation\Application;
use Illuminate\Http\Request;

define('LARAVEL_START', microtime(true));

// Release layout: the root .htaccess answers every request from public/, so addresses do not contain
// "/public". Tell the framework, otherwise it would take /public as part of the path and lose the
// sub-directory an installation may live in.
$scriptName = $_SERVER['SCRIPT_NAME'] ?? '';
if (str_ends_with($scriptName, '/public/index.php') && ! str_contains((string) strtok($_SERVER['REQUEST_URI'] ?? '', '?'), '/public/')) {
    $_SERVER['SCRIPT_NAME'] = substr($scriptName, 0, -strlen('public/index.php')).'index.php';
}

// Determine if the application is in maintenance mode...
if (file_exists($maintenance = __DIR__.'/../storage/framework/maintenance.php')) {
    require $maintenance;
}

// Register the Composer autoloader...
require __DIR__.'/../vendor/autoload.php';

// Bootstrap Laravel and handle the request...
/** @var Application $app */
$app = require_once __DIR__.'/../bootstrap/app.php';

$app->handleRequest(Request::capture());
