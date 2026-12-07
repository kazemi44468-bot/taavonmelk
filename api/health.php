<?php
declare(strict_types=1);

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
header('X-Content-Type-Options: nosniff');

function respond(int $status, array $data): never
{
    http_response_code($status);
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    header('Allow: POST');
    respond(405, ['ok' => false, 'message' => 'فقط درخواست POST مجاز است.']);
}

$isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
    || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');
if (!$isHttps) {
    respond(400, ['ok' => false, 'message' => 'برای ارسال امن رمز دیتابیس، پنل را فقط با HTTPS باز کنید.']);
}

$origin = (string)($_SERVER['HTTP_ORIGIN'] ?? '');
if ($origin !== '') {
    $originHost = (string)(parse_url($origin, PHP_URL_HOST) ?? '');
    $requestHost = (string)($_SERVER['HTTP_HOST'] ?? '');
    if ($originHost === '' || strcasecmp($originHost, $requestHost) !== 0) {
        respond(403, ['ok' => false, 'message' => 'مبدأ درخواست مجاز نیست.']);
    }
}

$contentType = strtolower((string)($_SERVER['CONTENT_TYPE'] ?? ''));
if (strpos($contentType, 'application/json') === false) {
    respond(415, ['ok' => false, 'message' => 'نوع درخواست معتبر نیست.']);
}

$raw = file_get_contents('php://input');
$input = json_decode($raw ?: '', true);
if (!is_array($input)) {
    respond(400, ['ok' => false, 'message' => 'داده ارسالی معتبر نیست.']);
}

$host = trim((string)($input['host'] ?? ''));
$database = trim((string)($input['name'] ?? ''));
$username = trim((string)($input['user'] ?? ''));
$password = (string)($input['password'] ?? '');
$port = (int)($input['port'] ?? 3306);
$charset = (string)($input['charset'] ?? 'utf8mb4');

if ($host !== 'localhost' || $database !== 'taavonmelkweb_runik' || $username !== 'taavonmelkweb_runik') {
    respond(400, ['ok' => false, 'message' => 'مشخصات میزبان، نام دیتابیس یا نام کاربری با تنظیمات اعلام‌شده مطابقت ندارد.']);
}
if ($password === '' || $port < 1 || $port > 65535 || $charset !== 'utf8mb4') {
    respond(400, ['ok' => false, 'message' => 'رمز عبور یا سایر مقادیر اتصال معتبر نیستند.']);
}

try {
    mysqli_report(MYSQLI_REPORT_OFF);
    $connection = @new mysqli($host, $username, $password, $database, $port);
    if ($connection->connect_errno) {
        respond(503, ['ok' => false, 'message' => 'اتصال ناموفق بود. رمز عبور، دسترسی کاربر به دیتابیس و تنظیمات هاست را بررسی کنید.']);
    }

    if (!$connection->set_charset('utf8mb4')) {
        $connection->close();
        respond(503, ['ok' => false, 'message' => 'اتصال برقرار شد اما تنظیم کدگذاری utf8mb4 ناموفق بود.']);
    }

    $result = $connection->query('SELECT VERSION() AS server_version');
    $row = $result ? $result->fetch_assoc() : [];
    $version = (string)($row['server_version'] ?? 'MariaDB');
    $connection->close();

    respond(200, [
        'ok' => true,
        'message' => 'اتصال واقعی به پایگاه داده برقرار شد.',
        'serverVersion' => $version,
        'charset' => 'utf8mb4',
    ]);
} catch (Throwable $error) {
    respond(503, ['ok' => false, 'message' => 'خطای داخلی هنگام آزمون اتصال پایگاه داده رخ داد.']);
}
