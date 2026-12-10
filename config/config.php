<?php
/**
 * إعدادات الموقع. القيم الحساسة تتقرأ من متغيرات البيئة (env)
 * عشان ما تتحفظش في الكود.
 */
$config = [
    'app' => [
        'name'    => 'جولدن بيتس',
        'name_en' => 'Golden Pets',
        'env'     => getenv('APP_ENV') ?: 'production',
        'debug'   => getenv('APP_DEBUG') === '1',
        'timezone'=> 'Africa/Cairo',
    ],
    'db' => [
        'driver'      => getenv('DB_DRIVER') ?: 'sqlite',
        'sqlite_path' => getenv('DB_SQLITE') ?: __DIR__ . '/../storage/goldenpets.sqlite',
        'host'        => getenv('DB_HOST') ?: 'localhost',
        'port'        => getenv('DB_PORT') ?: '3306',
        'name'        => getenv('DB_NAME') ?: 'goldenpets',
        'user'        => getenv('DB_USER') ?: '',
        'pass'        => getenv('DB_PASS') ?: '',
        'charset'     => 'utf8mb4',
    ],
    'admin' => [
        'username' => getenv('ADMIN_USER') ?: 'admin',
        'password' => getenv('ADMIN_PASSWORD') ?: 'GoldenPets@2026',
        'name'     => 'إدارة جولدن بيتس',
    ],
    'shop' => [
        'phone'    => '01025293240',
        'whatsapp' => '201025293240',
    ],
];

// إعدادات محلية للاستضافة (اختياري): ملف config/local.php يرجّع قيم يتعملها دمج فوق الافتراضية
$local = __DIR__ . '/local.php';
if (is_file($local)) {
    $override = require $local;
    if (is_array($override)) {
        $config = array_replace_recursive($config, $override);
    }
}

return $config;
