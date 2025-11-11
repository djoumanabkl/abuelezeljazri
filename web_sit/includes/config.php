<?php
// إعدادات الجلسات
session_start();

// إعدادات الوقت
date_default_timezone_set('Africa/Algiers');

// إعدادات الترميز
header('Content-Type: text/html; charset=utf-8');

// مسارات الملفات
define('ROOT_PATH', dirname(dirname(__FILE__)));
define('INCLUDES_PATH', ROOT_PATH . '/includes');
define('ASSETS_PATH', ROOT_PATH . '/assets');
define('UPLOADS_PATH', ROOT_PATH . '/assets/uploads');

// إعدادات قاعدة البيانات
define('DB_HOST', 'localhost');
define('DB_NAME', 'abu_alazz_club');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_CHARSET', 'utf8mb4');

// إعدادات الموقع
define('SITE_NAME', 'نادي أبو العز الجزري');
define('SITE_DESCRIPTION', 'نحو مجتمع رقمي مبدع ومبتكر');
define('SITE_URL', 'http://localhost/abu_alazz_club');

// إعدادات الأمان
define('MAX_LOGIN_ATTEMPTS', 5);
define('LOCKOUT_TIME', 900); // 15 دقيقة

// تمكين عرض الأخطاء (يجب تعطيله في الإنتاج)
error_reporting(E_ALL);
ini_set('display_errors', 1);
?>