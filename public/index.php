<?php

use Illuminate\Foundation\Application;
use Illuminate\Http\Request;

define('LARAVEL_START', microtime(true));

/*
 * Sürüm geçişi "current" bağlantısını değiştirir. PHP bağlantının eski hedefini ve bu dosyanın
 * derlenmiş hâlini hatırladığı için __DIR__ eski sürümü gösterebilir. Yol her istekte yeniden çözülür.
 */
$entry = $_SERVER['SCRIPT_FILENAME'] ?? __FILE__;

for ($path = $entry; strlen($path) > 1; $path = dirname($path)) {
    clearstatcache(true, $path);
}

$public = dirname(realpath($entry) ?: __FILE__);

// SSH'sız kurulumda uygulama web kökünün yanındaki "uygulama" dizinindedir.
$base = is_file(dirname($public).'/vendor/autoload.php') ? dirname($public) : dirname($public).'/uygulama';

// Determine if the application is in maintenance mode...
if (file_exists($maintenance = $base.'/storage/framework/maintenance.php')) {
    require $maintenance;
}

// Register the Composer autoloader...
require $base.'/vendor/autoload.php';

// Bootstrap Laravel and handle the request...
/** @var Application $app */
$app = require_once $base.'/bootstrap/app.php';

$app->usePublicPath($public);

$app->handleRequest(Request::capture());
