<?php

use Illuminate\Foundation\Application;
use Illuminate\Http\Request;

define('LARAVEL_START', microtime(true));

// Hosting panelinin varsayılan PHP'si eski olabilir. Bu dosya eski PHP'de de çalışacak biçimde yazılır.
if (PHP_VERSION_ID < 80400) {
    http_response_code(503);
    header('Content-Type: text/plain; charset=utf-8');
    header('Cache-Control: no-store');
    exit('Bu site PHP 8.4 ister; sunucu PHP '.PHP_MAJOR_VERSION.'.'.PHP_MINOR_VERSION." kullanıyor.\nHosting panelinden bu alan adının PHP sürümünü 8.4 yapın.\n\nThis site needs PHP 8.4. Select it for this domain in your hosting panel.\n");
}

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
$base = @is_file(dirname($public).'/vendor/autoload.php') ? dirname($public) : dirname($public).'/uygulama';

if (! @is_file($base.'/vendor/autoload.php')) {
    http_response_code(503);
    header('Content-Type: text/plain; charset=utf-8');
    exit("\"uygulama\" dizini web kökünün yanında bulunamadı veya PHP'nin oraya erişimi kapalı.\nDizinin web köküyle aynı yerde durduğunu ve open_basedir ayarının ikisini de kapsadığını denetleyin.\n");
}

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
