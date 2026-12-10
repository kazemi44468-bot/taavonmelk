<?php
declare(strict_types=1);
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
header('X-Content-Type-Options: nosniff');
if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'GET') {
    header('Allow: GET');
    http_response_code(405);
    echo json_encode(['ok' => false, 'message' => 'فقط درخواست GET مجاز است.'], JSON_UNESCAPED_UNICODE);
    exit;
}
echo json_encode(['ok' => true, 'php' => true, 'message' => 'PHP و مسیر API در دسترس هستند. این آزمون، اتصال دیتابیس را بررسی نمی‌کند.'], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
