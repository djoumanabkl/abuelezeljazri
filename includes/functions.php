<?php
// includes/functions.php

// دالة التحقق من تسجيل الدخول
function isLoggedIn() {
    return isset($_SESSION['user_id']);
}

// دالة التحقق من صلاحية المدير
function isAdmin() {
    return isset($_SESSION['role']) && $_SESSION['role'] === 'admin';
}

// دالة التحقق من صلاحية المدرب
function isInstructor() {
    return isset($_SESSION['role']) && $_SESSION['role'] === 'instructor';
}

// دالة التحقق من صلاحية الطالب
function isStudent() {
    return isset($_SESSION['role']) && $_SESSION['role'] === 'student';
}

// دالة إعادة التوجيه مع التحقق من عدم إرسال headers
function redirect($url) {
    if (!headers_sent()) {
        header("Location: $url");
        exit();
    } else {
        echo "<script>window.location.href='$url';</script>";
        exit();
    }
}

// دالة تقصير النص
function truncateText($text, $length = 150) {
    if (strlen($text) > $length) {
        $text = substr($text, 0, $length) . '...';
    }
    return $text;
}

// دالة تنسيق التاريخ
function formatDate($date) {
    $timestamp = strtotime($date);
    $months = [
        'January' => 'يناير',
        'February' => 'فبراير',
        'March' => 'مارس',
        'April' => 'أبريل',
        'May' => 'مايو',
        'June' => 'يونيو',
        'July' => 'يوليو',
        'August' => 'أغسطس',
        'September' => 'سبتمبر',
        'October' => 'أكتوبر',
        'November' => 'نوفمبر',
        'December' => 'ديسمبر'
    ];
    
    $english_month = date('F', $timestamp);
    $arabic_month = $months[$english_month] ?? $english_month;
    
    return date('d', $timestamp) . ' ' . $arabic_month . ' ' . date('Y', $timestamp);
}

// دالة تحميل الصور
function uploadImage($file, $directory) {
    $target_dir = UPLOAD_PATH . $directory . '/';
    
    if (!is_dir($target_dir)) {
        mkdir($target_dir, 0755, true);
    }
    
    $file_extension = strtolower(pathinfo($file["name"], PATHINFO_EXTENSION));
    $file_name = uniqid() . '_' . time() . '.' . $file_extension;
    $target_file = $target_dir . $file_name;
    
    // التحقق من نوع الملف
    $allowed_types = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
    if (!in_array($file_extension, $allowed_types)) {
        return ['success' => false, 'message' => 'نوع الملف غير مسموح به'];
    }
    
    // التحقق من حجم الملف (5MB كحد أقصى)
    if ($file["size"] > 5000000) {
        return ['success' => false, 'message' => 'حجم الملف كبير جداً'];
    }
    
    if (move_uploaded_file($file["tmp_name"], $target_file)) {
        return ['success' => true, 'file_name' => $file_name];
    } else {
        return ['success' => false, 'message' => 'حدث خطأ أثناء رفع الملف'];
    }
}

// دالة تنقية المدخلات
function sanitizeInput($data) {
    $data = trim($data);
    $data = stripslashes($data);
    $data = htmlspecialchars($data);
    return $data;
}

// دالة إظهار الرسائل
function displayMessage($type, $message) {
    $alert_class = '';
    switch($type) {
        case 'success':
            $alert_class = 'alert-success';
            break;
        case 'error':
            $alert_class = 'alert-danger';
            break;
        case 'warning':
            $alert_class = 'alert-warning';
            break;
        case 'info':
            $alert_class = 'alert-info';
            break;
        default:
            $alert_class = 'alert-primary';
    }
    
    return '<div class="alert ' . $alert_class . ' alert-dismissible fade show" role="alert">
                ' . $message . '
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>';
}

// دالة الحصول على إعدادات الموقع
function getSetting($key, $default = '') {
    static $settings = null;
    
    if ($settings === null) {
        $database = new Database();
        $db = $database->getConnection();
        
        $query = "SELECT setting_key, setting_value FROM settings";
        $stmt = $db->prepare($query);
        $stmt->execute();
        
        $settings = [];
        while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
            $settings[$row['setting_key']] = $row['setting_value'];
        }
    }
    
    return $settings[$key] ?? $default;
}
?>