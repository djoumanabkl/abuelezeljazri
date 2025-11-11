<?php
// دالة إعادة التوجيه
function redirect($url) {
    header("Location: " . $url);
    exit();
}

// دالة التحقق من تسجيل الدخول
function isLoggedIn() {
    return isset($_SESSION['user_id']) && !empty($_SESSION['user_id']);
}

// دالة التحقق من المدير
function isAdmin() {
    return isset($_SESSION['role']) && $_SESSION['role'] === 'admin';
}

// دالة التحقق من المدرب
function isInstructor() {
    return isset($_SESSION['role']) && $_SESSION['role'] === 'instructor';
}

// دالة تقصير النص
function truncateText($text, $length = 100) {
    if (mb_strlen($text) > $length) {
        return mb_substr($text, 0, $length) . '...';
    }
    return $text;
}

// دالة تنسيق التاريخ
function formatDate($date) {
    $timestamp = strtotime($date);
    $months = [
        'January' => 'يناير', 'February' => 'فبراير', 'March' => 'مارس',
        'April' => 'أبريل', 'May' => 'مايو', 'June' => 'يونيو',
        'July' => 'يوليو', 'August' => 'أغسطس', 'September' => 'سبتمبر',
        'October' => 'أكتوبر', 'November' => 'نوفمبر', 'December' => 'ديسمبر'
    ];
    
    $english_month = date('F', $timestamp);
    $arabic_month = $months[$english_month] ?? $english_month;
    
    return date('d', $timestamp) . ' ' . $arabic_month . ' ' . date('Y', $timestamp);
}

// دالة تنظيف المدخلات
function sanitizeInput($data) {
    $data = trim($data);
    $data = stripslashes($data);
    $data = htmlspecialchars($data);
    return $data;
}

// دالة إنشاء رمز عشوائي
function generateToken($length = 32) {
    return bin2hex(random_bytes($length));
}

// دالة حساب الوقت المنقضي
function timeAgo($datetime) {
    $time = strtotime($datetime);
    $now = time();
    $diff = $now - $time;

    if ($diff < 60) {
        return 'الآن';
    } elseif ($diff < 3600) {
        $mins = floor($diff / 60);
        return "منذ $mins دقيقة";
    } elseif ($diff < 86400) {
        $hours = floor($diff / 3600);
        return "منذ $hours ساعة";
    } elseif ($diff < 2592000) {
        $days = floor($diff / 86400);
        return "منذ $days يوم";
    } else {
        return formatDate($datetime);
    }
}

// دالة تحميل الصورة
function uploadImage($file, $target_dir) {
    $imageFileType = strtolower(pathinfo($file["name"], PATHINFO_EXTENSION));
    $new_filename = uniqid() . '.' . $imageFileType;
    $target_file = $target_dir . '/' . $new_filename;

    // التحقق من أن الملف صورة
    $check = getimagesize($file["tmp_name"]);
    if ($check === false) {
        return ['success' => false, 'message' => 'الملف ليس صورة'];
    }

    // التحقق من حجم الملف
    if ($file["size"] > 5000000) {
        return ['success' => false, 'message' => 'حجم الملف كبير جداً'];
    }

    // السماح بصيغ معينة
    if (!in_array($imageFileType, ['jpg', 'png', 'jpeg', 'gif'])) {
        return ['success' => false, 'message' => 'صيغة الملف غير مدعومة'];
    }

    if (move_uploaded_file($file["tmp_name"], $target_file)) {
        return ['success' => true, 'filename' => $new_filename];
    } else {
        return ['success' => false, 'message' => 'خطأ في رفع الملف'];
    }
}
?>