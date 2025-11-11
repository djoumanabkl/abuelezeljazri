<?php
// التحقق من صلاحية المدير
session_start();

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header('Location: ../login.php');
    exit();
}

// إعدادات لوحة التحكم
define('ADMIN_TITLE', 'لوحة تحكم نادي أبو العز');
define('ITEMS_PER_PAGE', 10);

// استدعاء ملفات الإعدادات
require_once '../includes/config.php';
require_once '../includes/database.php';
require_once '../includes/functions.php';

$database = new Database();
$db = $database->getConnection();

// جلب إحصائيات سريعة
function getQuickStats($db) {
    $stats = [];
    
    // عدد المستخدمين
    $query = "SELECT COUNT(*) as count FROM users WHERE status = 'active'";
    $stmt = $db->prepare($query);
    $stmt->execute();
    $stats['users'] = $stmt->fetch(PDO::FETCH_ASSOC)['count'];
    
    // عدد الدورات
    $query = "SELECT COUNT(*) as count FROM courses WHERE status = 'published'";
    $stmt = $db->prepare($query);
    $stmt->execute();
    $stats['courses'] = $stmt->fetch(PDO::FETCH_ASSOC)['count'];
    
    // عدد الأخبار
    $query = "SELECT COUNT(*) as count FROM news WHERE status = 'published'";
    $stmt = $db->prepare($query);
    $stmt->execute();
    $stats['news'] = $stmt->fetch(PDO::FETCH_ASSOC)['count'];
    
    // عدد الفعاليات القادمة
    $query = "SELECT COUNT(*) as count FROM events WHERE status = 'published' AND event_date >= CURDATE()";
    $stmt = $db->prepare($query);
    $stmt->execute();
    $stats['events'] = $stmt->fetch(PDO::FETCH_ASSOC)['count'];
    
    return $stats;
}
?>