<?php
declare(strict_types=1);

/**
 * اتصال مرکزی API به MariaDB.
 * اطلاعات محرمانه فقط از config.local.php خوانده می‌شود.
 */
function ronika_db(?array $overrideConfig = null): mysqli
{
    if ($overrideConfig !== null) {
        $config = $overrideConfig;
    } else {
        $configFile = __DIR__ . '/config.local.php';
        if (!is_file($configFile)) {
            throw new RuntimeException('فایل تنظیمات محرمانه پایگاه داده روی هاست نصب نشده است.');
        }
        $config = require $configFile;
        if (!is_array($config)) {
            throw new RuntimeException('ساختار فایل تنظیمات پایگاه داده معتبر نیست.');
        }
    }

    $host = (string)($config['host'] ?? 'localhost');
    $port = (int)($config['port'] ?? 3306);
    $database = (string)($config['database'] ?? '');
    $username = (string)($config['username'] ?? '');
    $password = (string)($config['password'] ?? '');
    $charset = (string)($config['charset'] ?? 'utf8mb4');

    if ($database === '' || $username === '' || $password === '') {
        throw new RuntimeException('مشخصات اتصال پایگاه داده کامل نشده است.');
    }

    mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
    $connection = new mysqli($host, $username, $password, $database, $port);
    $connection->set_charset($charset);

    return $connection;
}
