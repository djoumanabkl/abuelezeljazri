<?php
// إعدادات API
header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization');

// معالجة طلبات OPTIONS (لـ CORS)
if ($_SERVER['REQUEST_METHOD'] == 'OPTIONS') {
    http_response_code(200);
    exit();
}

// استدعاء ملفات الإعدادات
require_once '../includes/config.php';
require_once '../includes/database.php';
require_once '../includes/functions.php';

$database = new Database();
$db = $database->getConnection();

// دالة لإرجاع الاستجابة
function jsonResponse($data, $status_code = 200) {
    http_response_code($status_code);
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
    exit();
}

// دالة للتحقق من التوكن (إذا كان مطلوباً)
function verifyToken() {
    $headers = getallheaders();
    $token = isset($headers['Authorization']) ? str_replace('Bearer ', '', $headers['Authorization']) : null;
    
    // هنا يمكن إضافة منطق التحقق من التوكن
    if (!$token) {
        jsonResponse(['error' => 'التوكن مطلوب'], 401);
    }
    
    return true;
}

// معالجة الأخطاء
set_exception_handler(function($exception) {
    jsonResponse([
        'error' => 'حدث خطأ في الخادم',
        'message' => $exception->getMessage()
    ], 500);
});

// الحد من معدل الطلبات (Rate Limiting)
function checkRateLimit() {
    $client_ip = $_SERVER['REMOTE_ADDR'];
    $current_time = time();
    $time_window = 60; // 60 ثانية
    $max_requests = 100; // 100 طلب في الدقيقة
    
    // هنا يمكن تطبيق منطق الحد من الطلبات
    return true;
}
?>