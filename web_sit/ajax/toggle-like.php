<?php
require_once '../includes/config.php';
require_once '../includes/database.php';
require_once '../includes/functions.php';

header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'يجب تسجيل الدخول']);
    exit;
}

$input = json_decode(file_get_contents('php://input'), true);
$news_id = $input['news_id'] ?? null;

if (!$news_id) {
    echo json_encode(['success' => false, 'message' => 'معرف الخبر مطلوب']);
    exit;
}

$database = new Database();
$db = $database->getConnection();

// التحقق من وجود الإعجاب مسبقاً
$check_query = "SELECT * FROM news_likes WHERE news_id = ? AND user_id = ?";
$check_stmt = $db->prepare($check_query);
$check_stmt->execute([$news_id, $_SESSION['user_id']]);
$existing_like = $check_stmt->fetch(PDO::FETCH_ASSOC);

if ($existing_like) {
    // إزالة الإعجاب
    $delete_query = "DELETE FROM news_likes WHERE news_id = ? AND user_id = ?";
    $delete_stmt = $db->prepare($delete_query);
    $success = $delete_stmt->execute([$news_id, $_SESSION['user_id']]);
    
    // تحديث عدد الإعجابات في جدول الأخبار
    $update_query = "UPDATE news SET likes = GREATEST(0, likes - 1) WHERE id = ?";
    $update_stmt = $db->prepare($update_query);
    $update_stmt->execute([$news_id]);
} else {
    // إضافة الإعجاب
    $insert_query = "INSERT INTO news_likes (news_id, user_id) VALUES (?, ?)";
    $insert_stmt = $db->prepare($insert_query);
    $success = $insert_stmt->execute([$news_id, $_SESSION['user_id']]);
    
    // تحديث عدد الإعجابات في جدول الأخبار
    $update_query = "UPDATE news SET likes = likes + 1 WHERE id = ?";
    $update_stmt = $db->prepare($update_query);
    $update_stmt->execute([$news_id]);
}

if ($success) {
    echo json_encode(['success' => true]);
} else {
    echo json_encode(['success' => false, 'message' => 'حدث خطأ أثناء تحديث الإعجاب']);
}
?>