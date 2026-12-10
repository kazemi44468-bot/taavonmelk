<?php
declare(strict_types=1);
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: no-referrer');

function setup_reply(int $status, array $data): never {
    http_response_code($status);
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}
function setup_https(): bool {
    return ((!empty($_SERVER['HTTPS']) && strtolower((string)$_SERVER['HTTPS']) !== 'off')
        || (string)($_SERVER['SERVER_PORT'] ?? '') === '443'
        || strtolower((string)($_SERVER['REQUEST_SCHEME'] ?? '')) === 'https'
        || strtolower(trim(explode(',', (string)($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? ''))[0])) === 'https');
}
function setup_require_directory_auth(): void {
    $user = trim((string)($_SERVER['REMOTE_USER'] ?? $_SERVER['REDIRECT_REMOTE_USER'] ?? $_SERVER['PHP_AUTH_USER'] ?? ''));
    if ($user === '') {
        header('WWW-Authenticate: Basic realm="Ronika Database Setup", charset="UTF-8"');
        setup_reply(401, ['ok' => false, 'code' => 'SETUP_AUTH_REQUIRED', 'message' => 'برای ورود امن، پوشه api/db-setup باید در cPanel با Directory Privacy محافظت شود.']);
    }
}
function setup_session(): void {
    $script = (string)($_SERVER['SCRIPT_NAME'] ?? '/api/db-setup/index.php');
    $apiPath = rtrim(dirname(dirname($script)), '/') . '/';
    session_name('RONIKA_ADMIN_SESSION');
    session_set_cookie_params([
        'lifetime' => 0,
        'path' => $apiPath ?: '/api/',
        'secure' => true,
        'httponly' => true,
        'samesite' => 'Strict'
    ]);
    if (session_status() !== PHP_SESSION_ACTIVE && !session_start()) {
        setup_reply(500, ['ok' => false, 'message' => 'ایجاد نشست امن مدیریت روی هاست ناموفق بود.']);
    }
    session_regenerate_id(true);
    $_SESSION['ronika_admin_authenticated'] = true;
    $_SESSION['ronika_admin_last_activity'] = time();
}
if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    header('Allow: POST');
    setup_reply(405, ['ok' => false, 'message' => 'فقط درخواست POST مجاز است.']);
}
if (!setup_https()) setup_reply(400, ['ok' => false, 'message' => 'راه‌اندازی فقط از طریق HTTPS مجاز است.']);
setup_require_directory_auth();

$origin = (string)($_SERVER['HTTP_ORIGIN'] ?? '');
if ($origin !== '') {
    $originHost = strtolower((string)(parse_url($origin, PHP_URL_HOST) ?? ''));
    $requestHost = strtolower((string)(parse_url('//' . (string)($_SERVER['HTTP_HOST'] ?? ''), PHP_URL_HOST) ?? ''));
    if ($originHost === '' || $requestHost === '' || !hash_equals($requestHost, $originHost)) setup_reply(403, ['ok' => false, 'message' => 'مبدأ درخواست معتبر نیست.']);
}
if (strpos(strtolower((string)($_SERVER['CONTENT_TYPE'] ?? '')), 'application/json') === false) setup_reply(415, ['ok' => false, 'message' => 'نوع داده ارسالی معتبر نیست.']);
$raw = file_get_contents('php://input');
if ($raw === false || strlen($raw) > 16384) setup_reply(413, ['ok' => false, 'message' => 'حجم اطلاعات ارسالی بیش از حد مجاز است.']);
$input = json_decode($raw ?: '', true);
if (!is_array($input)) setup_reply(400, ['ok' => false, 'message' => 'ساختار اطلاعات ارسالی معتبر نیست.']);
$action = (string)($input['action'] ?? 'configure');

require_once dirname(__DIR__) . '/db.php';
if ($action === 'authorize') {
    $configPath = dirname(__DIR__) . '/config.local.php';
    if (!is_file($configPath)) setup_reply(503, ['ok' => false, 'code' => 'CONFIG_MISSING', 'message' => 'ابتدا مشخصات دیتابیس را ذخیره و فعال کنید.']);
    try {
        $config = require $configPath;
        if (!is_array($config)) throw new RuntimeException('Invalid database config.');
        $connection = ronika_db($config);
        $result = $connection->query('SELECT DATABASE() AS database_name, VERSION() AS server_version');
        $info = $result ? $result->fetch_assoc() : [];
        $connection->close();
    } catch (Throwable $error) {
        error_log('Ronika database authorization: connection validation failed (' . get_class($error) . ').');
        setup_reply(503, ['ok' => false, 'code' => 'DB_CONNECTION_FAILED', 'message' => 'اتصال دیتابیس با تنظیمات ذخیره‌شده برقرار نشد؛ مشخصات و دسترسی دیتابیس را بررسی کنید.']);
    }
    setup_session();
    setup_reply(200, ['ok' => true, 'authorized' => true, 'connection' => [
        'database' => (string)($info['database_name'] ?? ''),
        'serverVersion' => (string)($info['server_version'] ?? 'MariaDB'),
        'lastTestAt' => (string)($config['last_test_at'] ?? '')
    ], 'message' => 'ورود امن مدیریت دیتابیس برقرار شد.']);
}
if ($action !== 'configure') setup_reply(400, ['ok' => false, 'message' => 'عملیات درخواستی معتبر نیست.']);

$host = trim((string)($input['host'] ?? 'localhost'));
$port = filter_var($input['port'] ?? 3306, FILTER_VALIDATE_INT);
$database = trim((string)($input['database'] ?? ''));
$username = trim((string)($input['username'] ?? ''));
$password = (string)($input['password'] ?? '');
if ($host === '' || strlen($host) > 253 || preg_match('/[\s\x00-\x1F\x7F]/', $host)) setup_reply(422, ['ok' => false, 'message' => 'مقدار میزبان دیتابیس معتبر نیست.']);
if ($port === false || $port < 1 || $port > 65535) setup_reply(422, ['ok' => false, 'message' => 'درگاه دیتابیس باید بین ۱ تا ۶۵۵۳۵ باشد.']);
if (!preg_match('/^[A-Za-z0-9_]{1,64}$/', $database) || !preg_match('/^[A-Za-z0-9_]{1,64}$/', $username)) setup_reply(422, ['ok' => false, 'message' => 'نام دیتابیس و کاربری فقط می‌تواند شامل حروف انگلیسی، عدد و زیرخط باشد.']);
if ($password === '' || strlen($password) > 1024) setup_reply(422, ['ok' => false, 'message' => 'رمز عبور دیتابیس را وارد کنید.']);

$config = ['host' => $host, 'port' => (int)$port, 'database' => $database, 'username' => $username, 'password' => $password, 'charset' => 'utf8mb4'];
try {
    $connection = ronika_db($config);
    $result = $connection->query('SELECT DATABASE() AS database_name, VERSION() AS server_version');
    $info = $result ? $result->fetch_assoc() : [];
    $connection->close();
} catch (Throwable $error) {
    error_log('Ronika database setup: connection validation failed (' . get_class($error) . ').');
    setup_reply(503, ['ok' => false, 'code' => 'DB_CONNECTION_FAILED', 'message' => 'اتصال با این مشخصات برقرار نشد. نام کامل دیتابیس، نام کاربری، رمز و دسترسی کاربر به دیتابیس را در cPanel بررسی کنید.']);
}
$config['last_test_at'] = date('c');
$configPath = dirname(__DIR__) . '/config.local.php';
$tempPath = $configPath . '.tmp-' . bin2hex(random_bytes(6));
$configPhp = "<?php\n" . "declare(strict_types=1);\nreturn " . var_export($config, true) . ";\n";
umask(0077);
if (@file_put_contents($tempPath, $configPhp, LOCK_EX) === false) setup_reply(500, ['ok' => false, 'message' => 'اتصال موفق بود، اما هاست اجازه ذخیره فایل محرمانه را نداد. مجوز نوشتن پوشه api را بررسی کنید.']);
@chmod($tempPath, 0600);
if (!@rename($tempPath, $configPath)) {
    @unlink($tempPath);
    setup_reply(500, ['ok' => false, 'message' => 'اتصال موفق بود، اما جایگزینی امن فایل تنظیمات انجام نشد.']);
}
@chmod($configPath, 0600);
setup_session();
setup_reply(200, ['ok' => true, 'configured' => true, 'connection' => [
    'database' => (string)($info['database_name'] ?? $database),
    'serverVersion' => (string)($info['server_version'] ?? 'MariaDB'),
    'charset' => 'utf8mb4',
    'lastTestAt' => $config['last_test_at']
], 'message' => 'اتصال واقعی تأیید شد؛ تنظیمات محرمانه روی هاست ذخیره و نشست امن مدیریت فعال شد.']);
