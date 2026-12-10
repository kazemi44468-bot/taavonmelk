<?php
declare(strict_types=1);
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
header('X-Content-Type-Options: nosniff');

function health_reply(int $status, array $data): never {
    http_response_code($status);
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'GET') {
    header('Allow: GET');
    health_reply(405, ['ok' => false, 'message' => 'فقط درخواست GET مجاز است.']);
}

$configPath = __DIR__ . '/config.local.php';
if (!is_file($configPath)) {
    health_reply(200, [
        'ok' => true,
        'php' => true,
        'dbConfigured' => false,
        'dbConnected' => false,
        'code' => 'CONFIG_MISSING',
        'message' => 'PHP فعال است، اما فایل تنظیمات مرکزی دیتابیس روی هاست نصب نشده است.'
    ]);
}

try {
    require_once __DIR__ . '/db.php';
    $db = ronika_db();
    $db->query('SELECT 1');
    $db->close();
    health_reply(200, [
        'ok' => true,
        'php' => true,
        'dbConfigured' => true,
        'dbConnected' => true,
        'message' => 'اتصال واقعی سرور به پایگاه داده مرکزی برقرار است؛ همه دستگاه‌ها از همین اتصال استفاده می‌کنند.'
    ]);
} catch (Throwable $error) {
    error_log('Ronika health database check failed: ' . $error->getMessage());
    health_reply(200, [
        'ok' => true,
        'php' => true,
        'dbConfigured' => true,
        'dbConnected' => false,
        'code' => 'DB_CONNECTION_FAILED',
        'message' => 'فایل تنظیمات وجود دارد، اما اتصال واقعی دیتابیس ناموفق است. نام دیتابیس، کاربر، رمز و مجوز دسترسی را در cPanel بررسی کنید.'
    ]);
}
