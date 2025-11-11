<?php
require_once 'includes/config.php';
require_once 'includes/database.php';
require_once 'includes/functions.php';

$database = new Database();
$db = $database->getConnection();

if (isLoggedIn()) {
    // تسجيل نشاط الخروج
    $activity_query = "INSERT INTO user_activities (user_id, activity_type, description, ip_address, user_agent) 
                      VALUES (?, 'logout', 'تم تسجيل الخروج', ?, ?)";
    $activity_stmt = $db->prepare($activity_query);
    $activity_stmt->execute([
        $_SESSION['user_id'],
        $_SERVER['REMOTE_ADDR'],
        $_SERVER['HTTP_USER_AGENT']
    ]);
    
    // تدمير الجلسة
    session_destroy();
}

// استخدام JavaScript لإعادة التوجيه
echo '<script>window.location.href = "index.php";</script>';
exit();
?>