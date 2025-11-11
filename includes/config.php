<?php
// includes/config.php
session_start();

// إعدادات قاعدة البيانات
define('DB_HOST', 'localhost');
define('DB_NAME', 'abu_alazz_club');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_CHARSET', 'utf8mb4');

// إعدادات الموقع
define('SITE_NAME', 'نادي أبو العز');
define('SITE_URL', 'http://localhost/abu_alazz_club');
define('UPLOAD_PATH', __DIR__ . '/../assets/uploads/');

// إعدادات الوقت
date_default_timezone_set('Africa/Algiers');

// تفعيل عرض الأخطاء (يجب تعطيله في الإنتاج)
error_reporting(E_ALL);
ini_set('display_errors', 1);

// الترميز
header('Content-Type: text/html; charset=utf-8');

// تحميل الدوال المساعدة أولاً
require_once __DIR__ . '/functions.php';

// دالة التحميل التلقائي للكلاسات
spl_autoload_register(function ($class_name) {
    $file = __DIR__ . '/../classes/' . $class_name . '.php';
    if (file_exists($file)) {
        require_once $file;
    }
});
?>