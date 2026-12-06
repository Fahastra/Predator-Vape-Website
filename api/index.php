<?php

use Illuminate\Foundation\Application;
use Illuminate\Http\Request;

define('LARAVEL_START', microtime(true));

// Siapkan direktori writable di /tmp untuk lingkungan serverless Vercel (read-only filesystem)
$tmpStorage = '/tmp/storage';
$dirs = [
    $tmpStorage.'/app/private',
    $tmpStorage.'/app/public',
    $tmpStorage.'/fonts',
    $tmpStorage.'/framework/cache/data',
    $tmpStorage.'/framework/sessions',
    $tmpStorage.'/framework/views',
    $tmpStorage.'/logs',
];

foreach ($dirs as $dir) {
    if (! is_dir($dir)) {
        mkdir($dir, 0755, true);
    }
}

// Opsional: jika sertifikat SSL CA database diberikan via env DB_SSL_CA_CERT (format PEM),
// simpan ke /tmp/db-ca.pem dan arahkan MYSQL_ATTR_SSL_CA ke file tersebut.
$caCert = $_ENV['DB_SSL_CA_CERT'] ?? $_SERVER['DB_SSL_CA_CERT'] ?? getenv('DB_SSL_CA_CERT');
if (is_string($caCert) && trim($caCert) !== '') {
    $caPath = '/tmp/db-ca.pem';
    if (! file_exists($caPath)) {
        file_put_contents($caPath, str_replace('\n', "\n", $caCert));
    }
    $_ENV['MYSQL_ATTR_SSL_CA'] = $caPath;
    $_SERVER['MYSQL_ATTR_SSL_CA'] = $caPath;
    putenv("MYSQL_ATTR_SSL_CA={$caPath}");
}

// Register the Composer autoloader...
require __DIR__.'/../vendor/autoload.php';

// Bootstrap Laravel and redirect storage path to /tmp/storage...
/** @var Application $app */
$app = require_once __DIR__.'/../bootstrap/app.php';

$app->useStoragePath($tmpStorage);

$app->handleRequest(Request::capture());
