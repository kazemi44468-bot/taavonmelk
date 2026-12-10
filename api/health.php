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

// تشخیص HTTPS در هاست مستقیم و پشت پراکسی‌های رایج (cPanel، Cloudflare و reverse proxy)
$forwardedProto = strtolower(trim(explode(',', (string)($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? ''))[0]));
$cfVisitor = json_decode((string)($_SERVER['HTTP_CF_VISITOR'] ?? ''), true);
$isHttps = (
    (!empty($_SERVER['HTTPS']) && strtolower((string)$_SERVER['HTTPS']) !== 'off')
    || (string)($_SERVER['SERVER_PORT'] ?? '') === '443'
    || strtolower((string)($_SERVER['REQUEST_SCHEME'] ?? '')) === 'https'
    || $forwardedProto === 'https'
    || strtolower((string)($_SERVER['HTTP_X_FORWARDED_SSL'] ?? '')) === 'on'
    || strtolower((string)($_SERVER['HTTP_FRONT_END_HTTPS'] ?? '')) === 'on'
    || (is_array($cfVisitor) && strtolower((string)($cfVisitor['scheme'] ?? '')) === 'https')
);
if (!$isHttps) {
    respond(400, ['ok' => false, 'code' => 'HTTPS_REQUIRED', 'message' => 'ارتباط امن تشخیص داده نشد. پنل را با نشانی https:// دامنه خود باز کنید؛ اگر نشانی HTTPS است، تنظیم SSL یا پراکسی هاست باید بررسی شود.']);
}

$origin = (string)($_SERVER['HTTP_ORIGIN'] ?? '');
if ($origin !== '') {
    $originHost = strtolower((string)(parse_url($origin, PHP_URL_HOST) ?? ''));
    $requestHost = strtolower((string)(parse_url('//' . (string)($_SERVER['HTTP_HOST'] ?? ''), PHP_URL_HOST) ?? ''));
    if ($originHost === '' || $requestHost === '' || !hash_equals($requestHost, $originHost)) {
        respond(403, ['ok' => false, 'code' => 'ORIGIN_MISMATCH', 'message' => 'مبدأ درخواست با دامنه هاست یکسان نیست. پنل و API باید روی یک دامنه باشند.']);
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

// برای جلوگیری از تبدیل این endpoint به ابزار اتصال به میزبان‌های دلخواه،
 // آزمون فقط به دیتابیس محلی هاست محدود است؛ در اغلب cPanelها مقدار Host برابر localhost است.
$allowedHosts = ['localhost', '127.0.0.1', '::1'];
if (!in_array(strtolower($host), $allowedHosts, true)) {
    respond(400, ['ok' => false, 'message' => 'برای امنیت، آزمون اتصال فقط به پایگاه داده محلی هاست (localhost) مجاز است.']);
}
if (!preg_match('/^[A-Za-z0-9_]{1,64}$/', $database) || !preg_match('/^[A-Za-z0-9_]{1,64}$/', $username)) {
    respond(400, ['ok' => false, 'message' => 'نام دیتابیس و نام کاربری فقط می‌توانند شامل حروف انگلیسی، عدد و زیرخط باشند.']);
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
