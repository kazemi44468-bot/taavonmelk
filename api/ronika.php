<?php
declare(strict_types=1);

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
header('X-Content-Type-Options: nosniff');

function api_reply(int $status, array $data): never {
    http_response_code($status);
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}
function api_json(array $value): string {
    return json_encode($value, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
}

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    header('Allow: POST');
    api_reply(405, ['ok' => false, 'message' => 'فقط درخواست POST مجاز است.']);
}
$forwardedProto = strtolower(trim(explode(',', (string)($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? ''))[0]));
$cfVisitor = json_decode((string)($_SERVER['HTTP_CF_VISITOR'] ?? ''), true);
$isHttps = ((!empty($_SERVER['HTTPS']) && strtolower((string)$_SERVER['HTTPS']) !== 'off')
    || (string)($_SERVER['SERVER_PORT'] ?? '') === '443'
    || strtolower((string)($_SERVER['REQUEST_SCHEME'] ?? '')) === 'https'
    || $forwardedProto === 'https'
    || (is_array($cfVisitor) && strtolower((string)($cfVisitor['scheme'] ?? '')) === 'https'));
if (!$isHttps) api_reply(400, ['ok' => false, 'code' => 'HTTPS_REQUIRED', 'message' => 'برای ثبت امن اطلاعات، سایت باید با HTTPS باز شود.']);

$origin = (string)($_SERVER['HTTP_ORIGIN'] ?? '');
if ($origin !== '') {
    $originHost = strtolower((string)(parse_url($origin, PHP_URL_HOST) ?? ''));
    $requestHost = strtolower((string)(parse_url('//' . (string)($_SERVER['HTTP_HOST'] ?? ''), PHP_URL_HOST) ?? ''));
    if ($originHost === '' || $requestHost === '' || !hash_equals($requestHost, $originHost)) {
        api_reply(403, ['ok' => false, 'message' => 'مبدأ درخواست معتبر نیست.']);
    }
}
$contentType = strtolower((string)($_SERVER['CONTENT_TYPE'] ?? ''));
if (strpos($contentType, 'application/json') === false) api_reply(415, ['ok' => false, 'message' => 'نوع داده ارسالی معتبر نیست.']);
$raw = file_get_contents('php://input');
if ($raw === false || strlen($raw) > 1048576) api_reply(413, ['ok' => false, 'message' => 'حجم اطلاعات ارسالی بیش از حد مجاز است.']);
$input = json_decode($raw ?: '', true);
if (!is_array($input)) api_reply(400, ['ok' => false, 'message' => 'ساختار اطلاعات ارسالی معتبر نیست.']);
$action = (string)($input['action'] ?? '');

$adminActions = ['connection_status', 'admin_database_overview', 'admin_list', 'admin_update', 'admin_settings_get', 'admin_settings_save', 'admin_clear', 'admin_import'];
if (in_array($action, $adminActions, true)) {
    session_name('RONIKA_ADMIN_SESSION');
    if (session_status() !== PHP_SESSION_ACTIVE && !session_start()) {
        api_reply(500, ['ok' => false, 'message' => 'نشست امن مدیریت در دسترس نیست.']);
    }
    $lastActivity = (int)($_SESSION['ronika_admin_last_activity'] ?? 0);
    $authenticated = !empty($_SESSION['ronika_admin_authenticated']) && $lastActivity > 0 && (time() - $lastActivity) <= 7200;
    if (!$authenticated) {
        $_SESSION = [];
        session_destroy();
        api_reply(401, ['ok' => false, 'code' => 'ADMIN_AUTH_REQUIRED', 'message' => 'نشست امن مدیریت پایان یافته است؛ دوباره ورود امن به مدیریت دیتابیس را انجام دهید.']);
    }
    $_SESSION['ronika_admin_last_activity'] = time();
}

try {
    $configPath = __DIR__ . '/config.local.php';
    if (!is_file($configPath)) api_reply(503, ['ok' => false, 'code' => 'CONFIG_MISSING', 'message' => 'تنظیمات محرمانه اتصال دیتابیس روی هاست نصب نشده است.']);
    $config = require $configPath;
    if (!is_array($config)) api_reply(503, ['ok' => false, 'message' => 'فایل تنظیمات دیتابیس معتبر نیست.']);

    require_once __DIR__ . '/db.php';
    $db = ronika_db();

    $db->query("CREATE TABLE IF NOT EXISTS ronika_leads (
        id VARCHAR(48) NOT NULL PRIMARY KEY,
        created_at DATETIME NOT NULL,
        updated_at DATETIME NOT NULL,
        payload LONGTEXT NOT NULL,
        INDEX idx_ronika_created (created_at)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    $db->query("CREATE TABLE IF NOT EXISTS ronika_settings (
        setting_key VARCHAR(64) NOT NULL PRIMARY KEY,
        payload LONGTEXT NOT NULL,
        updated_at DATETIME NOT NULL
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

    if ($action === 'admin_database_overview') {
        $databaseName = (string)($db->query('SELECT DATABASE() AS name')->fetch_assoc()['name'] ?? '');
        $leadCount = (int)($db->query('SELECT COUNT(*) AS total FROM ronika_leads')->fetch_assoc()['total'] ?? 0);
        $settingsCount = (int)($db->query('SELECT COUNT(*) AS total FROM ronika_settings')->fetch_assoc()['total'] ?? 0);
        $tableResult = $db->query("SELECT TABLE_NAME, DATA_LENGTH, INDEX_LENGTH, UPDATE_TIME
            FROM information_schema.TABLES
            WHERE TABLE_SCHEMA = DATABASE()
              AND TABLE_NAME IN ('ronika_leads', 'ronika_settings')
            ORDER BY TABLE_NAME");
        $tables = [];
        while ($table = $tableResult->fetch_assoc()) {
            $name = (string)$table['TABLE_NAME'];
            $tables[] = [
                'name' => $name,
                'rows' => $name === 'ronika_leads' ? $leadCount : $settingsCount,
                'sizeBytes' => (int)$table['DATA_LENGTH'] + (int)$table['INDEX_LENGTH'],
                'updatedAt' => $table['UPDATE_TIME'] ? (string)$table['UPDATE_TIME'] : null
            ];
        }
        $db->close();
        api_reply(200, [
            'ok' => true,
            'database' => $databaseName,
            'tables' => $tables,
            'totalLeads' => $leadCount,
            'totalSettings' => $settingsCount,
            'checkedAt' => date('c')
        ]);
    }

    if ($action === 'connection_status') {
        $info = $db->query('SELECT DATABASE() AS database_name, VERSION() AS server_version')->fetch_assoc();
        $countRow = $db->query('SELECT COUNT(*) AS total FROM ronika_leads')->fetch_assoc();
        $testedAt = date('c');
        $config['last_test_at'] = $testedAt;
        $tempConfig = $configPath . '.tmp-' . bin2hex(random_bytes(6));
        $configSource = "<?php\n" . "declare(strict_types=1);\nreturn " . var_export($config, true) . ";\n";
        umask(0077);
        if (@file_put_contents($tempConfig, $configSource, LOCK_EX) !== false) {
            @chmod($tempConfig, 0600);
            if (!@rename($tempConfig, $configPath)) @unlink($tempConfig);
            else @chmod($configPath, 0600);
        }
        $db->close();
        api_reply(200, [
            'ok' => true,
            'connection' => [
                'database' => (string)($info['database_name'] ?? ''),
                'serverVersion' => (string)($info['server_version'] ?? ''),
                'charset' => 'utf8mb4',
                'lastTestAt' => $testedAt
            ],
            'leadsCount' => (int)($countRow['total'] ?? 0),
            'message' => 'اتصال API رونیکا به همان پایگاه داده عملیاتی با موفقیت برقرار است.'
        ]);
    }

    if ($action === 'submit') {
        $lead = $input['lead'] ?? null;
        if (!is_array($lead)) { $db->close(); api_reply(400, ['ok' => false, 'message' => 'اطلاعات متقاضی ناقص است.']); }
        $name = trim((string)($lead['name'] ?? ''));
        $nationalId = preg_replace('/\D+/', '', (string)($lead['nationalId'] ?? ''));
        $phone = preg_replace('/\D+/', '', (string)($lead['phone'] ?? ''));
        $tokens = (int)($lead['tokens'] ?? 0);
        if ($name === '' || !preg_match('/^\d{10}$/', $nationalId) || !preg_match('/^09\d{9}$/', $phone) || $tokens < 1) {
            $db->close();
            api_reply(422, ['ok' => false, 'message' => 'نام، کد ملی، شماره همراه یا تعداد توکن معتبر نیست.']);
        }
        $id = 'R' . strtoupper(bin2hex(random_bytes(6)));
        $lead['id'] = $id;
        $lead['createdAt'] = date('c');
        $lead['decision'] = 'بررسی‌نشده';
        $lead['contractStatus'] = 'تنظیم‌نشده';
        $lead['history'] = [];
        $payload = api_json($lead);
        $now = date('Y-m-d H:i:s');
        $stmt = $db->prepare('INSERT INTO ronika_leads (id, created_at, updated_at, payload) VALUES (?, ?, ?, ?)');
        $stmt->bind_param('ssss', $id, $now, $now, $payload);
        $stmt->execute();
        $stmt->close();
        $db->close();
        api_reply(201, ['ok' => true, 'id' => $id, 'createdAt' => $lead['createdAt'], 'message' => 'درخواست در پایگاه داده مرکزی ثبت شد.']);
    }

    if ($action === 'public_settings') {
        $stmt = $db->prepare("SELECT payload FROM ronika_settings WHERE setting_key='project' LIMIT 1");
        $stmt->execute();
        $row = $stmt->get_result()->fetch_assoc();
        $stmt->close();
        $db->close();
        $settings = $row ? json_decode((string)$row['payload'], true) : null;
        if (is_array($settings)) $settings = array_intersect_key($settings, array_flip(['price', 'basePrice', 'down', 'due', 'transfer', 'schedule', 'paymentPlans', 'updatedAt']));
        api_reply(200, ['ok' => true, 'settings' => is_array($settings) ? $settings : null]);
    }

    if ($action === 'admin_list') {
        $result = $db->query('SELECT payload FROM ronika_leads ORDER BY created_at DESC');
        $leads = [];
        while ($row = $result->fetch_assoc()) {
            $lead = json_decode((string)$row['payload'], true);
            if (is_array($lead)) $leads[] = $lead;
        }
        $db->close();
        api_reply(200, ['ok' => true, 'leads' => $leads]);
    }

    if ($action === 'admin_update') {
        $lead = $input['lead'] ?? null;
        if (!is_array($lead) || trim((string)($lead['id'] ?? '')) === '') { $db->close(); api_reply(400, ['ok' => false, 'message' => 'پرونده برای به‌روزرسانی معتبر نیست.']); }
        if (($lead['contractStatus'] ?? '') === 'امضاشده' && empty($lead['contractSnapshot'])) { $db->close(); api_reply(422, ['ok' => false, 'message' => 'ثبت وضعیت امضاشده بدون نسخه ثابت قرارداد مجاز نیست.']); }
        $id = (string)$lead['id'];
        $existingStmt = $db->prepare('SELECT payload FROM ronika_leads WHERE id=? LIMIT 1');
        $existingStmt->bind_param('s', $id);
        $existingStmt->execute();
        $existingRow = $existingStmt->get_result()->fetch_assoc();
        $existingStmt->close();
        if ($existingRow) {
            $existingLead = json_decode((string)$existingRow['payload'], true);
            if (is_array($existingLead)) {
                // برنامه پرداخت ثبت‌شده در پیش‌ثبت‌نام، پس از ثبت اولیه قابل بازنویسی نیست.
                if (array_key_exists('paymentPlanSnapshot', $existingLead)) {
                    $lead['paymentPlanSnapshot'] = $existingLead['paymentPlanSnapshot'];
                }
                // نسخه قرارداد امضاشده در برابر ویرایش یا جایگزینی از طریق API محافظت می‌شود.
                if (($existingLead['contractStatus'] ?? '') === 'امضاشده') {
                    foreach (['contractStatus', 'contractType', 'contractHtml', 'contractSnapshot'] as $lockedField) {
                        if (array_key_exists($lockedField, $existingLead)) $lead[$lockedField] = $existingLead[$lockedField];
                    }
                }
            }
        }
        $payload = api_json($lead);
        $now = date('Y-m-d H:i:s');
        $stmt = $db->prepare('UPDATE ronika_leads SET payload=?, updated_at=? WHERE id=?');
        $stmt->bind_param('sss', $payload, $now, $id);
        $stmt->execute();
        $changed = $stmt->affected_rows;
        $stmt->close();
        $db->close();
        api_reply(200, ['ok' => true, 'updated' => $changed >= 0]);
    }

    if ($action === 'admin_settings_get') {
        $stmt = $db->prepare("SELECT payload FROM ronika_settings WHERE setting_key='project' LIMIT 1");
        $stmt->execute();
        $row = $stmt->get_result()->fetch_assoc();
        $stmt->close();
        $db->close();
        api_reply(200, ['ok' => true, 'settings' => $row ? json_decode((string)$row['payload'], true) : null]);
    }

    if ($action === 'admin_settings_save') {
        $settings = $input['settings'] ?? null;
        if (!is_array($settings)) { $db->close(); api_reply(400, ['ok' => false, 'message' => 'تنظیمات ارسالی معتبر نیست.']); }
        $payload = api_json($settings);
        $now = date('Y-m-d H:i:s');
        $stmt = $db->prepare("INSERT INTO ronika_settings (setting_key, payload, updated_at) VALUES ('project', ?, ?) ON DUPLICATE KEY UPDATE payload=VALUES(payload), updated_at=VALUES(updated_at)");
        $stmt->bind_param('ss', $payload, $now);
        $stmt->execute();
        $stmt->close();
        $db->close();
        api_reply(200, ['ok' => true, 'message' => 'تنظیمات در پایگاه داده مرکزی ذخیره شد.']);
    }

    if ($action === 'admin_import') {
        $items = $input['leads'] ?? null;
        if (!is_array($items) || count($items) > 5000) { $db->close(); api_reply(400, ['ok' => false, 'message' => 'فهرست انتقالی معتبر نیست.']); }
        $stmt = $db->prepare('INSERT IGNORE INTO ronika_leads (id, created_at, updated_at, payload) VALUES (?, ?, ?, ?)');
        $count = 0;
        foreach ($items as $lead) {
            if (!is_array($lead)) continue;
            $id = trim((string)($lead['id'] ?? ''));
            if ($id === '') continue;
            $created = (string)($lead['createdAt'] ?? date('c'));
            $timestamp = strtotime($created);
            $createdAt = $timestamp ? date('Y-m-d H:i:s', $timestamp) : date('Y-m-d H:i:s');
            $payload = api_json($lead);
            $stmt->bind_param('ssss', $id, $createdAt, $createdAt, $payload);
            $stmt->execute();
            if ($stmt->affected_rows > 0) $count++;
        }
        $stmt->close();
        $db->close();
        api_reply(200, ['ok' => true, 'imported' => $count, 'message' => 'انتقال درخواست‌های قدیمی انجام شد.']);
    }

    if ($action === 'admin_clear') {
        $db->query('DELETE FROM ronika_leads');
        $db->close();
        api_reply(200, ['ok' => true, 'message' => 'درخواست‌ها از پایگاه داده مرکزی پاک شدند.']);
    }

    $db->close();
    api_reply(400, ['ok' => false, 'message' => 'عملیات درخواستی شناخته نشد.']);
} catch (Throwable $error) {
    if (isset($db) && $db instanceof mysqli) { try { $db->close(); } catch (Throwable $ignored) {} }
    $detail = $error->getMessage();
    error_log('Ronika API error: ' . $detail);
    $publicMessage = 'عملیات پایگاه داده ناموفق بود. گزارش فنی در error log هاست ثبت شد.';
    if (stripos($detail, 'Access denied') !== false) {
        $publicMessage = 'اتصال به سرور برقرار شد، اما کاربر دیتابیس اجازه ورود ندارد؛ رمز و دسترسی کاربر به همین دیتابیس را در cPanel بررسی کنید.';
    } elseif (stripos($detail, 'Unknown database') !== false) {
        $publicMessage = 'نام دیتابیس در config.local.php پیدا نشد؛ نام کامل دیتابیس هاست را بررسی کنید.';
    } elseif (stripos($detail, 'Connection refused') !== false || stripos($detail, 'No such file or directory') !== false) {
        $publicMessage = 'سرویس دیتابیس در میزبان یا درگاه تعریف‌شده پاسخ نمی‌دهد؛ Host و Port در config.local.php را بررسی کنید.';
    } elseif (stripos($detail, 'getaddrinfo') !== false || stripos($detail, 'php_network_getaddresses') !== false) {
        $publicMessage = 'نام میزبان دیتابیس قابل شناسایی نیست؛ مقدار Host در config.local.php را بررسی کنید.';
    } elseif (stripos($detail, 'config.local.php') !== false) {
        $publicMessage = 'فایل محرمانه config.local.php موجود یا معتبر نیست؛ مسیر و ساختار آن را بررسی کنید.';
    }
    api_reply(500, ['ok' => false, 'code' => 'DATABASE_OPERATION_FAILED', 'message' => $publicMessage]);
}
