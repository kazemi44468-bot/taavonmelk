<?php
/**
 * الگوی تنظیمات محرمانه اتصال رونیکا
 * این فایل را در هاست با نام config.local.php کپی کنید
 * و فقط مقدار password را در همان فایل روی هاست تکمیل کنید.
 * فایل config.local.php نباید در Git یا پوشه عمومی قابل دریافت قرار بگیرد.
 */
return [
    'driver'   => 'mariadb',
    'host'     => 'localhost',
    'port'     => 3306,
    'database' => 'taavonmelkweb_runik',
    'username' => 'taavonmelkweb_runik',
    'password' => 'رمز-عبور-دیتابیس-را-اینجا-وارد-کنید',
    'charset'  => 'utf8mb4',
];
