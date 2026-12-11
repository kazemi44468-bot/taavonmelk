<?php
declare(strict_types=1);

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
header('X-Content-Type-Options: nosniff');

function contracts_reply(int $status, array $data): never {
    http_response_code($status);
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}
function contracts_json(array $data): string {
    return json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
}
if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    header('Allow: POST');
    contracts_reply(405, ['ok' => false, 'message' => 'فقط درخواست POST مجاز است.']);
}
$forwardedProto = strtolower(trim(explode(',', (string)($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? ''))[0]));
$cfVisitor = json_decode((string)($_SERVER['HTTP_CF_VISITOR'] ?? ''), true);
$isHttps = ((!empty($_SERVER['HTTPS']) && strtolower((string)$_SERVER['HTTPS']) !== 'off')
    || (string)($_SERVER['SERVER_PORT'] ?? '') === '443'
    || strtolower((string)($_SERVER['REQUEST_SCHEME'] ?? '')) === 'https'
    || $forwardedProto === 'https'
    || (is_array($cfVisitor) && strtolower((string)($cfVisitor['scheme'] ?? '')) === 'https'));
if (!$isHttps) contracts_reply(400, ['ok' => false, 'code' => 'HTTPS_REQUIRED', 'message' => 'این عملیات فقط از طریق HTTPS مجاز است.']);

$origin = (string)($_SERVER['HTTP_ORIGIN'] ?? '');
if ($origin !== '') {
    $originHost = strtolower((string)(parse_url($origin, PHP_URL_HOST) ?? ''));
    $requestHost = strtolower((string)(parse_url('//' . (string)($_SERVER['HTTP_HOST'] ?? ''), PHP_URL_HOST) ?? ''));
    if ($originHost === '' || $requestHost === '' || !hash_equals($requestHost, $originHost)) {
        contracts_reply(403, ['ok' => false, 'message' => 'مبدأ درخواست معتبر نیست.']);
    }
}
if (strpos(strtolower((string)($_SERVER['CONTENT_TYPE'] ?? '')), 'application/json') === false) {
    contracts_reply(415, ['ok' => false, 'message' => 'نوع داده ارسالی معتبر نیست.']);
}
$raw = file_get_contents('php://input');
if ($raw === false || strlen($raw) > 2097152) contracts_reply(413, ['ok' => false, 'message' => 'حجم اطلاعات ارسالی بیش از حد مجاز است.']);
$input = json_decode($raw ?: '', true);
if (!is_array($input)) contracts_reply(400, ['ok' => false, 'message' => 'ساختار اطلاعات ارسالی معتبر نیست.']);

session_name('RONIKA_ADMIN_SESSION');
if (session_status() !== PHP_SESSION_ACTIVE && !session_start()) {
    contracts_reply(500, ['ok' => false, 'message' => 'نشست امن مدیریت در دسترس نیست.']);
}
$lastActivity = (int)($_SESSION['ronika_admin_last_activity'] ?? 0);
$authenticated = !empty($_SESSION['ronika_admin_authenticated']) && $lastActivity > 0 && (time() - $lastActivity) <= 7200;
if (!$authenticated) {
    $_SESSION = [];
    session_destroy();
    contracts_reply(401, ['ok' => false, 'code' => 'ADMIN_AUTH_REQUIRED', 'message' => 'نشست مدیریت پایان یافته است؛ دوباره ورود امن مدیریت را انجام دهید.']);
}
$_SESSION['ronika_admin_last_activity'] = time();

try {
    require_once __DIR__ . '/db.php';
    $db = ronika_db();
    $db->query("CREATE TABLE IF NOT EXISTS ronika_people (
        id VARCHAR(48) NOT NULL PRIMARY KEY,
        national_id VARCHAR(10) NULL,
        full_name VARCHAR(190) NOT NULL,
        mobile VARCHAR(20) NULL,
        payload LONGTEXT NOT NULL,
        created_at DATETIME NOT NULL,
        updated_at DATETIME NOT NULL,
        UNIQUE KEY uq_ronika_people_national_id (national_id),
        INDEX idx_ronika_people_name (full_name),
        INDEX idx_ronika_people_mobile (mobile)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    $db->query("CREATE TABLE IF NOT EXISTS ronika_contracts (
        id VARCHAR(48) NOT NULL PRIMARY KEY,
        tracking_code VARCHAR(40) NOT NULL,
        person_id VARCHAR(48) NULL,
        lead_id VARCHAR(48) NULL,
        contract_type ENUM('a','b') NOT NULL,
        status VARCHAR(40) NOT NULL DEFAULT 'پیش‌نویس',
        title VARCHAR(255) NOT NULL,
        template_version VARCHAR(40) NULL,
        content_html LONGTEXT NOT NULL,
        snapshot LONGTEXT NOT NULL,
        created_at DATETIME NOT NULL,
        updated_at DATETIME NOT NULL,
        UNIQUE KEY uq_ronika_contract_tracking (tracking_code),
        INDEX idx_ronika_contract_person (person_id),
        INDEX idx_ronika_contract_lead (lead_id),
        INDEX idx_ronika_contract_status (status),
        CONSTRAINT fk_ronika_contract_person FOREIGN KEY (person_id) REFERENCES ronika_people(id) ON UPDATE CASCADE ON DELETE SET NULL
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    $db->query("CREATE TABLE IF NOT EXISTS ronika_contract_versions (
        id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
        contract_id VARCHAR(48) NOT NULL,
        version_no INT UNSIGNED NOT NULL,
        content_html LONGTEXT NOT NULL,
        snapshot LONGTEXT NOT NULL,
        changed_at DATETIME NOT NULL,
        UNIQUE KEY uq_ronika_contract_version (contract_id, version_no),
        CONSTRAINT fk_ronika_contract_version FOREIGN KEY (contract_id) REFERENCES ronika_contracts(id) ON UPDATE CASCADE ON DELETE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    $db->query("CREATE TABLE IF NOT EXISTS ronika_contract_events (
        id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
        contract_id VARCHAR(48) NOT NULL,
        event_type VARCHAR(60) NOT NULL,
        description TEXT NULL,
        metadata LONGTEXT NULL,
        created_at DATETIME NOT NULL,
        INDEX idx_ronika_contract_events (contract_id, created_at),
        CONSTRAINT fk_ronika_contract_event FOREIGN KEY (contract_id) REFERENCES ronika_contracts(id) ON UPDATE CASCADE ON DELETE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

    $action = (string)($input['action'] ?? '');
    $now = date('Y-m-d H:i:s');

    if ($action === 'init') {
        $counts = [];
        foreach (['ronika_people','ronika_contracts','ronika_contract_versions','ronika_contract_events'] as $table) {
            $counts[$table] = (int)$db->query("SELECT COUNT(*) AS n FROM {$table}")->fetch_assoc()['n'];
        }
        $db->close();
        contracts_reply(200, ['ok' => true, 'schema' => 'ronika-contracts-v1', 'tables' => $counts, 'checkedAt' => date('c')]);
    }

    if ($action === 'people_list') {
        $result = $db->query('SELECT id,national_id,full_name,mobile,payload,created_at,updated_at FROM ronika_people ORDER BY updated_at DESC LIMIT 2000');
        $people = [];
        while ($row = $result->fetch_assoc()) {
            $payload = json_decode((string)$row['payload'], true);
            $people[] = ['id'=>$row['id'],'nationalId'=>$row['national_id'],'name'=>$row['full_name'],'phone'=>$row['mobile'],'data'=>is_array($payload)?$payload:[],'createdAt'=>$row['created_at'],'updatedAt'=>$row['updated_at']];
        }
        $db->close();
        contracts_reply(200, ['ok'=>true,'people'=>$people]);
    }

    if ($action === 'person_save') {
        $person = $input['person'] ?? null;
        if (!is_array($person)) { $db->close(); contracts_reply(422,['ok'=>false,'message'=>'اطلاعات شخص معتبر نیست.']); }
        $name = trim((string)($person['name'] ?? ''));
        $nationalId = preg_replace('/\D+/', '', (string)($person['nationalId'] ?? ''));
        $phone = preg_replace('/\D+/', '', (string)($person['phone'] ?? ''));
        if ($name === '') { $db->close(); contracts_reply(422,['ok'=>false,'message'=>'نام و نام خانوادگی الزامی است.']); }
        if ($nationalId !== '' && !preg_match('/^\d{10}$/',$nationalId)) { $db->close(); contracts_reply(422,['ok'=>false,'message'=>'کد ملی باید ۱۰ رقم باشد.']); }
        if ($phone !== '' && !preg_match('/^09\d{9}$/',$phone)) { $db->close(); contracts_reply(422,['ok'=>false,'message'=>'شماره همراه معتبر نیست.']); }
        $id = trim((string)($person['id'] ?? ''));
        if ($nationalId !== '') {
            $byNational = $db->prepare('SELECT id FROM ronika_people WHERE national_id=? LIMIT 1');
            $byNational->bind_param('s',$nationalId); $byNational->execute(); $matched = $byNational->get_result()->fetch_assoc(); $byNational->close();
            if ($matched) {
                if ($id !== '' && $id !== (string)$matched['id']) { $db->close(); contracts_reply(409,['ok'=>false,'code'=>'PERSON_EXISTS','message'=>'این کد ملی قبلاً به پرونده شخص دیگری اختصاص یافته است.']); }
                $id = (string)$matched['id'];
            }
        }
        if ($id === '') $id = 'P'.strtoupper(bin2hex(random_bytes(8)));
        $payload = contracts_json($person);
        $nationalValue = $nationalId !== '' ? $nationalId : null;
        $phoneValue = $phone !== '' ? $phone : null;
        $stmt = $db->prepare('INSERT INTO ronika_people (id,national_id,full_name,mobile,payload,created_at,updated_at) VALUES (?,?,?,?,?,?,?) ON DUPLICATE KEY UPDATE national_id=VALUES(national_id),full_name=VALUES(full_name),mobile=VALUES(mobile),payload=VALUES(payload),updated_at=VALUES(updated_at)');
        $stmt->bind_param('sssssss',$id,$nationalValue,$name,$phoneValue,$payload,$now,$now);
        try { $stmt->execute(); } catch (mysqli_sql_exception $e) { $stmt->close(); $db->close(); if ((int)$e->getCode()===1062) contracts_reply(409,['ok'=>false,'code'=>'PERSON_EXISTS','message'=>'شخصی با این کد ملی قبلاً ثبت شده است.']); throw $e; }
        $stmt->close(); $db->close();
        contracts_reply(200,['ok'=>true,'id'=>$id,'message'=>'پرونده شخص در بانک مستقل اشخاص ذخیره شد.']);
    }

    if ($action === 'contracts_list') {
        $result = $db->query("SELECT c.id,c.tracking_code,c.person_id,c.lead_id,c.contract_type,c.status,c.title,c.template_version,c.created_at,c.updated_at,p.full_name,p.national_id,p.mobile
            FROM ronika_contracts c LEFT JOIN ronika_people p ON p.id=c.person_id ORDER BY c.updated_at DESC LIMIT 2000");
        $contracts = [];
        while ($row = $result->fetch_assoc()) $contracts[] = [
            'id'=>$row['id'],'trackingCode'=>$row['tracking_code'],'personId'=>$row['person_id'],'leadId'=>$row['lead_id'],
            'type'=>$row['contract_type'],'status'=>$row['status'],'title'=>$row['title'],'templateVersion'=>$row['template_version'],
            'person'=>['name'=>$row['full_name'],'nationalId'=>$row['national_id'],'phone'=>$row['mobile']],
            'createdAt'=>$row['created_at'],'updatedAt'=>$row['updated_at']
        ];
        $db->close();
        contracts_reply(200,['ok'=>true,'contracts'=>$contracts]);
    }

    if ($action === 'contract_versions') {
        $id = trim((string)($input['id'] ?? ''));
        $stmt = $db->prepare('SELECT version_no,content_html,snapshot,changed_at FROM ronika_contract_versions WHERE contract_id=? ORDER BY version_no DESC LIMIT 100');
        $stmt->bind_param('s',$id); $stmt->execute(); $result=$stmt->get_result(); $versions=[];
        while($row=$result->fetch_assoc()) $versions[]=['version'=>(int)$row['version_no'],'contentHtml'=>$row['content_html'],'snapshot'=>json_decode((string)$row['snapshot'],true),'changedAt'=>$row['changed_at']];
        $stmt->close(); $db->close();
        contracts_reply(200,['ok'=>true,'versions'=>$versions]);
    }

    if ($action === 'contract_get') {
        $id = trim((string)($input['id'] ?? ''));
        $stmt = $db->prepare('SELECT * FROM ronika_contracts WHERE id=? LIMIT 1');
        $stmt->bind_param('s',$id); $stmt->execute(); $row=$stmt->get_result()->fetch_assoc(); $stmt->close();
        if (!$row) { $db->close(); contracts_reply(404,['ok'=>false,'message'=>'پرونده قرارداد پیدا نشد.']); }
        $eventsStmt=$db->prepare('SELECT event_type,description,metadata,created_at FROM ronika_contract_events WHERE contract_id=? ORDER BY created_at,id');
        $eventsStmt->bind_param('s',$id); $eventsStmt->execute(); $eventsResult=$eventsStmt->get_result(); $events=[];
        while($event=$eventsResult->fetch_assoc()) $events[]=['type'=>$event['event_type'],'description'=>$event['description'],'metadata'=>json_decode((string)$event['metadata'],true),'createdAt'=>$event['created_at']];
        $eventsStmt->close(); $db->close();
        contracts_reply(200,['ok'=>true,'contract'=>[
            'id'=>$row['id'],'trackingCode'=>$row['tracking_code'],'personId'=>$row['person_id'],'leadId'=>$row['lead_id'],
            'type'=>$row['contract_type'],'status'=>$row['status'],'title'=>$row['title'],'templateVersion'=>$row['template_version'],
            'contentHtml'=>$row['content_html'],'snapshot'=>json_decode((string)$row['snapshot'],true),
            'createdAt'=>$row['created_at'],'updatedAt'=>$row['updated_at'],'events'=>$events
        ]]);
    }

    if ($action === 'contract_save') {
        $contract = $input['contract'] ?? null;
        if (!is_array($contract)) { $db->close(); contracts_reply(422,['ok'=>false,'message'=>'اطلاعات قرارداد معتبر نیست.']); }
        $id = trim((string)($contract['id'] ?? ''));
        $type = strtolower((string)($contract['type'] ?? ''));
        $title = trim((string)($contract['title'] ?? ''));
        $status = trim((string)($contract['status'] ?? 'پیش‌نویس'));
        $personId = trim((string)($contract['personId'] ?? ''));
        $leadId = trim((string)($contract['leadId'] ?? ''));
        $html = (string)($contract['contentHtml'] ?? '');
        $templateVersion = trim((string)($contract['templateVersion'] ?? ''));
        $snapshot = is_array($contract['snapshot'] ?? null) ? $contract['snapshot'] : [];
        if (!in_array($type,['a','b'],true) || $title==='' || $html==='') { $db->close(); contracts_reply(422,['ok'=>false,'message'=>'نوع، عنوان و متن قرارداد الزامی است.']); }
        if ($status === 'امضاشده') { $db->close(); contracts_reply(422,['ok'=>false,'message'=>'ثبت وضعیت امضاشده از مسیر ذخیره عادی مجاز نیست؛ گردش کار امضا باید جداگانه تکمیل شود.']); }
        if (strlen($html)>1500000) { $db->close(); contracts_reply(413,['ok'=>false,'message'=>'متن قرارداد بیش از حد مجاز است.']); }
        if ($id==='') $id='C'.strtoupper(bin2hex(random_bytes(8)));
        $tracking = 'RC-'.date('ymd').'-'.strtoupper(bin2hex(random_bytes(4)));
        $db->begin_transaction();
        try {
            $check=$db->prepare('SELECT status,tracking_code FROM ronika_contracts WHERE id=? FOR UPDATE');
            $check->bind_param('s',$id); $check->execute(); $existing=$check->get_result()->fetch_assoc(); $check->close();
            if ($existing && str_starts_with((string)$existing['status'],'امضاشده')) throw new DomainException('قرارداد امضاشده یا نسخه قدیمی علامت‌گذاری‌شده به‌عنوان امضاشده قابل بازنویسی نیست؛ برای تغییر آن باید اصلاحیه یا الحاقیه مستقل ایجاد شود.');
            if ($personId!=='') {
                $personCheck=$db->prepare('SELECT id FROM ronika_people WHERE id=? LIMIT 1');
                $personCheck->bind_param('s',$personId); $personCheck->execute(); $personExists=$personCheck->get_result()->fetch_assoc(); $personCheck->close();
                if (!$personExists) throw new DomainException('شخص انتخاب‌شده در بانک اشخاص وجود ندارد.');
            }
            $personValue=$personId!==''?$personId:null; $leadValue=$leadId!==''?$leadId:null;
            $snapshotJson=contracts_json($snapshot); $versionNow=$now;
            if ($existing) {
                $tracking=(string)$existing['tracking_code'];
                $stmt=$db->prepare('UPDATE ronika_contracts SET person_id=?,lead_id=?,contract_type=?,status=?,title=?,template_version=?,content_html=?,snapshot=?,updated_at=? WHERE id=?');
                $stmt->bind_param('ssssssssss',$personValue,$leadValue,$type,$status,$title,$templateVersion,$html,$snapshotJson,$now,$id); $stmt->execute(); $stmt->close();
                $v=$db->prepare('SELECT COALESCE(MAX(version_no),0)+1 AS next_version FROM ronika_contract_versions WHERE contract_id=?');
                $v->bind_param('s',$id); $v->execute(); $versionNo=(int)$v->get_result()->fetch_assoc()['next_version']; $v->close();
            } else {
                $stmt=$db->prepare('INSERT INTO ronika_contracts (id,tracking_code,person_id,lead_id,contract_type,status,title,template_version,content_html,snapshot,created_at,updated_at) VALUES (?,?,?,?,?,?,?,?,?,?,?,?)');
                $stmt->bind_param('ssssssssssss',$id,$tracking,$personValue,$leadValue,$type,$status,$title,$templateVersion,$html,$snapshotJson,$now,$now); $stmt->execute(); $stmt->close();
                $versionNo=1;
            }
            $version=$db->prepare('INSERT INTO ronika_contract_versions (contract_id,version_no,content_html,snapshot,changed_at) VALUES (?,?,?,?,?)');
            $version->bind_param('sisss',$id,$versionNo,$html,$snapshotJson,$versionNow); $version->execute(); $version->close();
            $eventType=$existing?'updated':'created'; $description=$existing?'نسخه جدید قرارداد ذخیره شد.':'پرونده قرارداد ایجاد شد.';
            $event=$db->prepare('INSERT INTO ronika_contract_events (contract_id,event_type,description,metadata,created_at) VALUES (?,?,?,?,?)');
            $metadata=contracts_json(['version'=>$versionNo,'status'=>$status]); $event->bind_param('sssss',$id,$eventType,$description,$metadata,$now); $event->execute(); $event->close();
            $db->commit(); $db->close();
            contracts_reply(200,['ok'=>true,'id'=>$id,'trackingCode'=>$tracking,'version'=>$versionNo,'message'=>'قرارداد در بانک مستقل ذخیره شد.']);
        } catch (Throwable $e) {
            $db->rollback();
            if ($e instanceof DomainException) { $db->close(); contracts_reply(409,['ok'=>false,'message'=>$e->getMessage()]); }
            throw $e;
        }
    }

    if ($action === 'contract_event') {
        $id=trim((string)($input['contractId']??'')); $type=trim((string)($input['type']??'')); $description=trim((string)($input['description']??''));
        if($id===''||$type===''||$description===''){ $db->close(); contracts_reply(422,['ok'=>false,'message'=>'شناسه قرارداد، نوع رویداد و شرح آن الزامی است.']); }
        $stmt=$db->prepare('INSERT INTO ronika_contract_events (contract_id,event_type,description,metadata,created_at) VALUES (?,?,?,?,?)');
        $metadata=contracts_json(is_array($input['metadata']??null)?$input['metadata']:[]);
        $stmt->bind_param('sssss',$id,$type,$description,$metadata,$now);
        try{$stmt->execute();}catch(mysqli_sql_exception $e){$stmt->close();$db->close();if((int)$e->getCode()===1452)contracts_reply(404,['ok'=>false,'message'=>'قرارداد موردنظر پیدا نشد.']);throw $e;}
        $stmt->close();$db->close();contracts_reply(200,['ok'=>true,'message'=>'رویداد در تاریخچه قرارداد ثبت شد.']);
    }

    $db->close();
    contracts_reply(400,['ok'=>false,'message'=>'عملیات درخواستی شناخته نشد.']);
} catch (Throwable $error) {
    if (isset($db) && $db instanceof mysqli) { try { $db->close(); } catch (Throwable $ignored) {} }
    error_log('Ronika contracts API error: '.$error->getMessage());
    contracts_reply(500,['ok'=>false,'code'=>'CONTRACTS_API_FAILED','message'=>'عملیات بانک اشخاص و قراردادها ناموفق بود؛ گزارش فنی در error log هاست ثبت شد.']);
}
