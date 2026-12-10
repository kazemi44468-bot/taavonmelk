<?php
/**
 * الگوی تنظیمات محرمانه اتصال رونیکا
 * این فایل را در هاست با نام config.local.php کپی کنید
 * مقادیر واقعی دیتابیس را فقط در همان فایل روی هاست وارد کنید.
 * فایل config.local.php نباید در Git یا پوشه عمومی قابل دریافت قرار بگیرد.
 */
return [
    'driver'   => 'mariadb',
    'host'     => 'localhost',
    'port'     => 3306,
    'database' => 'taavonmelkweb_runik',
    'username' => 'taavonmelkweb_runik',
    'password' => 'رمز_عبور_واقعی_دیتابیس_را_اینجا_وارد_کنید',
    'charset'  => 'utf8mb4',
];
