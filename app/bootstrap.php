<?php
declare(strict_types=1);

define('BASE_PATH', dirname(__DIR__));
define('APP_VERSION', '1.7.0');

require BASE_PATH . '/app/helpers.php';

$__cfg = app_config('app');
date_default_timezone_set($__cfg['timezone'] ?? 'Africa/Cairo');
mb_internal_encoding('UTF-8');
ini_set('display_errors', $__cfg['debug'] ? '1' : '0');
error_reporting(E_ALL);

// مسار الموقع (يشتغل من الروت أو من فولدر فرعي)
$scriptDir = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/'));
define('BASE_URL', rtrim($scriptDir === '/' ? '' : $scriptDir, '/'));

// السيشن
if (session_status() !== PHP_SESSION_ACTIVE) {
    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => '/',
        'httponly' => true,
        'samesite' => 'Lax',
        'secure'   => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
    ]);
    session_name('GPSESS');
    session_start();
}

require BASE_PATH . '/app/Database.php';
require BASE_PATH . '/app/Auth.php';
require BASE_PATH . '/app/Repo.php';
require BASE_PATH . '/app/Inventory.php';
require BASE_PATH . '/app/SmsGateway.php';
require BASE_PATH . '/app/Otp.php';
require BASE_PATH . '/app/Customer.php';
require BASE_PATH . '/app/Points.php';
require BASE_PATH . '/app/Offers.php';
require BASE_PATH . '/app/Messaging.php';
require BASE_PATH . '/app/Cart.php';

set_exception_handler(function (Throwable $e) {
    $log = BASE_PATH . '/storage/logs/app.log';
    @file_put_contents($log, '[' . date('c') . '] ' . $e->getMessage() . ' @ ' . $e->getFile() . ':' . $e->getLine() . PHP_EOL, FILE_APPEND);
    http_response_code(500);
    if (app_config('app')['debug']) {
        echo '<pre>' . e($e->getMessage()) . "\n" . e($e->getTraceAsString()) . '</pre>';
        return;
    }
    echo '<!doctype html><html lang="ar" dir="rtl"><meta charset="utf-8"><title>حصلت مشكلة</title>'
        . '<div style="font-family:system-ui;padding:60px;text-align:center"><h1>حصلت مشكلة مؤقتة</h1>'
        . '<p>جرب تحدّث الصفحة، ولو استمرت المشكلة كلمنا على واتساب.</p>'
        . '<a href="' . e(BASE_URL . '/') . '">الرجوع للرئيسية</a></div></html>';
});

Database::migrate();
