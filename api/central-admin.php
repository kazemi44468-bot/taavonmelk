<?php
declare(strict_types=1);
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
header('X-Content-Type-Options: nosniff');
function central_reply(int $status, array $data): never {
    http_response_code($status);
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}
if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') { header('Allow: POST'); central_reply(405, ['ok'=>false,'message'=>'فقط درخواست POST مجاز است.']); }
$https = ((!empty($_SERVER['HTTPS']) && strtolower((string)$_SERVER['HTTPS']) !== 'off')
    || (string)($_SERVER['SERVER_PORT'] ?? '') === '443'
    || strtolower((string)($_SERVER['REQUEST_SCHEME'] ?? '')) === 'https'
    || strtolower(trim(explode(',', (string)($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? ''))[0])) === 'https');
if (!$https) central_reply(400, ['ok'=>false,'code'=>'HTTPS_REQUIRED','message'=>'این عملیات فقط از طریق HTTPS مجاز است.']);
$origin=(string)($_SERVER['HTTP_ORIGIN']??'');
if($origin!==''){
    $originHost=strtolower((string)(parse_url($origin,PHP_URL_HOST)??''));
    $requestHost=strtolower((string)(parse_url('//'.(string)($_SERVER['HTTP_HOST']??''),PHP_URL_HOST)??''));
    if($originHost===''||$requestHost===''||!hash_equals($requestHost,$originHost)) central_reply(403,['ok'=>false,'message'=>'مبدأ درخواست معتبر نیست.']);
}
if(strpos(strtolower((string)($_SERVER['CONTENT_TYPE']??'')),'application/json')===false) central_reply(415,['ok'=>false,'message'=>'نوع داده ارسالی معتبر نیست.']);
$raw=file_get_contents('php://input');
if($raw===false||strlen($raw)>32768) central_reply(413,['ok'=>false,'message'=>'حجم درخواست بیش از حد مجاز است.']);
$input=json_decode($raw?:'',true);
if(!is_array($input)) central_reply(400,['ok'=>false,'message'=>'ساختار درخواست معتبر نیست.']);
session_name('RONIKA_ADMIN_SESSION');
if(session_status()!==PHP_SESSION_ACTIVE&&!session_start()) central_reply(500,['ok'=>false,'message'=>'نشست امن مدیریت در دسترس نیست.']);
$last=(int)($_SESSION['ronika_admin_last_activity']??0);
if(empty($_SESSION['ronika_admin_authenticated'])||$last<=0||(time()-$last)>7200){
    $_SESSION=[];session_destroy();
    central_reply(401,['ok'=>false,'code'=>'ADMIN_AUTH_REQUIRED','message'=>'نشست امن مدیریت پایان یافته است؛ دوباره احراز هویت کنید.']);
}
$_SESSION['ronika_admin_last_activity']=time();
try{
    require_once __DIR__.'/db.php';
    $db=ronika_db();
    $action=(string)($input['action']??'');
    if($action==='overview'){
        $info=$db->query('SELECT DATABASE() AS db_name, VERSION() AS server_version, @@character_set_database AS db_charset')->fetch_assoc();
        $result=$db->query("SELECT TABLE_NAME, DATA_LENGTH, INDEX_LENGTH, UPDATE_TIME
            FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE() ORDER BY TABLE_NAME LIMIT 100");
        $tables=[];$totalRows=0;$totalBytes=0;
        while($row=$result->fetch_assoc()){
            $name=(string)$row['TABLE_NAME'];
            $safeName=str_replace(chr(96),chr(96).chr(96),$name);
            $countSql='SELECT COUNT(*) AS n FROM '.chr(96).$safeName.chr(96);
            $count=(int)$db->query($countSql)->fetch_assoc()['n'];
            $bytes=(int)$row['DATA_LENGTH']+(int)$row['INDEX_LENGTH'];
            $tables[]=['name'=>$name,'rows'=>$count,'sizeBytes'=>$bytes,'updatedAt'=>$row['UPDATE_TIME']?(string)$row['UPDATE_TIME']:null];
            $totalRows+=$count;$totalBytes+=$bytes;
        }
        $db->close();
        central_reply(200,['ok'=>true,'database'=>(string)($info['db_name']??''),'serverVersion'=>(string)($info['server_version']??''),'charset'=>(string)($info['db_charset']??''),'tables'=>$tables,'tableCount'=>count($tables),'totalRows'=>$totalRows,'totalSizeBytes'=>$totalBytes,'checkedAt'=>date('c')]);
    }
    if($action==='event'){
        $type=trim((string)($input['type']??''));$description=trim((string)($input['description']??''));
        if($type===''||$description===''){ $db->close();central_reply(422,['ok'=>false,'message'=>'نوع و شرح رویداد الزامی است.']);}
        $db->query("CREATE TABLE IF NOT EXISTS taavon_admin_events (
            id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
            event_type VARCHAR(80) NOT NULL,
            description TEXT NOT NULL,
            created_at DATETIME NOT NULL,
            INDEX idx_taavon_admin_events_created(created_at)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
        $stmt=$db->prepare('INSERT INTO taavon_admin_events(event_type,description,created_at) VALUES(?,?,?)');
        $now=date('Y-m-d H:i:s');$stmt->bind_param('sss',$type,$description,$now);$stmt->execute();$stmt->close();$db->close();
        central_reply(200,['ok'=>true]);
    }
    $db->close();
    central_reply(400,['ok'=>false,'message'=>'عملیات درخواستی شناخته نشد.']);
}catch(Throwable $e){
    if(isset($db)&&$db instanceof mysqli){try{$db->close();}catch(Throwable $ignored){}}
    error_log('Central admin API: '.$e->getMessage());
    central_reply(500,['ok'=>false,'code'=>'CENTRAL_ADMIN_FAILED','message'=>'دریافت اطلاعات پایگاه داده ناموفق بود؛ جزئیات فنی در گزارش خطای هاست ثبت شد.']);
}
